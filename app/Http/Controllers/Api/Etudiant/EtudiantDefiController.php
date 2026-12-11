<?php

namespace App\Http\Controllers\Api\Etudiant;

use App\Http\Controllers\Controller;
use App\Http\Resources\Etudiant\EtudiantDefiResource;
use App\Services\EtudiantDefiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EtudiantDefiController extends Controller
{
    public function __construct(
        protected EtudiantDefiService $defiService
    ) {}

    /**
     * Liste des défis validés des salles accessibles par l'étudiant.
     */
    public function index(Request $request): JsonResponse
    {
        $defis = $this->defiService->getDefisAccessibles($request->user());

        return response()->json([
            'success' => true,
            'message' => 'Défis accessibles récupérés avec succès.',
            'data' => EtudiantDefiResource::collection($defis),
        ]);
    }

    /**
     * Détails complets d'un défi autorisé pour l'étudiant (solutions masquées).
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $defi = $this->defiService->getDefiDetails($request->user(), $id);

        return response()->json([
            'success' => true,
            'message' => 'Détails du défi récupérés avec succès.',
            'data' => new EtudiantDefiResource($defi),
        ]);
    }
}
