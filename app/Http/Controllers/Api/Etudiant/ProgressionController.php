<?php

namespace App\Http\Controllers\Api\Etudiant;

use App\Http\Controllers\Controller;
use App\Services\ProgressionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProgressionController extends Controller
{
    public function __construct(
        protected ProgressionService $progressionService
    ) {}

    /**
     * Progression globale du parcours de l'étudiant.
     */
    public function getProgress(Request $request): JsonResponse
    {
        $data = $this->progressionService->getProgressionComplete($request->user());

        return response()->json([
            'success' => true,
            'message' => 'Progression du parcours récupérée avec succès.',
            'data' => $data,
        ]);
    }

    /**
     * Liste des salles du parcours avec statuts de progression individuels.
     */
    public function getRooms(Request $request): JsonResponse
    {
        $salles = $this->progressionService->getSallesProgression($request->user());

        return response()->json([
            'success' => true,
            'message' => 'Salles du parcours et progressions récupérées avec succès.',
            'data' => $salles,
        ]);
    }

    /**
     * Détails de la progression pour une salle donnée.
     */
    public function getRoom(Request $request, int $id): JsonResponse
    {
        $details = $this->progressionService->getSalleProgressionDetails($request->user(), $id);

        return response()->json([
            'success' => true,
            'message' => 'Détails de progression pour la salle récupérés avec succès.',
            'data' => $details,
        ]);
    }
}
