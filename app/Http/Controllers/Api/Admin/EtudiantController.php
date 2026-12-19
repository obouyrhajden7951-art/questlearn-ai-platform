<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChangerGroupeRequest;
use App\Http\Requests\Admin\StoreEtudiantRequest;
use App\Http\Requests\Admin\UpdateEtudiantRequest;
use App\Http\Requests\Admin\UpdateStatutEtudiantRequest;
use App\Http\Resources\Admin\AppartenanceResource;
use App\Http\Resources\Admin\EtudiantResource;
use App\Models\Utilisateur;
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

    public function store(StoreEtudiantRequest $request): JsonResponse
    {
        $etudiant = $this->etudiantService->createEtudiant($request->validated());

        return response()->json([
            'message' => 'Étudiant créé avec succès',
            'etudiant' => new EtudiantResource($etudiant),
        ], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['search', 'statut', 'statutCompte', 'idGroupe']);
        $perPage = (int) $request->input('per_page', 15);

        $etudiants = $this->etudiantService->getEtudiants($filters, $perPage);

        return EtudiantResource::collection($etudiants)->response();
    }

    /**
     * Liste des demandes d'inscription et statuts de validation.
     * GET /api/admin/inscriptions
     */
    public function inscriptions(Request $request): JsonResponse
    {
        $filters = $request->only(['search', 'statutCompte']);
        $perPage = (int) $request->input('per_page', 15);

        $inscriptions = $this->etudiantService->getInscriptions($filters, $perPage);

        return EtudiantResource::collection($inscriptions)->response();
    }

    public function show(int $id): JsonResponse
    {
        $etudiant = $this->etudiantService->getEtudiantDetails($id);

        return response()->json([
            'etudiant' => new EtudiantResource($etudiant),
        ], 200);
    }

    public function update(UpdateEtudiantRequest $request, int $id): JsonResponse
    {
        $etudiant = $this->etudiantService->updateEtudiant($id, $request->validated());

        return response()->json([
            'message' => 'Étudiant mis à jour avec succès',
            'etudiant' => new EtudiantResource($etudiant),
        ], 200);
    }

    public function updateStatut(UpdateStatutEtudiantRequest $request, int $id): JsonResponse
    {
        $etudiant = $this->etudiantService->updateStatut(
            $id,
            $request->validated('statutUtilisateur'),
            $request->user()
        );

        return response()->json([
            'message' => 'Statut de l\'étudiant mis à jour avec succès',
            'etudiant' => new EtudiantResource($etudiant),
        ], 200);
    }

    public function valider(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'motif' => ['nullable', 'string', 'max:1000'],
        ]);

        $etudiant = $this->etudiantService->changerStatutCompte(
            $id,
            $request->user(),
            Utilisateur::STATUT_VALIDE,
            $validated['motif'] ?? null
        );

        return response()->json([
            'message' => 'Compte étudiant validé avec succès.',
            'etudiant' => new EtudiantResource($etudiant),
        ], 200);
    }

    public function refuser(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'motif' => ['required', 'string', 'min:3', 'max:1000'],
        ], [
            'motif.required' => 'Un motif est obligatoire pour refuser une demande d\'inscription.',
        ]);

        $etudiant = $this->etudiantService->changerStatutCompte(
            $id,
            $request->user(),
            Utilisateur::STATUT_REFUSE,
            $validated['motif']
        );

        return response()->json([
            'message' => 'Demande d\'inscription refusée.',
            'etudiant' => new EtudiantResource($etudiant),
        ], 200);
    }

    public function suspendre(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'motif' => ['required', 'string', 'min:3', 'max:1000'],
        ], [
            'motif.required' => 'Un motif est obligatoire pour suspendre un compte.',
        ]);

        $etudiant = $this->etudiantService->changerStatutCompte(
            $id,
            $request->user(),
            Utilisateur::STATUT_SUSPENDU,
            $validated['motif']
        );

        return response()->json([
            'message' => 'Compte étudiant suspendu avec succès.',
            'etudiant' => new EtudiantResource($etudiant),
        ], 200);
    }

    public function reactiver(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'motif' => ['nullable', 'string', 'max:1000'],
        ]);

        $etudiant = $this->etudiantService->changerStatutCompte(
            $id,
            $request->user(),
            Utilisateur::STATUT_VALIDE,
            $validated['motif'] ?? 'Réactivation du compte'
        );

        return response()->json([
            'message' => 'Compte étudiant réactivé avec succès.',
            'etudiant' => new EtudiantResource($etudiant),
        ], 200);
    }

    public function decisions(int $id): JsonResponse
    {
        $decisions = $this->etudiantService->getDecisionsCompte($id);

        return response()->json([
            'decisions' => $decisions->map(fn ($d) => [
                'idDecisionCompte' => $d->idDecisionCompte,
                'ancienStatut' => $d->ancienStatut,
                'nouveauStatut' => $d->nouveauStatut,
                'motif' => $d->motif,
                'dateDecision' => $d->dateDecision?->toISOString(),
                'admin' => $d->admin ? [
                    'idUtilisateur' => $d->admin->idUtilisateur,
                    'nomComplet' => trim($d->admin->prenomUtilisateur.' '.$d->admin->nomUtilisateur),
                    'email' => $d->admin->email,
                ] : null,
            ]),
        ], 200);
    }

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
