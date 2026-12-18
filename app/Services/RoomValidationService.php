<?php

namespace App\Services;

use App\Models\Chapitre;
use App\Models\Defi;
use App\Models\EquipeDefi;
use App\Models\ProgressionChapitre;
use App\Models\ProgressionEtudiant;
use App\Models\ResultatEquipe;
use App\Models\SalleJeu;
use App\Models\Tentative;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\DB;

/**
 * Service centralisé chargé d'évaluer les conditions de réussite configurées sur une salle de jeu
 * (score minimum, nombre minimal d'activités obligatoires, activités indispensables)
 * et d'effectuer la validation transactionnelle + déblocage idempotent.
 */
class RoomValidationService
{
    /**
     * Évalue le résultat courant d'un étudiant sur une salle sans effet de bord.
     *
     * @return array{
     *   validee: bool,
     *   scoreSalle: float|null,
     *   scoreMinimumRequis: float|null,
     *   nbReussis: int,
     *   nbRequis: int,
     *   totalDefisValides: int,
     *   indispensablesManquants: list<int>,
     *   tentativesTerminees: int,
     *   tentativesEchouees: int
     * }
     */
    public function evaluerConditionsSalle(Utilisateur $etudiant, SalleJeu $salle): array
    {
        $defisValides = Defi::where('idSalle', $salle->idSalle)
            ->where('statutValidation', Defi::STATUT_VALIDE)
            ->whereNull('dateRetrait')
            ->orderBy('idDefi', 'asc')
            ->get();

        $totalDefis = $defisValides->count();
        $defisIds = $defisValides->pluck('idDefi')->map(static fn ($id): int => (int) $id)->all();

        if ($defisIds === []) {
            return [
                'validee' => false,
                'scoreSalle' => null,
                'scoreMinimumRequis' => $salle->scoreMinimumSalle !== null ? (float) $salle->scoreMinimumSalle : null,
                'nbReussis' => 0,
                'nbRequis' => 0,
                'totalDefisValides' => 0,
                'indispensablesManquants' => [],
                'tentativesTerminees' => 0,
                'tentativesEchouees' => 0,
            ];
        }

        $tentatives = Tentative::where('idUtilisateur', $etudiant->idUtilisateur)
            ->whereIn('idDefi', $defisIds)
            ->whereIn('statutTentative', [Tentative::STATUT_REUSSIE, Tentative::STATUT_ECHOUEE])
            ->get();

        $meilleurParDefi = [];
        $reussisIds = [];
        foreach ($tentatives as $t) {
            $dId = (int) $t->idDefi;
            $sc = (float) $t->scoreTentative;
            if (! isset($meilleurParDefi[$dId]) || $sc > $meilleurParDefi[$dId]) {
                $meilleurParDefi[$dId] = $sc;
            }
            if ($t->statutTentative === Tentative::STATUT_REUSSIE) {
                $reussisIds[$dId] = true;
            }
        }

        // Défis collaboratifs : une équipe validée vaut réussite pour chacun de ses membres.
        foreach ($defisValides as $defi) {
            if (! $defi->estCollaboratif) {
                continue;
            }

            $equipe = EquipeDefi::where('idDefi', $defi->idDefi)
                ->where('statutEquipe', EquipeDefi::STATUT_ACTIVE)
                ->whereHas('membres', fn ($q) => $q->where('idUtilisateur', $etudiant->idUtilisateur))
                ->with('resultat')
                ->first();

            if ($equipe?->resultat?->statutResultatEquipe === ResultatEquipe::STATUT_VALIDEE) {
                $dId = (int) $defi->idDefi;
                $reussisIds[$dId] = true;
                $meilleurParDefi[$dId] = max(
                    (float) ($meilleurParDefi[$dId] ?? 0),
                    (float) $equipe->resultat->scoreEquipe
                );
            }
        }

        $scoreSalle = $meilleurParDefi !== []
            ? round(array_sum($meilleurParDefi) / count($meilleurParDefi), 2)
            : null;

        // Seuls les défis marqués obligatoires comptent pour le quota de validation.
        // (valeur par défaut true => comportement historique inchangé)
        $defisObligatoires = $defisValides->where('estObligatoire', true);
        $totalObligatoires = $defisObligatoires->count();
        $nbReussis = $defisObligatoires
            ->filter(fn (Defi $defi): bool => ! empty($reussisIds[(int) $defi->idDefi]))
            ->count();
        $nbRequis = $salle->nbActivitesObligatoires !== null && (int) $salle->nbActivitesObligatoires > 0
            ? min((int) $salle->nbActivitesObligatoires, $totalObligatoires)
            : $totalObligatoires;

        $indispensables = array_values(array_intersect(
            $defisIds,
            array_map('intval', (array) ($salle->activitesIndispensablesJson ?? []))
        ));
        $indispensablesManquants = array_values(array_filter(
            $indispensables,
            static fn (int $id): bool => empty($reussisIds[$id])
        ));

        $scoreMinRequis = $salle->scoreMinimumSalle !== null ? (float) $salle->scoreMinimumSalle : null;
        $scoreOk = $scoreMinRequis === null || ($scoreSalle !== null && $scoreSalle >= $scoreMinRequis);

        $validee = $nbReussis >= $nbRequis
            && $indispensablesManquants === []
            && $scoreOk;

        return [
            'validee' => $validee,
            'scoreSalle' => $scoreSalle,
            'scoreMinimumRequis' => $scoreMinRequis,
            'nbReussis' => $nbReussis,
            'nbRequis' => $nbRequis,
            'totalDefisValides' => $totalDefis,
            'indispensablesManquants' => $indispensablesManquants,
            'tentativesTerminees' => $tentatives->count(),
            'tentativesEchouees' => $tentatives->where('statutTentative', Tentative::STATUT_ECHOUEE)->count(),
        ];
    }

