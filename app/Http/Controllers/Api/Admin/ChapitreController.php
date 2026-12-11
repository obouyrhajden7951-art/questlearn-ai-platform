<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreChapitreRequest;
use App\Http\Requests\Admin\UpdateChapitreRequest;
use App\Http\Resources\Admin\ChapitreResource;
use App\Services\ChapitreService;
use Illuminate\Http\JsonResponse;

class ChapitreController extends Controller
{
    public function __construct(
        private readonly ChapitreService $chapitreService,
    ) {
    }

    /**
     * Create a chapter in a course.
     *
     * POST /api/admin/cours/{idCours}/chapitres
     */
    public function store(StoreChapitreRequest $request, int $idCours): JsonResponse
    {
        $chapitre = $this->chapitreService->createChapitre($idCours, $request->validated());

        return response()->json([
            'message' => 'Chapitre créé avec succès',
            'chapitre' => new ChapitreResource($chapitre),
        ], 201);
    }

    /**
     * List chapters of a course.
     *
     * GET /api/admin/cours/{idCours}/chapitres
     */
    public function index(int $idCours): JsonResponse
    {
        $chapitres = $this->chapitreService->getChapitresByCours($idCours);

        return response()->json([
            'chapitres' => ChapitreResource::collection($chapitres),
        ], 200);
    }

    /**
     * Get single chapter details.
     *
     * GET /api/admin/chapitres/{id}
     */
    public function show(int $id): JsonResponse
    {
        $chapitre = $this->chapitreService->getChapitreDetails($id);

        return response()->json([
            'chapitre' => new ChapitreResource($chapitre),
        ], 200);
    }

    /**
     * Update a chapter.
     *
     * PUT /api/admin/chapitres/{id}
     */
    public function update(UpdateChapitreRequest $request, int $id): JsonResponse
    {
        $chapitre = $this->chapitreService->updateChapitre($id, $request->validated());

        return response()->json([
            'message' => 'Chapitre mis à jour avec succès',
            'chapitre' => new ChapitreResource($chapitre),
        ], 200);
    }

    /**
     * Delete a chapter.
     *
     * DELETE /api/admin/chapitres/{id}
     */
    public function destroy(int $id): JsonResponse
    {
        $this->chapitreService->deleteChapitre($id);

        return response()->json([
            'message' => 'Chapitre supprimé avec succès',
        ], 200);
    }
}
