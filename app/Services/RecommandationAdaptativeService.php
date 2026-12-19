<?php

namespace App\Services;

use App\Models\Defi;
use App\Models\MaitriseNotion;
use App\Models\ReponseEtudiant;
use App\Models\Ressource;
use App\Models\Tentative;
use App\Models\Utilisateur;
use Illuminate\Support\Collection;

/**
 * Recommandations adaptatives en LECTURE SEULE à partir des tentatives et erreurs
 * réelles de l'étudiant. Ce service ne modifie jamais les conditions de validation
 * configurées par l'administrateur (score minimum, quota, activités indispensables).
 */
class RecommandationAdaptativeService
{
    public function __construct(
        protected EtudiantGroupeAccesService $groupeAccesService,
    ) {}

    public function pourEtudiant(Utilisateur $etudiant, ?int $idCours = null): array
    {
        $coursAutorises = $this->groupeAccesService->getCoursAutorisesIds($etudiant);
        if ($idCours !== null) {
            $coursAutorises = in_array($idCours, $coursAutorises, true) ? [$idCours] : [];
        }

        if ($coursAutorises === []) {
            return [
                'niveauEstime' => 'DEBUTANT',
                'scoreMoyen' => null,
                'notionsFaibles' => [],
                'defisRecommandes' => [],
                'exercicesRevision' => [],
                'message' => 'Aucun cours accessible pour calculer des recommandations.',
            ];
        }

        $erreurs = $this->erreursParQuestion($etudiant, $coursAutorises);
        $scoreMoyen = $this->scoreMoyen($etudiant, $coursAutorises);
        $niveau = $this->estimerNiveau($etudiant, $scoreMoyen);
        $notionsFaibles = $this->notionsFaibles($erreurs);

        return [
            'niveauEstime' => $niveau,
            'scoreMoyen' => $scoreMoyen,
            'notionsFaibles' => $notionsFaibles,
            'defisRecommandes' => $this->defisRecommandes($etudiant, $coursAutorises, $niveau, $notionsFaibles),
            'exercicesRevision' => $this->exercicesRevision($erreurs),
            'message' => 'Recommandations calculées sans modification des règles de validation.',
        ];
    }

    /** Dernière erreur par question, limitée aux cours autorisés. */
    private function erreursParQuestion(Utilisateur $etudiant, array $coursAutorises): Collection
    {
        return ReponseEtudiant::query()
            ->join('tentative', 'tentative.idTentative', '=', 'reponse_etudiant.idTentative')
            ->join('question_defi', 'question_defi.idQuestion', '=', 'reponse_etudiant.idQuestion')
            ->join('defi', 'defi.idDefi', '=', 'question_defi.idDefi')
            ->join('salle_jeu', 'salle_jeu.idSalle', '=', 'defi.idSalle')
            ->join('chapitre', 'chapitre.idChapitre', '=', 'salle_jeu.idChapitre')
            ->where('tentative.idUtilisateur', $etudiant->idUtilisateur)
            ->whereIn('chapitre.idCours', $coursAutorises)
            ->where('reponse_etudiant.estCorrecteReponseEtudiant', false)
            ->selectRaw('reponse_etudiant.idQuestion as idQuestion')
            ->selectRaw('question_defi.enonceQuestionDefi as enonce')
            ->selectRaw('question_defi.notionLiee as notion')
            ->selectRaw('question_defi.explicationReponse as explication')
            ->selectRaw('defi.idDefi as idDefi')
            ->selectRaw('defi.titreDefi as titreDefi')
            ->selectRaw('chapitre.idChapitre as idChapitre')
            ->selectRaw('chapitre.idCours as idCours')
            ->orderByDesc('reponse_etudiant.idReponse')
            ->get()
            ->unique('idQuestion')
            ->values();
    }

    private function scoreMoyen(Utilisateur $etudiant, array $coursAutorises): ?float
    {
        $moyenne = Tentative::query()
            ->where('tentative.idUtilisateur', $etudiant->idUtilisateur)
            ->whereIn('tentative.statutTentative', [Tentative::STATUT_REUSSIE, Tentative::STATUT_ECHOUEE])
            ->whereHas('defi.salle.chapitre', fn ($q) => $q->whereIn('idCours', $coursAutorises))
            ->avg('scoreTentative');

        return $moyenne !== null ? round((float) $moyenne, 2) : null;
    }

