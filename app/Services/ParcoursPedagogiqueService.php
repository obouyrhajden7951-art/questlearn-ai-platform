<?php

namespace App\Services;

use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Defi;
use App\Models\EvaluationChapitre;
use App\Models\Lecon;
use App\Models\ProgressionChapitre;
use App\Models\ProgressionEtudiant;
use App\Models\ProgressionLecon;
use App\Models\ResultatEvaluationChapitre;
use App\Models\SalleJeu;
use App\Models\Tentative;
use App\Models\Utilisateur;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Service métier centralisé gérant le parcours pédagogique par chapitre,
 * le déblocage progressif, les évaluations de chapitre et l'accès à l'Escape Game.
 */
class ParcoursPedagogiqueService
{
    public function __construct(
        protected EtudiantCoursService $coursService
    ) {}

    /**
     * Initialise la progression de tous les chapitres publiés d'un cours :
     * le premier chapitre publié est DEBLOQUEE, les suivants VERROUILLEE.
     *
     * @return Collection<int, ProgressionChapitre>
     */
    public function initialiserProgressionCours(Utilisateur $etudiant, Cours $cours): Collection
    {
        $chapitres = Chapitre::where('idCours', $cours->idCours)
            ->where(function ($q): void {
                $q->whereNull('statutPublication')->orWhere('statutPublication', Chapitre::STATUT_PUBLIE);
            })
            ->orderBy('ordreChapitre', 'asc')
            ->get();

        $existantes = ProgressionChapitre::where('idUtilisateur', $etudiant->idUtilisateur)
            ->whereIn('idChapitre', $chapitres->pluck('idChapitre'))
            ->get()
            ->keyBy('idChapitre');

        $premierChapitre = $chapitres->first();

        foreach ($chapitres as $chapitre) {
            if ($existantes->has($chapitre->idChapitre)) {
                continue;
            }

            $estPremier = $premierChapitre && (int) $chapitre->idChapitre === (int) $premierChapitre->idChapitre;
            // firstOrCreate est idempotent : deux requêtes simultanées ne créent pas de doublon.
            $prog = ProgressionChapitre::firstOrCreate(
                [
                    'idUtilisateur' => $etudiant->idUtilisateur,
                    'idChapitre' => $chapitre->idChapitre,
                ],
                [
                    'statutProgressionChapitre' => $estPremier
                        ? ProgressionChapitre::STATUT_DEBLOQUEE
                        : ProgressionChapitre::STATUT_VERROUILLEE,
                    'dateDeblocage' => $estPremier ? now() : null,
                    'sourceDeblocage' => 'AUTOMATIQUE',
                ]
            );

            $existantes->put($chapitre->idChapitre, $prog);
        }

        return $existantes;
    }

    /** Vérifie côté serveur que le chapitre est débloqué pour cet étudiant. */
    public function assertChapitreDebloque(Utilisateur $etudiant, Chapitre $chapitre): ProgressionChapitre
    {
        $cours = $chapitre->cours ?? Cours::findOrFail($chapitre->idCours);
        $this->coursService->verifyCourseAccess((int) $cours->idCours, $etudiant);
        $progressions = $this->initialiserProgressionCours($etudiant, $cours);

        $prog = $progressions->get($chapitre->idChapitre);
        if (! $prog || ! $prog->isDebloquee()) {
            throw new AccessDeniedHttpException(
                "Ce chapitre est verrouillé. Terminez le chapitre précédent (leçons, évaluation et Escape Game) pour le débloquer."
            );
        }

        return $prog;
    }

