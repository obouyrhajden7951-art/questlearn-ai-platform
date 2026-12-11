<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateCorrectionRequest;
use App\Http\Resources\Exam\SoumissionExamenResource;
use App\Models\SoumissionExamen;
use App\Services\Exam\ExamCorrectionService;
use App\Services\Exam\ExamGradingService;
use App\Services\Exam\ExamPublicationService;
use Illuminate\Http\JsonResponse;

class AdminExamCorrectionController extends Controller
{
    public function __construct(
        protected ExamCorrectionService $correctionService,
        protected ExamGradingService $gradingService,
        protected ExamPublicationService $publicationService
    ) {}

    public function showSubmission(int $id): JsonResponse
    {
        $soumission = SoumissionExamen::with([
            'etudiant',
            'examen',
            'reponses.question.options',
            'reponses.option',
        ])->find($id);

        if (! $soumission) {
            return response()->json([
                'statut'  => 'erreur',
                'message' => 'Soumission non trouvée.',
            ], 404);
        }

        return response()->json([
            'statut'  => 'succes',
            'donnees' => new SoumissionExamenResource($soumission),
        ]);
    }

    public function requestAICorrection(int $id): JsonResponse
    {
        $soumission = SoumissionExamen::with('reponses.question')->find($id);

        if (! $soumission) {
            return response()->json([
                'statut'  => 'erreur',
                'message' => 'Soumission non trouvée.',
            ], 404);
        }

        if ($soumission->estPublie()) {
            return response()->json([
                'statut'  => 'erreur',
                'message' => 'Impossible de recalculer une correction pour un examen déjà publié.',
            ], 422);
        }

        $soumission = $this->correctionService->demanderCorrectionIA($soumission);

        return response()->json([
            'statut'  => 'succes',
            'message' => 'Proposition de correction IA générée avec succès (non officielle tant que non validée).',
            'donnees' => new SoumissionExamenResource($soumission->load(['etudiant', 'examen', 'reponses.question'])),
        ]);
    }

    public function updateCorrection(UpdateCorrectionRequest $request, int $id): JsonResponse
    {
        $soumission = SoumissionExamen::with('reponses.question')->find($id);

        if (! $soumission) {
            return response()->json([
                'statut'  => 'erreur',
                'message' => 'Soumission non trouvée.',
            ], 404);
        }

        try {
            $soumission = $this->gradingService->modifierCorrection(
                $soumission,
                $request->validated(),
                $request->user()
            );

            return response()->json([
                'statut'  => 'succes',
                'message' => 'Correction modifiée avec succès par l\'enseignant.',
                'donnees' => new SoumissionExamenResource($soumission->load(['etudiant', 'examen', 'reponses.question'])),
            ], 200, [], JSON_PRESERVE_ZERO_FRACTION);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'statut'  => 'erreur',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function validateCorrection(int $id): JsonResponse
    {
        $soumission = SoumissionExamen::with('reponses.question')->find($id);

        if (! $soumission) {
            return response()->json([
                'statut'  => 'erreur',
                'message' => 'Soumission non trouvée.',
            ], 404);
        }

        try {
            $soumission = $this->publicationService->validerCorrection(
                $soumission,
                auth()->user()
            );

            return response()->json([
                'statut'  => 'succes',
                'message' => 'Correction officiellement validée par l\'enseignant.',
                'donnees' => new SoumissionExamenResource($soumission->load(['etudiant', 'examen', 'reponses.question'])),
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'statut'  => 'erreur',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function publishResult(int $id): JsonResponse
    {
        $soumission = SoumissionExamen::with('reponses.question')->find($id);

        if (! $soumission) {
            return response()->json([
                'statut'  => 'erreur',
                'message' => 'Soumission non trouvée.',
            ], 404);
        }

        try {
            $soumission = $this->publicationService->publierNote(
                $soumission,
                auth()->user()
            );

            return response()->json([
                'statut'  => 'succes',
                'message' => 'Note officielle publiée. L\'étudiant peut désormais consulter ses résultats.',
                'donnees' => new SoumissionExamenResource($soumission->load(['etudiant', 'examen', 'reponses.question'])),
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'statut'  => 'erreur',
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