    private function estimerNiveau(Utilisateur $etudiant, ?float $scoreMoyen): string
    {
        $maitrises = MaitriseNotion::where('idUtilisateur', $etudiant->idUtilisateur)->get();
        if ($maitrises->isNotEmpty()) {
            $moyenne = (float) $maitrises->avg('scoreMoyen');
            if ($moyenne >= 7.5) {
                return 'AVANCE';
            }
            if ($moyenne >= 5) {
                return 'INTERMEDIAIRE';
            }

            return 'DEBUTANT';
        }

        return match (true) {
            $scoreMoyen === null => 'DEBUTANT',
            $scoreMoyen >= 7.5 => 'AVANCE',
            $scoreMoyen >= 5 => 'INTERMEDIAIRE',
            default => 'DEBUTANT',
        };
    }

    /** @return list<array{notion:string, erreurs:int}> */
    private function notionsFaibles(Collection $erreurs): array
    {
        return $erreurs
            ->groupBy(fn ($e) => trim((string) ($e->notion ?: 'Notion non précisée')))
            ->map(fn (Collection $groupe, string $notion) => ['notion' => $notion, 'erreurs' => $groupe->count()])
            ->sortByDesc('erreurs')
            ->values()
            ->all();
    }

    /** @return list<array<string, mixed>> */
    private function defisRecommandes(Utilisateur $etudiant, array $coursAutorises, string $niveau, array $notionsFaibles): array
    {
        $cible = ['DEBUTANT' => 1, 'INTERMEDIAIRE' => 2, 'AVANCE' => 3][$niveau] ?? 2;
        $rangs = ['DEBUTANT' => 1, 'INTERMEDIAIRE' => 2, 'AVANCE' => 3, 'EXPERT' => 4];
        $nomsFaibles = array_column($notionsFaibles, 'notion');

        $defis = Defi::with(['salle.chapitre', 'questions:idQuestion,idDefi,notionLiee'])
            ->where('statutValidation', Defi::STATUT_VALIDE)
            ->whereNull('dateRetrait')
            ->whereHas('salle.chapitre', fn ($q) => $q->whereIn('idCours', $coursAutorises))
            ->get()
            ->reject(fn (Defi $defi) => Tentative::where('idUtilisateur', $etudiant->idUtilisateur)
                ->where('idDefi', $defi->idDefi)
                ->where('statutTentative', Tentative::STATUT_REUSSIE)
                ->exists())
            ->map(function (Defi $defi) use ($cible, $rangs, $nomsFaibles): array {
                $rang = $rangs[$defi->niveauDifficulte ?? 'INTERMEDIAIRE'] ?? 2;
                $notions = $defi->questions->pluck('notionLiee')->filter()->unique()->values()->all();
                $correspondance = count(array_intersect($notions, $nomsFaibles));

                return [
                    'idDefi' => $defi->idDefi,
                    'titreDefi' => $defi->titreDefi,
                    'typeDefi' => $defi->typeDefi,
                    'niveauDifficulte' => $defi->niveauDifficulte ?? 'INTERMEDIAIRE',
                    'ordreDefi' => (int) ($defi->ordreDefi ?? 1),
                    'estObligatoire' => (bool) ($defi->estObligatoire ?? true),
                    'notions' => $notions,
                    'idSalle' => $defi->idSalle,
                    'nomSalle' => $defi->salle?->nomSalle,
                    'idChapitre' => $defi->salle?->chapitre?->idChapitre,
                    'titreChapitre' => $defi->salle?->chapitre?->titreChapitre,
                    '_pertinence' => $correspondance * 10 - abs($rang - $cible) * 3,
                ];
            })
            ->sortByDesc('_pertinence')
            ->take(5)
            ->map(function (array $row): array {
                unset($row['_pertinence']);

                return $row;
            })
            ->values()
            ->all();

        return $defis;
    }

    /** @return list<array<string, mixed>> */
    private function exercicesRevision(Collection $erreurs): array
    {
        $idsChapitres = $erreurs->pluck('idChapitre')->filter()->unique()->values()->all();
        $ressources = $idsChapitres === []
            ? collect()
            : Ressource::whereIn('idChapitre', $idsChapitres)
                ->orderBy('idRessource')
                ->get()
                ->groupBy('idChapitre');

        return $erreurs->take(10)->map(function ($erreur) use ($ressources): array {
            $ressource = $ressources->get($erreur->idChapitre)?->first();

            return [
                'idQuestion' => (int) $erreur->idQuestion,
                'enonce' => $erreur->enonce,
                'notion' => $erreur->notion,
                'explication' => $erreur->explication,
                'idDefi' => (int) $erreur->idDefi,
                'titreDefi' => $erreur->titreDefi,
                'idChapitre' => (int) $erreur->idChapitre,
                'idCours' => (int) $erreur->idCours,
                'ressourceRevision' => $ressource ? [
                    'idRessource' => $ressource->idRessource,
                    'titreRessource' => $ressource->titreRessource,
                    'typeRessource' => $ressource->typeRessource,
                ] : null,
            ];
        })->values()->all();
    }
}
