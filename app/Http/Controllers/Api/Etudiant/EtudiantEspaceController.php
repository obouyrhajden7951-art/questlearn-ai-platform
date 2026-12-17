<?php

namespace App\Http\Controllers\Api\Etudiant;

use App\Http\Controllers\Controller;
use App\Http\Resources\Etudiant\MonGroupeResource;
use App\Http\Resources\Etudiant\ProfilEtudiantResource;
use App\Services\EtudiantGroupeAccesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EtudiantEspaceController extends Controller
{
    public function __construct(protected EtudiantGroupeAccesService $groupeAccesService) {}

    /**
     * Get current student's active group details, course, parcours, and fellow members.
     *
     * GET /api/etudiant/mon-groupe
     */
    public function monGroupe(Request $request): JsonResponse
    {
        $user = $request->user();

        $groupeActif = $this->groupeAccesService->getGroupeActifCoherent($user);

        if (! $groupeActif) {
            return response()->json([
                'message' => 'Vous n\'êtes actuellement affecté à aucun groupe.',
                'groupe' => null,
            ], 200);
        }

        $groupeActif->load(['etudiantsActifs', 'coursAssocies']);

        return response()->json([
            'groupe' => new MonGroupeResource($groupeActif),
        ], 200);
    }

    /**
     * Liste de tous les groupes actifs de l'étudiant (support multi-groupes).
     * GET /api/etudiant/mes-groupes
     */
    public function mesGroupes(Request $request): JsonResponse
    {
        $groupes = $this->groupeAccesService->getGroupesActifsCoherents($request->user());
        $groupes->load(['etudiantsActifs', 'coursAssocies']);

        return response()->json([
            'groupes' => MonGroupeResource::collection($groupes),
        ], 200);
    }

    /**
     * Get current student's profile information and current group.
     *
     * GET /api/etudiant/profil
     */
    public function profil(Request $request): JsonResponse
    {
        $user = $request->user()->load(['appartenanceActive.groupe.cours', 'appartenanceActive.groupe.parcours']);

        return response()->json([
            'profil' => new ProfilEtudiantResource($user),
        ], 200);
    }
}