    /** Retourne la vue structurée du parcours d'un cours pour l'étudiant. */
    public function getParcoursCours(Utilisateur $etudiant, int $idCours): array
    {
        $cours = $this->coursService->verifyCourseAccess($idCours, $etudiant);
        $this->initialiserProgressionCours($etudiant, $cours);

        $chapitres = Chapitre::where('idCours', $cours->idCours)
            ->where(function ($q): void {
                $q->whereNull('statutPublication')->orWhere('statutPublication', Chapitre::STATUT_PUBLIE);
            })
            ->with([
                'lecons' => fn ($q) => $q->where(function ($sub): void {
                    $sub->whereNull('statutPublication')->orWhere('statutPublication', Lecon::STATUT_PUBLIE);
                })->orderBy('ordreLecon', 'asc'),
                'evaluation',
                'salleJeu.defis' => fn ($q) => $q->where('statutValidation', Defi::STATUT_VALIDE)->whereNull('dateRetrait'),
            ])
            ->orderBy('ordreChapitre', 'asc')
            ->get();

        $roomValidator = app(RoomValidationService::class);
        $rows = [];
        $prevChapterTitle = null;
        $prevRoomName = null;
        $prevCompleted = true;
        $totalPct = 0;

        foreach ($chapitres as $chapitre) {
            $prog = $this->recalculerProgressionChapitre($etudiant, (int) $chapitre->idChapitre);
            $eval = $chapitre->evaluation;
            $salle = $chapitre->salleJeu;
            $roomEval = $salle ? $roomValidator->evaluerConditionsSalle($etudiant, $salle) : null;
            $progSalle = $salle
                ? ProgressionEtudiant::where('idUtilisateur', $etudiant->idUtilisateur)->where('idSalle', $salle->idSalle)->first()
                : null;

            $statutSalle = 'INDISPONIBLE';
            if ($salle) {
                if ($prog->escapeGameTermine || $progSalle?->statutProgressionEtudiant === ProgressionEtudiant::STATUT_TERMINEE) {
                    $statutSalle = 'VALIDEE';
                } elseif (! $prog->escapeGameDebloque) {
                    $statutSalle = 'VERROUILLEE';
                } elseif (($roomEval['tentativesTerminees'] ?? 0) > 0 && ($roomEval['tentativesEchouees'] ?? 0) > 0 && ! ($roomEval['validee'] ?? false)) {
                    $statutSalle = 'ECHOUEE';
                } elseif (($roomEval['tentativesTerminees'] ?? 0) > 0 || $progSalle?->statutProgressionEtudiant === ProgressionEtudiant::STATUT_EN_COURS) {
                    $statutSalle = 'EN_COURS';
                } else {
                    $statutSalle = 'DISPONIBLE';
                }
            }

            $motifVerrouillage = null;
            if ($prog->statutProgressionChapitre === ProgressionChapitre::STATUT_VERROUILLEE) {
                $motifVerrouillage = $prevRoomName
                    ? "Validez d'abord la salle de jeu « {$prevRoomName} » du chapitre précédent ({$prevChapterTitle})."
                    : "Validez d'abord le chapitre précédent ({$prevChapterTitle}).";
            }

            $actionLabel = 'Commencer le chapitre';
            $actionCode = 'commencer_chapitre';
            $evaluationAPasser = $eval !== null && $eval->estPubliee && ! $prog->evaluationValidee
                && (int) $prog->leconsTerminees >= $chapitre->lecons->count();

            if ($prog->statutProgressionChapitre === ProgressionChapitre::STATUT_VERROUILLEE) {
                $actionLabel = 'Chapitre verrouillé';
                $actionCode = null;
            } elseif ($evaluationAPasser) {
                $actionLabel = "Passer l'évaluation";
                $actionCode = 'passer_evaluation';
            } elseif ($prog->statutProgressionChapitre === ProgressionChapitre::STATUT_TERMINEE) {
                $actionLabel = $salle ? 'Chapitre suivant débloqué' : 'Chapitre terminé';
                $actionCode = $salle ? 'chapitre_suivant' : null;
            } elseif ($salle && $prog->escapeGameDebloque && ! $prog->escapeGameTermine) {
                if ($statutSalle === 'ECHOUEE') {
                    $actionLabel = 'Recommencer la salle';
                    $actionCode = 'reprendre_salle';
                } elseif ($statutSalle === 'EN_COURS') {
                    $actionLabel = 'Reprendre la salle';
                    $actionCode = 'reprendre_salle';
                } else {
                    $actionLabel = 'Accéder à la salle de jeu';
                    $actionCode = 'acceder_salle_jeu';
                }
            } elseif ($prog->statutProgressionChapitre === ProgressionChapitre::STATUT_EN_COURS) {
                $actionLabel = 'Continuer le chapitre';
                $actionCode = 'continuer_chapitre';
            }

            $totalPct += (int) $prog->pourcentageProgression;

            $rows[] = [
                'idChapitre' => $chapitre->idChapitre,
                'titreChapitre' => $chapitre->titreChapitre,
                'descriptionChapitre' => $chapitre->descriptionChapitre,
                'ordreChapitre' => $chapitre->ordreChapitre,
                'statut' => $prog->statutProgressionChapitre,
                'statutProgression' => $prog->statutProgressionChapitre,
                'verrouille' => $prog->statutProgressionChapitre === ProgressionChapitre::STATUT_VERROUILLEE,
                'motifVerrouillage' => $motifVerrouillage,
                'raisonVerrouillage' => $motifVerrouillage,
                'actionLabel' => $actionLabel,
                'actionDisponible' => $actionCode,
                'pourcentageProgression' => (int) $prog->pourcentageProgression,
                'progressionPourcentage' => (int) $prog->pourcentageProgression,
                'totalLecons' => $chapitre->lecons->count(),
                'leconsTerminees' => (int) $prog->leconsTerminees,
                'evaluation' => [
                    'disponible' => $eval !== null && $eval->estPubliee,
                    'idEvaluationChapitre' => $eval?->idEvaluationChapitre,
                    'titreEvaluation' => $eval?->titreEvaluation,
                    'scoreMinimum' => $eval ? (float) $eval->scoreMinimum : null,
                    'validee' => (bool) $prog->evaluationValidee,
                    'meilleurScore' => $prog->meilleurScoreEvaluation !== null ? (float) $prog->meilleurScoreEvaluation : null,
                ],
                'escapeGame' => [
                    'disponible' => $salle !== null && $salle->defis->isNotEmpty(),
                    'idSalle' => $salle?->idSalle,
                    'nomSalle' => $salle?->nomSalle,
                    'statutSalle' => $statutSalle,
                    // Alias au format du HUD de jeu React (COMPLETED/IN_PROGRESS/AVAILABLE/LOCKED).
                    'statut' => match ($statutSalle) {
                        'VALIDEE' => 'COMPLETED',
                        'EN_COURS', 'ECHOUEE' => 'IN_PROGRESS',
                        'DISPONIBLE' => 'AVAILABLE',
                        default => 'LOCKED',
                    },
                    'debloque' => (bool) $prog->escapeGameDebloque,
                    'termine' => (bool) $prog->escapeGameTermine,
                    'scoreSalle' => $roomEval['scoreSalle'] ?? $progSalle?->scoreSalle,
                    'scoreMinimumSalle' => $salle?->scoreMinimumSalle,
                    'nbReussis' => $roomEval['nbReussis'] ?? 0,
                    'nbRequis' => $roomEval['nbRequis'] ?? ($salle ? $salle->defis->count() : 0),
                    'nbDefis' => $salle ? $salle->defis->count() : 0,
                    'tentativesEchouees' => $roomEval['tentativesEchouees'] ?? 0,
                ],
                'resultatChapitre' => $prog->resultatChapitre,
                'dateDeblocage' => $prog->dateDeblocage?->toIso8601String(),
                'dateValidation' => $prog->dateValidation?->toIso8601String(),
            ];

            $prevChapterTitle = $chapitre->titreChapitre;
            $prevRoomName = $salle?->nomSalle;
            $prevCompleted = $prog->statutProgressionChapitre === ProgressionChapitre::STATUT_TERMINEE;
        }

        $examenFinalGate = $this->peutAccederExamenFinal($etudiant, (int) $cours->idCours);
        $progressionCours = $chapitres->isNotEmpty() ? (int) round($totalPct / $chapitres->count()) : 0;

        return [
            'idCours' => $cours->idCours,
            'titreCours' => $cours->titreCours,
            'progressionCours' => $progressionCours,
            // Alias conservé pour les composants React qui utilisent ce libellé.
            'progressionGlobale' => $progressionCours,
            'tousChapitresTermines' => $chapitres->isNotEmpty() && $prevCompleted,
            'examenFinalDebloque' => $examenFinalGate['autorise'],
            'examenFinalMotif' => $examenFinalGate['motif'],
            'chapitres' => $rows,
        ];
    }

