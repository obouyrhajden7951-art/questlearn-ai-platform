<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLeconRequest;
use App\Http\Requests\Admin\UpdateLeconRequest;
use App\Http\Resources\Admin\LeconResource;
use App\Services\LeconService;
use Illuminate\Http\JsonResponse;

class LeconController extends Controller
{
    public function __construct(
        private readonly LeconService $leconService,
    ) {
    }

    /**
     * Create a lesson in a chapter.
     *
     * POST /api/admin/chapitres/{idChapitre}/lecons
     */
    public function store(StoreLeconRequest $request, int $idChapitre): JsonResponse
    {
        $lecon = $this->leconService->createLecon($idChapitre, $request->validated());

        return response()->json([
            'message' => 'Leçon créée avec succès',
            'lecon' => new LeconResource($lecon),
        ], 201);
    }

    /**
     * List lessons of a chapter.
     *
     * GET /api/admin/chapitres/{idChapitre}/lecons
     */
    public function index(int $idChapitre): JsonResponse
    {
        $lecons = $this->leconService->getLeconsByChapitre($idChapitre);

        return response()->json([
            'lecons' => LeconResource::collection($lecons),
        ], 200);
    }

    /**
     * Get single lesson details.
     *
     * GET /api/admin/lecons/{id}
     */
    public function show(int $id): JsonResponse
    {
        $lecon = $this->leconService->getLeconDetails($id);

        return response()->json([
            'lecon' => new LeconResource($lecon),
        ], 200);
    }

    /**
     * Update a lesson.
     *
     * PUT /api/admin/lecons/{id}
     */
    public function update(UpdateLeconRequest $request, int $id): JsonResponse
    {
        $lecon = $this->leconService->updateLecon($id, $request->validated());

        return response()->json([
            'message' => 'Leçon mise à jour avec succès',
            'lecon' => new LeconResource($lecon),
        ], 200);
    }

    /**
     * Delete a lesson.
     *
     * DELETE /api/admin/lecons/{id}
     */
    public function destroy(int $id): JsonResponse
    {
        $this->leconService->deleteLecon($id);

        return response()->json([
            'message' => 'Leçon supprimée avec succès',
        ], 200);
    }
}
