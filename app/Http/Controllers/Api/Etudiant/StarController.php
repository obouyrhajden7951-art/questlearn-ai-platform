<?php

namespace App\Http\Controllers\Api\Etudiant;

use App\Http\Controllers\Controller;
use App\Http\Resources\Etudiant\TransactionEtoileResource;
use App\Services\StarService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StarController extends Controller
{
    public function __construct(
        protected StarService $starService
    ) {}

    /**
     * Solde actuel d'étoiles de l'étudiant connecté (initialise les 5 étoiles si nécessaire).
     */
    public function getStars(Request $request): JsonResponse
    {
        $solde = $this->starService->initialiserEtoiles($request->user());

        return response()->json([
            'success' => true,
            'message' => 'Solde d\'étoiles récupéré avec succès.',
            'data' => [
                'soldeEtoiles' => $solde,
            ],
        ]);
    }

    /**
     * Historique des transactions d'étoiles.
     */
    public function getHistory(Request $request): JsonResponse
    {
        $transactions = $this->starService->getHistorique($request->user(), (int) $request->input('per_page', 15));

        return response()->json([
            'success' => true,
            'message' => 'Historique des transactions d\'étoiles récupéré avec succès.',
            'data' => TransactionEtoileResource::collection($transactions)->response()->getData(true),
        ]);
    }
}