    /**
     * Recalcule côté serveur le statut, le pourcentage et les déblocages d'un chapitre.
     */
    public function recalculerProgressionChapitre(Utilisateur $etudiant, int $idChapitre): ProgressionChapitre
    {
        return DB::transaction(function () use ($etudiant, $idChapitre): ProgressionChapitre {
            $chapitre = Chapitre::with([
                'cours',
                'lecons' => fn ($q) => $q->where(function ($sub): void {
                    $sub->whereNull('statutPublication')->orWhere('statutPublication', Lecon::STATUT_PUBLIE);
                }),
                'evaluation',
                'salleJeu.defis' => fn ($q) => $q->where('statutValidation', Defi::STATUT_VALIDE)->whereNull('dateRetrait'),
            ])->findOrFail($idChapitre);

            $cours = $chapitre->cours;
            if ($cours) {
                $this->initialiserProgressionCours($etudiant, $cours);
            }

            $prog = ProgressionChapitre::where('idUtilisateur', $etudiant->idUtilisateur)
                ->where('idChapitre', $idChapitre)
                ->lockForUpdate()
                ->first();

            if (! $prog) {
                // Aucun chapitre ne doit être débloqué par défaut : seul
                // initialiserProgressionCours() ouvre le premier chapitre dans l'ordre.
                $prog = ProgressionChapitre::create([
                    'idUtilisateur' => $etudiant->idUtilisateur,
                    'idChapitre' => $idChapitre,
                    'statutProgressionChapitre' => ProgressionChapitre::STATUT_VERROUILLEE,
                    'dateDeblocage' => null,
                    'sourceDeblocage' => 'AUTOMATIQUE',
                ]);
            }

            $lessonIds = $chapitre->lecons->pluck('idLecon')->all();
            $totalLecons = count($lessonIds);
            $leconsTerminees = $totalLecons > 0
                ? ProgressionLecon::where('idUtilisateur', $etudiant->idUtilisateur)
                    ->whereIn('idLecon', $lessonIds)
                    ->where('statutLecon', ProgressionLecon::STATUT_TERMINEE)
                    ->count()
                : 0;
            $leconsEnCours = $totalLecons > 0
                ? ProgressionLecon::where('idUtilisateur', $etudiant->idUtilisateur)
                    ->whereIn('idLecon', $lessonIds)
                    ->where('pourcentage', '>', 0)
                    ->count()
                : 0;

            $toutesLeconsTerminees = $totalLecons === 0 || $leconsTerminees >= $totalLecons;

            // Évaluation du chapitre
            $eval = $chapitre->evaluation;
            $hasPublishedEval = $eval !== null && $eval->estPubliee;
            $evaluationValidee = $prog->evaluationValidee;
            $meilleurScoreEval = $prog->meilleurScoreEvaluation;

            if ($hasPublishedEval) {
                $meilleur = ResultatEvaluationChapitre::where('idEvaluationChapitre', $eval->idEvaluationChapitre)
                    ->where('idUtilisateur', $etudiant->idUtilisateur)
                    ->orderByDesc('scoreObtenu')
                    ->first();

                $evaluationValidee = ResultatEvaluationChapitre::where('idEvaluationChapitre', $eval->idEvaluationChapitre)
                    ->where('idUtilisateur', $etudiant->idUtilisateur)
                    ->where('estReussi', true)
                    ->exists();
                $meilleurScoreEval = $meilleur ? (float) $meilleur->scoreObtenu : $meilleurScoreEval;
            } else {
                $evaluationValidee = true;
            }

            // Escape Game associé au chapitre
            $salle = $chapitre->salleJeu;
            $defisValides = $salle ? $salle->defis->pluck('idDefi') : collect();
            $hasEscapeGame = $salle !== null && $defisValides->isNotEmpty();
            $escapeGameDebloque = $prog->escapeGameDebloque;
            $escapeGameTermine = $prog->escapeGameTermine;

            $prerequisEscapeSatisfaits = $prog->isDebloquee() && $toutesLeconsTerminees && $evaluationValidee;

            if ($hasEscapeGame) {
                if ($prerequisEscapeSatisfaits && ! $escapeGameDebloque) {
                    $escapeGameDebloque = true;
                    $this->debloquerSalleChapitre($etudiant, $salle);
                }

                $roomEval = app(RoomValidationService::class)->evaluerConditionsSalle($etudiant, $salle);
                if ($roomEval['validee']) {
                    $escapeGameTermine = true;
                    $escapeGameDebloque = true;
                    $progSalle = ProgressionEtudiant::where('idUtilisateur', $etudiant->idUtilisateur)
                        ->where('idSalle', $salle->idSalle)
                        ->lockForUpdate()
                        ->first();
                    if ($progSalle) {
                        $progSalle->update([
                            'statutProgressionEtudiant' => ProgressionEtudiant::STATUT_TERMINEE,
                            'scoreSalle' => $roomEval['scoreSalle'],
                            'dateCompletion' => $progSalle->dateCompletion ?? now(),
                        ]);
                    }
                }
            }

            // Calcul de complétion globale du chapitre
            $chapitreTermine = $prog->isDebloquee()
                && $toutesLeconsTerminees
                && $evaluationValidee
                && (! $hasEscapeGame || $escapeGameTermine);

            $statut = $prog->statutProgressionChapitre;
            $dateValidation = $prog->dateValidation;
            $resultatChapitre = $prog->resultatChapitre;

            if ($chapitreTermine) {
                $statut = ProgressionChapitre::STATUT_TERMINEE;
                $dateValidation = $dateValidation ?? now();
                $resultatChapitre = 'REUSSI';
            } elseif ($prog->isDebloquee() && ($leconsEnCours > 0 || $leconsTerminees > 0 || ($hasPublishedEval && $meilleurScoreEval !== null))) {
                $statut = ProgressionChapitre::STATUT_EN_COURS;
                $resultatChapitre = $resultatChapitre ?? 'EN_COURS';
            }

            // Pourcentage pondéré
            $poidsLecons = 50;
            $poidsEval = $hasPublishedEval ? 25 : 0;
            $poidsEscape = $hasEscapeGame ? 25 : 0;
            $poidsTotal = $poidsLecons + $poidsEval + $poidsEscape;

            $scorePondere = ($totalLecons > 0 ? ($leconsTerminees / $totalLecons) * $poidsLecons : $poidsLecons)
                + ($hasPublishedEval && $evaluationValidee ? $poidsEval : 0)
                + ($hasEscapeGame && $escapeGameTermine ? $poidsEscape : 0);

            $pourcentage = $chapitreTermine
                ? 100
                : (int) min(99, round(($scorePondere / max(1, $poidsTotal)) * 100));

            if (! $prog->isDebloquee()) {
                $pourcentage = 0;
                $statut = ProgressionChapitre::STATUT_VERROUILLEE;
            }

            $prog->update([
                'statutProgressionChapitre' => $statut,
                'pourcentageProgression' => $pourcentage,
                'leconsTerminees' => $leconsTerminees,
                'evaluationValidee' => $hasPublishedEval ? $evaluationValidee : false,
                'meilleurScoreEvaluation' => $meilleurScoreEval,
                'escapeGameDebloque' => $escapeGameDebloque,
                'escapeGameTermine' => $escapeGameTermine,
                'resultatChapitre' => $resultatChapitre,
                'dateValidation' => $dateValidation,
            ]);

            if ($chapitreTermine && $cours) {
                $this->debloquerChapitreSuivant($etudiant, $chapitre);
                $contexteChapitre = ['idChapitre' => (int) $chapitre->idChapitre];
                app(CleService::class)->evaluerRecompensesSansBloquer($etudiant, CleService::EVENEMENT_CHAPITRE_TERMINE, $contexteChapitre);
                app(RecompenseService::class)->evaluerSansBloquer($etudiant, CleService::EVENEMENT_CHAPITRE_TERMINE, $contexteChapitre);
            }

            return $prog->fresh();
        }, 3);
    }

