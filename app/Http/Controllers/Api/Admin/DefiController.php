<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDefiRequest;
use App\Http\Requests\Admin\GenerateDefiRequest;
use App\Http\Requests\Admin\UpdateDefiRequest;
use App\Http\Requests\Admin\ValiderDefiRequest;
use App\Http\Resources\Admin\DefiResource;
use App\Exceptions\AIProviderException;
use App\Services\AiDefiGeneratorService;
use App\Services\DefiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

class DefiController extends Controller
{
    public function __construct(
        protected DefiService $defiService,
        protected AiDefiGeneratorService $aiDefiGenerator
    ) {}

    /**
     * Liste des défis.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'idSalle' => ['sometimes', 'integer', 'exists:salle_jeu,idSalle'],
            'typeDefi' => ['sometimes', 'string', 'in:' . implode(',', \App\Models\Defi::TYPES)],
            'statutValidation' => ['sometimes', 'string', 'in:A_VALIDER,VALIDE,REFUSE'],
            'recherche' => ['sometimes', 'string', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);
        $defis = $this->defiService->getDefisList($filters);

        return response()->json([
            'success' => true,
            'message' => 'Liste des défis récupérée avec succès.',
            'data' => DefiResource::collection($defis)->response()->getData(true),
        ]);
    }

    /**
     * Generate and persist a strictly validated QCM draft for admin review.
     */
    public function generate(GenerateDefiRequest $request): JsonResponse
    {
        try {
            $defi = $this->aiDefiGenerator->genererEtEnregistrer($request->validated());
        } catch (AIProviderException $e) {
            Log::warning('La génération IA de défi est indisponible.', ['exception' => $e::class]);

            throw new ServiceUnavailableHttpException(null, 'Le fournisseur IA est momentanément indisponible ou non configuré.');
        }

        return response()->json([
            'success' => true,
            'message' => 'Proposition générée et enregistrée en attente de validation.',
            'data' => new DefiResource($defi),
        ], 201);
    }

    /**
     * Créer un défi pour une salle.
     */
    public function store(StoreDefiRequest $request): JsonResponse
    {
        $defi = $this->defiService->createDefi($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Défi créé avec succès.',
            'data' => new DefiResource($defi),
        ], 201);
    }

    /**
     * Détails complets d'un défi (questions, options, indices).
     */
    public function show(int $id): JsonResponse
    {
        $defi = $this->defiService->getDefiDetails($id);

        return response()->json([
            'success' => true,
            'message' => 'Détails du défi récupérés avec succès.',
            'data' => new DefiResource($defi),
        ]);
    }

    /**
     * Mettre à jour un défi.
     */
    public function update(UpdateDefiRequest $request, int $id): JsonResponse
    {
        $defi = $this->defiService->updateDefi($id, $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Défi mis à jour avec succès.',
            'data' => new DefiResource($defi),
        ]);
    }

    /**
     * Réordonner les défis d'une salle.
     */
    public function reordonner(Request $request, int $idSalle): JsonResponse
    {
        $validated = $request->validate([
            'ordre' => ['required', 'array', 'min:1'],
            'ordre.*' => ['integer', 'min:1'],
        ]);

        $defis = $this->defiService->reordonnerDefis($idSalle, $validated['ordre']);

        return response()->json([
            'success' => true,
            'message' => 'Ordre des défis mis à jour avec succès.',
            'data' => DefiResource::collection($defis),
        ]);
    }

    /**
     * Supprimer un défi.
     */
    public function destroy(int $id): JsonResponse
    {
        $this->defiService->deleteDefi($id);

        return response()->json([
            'success' => true,
            'message' => 'Défi supprimé avec succès.',
        ]);
    }

    public function retirer(Request $request, int $id): JsonResponse
    {
        $defi = $this->defiService->retirerDefi($id, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Défi retiré sans supprimer son historique.',
            'data' => new DefiResource($defi),
        ]);
    }

    public function restaurer(Request $request, int $id): JsonResponse
    {
        $defi = $this->defiService->restaurerDefi($id, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Défi restauré.',
            'data' => new DefiResource($defi),
        ]);
    }

    /**
     * Valider un défi (statut = VALIDE).
     */
    public function valider(Request $request, int $id): JsonResponse
    {
        $defi = $this->defiService->validerDefi($id, $request->user(), 'VALIDE');

        return response()->json([
            'success' => true,
            'message' => 'Défi validé avec succès.',
            'data' => new DefiResource($defi),
        ]);
    }

    /**
     * Refuser un défi (statut = REFUSE).
     */
    public function refuser(Request $request, int $id): JsonResponse
    {
        $defi = $this->defiService->validerDefi($id, $request->user(), 'REFUSE');

        return response()->json([
            'success' => true,
            'message' => 'Défi refusé avec succès.',
            'data' => new DefiResource($defi),
        ]);
    }
}
