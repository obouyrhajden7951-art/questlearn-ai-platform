<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreIndiceRequest;
use App\Http\Resources\Admin\IndiceResource;
use App\Services\IndiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IndiceController extends Controller
{
    public function __construct(
        protected IndiceService $indiceService
    ) {}

    /**
     * Ajouter un indice à un défi.
     */
    public function store(StoreIndiceRequest $request, int $defiId): JsonResponse
    {
        $indice = $this->indiceService->addIndice($defiId, $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Indice ajouté avec succès au défi.',
            'data' => new IndiceResource($indice),
        ], 201);
    }

    /**
     * Modifier un indice.
     */
    public function update(Request $request, int $indiceId): JsonResponse
    {
        $data = $request->validate([
            'contenuIndice' => ['sometimes', 'required', 'string'],
            'ordreIndice' => ['sometimes', 'required', 'integer', 'in:1,2,3'],
        ]);
        $indice = $this->indiceService->updateIndice($indiceId, $data);

        return response()->json([
            'success' => true,
            'message' => 'Indice mis à jour avec succès.',
            'data' => new IndiceResource($indice),
        ]);
    }

    /**
     * Supprimer un indice.
     */
    public function destroy(int $indiceId): JsonResponse
    {
        $this->indiceService->deleteIndice($indiceId);

        return response()->json([
            'success' => true,
            'message' => 'Indice supprimé avec succès.',
        ]);
    }
}