    /** Débloque le chapitre publié suivant lorsque le chapitre courant est terminé. */
    private function debloquerChapitreSuivant(Utilisateur $etudiant, Chapitre $chapitreTermine): void
    {
        $suivant = Chapitre::where('idCours', $chapitreTermine->idCours)
            ->where('ordreChapitre', '>', $chapitreTermine->ordreChapitre)
            ->where(function ($q): void {
                $q->whereNull('statutPublication')->orWhere('statutPublication', Chapitre::STATUT_PUBLIE);
            })
            ->orderBy('ordreChapitre', 'asc')
            ->first();

        if (! $suivant) {
            return;
        }

        $progSuivante = ProgressionChapitre::firstOrCreate(
            [
                'idUtilisateur' => $etudiant->idUtilisateur,
                'idChapitre' => $suivant->idChapitre,
            ],
            [
                'statutProgressionChapitre' => ProgressionChapitre::STATUT_DEBLOQUEE,
                'dateDeblocage' => now(),
                'sourceDeblocage' => 'AUTOMATIQUE',
            ]
        );

        if (! $progSuivante->wasRecentlyCreated
            && $progSuivante->statutProgressionChapitre === ProgressionChapitre::STATUT_VERROUILLEE) {
            $progSuivante->update([
                'statutProgressionChapitre' => ProgressionChapitre::STATUT_DEBLOQUEE,
                'dateDeblocage' => now(),
                'sourceDeblocage' => 'AUTOMATIQUE',
            ]);
        }
    }

