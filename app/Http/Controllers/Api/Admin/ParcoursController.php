<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreParcoursRequest;
use App\Http\Requests\Admin\UpdateParcoursRequest;
use App\Http\Resources\Admin\ParcoursResource;
use App\Http\Resources\Admin\ParcoursDetailResource;
use App\Services\ParcoursService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParcoursController extends Controller
{
    public function __construct(
        protected ParcoursService $parcoursService
    ) {}

    /**
     * Liste des parcours.
     */
    public function index(Request $request): JsonResponse
    {
        $parcours = $this->parcoursService->getParcoursList($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Liste des parcours récupérée avec succès.',
            'data' => ParcoursResource::collection($parcours)->response()->getData(true),
        ]);
    }

    /**
     * Créer un parcours.
     */
    public function store(StoreParcoursRequest $request): JsonResponse
    {
        $parcours = $this->parcoursService->createParcours($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Parcours créé avec succès.',
            'data' => new ParcoursResource($parcours),
        ], 201);
    }

    /**
     * Détails d'un parcours avec ses étapes ordonnées.
     */
    public function show(int $id): JsonResponse
    {
        $parcours = $this->parcoursService->getParcoursDetails($id);

        return response()->json([
            'success' => true,
            'message' => 'Détails du parcours récupérés avec succès.',
            'data' => new ParcoursDetailResource($parcours),
        ]);
    }

    /**
     * Modifier un parcours.
     */
    public function update(UpdateParcoursRequest $request, int $id): JsonResponse
    {
        $parcours = $this->parcoursService->updateParcours($id, $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Parcours mis à jour avec succès.',
            'data' => new ParcoursDetailResource($parcours),
        ]);
    }

    /**
     * Supprimer un parcours.
     */
    public function destroy(int $id): JsonResponse
    {
        $this->parcoursService->deleteParcours($id);

        return response()->json([
            'success' => true,
            'message' => 'Parcours supprimé avec succès.',
        ]);
    }
}
