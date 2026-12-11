<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCoursRequest;
use App\Http\Requests\Admin\UpdateCoursRequest;
use App\Http\Resources\Admin\CoursDetailResource;
use App\Http\Resources\Admin\CoursResource;
use App\Services\CoursService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CoursController extends Controller
{
    public function __construct(
        private readonly CoursService $coursService,
    ) {
    }

    /**
     * Create a new course (initial status: BROUILLON).
     *
     * POST /api/admin/cours
     */
    public function store(StoreCoursRequest $request): JsonResponse
    {
        $adminId = $request->user()->idUtilisateur;
        $cours = $this->coursService->createCours($request->validated(), $adminId);

        return response()->json([
            'message' => 'Cours créé avec succès',
            'cours' => new CoursResource($cours->load('createur')),
        ], 201);
    }

    /**
     * List courses with pagination, search, and status filter.
     *
     * GET /api/admin/cours
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['search', 'statut']);
        $perPage = (int) $request->input('per_page', 15);

        $cours = $this->coursService->getCoursAdmin($filters, $perPage);

        return CoursResource::collection($cours)->response();
    }

    /**
     * View detailed course information.
     *
     * GET /api/admin/cours/{id}
     */
    public function show(int $id): JsonResponse
    {
        $cours = $this->coursService->getCoursDetailsAdmin($id);

        return response()->json([
            'cours' => new CoursDetailResource($cours),
        ], 200);
    }

    /**
     * Update course title and description.
     *
     * PUT /api/admin/cours/{id}
     */
    public function update(UpdateCoursRequest $request, int $id): JsonResponse
    {
        $cours = $this->coursService->updateCours($id, $request->validated());

        return response()->json([
            'message' => 'Cours mis à jour avec succès',
            'cours' => new CoursResource($cours),
        ], 200);
    }

    /**
     * Publish a course.
     *
     * PATCH /api/admin/cours/{id}/publier
     */
    public function publier(int $id): JsonResponse
    {
        $cours = $this->coursService->publierCours($id);

        return response()->json([
            'message' => 'Cours publié avec succès',
            'cours' => new CoursResource($cours),
        ], 200);
    }

    /**
     * Archive a course.
     *
     * PATCH /api/admin/cours/{id}/archiver
     */
    public function archiver(int $id): JsonResponse
    {
        $cours = $this->coursService->archiverCours($id);

        return response()->json([
            'message' => 'Cours archivé avec succès',
            'cours' => new CoursResource($cours),
        ], 200);
    }
}