    /** Synchronise ProgressionEtudiant de la salle liée au chapitre. */
    private function debloquerSalleChapitre(Utilisateur $etudiant, SalleJeu $salle): void
    {
        $progSalle = ProgressionEtudiant::firstOrCreate(
            [
                'idUtilisateur' => $etudiant->idUtilisateur,
                'idSalle' => $salle->idSalle,
            ],
            [
                'statutProgressionEtudiant' => ProgressionEtudiant::STATUT_DEBLOQUEE,
                'dateDeblocage' => now(),
                'sourceDeblocage' => ProgressionEtudiant::SOURCE_AUTOMATIQUE,
            ]
        );

        if (! $progSalle->wasRecentlyCreated
            && $progSalle->statutProgressionEtudiant === ProgressionEtudiant::STATUT_VERROUILLEE) {
            $progSalle->update([
                'statutProgressionEtudiant' => ProgressionEtudiant::STATUT_DEBLOQUEE,
                'dateDeblocage' => now(),
                'sourceDeblocage' => ProgressionEtudiant::SOURCE_AUTOMATIQUE,
            ]);
        }
    }

    /** Retourne l'évaluation d'un chapitre (sans réponses correctes) et l'historique de l'étudiant. */
    public function getEvaluationChapitre(Utilisateur $etudiant, int $idChapitre): array
    {
        $chapitre = Chapitre::with(['cours', 'evaluation'])->findOrFail($idChapitre);
        $this->assertChapitreDebloque($etudiant, $chapitre);

        $eval = $chapitre->evaluation;
        if (! $eval || ! $eval->estPubliee) {
            throw new NotFoundHttpException("Aucune évaluation publiée n'est associée à ce chapitre.");
        }

        $safeQuestions = collect($eval->questionsJson ?? [])->map(function (array $q): array {
            $options = collect($q['options'] ?? [])->map(fn (array $opt): array => [
                'id' => $opt['id'] ?? null,
                'texte' => $opt['texte'] ?? '',
            ])->values()->all();

            return [
                'id' => $q['id'] ?? null,
                'enonce' => $q['enonce'] ?? '',
                'type' => strtoupper((string) ($q['type'] ?? 'QCM')),
                'bareme' => (float) ($q['bareme'] ?? 1),
                'options' => $options,
            ];
        })->values()->all();

        $historique = ResultatEvaluationChapitre::where('idEvaluationChapitre', $eval->idEvaluationChapitre)
            ->where('idUtilisateur', $etudiant->idUtilisateur)
            ->orderByDesc('dateSoumission')
            ->limit(10)
            ->get();

        return [
            'idEvaluationChapitre' => $eval->idEvaluationChapitre,
            'idChapitre' => $chapitre->idChapitre,
            'titreEvaluation' => $eval->titreEvaluation,
            'descriptionEvaluation' => $eval->descriptionEvaluation,
            'scoreMinimum' => (float) $eval->scoreMinimum,
            'dureeEstimeeMinutes' => (int) $eval->dureeEstimeeMinutes,
            'questions' => $safeQuestions,
            'historique' => $historique,
        ];
    }

