<?php

namespace App\Http\Controllers\Api\Etudiant;

use App\Http\Controllers\Controller;
use App\Http\Resources\Etudiant\DifficulteEtudiantResource;
use App\Http\Resources\Etudiant\MaitriseNotionResource;
use App\Services\AI\DifficultyTrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DifficultyMasteryController extends Controller
{
    public function __construct(
        protected DifficultyTrackingService $trackingService
    ) {}

    /**
     * Consulter ses difficultés pédagogiques détectées.
     */
    public function getDifficulties(Request $request): JsonResponse
    {
        $difficultes = $this->trackingService->getDifficultesEtudiant($request->user()->idUtilisateur);

        return response()->json([
            'success' => true,
            'message' => 'Difficultés pédagogiques récupérées avec succès.',
            'data' => DifficulteEtudiantResource::collection($difficultes),
        ]);
    }

    /**
     * Consulter l'état de maîtrise des notions.
     */
    public function getMastery(Request $request): JsonResponse
    {
        $maitrises = $this->trackingService->getMaitrisesEtudiant($request->user()->idUtilisateur);

        return response()->json([
            'success' => true,
            'message' => 'Maîtrise des notions récupérée avec succès.',
            'data' => MaitriseNotionResource::collection($maitrises),
        ]);
    }

    /**
     * Consulter l'état de maîtrise pour une notion précise.
     */
    public function getMasteryForNotion(Request $request, int $notionId): JsonResponse
    {
        $maitrises = $this->trackingService->getMaitrisesEtudiant($request->user()->idUtilisateur);
        $maitrise = $maitrises->firstWhere('idNotion', $notionId);

        return response()->json([
            'success' => true,
            'message' => 'Maîtrise de la notion récupérée.',
            'data' => $maitrise ? new MaitriseNotionResource($maitrise) : null,
        ]);
    }
}