    /**
     * Met à jour le score/statut de la salle dans une transaction atomique et idempotente.
     * Si validée, débloque le chapitre suivant et marque le chapitre courant TERMINEE.
     */
    public function synchroniserEtatSalle(Utilisateur $etudiant, int $idSalle): array
    {
        return DB::transaction(function () use ($etudiant, $idSalle): array {
            $salle = SalleJeu::whereKey($idSalle)->lockForUpdate()->first();
            if (! $salle) {
                return ['validee' => false, 'scoreSalle' => null];
            }

            $eval = $this->evaluerConditionsSalle($etudiant, $salle);

            $progSalle = ProgressionEtudiant::where('idUtilisateur', $etudiant->idUtilisateur)
                ->where('idSalle', $salle->idSalle)
                ->lockForUpdate()
                ->first();

            if ($progSalle) {
                $nouveauStatut = $progSalle->statutProgressionEtudiant;
                $dateCompletion = $progSalle->dateCompletion;

                if ($eval['validee']) {
                    $nouveauStatut = ProgressionEtudiant::STATUT_TERMINEE;
                    $dateCompletion = $dateCompletion ?? now();
                } elseif ($progSalle->statutProgressionEtudiant === ProgressionEtudiant::STATUT_DEBLOQUEE && $eval['tentativesTerminees'] > 0) {
                    $nouveauStatut = ProgressionEtudiant::STATUT_EN_COURS;
                }

                $progSalle->update([
                    'statutProgressionEtudiant' => $nouveauStatut,
                    'scoreSalle' => $eval['scoreSalle'],
                    'dateCompletion' => $dateCompletion,
                ]);
            }

            if ($salle->idChapitre) {
                app(ParcoursPedagogiqueService::class)
                    ->recalculerProgressionChapitre($etudiant, (int) $salle->idChapitre);
            }

            // Clés automatiques éventuellement configurées pour cette salle / ce score.
            if ($eval['validee']) {
                $contexteSalle = ['idSalle' => (int) $salle->idSalle, 'score' => $eval['scoreSalle']];
                app(CleService::class)->evaluerRecompensesSansBloquer($etudiant, CleService::EVENEMENT_SALLE_VALIDEE, $contexteSalle);
                app(RecompenseService::class)->evaluerSansBloquer($etudiant, CleService::EVENEMENT_SALLE_VALIDEE, $contexteSalle);
            }

            return $eval;
        }, 3);
    }

    /** Retourne les IDs des chapitres publiés suivants dans le même cours. */
    public function debloquerChapitreSuivantDuCours(Utilisateur $etudiant, Chapitre $chapitre): ?Chapitre
    {
        $suivant = Chapitre::where('idCours', $chapitre->idCours)
            ->where('ordreChapitre', '>', $chapitre->ordreChapitre)
            ->where(function ($q): void {
                $q->whereNull('statutPublication')->orWhere('statutPublication', Chapitre::STATUT_PUBLIE);
            })
            ->orderBy('ordreChapitre', 'asc')
            ->first();

        if (! $suivant) {
            return null;
        }

        $progSuivante = ProgressionChapitre::where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('idChapitre', $suivant->idChapitre)
            ->lockForUpdate()
            ->first();

        if (! $progSuivante) {
            ProgressionChapitre::create([
                'idUtilisateur' => $etudiant->idUtilisateur,
                'idChapitre' => $suivant->idChapitre,
                'statutProgressionChapitre' => ProgressionChapitre::STATUT_DEBLOQUEE,
                'dateDeblocage' => now(),
                'sourceDeblocage' => 'AUTOMATIQUE',
            ]);
        } elseif ($progSuivante->statutProgressionChapitre === ProgressionChapitre::STATUT_VERROUILLEE) {
            $progSuivante->update([
                'statutProgressionChapitre' => ProgressionChapitre::STATUT_DEBLOQUEE,
                'dateDeblocage' => now(),
                'sourceDeblocage' => 'AUTOMATIQUE',
            ]);
        }

        return $suivant;
    }
}