    /**
     * Corrige côté serveur l'évaluation du chapitre, enregistre le résultat et recalcule le parcours.
     *
     * @param  array<int, array<string, mixed>>  $reponses
     */
    public function soumettreEvaluationChapitre(Utilisateur $etudiant, int $idChapitre, array $reponses): array
    {
        $chapitre = Chapitre::with(['cours', 'evaluation'])->findOrFail($idChapitre);
        $this->assertChapitreDebloque($etudiant, $chapitre);

        $eval = $chapitre->evaluation;
        if (! $eval || ! $eval->estPubliee) {
            throw new NotFoundHttpException("Aucune évaluation publiée n'est associée à ce chapitre.");
        }

        $questions = collect($eval->questionsJson ?? []);
        if ($questions->isEmpty()) {
            throw new UnprocessableEntityHttpException("Cette évaluation ne contient aucune question.");
        }

        $reponsesById = collect($reponses)->keyBy(fn (array $r) => (string) ($r['questionId'] ?? $r['id'] ?? ''));

        $pointsTotaux = 0.0;
        $pointsObtenus = 0.0;
        $feedback = [];

        foreach ($questions as $q) {
            $qId = (string) ($q['id'] ?? '');
            $bareme = max(0.5, (float) ($q['bareme'] ?? 1));
            $pointsTotaux += $bareme;

            $rep = $reponsesById->get($qId, []);
            $type = strtoupper((string) ($q['type'] ?? 'QCM'));
            $estCorrecte = false;
            $scoreRatio = 0.0;

            if ($type === 'QCM') {
                $optionId = $rep['optionId'] ?? null;
                $correctOpt = collect($q['options'] ?? [])->first(fn (array $o): bool => ! empty($o['estCorrecte']));
                if ($correctOpt !== null && (string) ($correctOpt['id'] ?? '') === (string) $optionId) {
                    $estCorrecte = true;
                    $scoreRatio = 1.0;
                }
            } elseif ($type === 'VRAI_FAUX') {
                $valeur = mb_strtolower(trim((string) ($rep['valeur'] ?? $rep['texte'] ?? '')));
                $attendu = mb_strtolower(trim((string) ($q['reponseAttendue'] ?? 'vrai')));
                if ($valeur !== '' && in_array($valeur, ['vrai', 'true', '1', 'faux', 'false', '0'], true)) {
                    $normVal = in_array($valeur, ['vrai', 'true', '1'], true) ? 'vrai' : 'faux';
                    $normExp = in_array($attendu, ['vrai', 'true', '1'], true) ? 'vrai' : 'faux';
                    $estCorrecte = $normVal === $normExp;
                    $scoreRatio = $estCorrecte ? 1.0 : 0.0;
                }
            } else {
                // Question ouverte avec critères explicites (mots-clés pondérés)
                $texte = mb_strtolower(trim((string) ($rep['texte'] ?? '')));
                $motsCles = array_values(array_filter(array_map(
                    static fn ($m): string => mb_strtolower(trim((string) $m)),
                    (array) ($q['motsCles'] ?? $q['criteres'] ?? [])
                )));

                if ($texte !== '' && $motsCles !== []) {
                    $trouves = 0;
                    foreach ($motsCles as $mot) {
                        if (str_contains($texte, $mot)) {
                            $trouves++;
                        }
                    }
                    $scoreRatio = $trouves / count($motsCles);
                    $estCorrecte = $scoreRatio >= 0.6;
                }
            }

            $pointsObtenus += $bareme * $scoreRatio;
            $feedback[] = [
                'questionId' => $q['id'] ?? null,
                'estCorrecte' => $estCorrecte,
                'scoreRatio' => round($scoreRatio, 2),
                'explication' => $q['explication'] ?? null,
            ];
        }

        $scoreSur10 = $pointsTotaux > 0 ? round(($pointsObtenus / $pointsTotaux) * 10, 2) : 0.0;
        $estReussi = $scoreSur10 >= (float) $eval->scoreMinimum;

        $resultat = DB::transaction(function () use ($etudiant, $idChapitre, $eval, $scoreSur10, $estReussi, $reponses, $feedback): ResultatEvaluationChapitre {
            $created = ResultatEvaluationChapitre::create([
                'idEvaluationChapitre' => $eval->idEvaluationChapitre,
                'idUtilisateur' => $etudiant->idUtilisateur,
                'scoreObtenu' => $scoreSur10,
                'estReussi' => $estReussi,
                'reponsesJson' => $reponses,
                'feedbackJson' => $feedback,
                'dateSoumission' => now(),
            ]);

            // Recalcul dans la meme transaction pour coherence chapitre/salle.
            $this->recalculerProgressionChapitre($etudiant, $idChapitre);

            return $created;
        }, 3);

        $progression = ProgressionChapitre::where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('idChapitre', $idChapitre)
            ->first();

        return [
            'resultat' => $resultat,
            'progressionChapitre' => $progression,
        ];
    }

