<?php

namespace App\Http\Controllers\Api\Etudiant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Etudiant\SubmitExamenRequest;
use App\Http\Resources\Exam\StudentExamenResource;
use App\Http\Resources\Exam\StudentSoumissionResource;
use App\Models\Examen;
use App\Models\OptionExamen;
use App\Models\QuestionExamen;
use App\Models\ReponseExamen;
use App\Models\SoumissionExamen;
use App\Models\Utilisateur;
use App\Services\EtudiantGroupeAccesService;
use App\Services\Exam\ExamCorrectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentExamController extends Controller
{
    public function __construct(
        protected ExamCorrectionService $correctionService,
        protected EtudiantGroupeAccesService $groupeAccesService,
    ) {}

    /**
     * Vérifie si l'étudiant a le droit d'accéder à l'examen (groupe spécifique ou cours global).
     */
    private function etudiantPeutAccederExamen(Utilisateur $user, Examen $examen): bool
    {
        $groupe = $this->groupeAccesService->getGroupeActifCoherent($user);
        if (! $groupe) {
            return false;
        }

        if ($examen->idGroupe !== null) {
            return (int) $examen->idGroupe === (int) $groupe->idGroupe;
        }

        return (int) $examen->idCours === (int) $groupe->idCours;
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $groupe = $this->groupeAccesService->getGroupeActifCoherent($user);
        if (! $groupe) {
            return response()->json(['statut' => 'succes', 'donnees' => []]);
        }

        // Examens publiés destinés soit à ces groupes soit aux cours suivis
        $examens = Examen::with('questions')
            ->where('statutExamen', Examen::STATUT_PUBLIE)
            ->where(function ($q) use ($groupe) {
                $q->where('idGroupe', $groupe->idGroupe)
                  ->orWhere(function ($sub) use ($groupe) {
                      $sub->whereNull('idGroupe')
                          ->where('idCours', $groupe->idCours);
                  });
            })
            ->orderBy('idExamen', 'desc')
            ->get();

        return response()->json([
            'statut'  => 'succes',
            'donnees' => StudentExamenResource::collection($examens),
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $examen = Examen::with('questions.options')->find($id);

        if (! $examen || ! $examen->estPublie()) {
            return response()->json([
                'statut'  => 'erreur',
                'message' => 'Examen non disponible ou non trouvé.',
            ], 404);
        }

        // Vérification de l'accès au groupe ou au cours
        if (! $this->etudiantPeutAccederExamen($user, $examen)) {
            return response()->json([
                'statut'  => 'erreur',
                'message' => 'Accès refusé : cet examen n\'est pas accessible pour votre profil.',
            ], 403);
        }

        $gate = app(\App\Services\ParcoursPedagogiqueService::class)->peutAccederExamenFinal($user, (int) $examen->idCours);
        if (! $gate['autorise']) {
            return response()->json([
                'statut' => 'erreur',
                'message' => $gate['motif'] ?? 'Validez d\'abord toutes les salles de jeu des chapitres pour accéder à l\'examen final.',
            ], 403);
        }

        return response()->json([
            'statut'  => 'succes',
            'donnees' => new StudentExamenResource($examen),
        ]);
    }

    public function start(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $examen = Examen::with('questions.options')->find($id);

        if (! $examen || ! $examen->estDisponible()) {
            return response()->json([
                'statut'  => 'erreur',
                'message' => 'Cet examen n\'est pas accessible actuellement.',
            ], 403);
        }

        if (! $this->etudiantPeutAccederExamen($user, $examen)) {
            return response()->json([
                'statut'  => 'erreur',
                'message' => 'Accès refusé pour cet examen.',
            ], 403);
        }

        $gate = app(\App\Services\ParcoursPedagogiqueService::class)->peutAccederExamenFinal($user, (int) $examen->idCours);
        if (! $gate['autorise']) {
            return response()->json([
                'statut'  => 'erreur',
                'message' => $gate['motif'] ?? 'Validez d\'abord toutes les salles de jeu des chapitres pour démarrer l\'examen final.',
            ], 403);
        }

        // Vérifier s'il a déjà une soumission
        $soumission = SoumissionExamen::where('idExamen', $id)
            ->where('idEtudiant', $user->idUtilisateur)
            ->first();

        if ($soumission && $soumission->statutSoumission !== SoumissionExamen::STATUT_EN_COURS) {
            return response()->json([
                'statut'  => 'erreur',
                'message' => 'Vous avez déjà passé cet examen.',
            ], 409);
        }

        if (! $soumission) {
            $soumission = SoumissionExamen::create([
                'idExamen'         => $id,
                'idEtudiant'       => $user->idUtilisateur,
                'dateDebut'        => now(),
                'statutSoumission' => SoumissionExamen::STATUT_EN_COURS,
            ]);
        }

        return response()->json([
            'statut'  => 'succes',
            'message' => 'Examen démarré. Bonne chance !',
            'donnees' => [
                'idSoumission' => $soumission->idSoumission,
                'examen'       => new StudentExamenResource($examen),
                'dateDebut'    => $soumission->dateDebut->toIso8601String(),
                'dureeMinutes' => $examen->dureeMinutes,
            ],
        ]);
    }

    public function submit(SubmitExamenRequest $request, int $id): JsonResponse
    {
        $user = $request->user();

        $examen = Examen::find($id);
        if (! $examen) {
            return response()->json([
                'statut'  => 'erreur',
                'message' => 'Examen non trouvé.',
            ], 404);
        }

        if (! $this->etudiantPeutAccederExamen($user, $examen)) {
            return response()->json([
                'statut' => 'erreur',
                'message' => 'Accès refusé pour cet examen.',
            ], 403);
        }

        $soumission = SoumissionExamen::where('idExamen', $id)
            ->where('idEtudiant', $user->idUtilisateur)
            ->first();

        if (! $soumission) {
            return response()->json([
                'statut'  => 'erreur',
                'message' => 'Aucune session d\'examen en cours trouvée.',
            ], 404);
        }

        if ($soumission->statutSoumission !== SoumissionExamen::STATUT_EN_COURS) {
            return response()->json([
                'statut'  => 'erreur',
                'message' => 'Cet examen a déjà été soumis.',
            ], 409);
        }

        // Règle 4 : Vérifier si la durée de l'examen est expirée
        if ($examen->dureeMinutes) {
            $dureeMaxMinutes = (int) $examen->dureeMinutes;
            $dateLimite = $soumission->dateDebut->copy()->addMinutes($dureeMaxMinutes);

            if (now()->gt($dateLimite)) {
                return response()->json([
                    'statut'  => 'erreur',
                    'message' => 'Le temps alloué pour cet examen est écoulé. Votre soumission est rejetée.',
                    'donnees' => [
                        'dateDebut'      => $soumission->dateDebut->toIso8601String(),
                        'dureeMinutes'   => $dureeMaxMinutes,
                        'dateExpiration' => $dateLimite->toIso8601String(),
                    ],
                ], 422);
            }
        }

        $reponses = $request->validated()['reponses'];
        $questionIds = array_column($reponses, 'idQuestionExamen');

        // Règle 3 : Interdire les réponses répétées (réponses multiples à une même question)
        if (count($questionIds) !== count(array_unique($questionIds))) {
            return response()->json([
                'statut'  => 'erreur',
                'message' => 'Plusieurs réponses ont été fournies pour une même question.',
            ], 422);
        }

        // Règle 1 : Vérifier que chaque question soumise appartient réellement à cet examen
        $questionsExamen = QuestionExamen::where('idExamen', $id)
            ->whereIn('idQuestionExamen', $questionIds)
            ->get()
            ->keyBy('idQuestionExamen');

        if ($questionsExamen->count() !== count(array_unique($questionIds))) {
            return response()->json([
                'statut'  => 'erreur',
                'message' => 'Une ou plusieurs questions soumises n\'appartiennent pas à cet examen.',
            ], 422);
        }

        // Règle 2 : Vérifier que chaque option choisie appartient bien à la question correspondante
        $optionIds = array_filter(array_column($reponses, 'idOptionExamen'));
        if (! empty($optionIds)) {
            $options = OptionExamen::whereIn('idOptionExamen', $optionIds)->get()->keyBy('idOptionExamen');

            foreach ($reponses as $item) {
                if (! empty($item['idOptionExamen'])) {
                    $opt = $options->get($item['idOptionExamen']);
                    if (! $opt || (int) $opt->idQuestionExamen !== (int) $item['idQuestionExamen']) {
                        return response()->json([
                            'statut'  => 'erreur',
                            'message' => 'Une option sélectionnée ne correspond pas à la question associée.',
                        ], 422);
                    }
                }
            }
        }

        DB::transaction(function () use ($soumission, $reponses): void {
            // Effacer d'éventuelles réponses partielles précédentes
            $soumission->reponses()->delete();

            foreach ($reponses as $item) {
                ReponseExamen::create([
                    'idSoumission'     => $soumission->idSoumission,
                    'idQuestionExamen' => $item['idQuestionExamen'],
                    'idOptionExamen'   => $item['idOptionExamen'] ?? null,
                    'texteReponse'     => $item['texteReponse'] ?? null,
                    'statutCorrection' => ReponseExamen::STATUT_EN_ATTENTE,
                ]);
            }

            // Clôturer la soumission
            $soumission->update([
                'statutSoumission' => SoumissionExamen::STATUT_SOUMIS,
                'dateSoumission'   => now(),
            ]);

            // Corriger automatiquement les QCM immédiatement
            $this->correctionService->corrigerAutomatiquementQcm($soumission);
        });

        return response()->json([
            'statut'  => 'succes',
            'message' => 'Examen soumis avec succès. Vos réponses ont bien été enregistrées.',
            'donnees' => [
                'idSoumission'     => $soumission->idSoumission,
                'statutSoumission' => SoumissionExamen::STATUT_SOUMIS,
                'dateSoumission'   => now()->toIso8601String(),
            ],
        ]);
    }

    public function mySubmissions(Request $request): JsonResponse
    {
        $user = $request->user();

        $soumissions = SoumissionExamen::with('examen')
            ->where('idEtudiant', $user->idUtilisateur)
            ->orderBy('idSoumission', 'desc')
            ->get();

        return response()->json([
            'statut'  => 'succes',
            'donnees' => StudentSoumissionResource::collection($soumissions),
        ]);
    }

    public function myResult(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        $soumission = SoumissionExamen::with(['examen', 'reponses'])
            ->where('idSoumission', $id)
            ->where('idEtudiant', $user->idUtilisateur)
            ->first();

        if (! $soumission) {
            return response()->json([
                'statut'  => 'erreur',
                'message' => 'Résultat non trouvé ou accès refusé.',
            ], 404);
        }

        if (! $soumission->estPublie()) {
            return response()->json([
                'statut'  => 'erreur',
                'message' => 'Votre copie est en cours de correction. La note n\'a pas encore été officiellement publiée par l\'enseignant.',
                'donnees' => [
                    'statutSoumission' => $soumission->statutSoumission,
                ],
            ], 403);
        }

        return response()->json([
            'statut'  => 'succes',
            'donnees' => new StudentSoumissionResource($soumission),
        ]);
    }
}
