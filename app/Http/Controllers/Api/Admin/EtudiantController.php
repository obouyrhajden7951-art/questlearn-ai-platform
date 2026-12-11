<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChangerGroupeRequest;
use App\Http\Requests\Admin\StoreEtudiantRequest;
use App\Http\Requests\Admin\UpdateEtudiantRequest;
use App\Http\Requests\Admin\UpdateStatutEtudiantRequest;
use App\Http\Resources\Admin\AppartenanceResource;
use App\Http\Resources\Admin\EtudiantResource;
use App\Services\EtudiantService;
use App\Services\GroupeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EtudiantController extends Controller
{
    public function __construct(
        private readonly EtudiantService $etudiantService,
        private readonly GroupeService $groupeService,
    ) {
    }

    /**
     * Create a new student account (ADMIN only).
     *
     * POST /api/admin/etudiants
     */
    public function store(StoreEtudiantRequest $request): JsonResponse
    {
        $etudiant = $this->etudiantService->createEtudiant($request->validated());

        return response()->json([
            'message' => 'Étudiant créé avec succès',
            'etudiant' => new EtudiantResource($etudiant),
        ], 201);
    }

    /**
     * List students with pagination, search, and status filter (ADMIN only).
     *
     * GET /api/admin/etudiants
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['search', 'statut', 'idGroupe']);
        $perPage = (int) $request->input('per_page', 15);

        $etudiants = $this->etudiantService->getEtudiants($filters, $perPage);

        return EtudiantResource::collection($etudiants)->response();
    }

    /**
     * View detailed student profile with group and membership history (ADMIN only).
     *
     * GET /api/admin/etudiants/{id}
     */
    public function show(int $id): JsonResponse
    {
        $etudiant = $this->etudiantService->getEtudiantDetails($id);

        return response()->json([
            'etudiant' => new EtudiantResource($etudiant),
        ], 200);
    }

    /**
     * Update student details (ADMIN only).
     *
     * PUT /api/admin/etudiants/{id}
     */
    public function update(UpdateEtudiantRequest $request, int $id): JsonResponse
    {
        $etudiant = $this->etudiantService->updateEtudiant($id, $request->validated());

        return response()->json([
            'message' => 'Étudiant mis à jour avec succès',
            'etudiant' => new EtudiantResource($etudiant),
        ], 200);
    }

    /**
     * Activate or deactivate a student account (ADMIN only).
     *
     * PATCH /api/admin/etudiants/{id}/statut
     */
    public function updateStatut(UpdateStatutEtudiantRequest $request, int $id): JsonResponse
    {
        $etudiant = $this->etudiantService->updateStatut(
            $id,
            $request->validated('statutUtilisateur')
        );

        return response()->json([
            'message' => 'Statut de l\'étudiant mis à jour avec succès',
            'etudiant' => new EtudiantResource($etudiant),
        ], 200);
    }

    /**
     * Change a student's assigned group (ADMIN only).
     *
     * POST /api/admin/etudiants/{id}/changer-groupe
     */
    public function changerGroupe(ChangerGroupeRequest $request, int $id): JsonResponse
    {
        $appartenance = $this->groupeService->changerGroupe(
            $id,
            (int) $request->validated('idGroupe')
        );

        return response()->json([
            'message' => 'Groupe de l\'étudiant modifié avec succès',
            'appartenance' => new AppartenanceResource($appartenance->load(['groupe', 'utilisateur'])),
        ], 200);
    }
}
