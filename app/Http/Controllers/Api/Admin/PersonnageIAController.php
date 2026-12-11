<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePersonnageRequest;
use App\Http\Requests\Admin\UpdatePersonnageRequest;
use App\Http\Resources\Admin\PersonnageIAResource;
use App\Services\PersonnageIAService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PersonnageIAController extends Controller
{
    public function __construct(
        protected PersonnageIAService $personnageService
    ) {}

    /**
     * Liste des personnages IA.
     */
    public function index(Request $request): JsonResponse
    {
        $personnages = $this->personnageService->getPersonnages($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Liste des personnages IA récupérée avec succès.',
            'data' => PersonnageIAResource::collection($personnages),
        ]);
    }

    /**
     * Créer un personnage IA.
     */
    public function store(StorePersonnageRequest $request): JsonResponse
    {
        $personnage = $this->personnageService->createPersonnage(
            $request->validated(),
            $request->file('imagePersonnage'),
            $request->file('modele3d'),
            $request->file('animationIdle'),
            $request->file('animationMarche')
        );

        return response()->json([
            'success' => true,
            'message' => 'Personnage IA créé avec succès.',
            'data' => new PersonnageIAResource($personnage),
        ], 201);
    }

    /**
     * Détails d'un personnage IA.
     */
    public function show(int $id): JsonResponse
    {
        $personnage = $this->personnageService->getPersonnageDetails($id);

        return response()->json([
            'success' => true,
            'message' => 'Détails du personnage IA récupérés avec succès.',
            'data' => new PersonnageIAResource($personnage),
        ]);
    }

    /**
     * Modifier un personnage IA.
     */
    public function update(UpdatePersonnageRequest $request, int $id): JsonResponse
    {
        $personnage = $this->personnageService->updatePersonnage(
            $id,
            $request->validated(),
            $request->file('imagePersonnage'),
            $request->file('modele3d'),
            $request->file('animationIdle'),
            $request->file('animationMarche')
        );

        return response()->json([
            'success' => true,
            'message' => 'Personnage IA mis à jour avec succès.',
            'data' => new PersonnageIAResource($personnage),
        ]);
    }

    /**
     * Supprimer un personnage IA.
     */
    public function destroy(int $id): JsonResponse
    {
        $this->personnageService->deletePersonnage($id);

        return response()->json([
            'success' => true,
            'message' => 'Personnage IA supprimé avec succès.',
        ]);
    }
}
