<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AffecterEtudiantRequest;
use App\Http\Requests\Admin\StoreGroupeRequest;
use App\Http\Requests\Admin\UpdateGroupeRequest;
use App\Http\Resources\Admin\AppartenanceResource;
use App\Http\Resources\Admin\GroupeResource;
use App\Services\GroupeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GroupeController extends Controller
{
    public function __construct(
        private readonly GroupeService $groupeService,
    ) {
    }

    /**
     * Create a new group (ADMIN only).
     *
     * POST /api/admin/groupes
     */
    public function store(StoreGroupeRequest $request): JsonResponse
    {
        $groupe = $this->groupeService->createGroupe($request->validated());

        return response()->json([
            'message' => 'Groupe créé avec succès',
            'groupe' => new GroupeResource($groupe->load(['cours', 'parcours'])),
        ], 201);
    }

    /**
     * List all groups with cours, parcours, and student count (ADMIN only).
     *
     * GET /api/admin/groupes
     */
    public function index(Request $request): JsonResponse
    {
        $groupes = $this->groupeService->getGroupes();

        return response()->json([
            'groupes' => GroupeResource::collection($groupes),
        ], 200);
    }

    /**
     * Detailed view of a group with active students (ADMIN only).
     *
     * GET /api/admin/groupes/{id}
     */
    public function show(int $id): JsonResponse
    {
        $groupe = $this->groupeService->getGroupeDetails($id);

        return response()->json([
            'groupe' => new GroupeResource($groupe),
        ], 200);
    }

    /**
     * Update an existing group (ADMIN only).
     *
     * PUT /api/admin/groupes/{id}
     */
    public function update(UpdateGroupeRequest $request, int $id): JsonResponse
    {
        $groupe = $this->groupeService->updateGroupe($id, $request->validated());

        return response()->json([
            'message' => 'Groupe mis à jour avec succès',
            'groupe' => new GroupeResource($groupe),
        ], 200);
    }

    /**
     * Assign a student to a group (ADMIN only).
     *
     * POST /api/admin/groupes/{idGroupe}/etudiants
     */
    public function affecterEtudiant(AffecterEtudiantRequest $request, int $idGroupe): JsonResponse
    {
        $appartenance = $this->groupeService->affecterEtudiant(
            $idGroupe,
            (int) $request->validated('idUtilisateur')
        );

        return response()->json([
            'message' => 'Étudiant affecté au groupe avec succès',
            'appartenance' => new AppartenanceResource($appartenance->load(['groupe', 'utilisateur'])),
        ], 201);
    }

    /**
     * Remove a student from a group (preserves history, sets dateFin and TERMINE).
     *
     * DELETE /api/admin/groupes/{idGroupe}/etudiants/{idUtilisateur}
     */
    public function retirerEtudiant(int $idGroupe, int $idUtilisateur): JsonResponse
    {
        $appartenance = $this->groupeService->retirerEtudiant($idGroupe, $idUtilisateur);

        return response()->json([
            'message' => 'Étudiant retiré du groupe avec succès (historique conservé)',
            'appartenance' => new AppartenanceResource($appartenance->load(['groupe', 'utilisateur'])),
        ], 200);
    }

    /**
     * Alternative REST endpoint for changing a student's group:
     *
     * PUT /api/admin/groupes/{idGroupe}/etudiants/{idUtilisateur}
     */
    public function changerEtudiantGroupe(Request $request, int $idGroupe, int $idUtilisateur): JsonResponse
    {
        $appartenance = $this->groupeService->changerGroupe($idUtilisateur, $idGroupe);

        return response()->json([
            'message' => 'Étudiant réaffecté au groupe avec succès',
            'appartenance' => new AppartenanceResource($appartenance->load(['groupe', 'utilisateur'])),
        ], 200);
    }
}
