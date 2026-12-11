<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreObjectifRequest;
use App\Http\Requests\Admin\UpdateObjectifRequest;
use App\Http\Resources\Admin\ObjectifPedagogiqueResource;
use App\Services\ObjectifPedagogiqueService;
use Illuminate\Http\JsonResponse;

class ObjectifPedagogiqueController extends Controller
{
    public function __construct(
        private readonly ObjectifPedagogiqueService $objectifService,
    ) {
    }

    /**
     * Create an objective in a chapter.
     *
     * POST /api/admin/chapitres/{idChapitre}/objectifs
     */
    public function store(StoreObjectifRequest $request, int $idChapitre): JsonResponse
    {
        $objectif = $this->objectifService->createObjectif($idChapitre, $request->validated());

        return response()->json([
            'message' => 'Objectif pédagogique créé avec succès',
            'objectif' => new ObjectifPedagogiqueResource($objectif),
        ], 201);
    }

    /**
     * List objectives of a chapter.
     *
     * GET /api/admin/chapitres/{idChapitre}/objectifs
     */
    public function index(int $idChapitre): JsonResponse
    {
        $objectifs = $this->objectifService->getObjectifsByChapitre($idChapitre);

        return response()->json([
            'objectifs' => ObjectifPedagogiqueResource::collection($objectifs),
        ], 200);
    }

    /**
     * Update an objective.
     *
     * PUT /api/admin/objectifs/{id}
     */
    public function update(UpdateObjectifRequest $request, int $id): JsonResponse
    {
        $objectif = $this->objectifService->updateObjectif($id, $request->validated());

        return response()->json([
            'message' => 'Objectif pédagogique mis à jour avec succès',
            'objectif' => new ObjectifPedagogiqueResource($objectif),
        ], 200);
    }

    /**
     * Delete an objective.
     *
     * DELETE /api/admin/objectifs/{id}
     */
    public function destroy(int $id): JsonResponse
    {
        $this->objectifService->deleteObjectif($id);

        return response()->json([
            'message' => 'Objectif pédagogique supprimé avec succès',
        ], 200);
    }
}
