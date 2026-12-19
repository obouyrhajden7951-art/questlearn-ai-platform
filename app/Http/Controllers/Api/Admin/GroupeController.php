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

    public function store(StoreGroupeRequest $request): JsonResponse
    {
        $groupe = $this->groupeService->createGroupe($request->validated());

        return response()->json([
            'message' => 'Groupe créé avec succès',
            'groupe' => new GroupeResource($groupe->load(['cours', 'parcours', 'coursAssocies'])),
        ], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $groupes = $this->groupeService->getGroupes();

        return response()->json([
            'groupes' => GroupeResource::collection($groupes),
        ], 200);
    }

    public function show(int $id): JsonResponse
    {
        $groupe = $this->groupeService->getGroupeDetails($id);

        return response()->json([
            'groupe' => new GroupeResource($groupe),
        ], 200);
    }

    public function update(UpdateGroupeRequest $request, int $id): JsonResponse
    {
        $groupe = $this->groupeService->updateGroupe($id, $request->validated());

        return response()->json([
            'message' => 'Groupe mis à jour avec succès',
            'groupe' => new GroupeResource($groupe),
        ], 200);
    }

    public function archiver(int $id): JsonResponse
    {
        $groupe = $this->groupeService->archiverGroupe($id);

        return response()->json([
            'message' => 'Groupe archivé avec succès.',
            'groupe' => new GroupeResource($groupe),
        ], 200);
    }

    public function coursAssocies(int $id): JsonResponse
    {
        $groupe = $this->groupeService->getGroupeDetails($id);

        return response()->json([
            'cours' => $groupe->coursAssocies->map(fn ($c) => [
                'idCours' => $c->idCours,
                'titreCours' => $c->titreCours,
                'statutCours' => $c->statutCours,
                'estPrincipal' => (bool) ($c->pivot?->estPrincipal ?? false),
                'dateAssociation' => $c->pivot?->dateAssociation,
            ])->values(),
        ], 200);
    }

    public function associerCours(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'coursIds' => ['required', 'array', 'min:1'],
            'coursIds.*' => ['integer', 'exists:cours,idCours'],
        ]);

        $groupe = $this->groupeService->associerCours($id, $validated['coursIds']);

        return response()->json([
            'message' => 'Cours associés au groupe avec succès.',
            'groupe' => new GroupeResource($groupe),
        ], 200);
    }

    public function retirerCours(int $idGroupe, int $idCours): JsonResponse
    {
        $groupe = $this->groupeService->retirerCours($idGroupe, $idCours);

        return response()->json([
            'message' => 'Cours retiré du groupe avec succès.',
            'groupe' => new GroupeResource($groupe),
        ], 200);
    }

    public function etudiants(int $id): JsonResponse
    {
        $groupe = $this->groupeService->getGroupeDetails($id);

        return response()->json([
            'etudiantsActifs' => $groupe->etudiantsActifs->map(fn ($u) => [
                'idUtilisateur' => $u->idUtilisateur,
                'nomUtilisateur' => $u->nomUtilisateur,
                'prenomUtilisateur' => $u->prenomUtilisateur,
                'email' => $u->email,
                'statutCompte' => $u->statutCompte,
                'dateDebut' => $u->pivot?->dateDebutAppartenanceGroupe,
            ])->values(),
            'historique' => AppartenanceResource::collection($groupe->appartenances),
        ], 200);
    }

    public function progressions(int $id): JsonResponse
    {
        return response()->json([
            'progressions' => $this->groupeService->getProgressionsEtudiants($id),
        ], 200);
    }

    public function statistiques(int $id): JsonResponse
    {
        return response()->json([
            'statistiques' => $this->groupeService->getStatistiquesGroupe($id),
        ], 200);
    }

    public function affecterEtudiant(AffecterEtudiantRequest $request, int $idGroupe): JsonResponse
    {
        $allowMulti = (bool) $request->validated('autoriserMultiGroupes', false);
        $appartenance = $this->groupeService->affecterEtudiant(
            $idGroupe,
            (int) $request->validated('idUtilisateur'),
            $allowMulti
        );

        return response()->json([
            'message' => 'Étudiant affecté au groupe avec succès',
            'appartenance' => new AppartenanceResource($appartenance->load(['groupe', 'utilisateur'])),
        ], 201);
    }

    public function retirerEtudiant(int $idGroupe, int $idUtilisateur): JsonResponse
    {
        $appartenance = $this->groupeService->retirerEtudiant($idGroupe, $idUtilisateur);

        return response()->json([
            'message' => 'Étudiant retiré du groupe avec succès (historique conservé)',
            'appartenance' => new AppartenanceResource($appartenance->load(['groupe', 'utilisateur'])),
        ], 200);
    }

    public function changerEtudiantGroupe(Request $request, int $idGroupe, int $idUtilisateur): JsonResponse
    {
        $appartenance = $this->groupeService->changerGroupe($idUtilisateur, $idGroupe);

        return response()->json([
            'message' => 'Étudiant réaffecté au groupe avec succès',
            'appartenance' => new AppartenanceResource($appartenance->load(['groupe', 'utilisateur'])),
        ], 200);
    }
}
