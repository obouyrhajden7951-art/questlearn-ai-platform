<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSalleRequest;
use App\Http\Requests\Admin\UpdateSalleRequest;
use App\Http\Resources\Admin\SalleJeuResource;
use App\Services\SalleJeuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SalleJeuController extends Controller
{
    public function __construct(
        protected SalleJeuService $salleService
    ) {}

    /**
     * Liste des salles de jeu.
     */
    public function index(Request $request): JsonResponse
    {
        $salles = $this->salleService->getSalles($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Liste des salles de jeu récupérée avec succès.',
            'data' => SalleJeuResource::collection($salles)->response()->getData(true),
        ]);
    }

    /**
     * Créer une salle de jeu.
     */
    public function store(StoreSalleRequest $request): JsonResponse
    {
        $salle = $this->salleService->createSalle(
            $request->validated(),
            $request->file('image3d'),
            $request->file('scene3d')
        );

        return response()->json([
            'success' => true,
            'message' => 'Salle de jeu créée avec succès.',
            'data' => new SalleJeuResource($salle),
        ], 201);
    }

    /**
     * Détails d'une salle de jeu.
     */
    public function show(int $id): JsonResponse
    {
        $salle = $this->salleService->getSalleDetails($id);

        return response()->json([
            'success' => true,
            'message' => 'Détails de la salle de jeu récupérés avec succès.',
            'data' => new SalleJeuResource($salle),
        ]);
    }

    /**
     * Modifier une salle de jeu.
     */
    public function update(UpdateSalleRequest $request, int $id): JsonResponse
    {
        $salle = $this->salleService->updateSalle(
            $id,
            $request->validated(),
            $request->file('image3d'),
            $request->file('scene3d')
        );

        return response()->json([
            'success' => true,
            'message' => 'Salle de jeu mise à jour avec succès.',
            'data' => new SalleJeuResource($salle),
        ]);
    }

    /**
     * Supprimer une salle de jeu.
     */
    public function destroy(int $id): JsonResponse
    {
        $this->salleService->deleteSalle($id);

        return response()->json([
            'success' => true,
            'message' => 'Salle de jeu supprimée avec succès.',
        ]);
    }
}
