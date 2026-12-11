<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\AdminTentativeResource;
use App\Models\Tentative;
use App\Services\AdminTentativeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminTentativeController extends Controller
{
    public function __construct(protected AdminTentativeService $tentativeService) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'idUtilisateur' => ['sometimes', 'integer', 'min:1'],
            'idGroupe' => ['sometimes', 'integer', 'min:1'],
            'idDefi' => ['sometimes', 'integer', 'min:1'],
            'statutTentative' => ['sometimes', 'in:' . implode(',', Tentative::STATUTS)],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $tentatives = $this->tentativeService->getHistorique($request->user(), $filters);

        return response()->json([
            'success' => true,
            'message' => 'Historique des tentatives autorisées récupéré.',
            'data' => AdminTentativeResource::collection($tentatives)->response()->getData(true),
        ]);
    }

    public function show(Request $request, int $idTentative): JsonResponse
    {
        $tentative = $this->tentativeService->getDetails($request->user(), $idTentative);

        return response()->json([
            'success' => true,
            'message' => 'Détails de la tentative récupérés.',
            'data' => new AdminTentativeResource($tentative),
        ]);
    }
}
