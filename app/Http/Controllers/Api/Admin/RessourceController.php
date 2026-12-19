<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRessourceRequest;
use App\Http\Requests\Admin\UpdateRessourceRequest;
use App\Http\Resources\Admin\RessourceResource;
use App\Services\RessourceService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RessourceController extends Controller
{
    public function __construct(
        private readonly RessourceService $ressourceService,
    ) {
    }

    /**
     * Upload and attach a resource to a lesson (multipart/form-data).
     *
     * POST /api/admin/lecons/{idLecon}/ressources
     */
    public function store(StoreRessourceRequest $request, int $idLecon): JsonResponse
    {
        $file = $request->file('fichier');
        $ressource = $this->ressourceService->createRessource($idLecon, $request->validated(), $file);

        return response()->json([
            'message' => 'Ressource ajoutée avec succès',
            'ressource' => new RessourceResource($ressource),
        ], 201);
    }

    /**
     * List all resources for a lesson.
     *
     * GET /api/admin/lecons/{idLecon}/ressources
     */
    public function index(int $idLecon): JsonResponse
    {
        $ressources = $this->ressourceService->getRessourcesByLecon($idLecon);

        return response()->json([
            'ressources' => RessourceResource::collection($ressources),
        ], 200);
    }

    /**
     * Upload and attach a resource directly to a chapter (multipart/form-data).
     *
     * POST /api/admin/chapitres/{idChapitre}/ressources
     */
    public function storeForChapter(StoreRessourceRequest $request, int $idChapitre): JsonResponse
    {
        $file = $request->file('fichier');
        $ressource = $this->ressourceService->createRessourceForChapter($idChapitre, $request->validated(), $file);

        return response()->json([
            'message' => 'Ressource ajoutée avec succès',
            'ressource' => new RessourceResource($ressource),
        ], 201);
    }

    /**
     * List all resources attached directly to a chapter.
     *
     * GET /api/admin/chapitres/{idChapitre}/ressources
     */
    public function indexForChapter(int $idChapitre): JsonResponse
    {
        $ressources = $this->ressourceService->getRessourcesByChapitre($idChapitre);

        return response()->json([
            'ressources' => RessourceResource::collection($ressources),
        ], 200);
    }

    /**
     * Download or view a resource file (ADMIN).
     *
     * GET /api/admin/ressources/{id}/fichier
     */
    public function download(int $id): BinaryFileResponse
    {
        $ressource = $this->ressourceService->getRessource($id);

        return $this->ressourceService->downloadFile($ressource);
    }

    /**
     * Update resource metadata or replace file.
     *
     * PUT /api/admin/ressources/{id}
     */
    public function update(UpdateRessourceRequest $request, int $id): JsonResponse
    {
        $file = $request->file('fichier');
        $ressource = $this->ressourceService->updateRessource($id, $request->validated(), $file);

        return response()->json([
            'message' => 'Ressource mise à jour avec succès',
            'ressource' => new RessourceResource($ressource),
        ], 200);
    }

    /**
     * Delete a resource and its storage file.
     *
     * DELETE /api/admin/ressources/{id}
     */
    public function destroy(int $id): JsonResponse
    {
        $this->ressourceService->deleteRessource($id);

        return response()->json([
            'message' => 'Ressource supprimée avec succès',
        ], 200);
    }
}