    /** Vérifie et retourne l'accès direct à l'Escape Game associé au chapitre. */
    public function accederEscapeGameChapitre(Utilisateur $etudiant, int $idChapitre): array
    {
        $chapitre = Chapitre::with(['cours', 'salleJeu.defis.questions.options', 'salleJeu.defis.indices'])
            ->findOrFail($idChapitre);
        $this->assertChapitreDebloque($etudiant, $chapitre);
        $prog = $this->recalculerProgressionChapitre($etudiant, $idChapitre);

        if (! $chapitre->salleJeu) {
            throw new NotFoundHttpException("Aucun espace Escape Game n'est encore configuré pour ce chapitre.");
        }

        if (! $prog->escapeGameDebloque) {
            if ($prog->leconsTerminees < $chapitre->lecons()->count()) {
                throw new AccessDeniedHttpException("Terminez d'abord toutes les leçons de ce chapitre avant d'entrer dans l'Escape Game.");
            }
            throw new AccessDeniedHttpException("Validez d'abord l'évaluation du chapitre pour débloquer l'Escape Game.");
        }

        $defis = $chapitre->salleJeu->defis
            ->where('statutValidation', Defi::STATUT_VALIDE)
            ->whereNull('dateRetrait')
            ->values();

        return [
            'chapitre' => [
                'idChapitre' => $chapitre->idChapitre,
                'titreChapitre' => $chapitre->titreChapitre,
                'statut' => $prog->statutProgressionChapitre,
                'escapeGameTermine' => (bool) $prog->escapeGameTermine,
            ],
            'salle' => [
                'idSalle' => $chapitre->salleJeu->idSalle,
                'nomSalle' => $chapitre->salleJeu->nomSalle,
                'descriptionSalleJeu' => $chapitre->salleJeu->descriptionSalleJeu,
                'typeSalle' => $chapitre->salleJeu->typeSalle,
            ],
            'defis' => $defis,
            'progressionDefis' => app(DefiOrdreService::class)->statutsPourEtudiant($etudiant, $chapitre->salleJeu),
            'progressionChapitre' => $prog,
        ];
    }

    /** Appelé après réussite d'une salle de jeu pour valider le chapitre lié et débloquer le suivant. */
    public function synchroniserApresReussiteSalle(Utilisateur $etudiant, int $idSalle): void
    {
        $salle = SalleJeu::find($idSalle);
        if (! $salle || ! $salle->idChapitre) {
            return;
        }

        $this->recalculerProgressionChapitre($etudiant, (int) $salle->idChapitre);
    }

