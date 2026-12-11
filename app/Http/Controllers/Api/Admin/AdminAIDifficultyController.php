<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Etudiant\DifficulteEtudiantResource;
use App\Http\Resources\Etudiant\MaitriseNotionResource;
use App\Services\AI\DifficultyTrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminAIDifficultyController extends Controller
{
    public function __construct(
        protected DifficultyTrackingService $trackingService
    ) {}

    /**
     * Consulter les difficultés détectées pour un étudiant donné.
     */
    public function getStudentDifficulties(int $id): JsonResponse
    {
        $difficultes = $this->trackingService->getDifficultesEtudiant($id);

        return response()->json([
            'success' => true,
            'message' => 'Difficultés de l\'étudiant récupérées avec succès.',
            'data' => DifficulteEtudiantResource::collection($difficultes),
        ]);
    }

    /**
     * Consulter la maîtrise des notions pour un étudiant donné.
     */
    public function getStudentMastery(int $id): JsonResponse
    {
        $maitrises = $this->trackingService->getMaitrisesEtudiant($id);

        return response()->json([
            'success' => true,
            'message' => 'Maîtrise des notions de l\'étudiant récupérée avec succès.',
            'data' => MaitriseNotionResource::collection($maitrises),
        ]);
    }
}
