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

        app(ParcoursPedagogiqueService::class)->assertSalleChapitreAccessible($etudiant, $salle);

        $progression = ProgressionEtudiant::where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('idSalle', $idSalle)
            ->first();

        if (! $progression || $progression->statutProgressionEtudiant === ProgressionEtudiant::STATUT_VERROUILLEE) {
            throw new SalleVerrouilleeException("Cette salle de jeu est verrouillée. Validez d'abord les étapes précédentes.");
        }

        $roomEval = app(RoomValidationService::class)->evaluerConditionsSalle($etudiant, $salle);

        return [
            'salle' => [
                'idSalle' => $salle->idSalle,
                'nomSalle' => $salle->nomSalle,
                'descriptionSalleJeu' => $salle->descriptionSalleJeu,
                'typeSalle' => $salle->typeSalle,
                'ordreSalleJeu' => $salle->ordreSalleJeu,
                'image3dUrl' => $salle->image3d_url,
                'scoreMinimumSalle' => $salle->scoreMinimumSalle,
                'nbActivitesObligatoires' => $salle->nbActivitesObligatoires,
                'activitesIndispensablesJson' => $salle->activitesIndispensablesJson ?? [],
                'deblocageSequentielDefis' => (bool) ($salle->deblocageSequentielDefis ?? false),
                'cleRequiseCode' => $salle->cleRequiseCode,
                'chapitre' => $salle->chapitre ? [
                    'idChapitre' => $salle->chapitre->idChapitre,
                    'titreChapitre' => $salle->chapitre->titreChapitre,
                ] : null,
            ],
            'progression' => [
                'idProgression' => $progression->idProgression,
                'statutProgressionEtudiant' => $progression->statutProgressionEtudiant,
                'scoreSalle' => $roomEval['scoreSalle'] ?? $progression->scoreSalle,
                'dateDeblocage' => $progression->dateDeblocage,
                'dateCompletion' => $progression->dateCompletion,
                'sourceDeblocage' => $progression->sourceDeblocage ?? ProgressionEtudiant::SOURCE_AUTOMATIQUE,
            ],
            'validation' => $roomEval,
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

            $defi = Defi::with('salle.chapitre')
                ->where('idDefi', $tentativeVerrouillee->idDefi)
                ->where('statutValidation', Defi::STATUT_VALIDE)
                ->first();
            if (!$defi) {
                return;
            }

            // Évaluation centralisée des conditions de réussite configurées sur la salle
            $salleModel = $defi->salle ?? SalleJeu::find($defi->idSalle);
            $roomEval = $salleModel
                ? app(RoomValidationService::class)->evaluerConditionsSalle($etudiant, $salleModel)
                : ['validee' => false, 'scoreSalle' => null];
            $tousReussis = (bool) $roomEval['validee'];

            // Clés de jeu : une réussite de défi et, si la salle est validée, la salle elle-même.
            app(CleService::class)->evaluerRecompensesSansBloquer(
                $etudiant,
                CleService::EVENEMENT_DEFI_REUSSI,
                ['idDefi' => (int) $defi->idDefi, 'idSalle' => (int) $defi->idSalle]
            );
            app(RecompenseService::class)->evaluerSansBloquer(
                $etudiant,
                CleService::EVENEMENT_DEFI_REUSSI,
                ['idDefi' => (int) $defi->idDefi, 'idSalle' => (int) $defi->idSalle]
            );
            if ($tousReussis) {
                $contexteSalle = ['idSalle' => (int) $defi->idSalle, 'score' => $roomEval['scoreSalle'] ?? null];
                app(CleService::class)->evaluerRecompensesSansBloquer($etudiant, CleService::EVENEMENT_SALLE_VALIDEE, $contexteSalle);
                app(RecompenseService::class)->evaluerSansBloquer($etudiant, CleService::EVENEMENT_SALLE_VALIDEE, $contexteSalle);
            }

            $appartenances = $etudiant->appartenances()
                ->where('statutAppartenanceGroupe', 'ACTIF')
                ->with('groupe.parcours', 'groupe.coursAssocies')
                ->get();

            $courseIdSalle = $defi->salle?->chapitre?->idCours;
            $appartenance = $appartenances->first(function ($app) use ($courseIdSalle): bool {
                $g = $app->groupe;
                if (! $g || ! $g->isActif()) {
                    return false;
                }
                if ($courseIdSalle && ((int) $g->idCours === (int) $courseIdSalle || $g->coursAssocies->contains('idCours', $courseIdSalle))) {
                    return true;
                }
                return $g->parcours !== null;
            }) ?? $appartenances->first();

            $parcours = $appartenance?->groupe?->parcours;
            $groupe = $appartenance?->groupe;
            if (!$parcours
                || !$groupe?->isActif()
                || !$groupe->cours?->isPublie()
                || $parcours->statutParcours === Parcours::STATUT_BROUILLON
                || (int) $parcours->idCours !== (int) $groupe->idCours) {
                if ($tousReussis && $defi->salle?->idChapitre) {
                    app(ParcoursPedagogiqueService::class)->synchroniserApresReussiteSalle($etudiant, (int) $defi->idSalle);
                }
                return;
            }

            $etapeActuelle = EtapeParcours::where('idParcours', $parcours->idParcours)
                ->where('idSalle', $defi->idSalle)
                ->first();
            if (!$etapeActuelle) {
                if ($tousReussis && $defi->salle?->idChapitre) {
                    app(ParcoursPedagogiqueService::class)->synchroniserApresReussiteSalle($etudiant, (int) $defi->idSalle);
                }
                return;
            }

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
            $progressionActuelle->update([
                'statutProgressionEtudiant' => ProgressionEtudiant::STATUT_TERMINEE,
                'scoreSalle' => $roomEval['scoreSalle'] ?? $progressionActuelle->scoreSalle,
                'dateCompletion' => $progressionActuelle->dateCompletion ?? now(),
            ]);

            if ($salleVientDEtreTerminee) {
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
                // Le test final s'ouvre quand tous les niveaux du parcours sont terminés,
                // quel que soit leur nombre (et non un nombre fixe de 5).
                $estTestFinalAccessible = $etape->salle?->typeSalle === SalleJeu::TYPE_TEST_FINAL
                    && $niveaux->isNotEmpty()
                    && $niveauxTermines >= $niveaux->count();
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

            if ($defi->salle?->idChapitre) {
                app(ParcoursPedagogiqueService::class)->synchroniserApresReussiteSalle($etudiant, (int) $defi->idSalle);
            }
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
