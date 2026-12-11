<?php

namespace App\Services;

use App\Models\Defi;
use App\Models\EtapeParcours;
use App\Models\ProgressionEtudiant;
use App\Models\SalleJeu;
use App\Models\Tentative;
use App\Models\Utilisateur;
use App\Models\Parcours;
use App\Exceptions\SalleVerrouilleeException;
use App\Exceptions\ParcoursNotAccessibleException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ProgressionService
{
    public function __construct(
        protected EtudiantJeuService $etudiantJeuService,
        protected XPService $xpService,
    ) {}

    /**
     * Récupérer la progression globale et détaillée de l'étudiant connecté.
     */
    public function getProgressionComplete(Utilisateur $etudiant): array
    {
        return $this->etudiantJeuService->getMonParcours($etudiant);
    }

    /**
     * Liste des salles du parcours avec statut individuel de progression.
     */
    public function getSallesProgression(Utilisateur $etudiant): array
    {
        $parcoursData = $this->etudiantJeuService->getMonParcours($etudiant);
        return $parcoursData['etapes'];
    }

    /**
     * Détails de la progression pour une salle précise.
     */
    public function getSalleProgressionDetails(Utilisateur $etudiant, int $idSalle): array
    {
        $parcours = $this->etudiantJeuService->getMonParcours($etudiant);
        $salleAutorisee = collect($parcours['etapes'])->contains(
            fn (array $etape): bool => (int) data_get($etape, 'salle.idSalle') === $idSalle
        );

        if (! $salleAutorisee) {
            throw new ParcoursNotAccessibleException('Cette salle ne fait pas partie du parcours de votre groupe.');
        }

        $salle = SalleJeu::with('chapitre')->find($idSalle);
        if (!$salle) {
            throw new NotFoundHttpException("Salle non trouvée.");
        }

        $progression = ProgressionEtudiant::where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('idSalle', $idSalle)
            ->first();

        return [
            'salle' => [
                'idSalle' => $salle->idSalle,
                'nomSalle' => $salle->nomSalle,
                'descriptionSalleJeu' => $salle->descriptionSalleJeu,
                'typeSalle' => $salle->typeSalle,
                'ordreSalleJeu' => $salle->ordreSalleJeu,
                'image3dUrl' => $salle->image3d_url,
                'chapitre' => $salle->chapitre ? [
                    'idChapitre' => $salle->chapitre->idChapitre,
                    'titreChapitre' => $salle->chapitre->titreChapitre,
                ] : null,
            ],
            'progression' => [
                'idProgression' => $progression?->idProgression,
                'statutProgressionEtudiant' => $progression?->statutProgressionEtudiant ?? ProgressionEtudiant::STATUT_VERROUILLEE,
                'dateDeblocage' => $progression?->dateDeblocage,
                'dateCompletion' => $progression?->dateCompletion,
                'sourceDeblocage' => $progression?->sourceDeblocage ?? ProgressionEtudiant::SOURCE_AUTOMATIQUE,
            ],
        ];
    }

    /** Enregistre la réussite réelle d'un défi puis met à jour la salle et l'étape suivante. */
    public function validerReussiteTentative(Utilisateur $etudiant, Tentative $tentative): void
    {
        DB::transaction(function () use ($etudiant, $tentative): void {
            $tentativeVerrouillee = Tentative::where('idTentative', $tentative->idTentative)
                ->where('idUtilisateur', $etudiant->idUtilisateur)
                ->lockForUpdate()
                ->first();
            if (!$tentativeVerrouillee || !$tentativeVerrouillee->isReussie()) {
                return;
            }

            $defi = Defi::where('idDefi', $tentativeVerrouillee->idDefi)
                ->where('statutValidation', Defi::STATUT_VALIDE)
                ->first();
            if (!$defi) {
                return;
            }

            $appartenance = $etudiant->appartenances()
                ->where('statutAppartenanceGroupe', 'ACTIF')
                ->with('groupe.parcours')
                ->first();
            $parcours = $appartenance?->groupe?->parcours;
            $groupe = $appartenance?->groupe;
            if (!$parcours
                || !$groupe?->isActif()
                || !$groupe->cours?->isPublie()
                || $parcours->statutParcours === Parcours::STATUT_BROUILLON
                || (int) $parcours->idCours !== (int) $groupe->idCours) {
                return;
            }

            $etapeActuelle = EtapeParcours::where('idParcours', $parcours->idParcours)
                ->where('idSalle', $defi->idSalle)
                ->first();
            if (!$etapeActuelle) {
                return;
            }

            // Une salle est terminée lorsque chacun de ses défis validés a été réussi.
            $defisValides = Defi::where('idSalle', $defi->idSalle)
                ->where('statutValidation', Defi::STATUT_VALIDE)
                ->pluck('idDefi');
            $defisReussis = Tentative::where('idUtilisateur', $etudiant->idUtilisateur)
                ->whereIn('idDefi', $defisValides)
                ->where('statutTentative', 'REUSSIE')
                ->select('idDefi')
                ->distinct()
                ->get()
                ->count();
            $tousReussis = $defisValides->isNotEmpty() && $defisReussis === $defisValides->count();

            if (!$tousReussis) {
                return;
            }

            $progressionActuelle = ProgressionEtudiant::where('idUtilisateur', $etudiant->idUtilisateur)
                ->where('idSalle', $defi->idSalle)
                ->lockForUpdate()
                ->first();
            if (!$progressionActuelle) {
                return;
            }
            $salleVientDEtreTerminee = $progressionActuelle->statutProgressionEtudiant !== ProgressionEtudiant::STATUT_TERMINEE;
            if ($salleVientDEtreTerminee) {
                $progressionActuelle->update([
                    'statutProgressionEtudiant' => ProgressionEtudiant::STATUT_TERMINEE,
                    'dateCompletion' => now(),
                ]);

                $this->xpService->attribuerXPParCode(
                    $etudiant,
                    'SALLE_TERMINEE',
                    'progression:' . $progressionActuelle->idProgression . ':salle-terminee',
                    'Salle terminée : ' . $defi->idSalle,
                    idProgression: (int) $progressionActuelle->idProgression,
                );
            }

            $etapes = EtapeParcours::where('idParcours', $parcours->idParcours)
                ->with('salle')
                ->orderBy('ordreEtapeParcours')
                ->get();
            $niveaux = $etapes->filter(fn (EtapeParcours $etape) => $etape->salle?->typeSalle === SalleJeu::TYPE_NIVEAU);
            $niveauxTermines = ProgressionEtudiant::where('idUtilisateur', $etudiant->idUtilisateur)
                ->whereIn('idSalle', $niveaux->pluck('idSalle'))
                ->where('statutProgressionEtudiant', ProgressionEtudiant::STATUT_TERMINEE)
                ->count();

            foreach ($etapes as $etape) {
                $estEtapeSuivante = (int) $etape->ordreEtapeParcours === (int) $etapeActuelle->ordreEtapeParcours + 1;
                $estTestFinalAccessible = $etape->salle?->typeSalle === SalleJeu::TYPE_TEST_FINAL
                    && $niveaux->count() === 5
                    && $niveauxTermines === 5;
                if (!$estEtapeSuivante && !$estTestFinalAccessible) {
                    continue;
                }

                $progSuivante = ProgressionEtudiant::where('idUtilisateur', $etudiant->idUtilisateur)
                    ->where('idSalle', $etape->idSalle)
                    ->lockForUpdate()
                    ->first();
                if ($progSuivante && $progSuivante->statutProgressionEtudiant === ProgressionEtudiant::STATUT_VERROUILLEE) {
                    $progSuivante->update([
                        'statutProgressionEtudiant' => ProgressionEtudiant::STATUT_DEBLOQUEE,
                        'dateDeblocage' => now(),
                        'sourceDeblocage' => ProgressionEtudiant::SOURCE_AUTOMATIQUE,
                    ]);
                }
            }

            $this->attribuerXPParcoursSiTermine($etudiant, $parcours, $etapes);
        }, 3);
    }

    /** N'accorde le bonus qu'après achèvement de chaque étape du parcours courant. */
    private function attribuerXPParcoursSiTermine(Utilisateur $etudiant, Parcours $parcours, Collection $etapes): void
    {
        if ($etapes->isEmpty()) {
            return;
        }

        $idsSalles = $etapes->pluck('idSalle')->map(fn ($id): int => (int) $id)->all();
        $progressions = ProgressionEtudiant::where('idUtilisateur', $etudiant->idUtilisateur)
            ->whereIn('idSalle', $idsSalles)
            ->get()
            ->keyBy('idSalle');

        foreach ($etapes as $etape) {
            $progression = $progressions->get($etape->idSalle);
            if (! $progression || $progression->statutProgressionEtudiant !== ProgressionEtudiant::STATUT_TERMINEE) {
                return;
            }

            if ($etape->salle?->typeSalle === SalleJeu::TYPE_TEST_FINAL) {
                $testFinalReussi = Tentative::where('idUtilisateur', $etudiant->idUtilisateur)
                    ->where('statutTentative', Tentative::STATUT_REUSSIE)
                    ->whereHas('defi', fn ($query) => $query
                        ->where('idSalle', $etape->idSalle)
                        ->where('statutValidation', Defi::STATUT_VALIDE))
                    ->exists();
                if (! $testFinalReussi) {
                    return;
                }
            }
        }

        $this->xpService->attribuerXPParCode(
            $etudiant,
            'PARCOURS_TERMINE',
            'parcours:' . $parcours->idParcours . ':termine',
            'Parcours terminé : ' . $parcours->idParcours,
            idParcours: (int) $parcours->idParcours,
        );
    }
}