    /**
     * Marque un chapitre comme prêt/terminé sur le plan apprentissage (leçons publiées terminées)
     * et débloque immédiatement la salle de jeu associée si aucune évaluation bloquante ne manque.
     */
    public function terminerChapitre(Utilisateur $etudiant, int $idChapitre): array
    {
        $chapitre = Chapitre::with([
            'cours',
            'lecons' => fn ($q) => $q->where(function ($sub): void {
                $sub->whereNull('statutPublication')->orWhere('statutPublication', Lecon::STATUT_PUBLIE);
            }),
            'evaluation',
            'salleJeu.defis',
        ])->findOrFail($idChapitre);

        $this->assertChapitreDebloque($etudiant, $chapitre);

        DB::transaction(function () use ($etudiant, $chapitre): void {
            foreach ($chapitre->lecons as $lecon) {
                $progLecon = ProgressionLecon::firstOrNew([
                    'idUtilisateur' => $etudiant->idUtilisateur,
                    'idLecon' => $lecon->idLecon,
                ]);
                $progLecon->fill([
                    'statutLecon' => ProgressionLecon::STATUT_TERMINEE,
                    'pourcentage' => 100,
                    'dateDebut' => $progLecon->dateDebut ?? now(),
                    'dateCompletion' => $progLecon->dateCompletion ?? now(),
                ])->save();
            }
        });

        $prog = $this->recalculerProgressionChapitre($etudiant, $idChapitre);

        if ($chapitre->evaluation && $chapitre->evaluation->estPubliee && ! $prog->evaluationValidee) {
            throw new UnprocessableEntityHttpException(
                "Leçons terminées. Veuillez maintenant valider l'évaluation du chapitre pour débloquer sa salle de jeu."
            );
        }

        return [
            'progressionChapitre' => $prog,
            'salleDebloquee' => (bool) $prog->escapeGameDebloque,
            'idSalle' => $chapitre->salleJeu?->idSalle,
            'nomSalle' => $chapitre->salleJeu?->nomSalle,
        ];
    }

    /**
     * Vérifie si la salle associée à un chapitre est réellement accessible (chapitre débloqué
     * et apprentissage/évaluation du chapitre terminés).
     */
    public function assertSalleChapitreAccessible(Utilisateur $etudiant, SalleJeu $salle): void
    {
        // Une salle peut exiger une clé de jeu consommée par l'étudiant.
        app(CleService::class)->assertSalleAccessible($etudiant, $salle);

        if (! $salle->idChapitre) {
            return;
        }

        $chapitre = Chapitre::with(['cours', 'lecons', 'evaluation', 'salleJeu.defis'])->find($salle->idChapitre);
        if (! $chapitre || ! $chapitre->cours) {
            return;
        }

        $prog = $this->recalculerProgressionChapitre($etudiant, (int) $chapitre->idChapitre);
        if (! $prog->isDebloquee()) {
            throw new \App\Exceptions\SalleVerrouilleeException(
                "Cette salle est verrouillée : validez d'abord le chapitre et la salle de jeu précédents."
            );
        }

        $progSalle = ProgressionEtudiant::where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('idSalle', $salle->idSalle)
            ->first();
        if ($progSalle?->sourceDeblocage === ProgressionEtudiant::SOURCE_ADMINISTRATEUR) {
            return;
        }

        $hasPrerequisites = $chapitre->lecons()->where(function ($sub): void {
            $sub->whereNull('statutPublication')->orWhere('statutPublication', Lecon::STATUT_PUBLIE);
        })->exists() || ($chapitre->evaluation && $chapitre->evaluation->estPubliee);

        if ($hasPrerequisites && ! $prog->escapeGameDebloque) {
            throw new \App\Exceptions\SalleVerrouilleeException(
                "Terminez d'abord les leçons et prérequis du chapitre « {$chapitre->titreChapitre} » pour débloquer cette salle de jeu."
            );
        }
    }

    /**
     * Vérifie si toutes les salles obligatoires des chapitres d'un cours sont validées
     * avant d'autoriser l'accès à l'examen final du cours.
     *
     * @return array{autorise: bool, motif: ?string}
     */
    public function peutAccederExamenFinal(Utilisateur $etudiant, int $idCours): array
    {
        $chapitresAvecSalle = Chapitre::where('idCours', $idCours)
            ->where(function ($q): void {
                $q->whereNull('statutPublication')->orWhere('statutPublication', Chapitre::STATUT_PUBLIE);
            })
            ->whereHas('salleJeu.defis', fn ($q) => $q->where('statutValidation', Defi::STATUT_VALIDE)->whereNull('dateRetrait'))
            ->with('salleJeu')
            ->orderBy('ordreChapitre', 'asc')
            ->get();

        if ($chapitresAvecSalle->isEmpty()) {
            return ['autorise' => true, 'motif' => null];
        }

        foreach ($chapitresAvecSalle as $ch) {
            $prog = $this->recalculerProgressionChapitre($etudiant, (int) $ch->idChapitre);
            if (! $prog->escapeGameTermine) {
                return [
                    'autorise' => false,
                    'motif' => "Validez d'abord toutes les salles de jeu des chapitres (en attente : « {$ch->titreChapitre} ») avant d'accéder à l'examen final.",
                ];
            }
        }

        return ['autorise' => true, 'motif' => null];
    }
}
