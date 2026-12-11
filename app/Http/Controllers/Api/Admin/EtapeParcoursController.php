<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreEtapeRequest;
use App\Http\Requests\Admin\UpdateEtapeRequest;
use App\Http\Resources\Admin\EtapeParcoursResource;
use App\Services\ParcoursService;
use Illuminate\Http\JsonResponse;

class EtapeParcoursController extends Controller
{
    public function __construct(
        protected ParcoursService $parcoursService
    ) {}

    /**
     * Ajouter une étape (salle) au parcours.
     */
    public function store(StoreEtapeRequest $request, int $parcoursId): JsonResponse
    {
        $etape = $this->parcoursService->ajouterEtape(
            $parcoursId,
            (int) $request->input('idSalle'),
            (int) $request->input('ordreEtapeParcours')
        );

        return response()->json([
            'success' => true,
            'message' => 'Étape ajoutée avec succès au parcours.',
            'data' => new EtapeParcoursResource($etape),
        ], 201);
    }

    /**
     * Modifier l'ordre d'une étape dans le parcours.
     */
    public function updateOrdre(UpdateEtapeRequest $request, int $parcoursId, int $etapeId): JsonResponse
    {
        $etape = $this->parcoursService->modifierOrdreEtape(
            $parcoursId,
            $etapeId,
            (int) $request->input('ordreEtapeParcours')
        );

        return response()->json([
            'success' => true,
            'message' => "Ordre de l'étape mis à jour avec succès.",
            'data' => new EtapeParcoursResource($etape),
        ]);
    }

    /**
     * Retirer une étape du parcours.
     */
    public function destroy(int $parcoursId, int $etapeId): JsonResponse
    {
        $this->parcoursService->retirerEtape($parcoursId, $etapeId);

        return response()->json([
            'success' => true,
            'message' => 'Étape retirée avec succès du parcours.',
        ]);
    }
}
