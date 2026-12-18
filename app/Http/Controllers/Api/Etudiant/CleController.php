<?php

namespace App\Http\Controllers\Api\Etudiant;

use App\Http\Controllers\Controller;
use App\Services\CleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CleController extends Controller
{
    public function __construct(protected CleService $cleService) {}

    /** Catalogue des clés et soldes de l'étudiant connecté. */
    public function index(Request $request): JsonResponse
    {
        $cles = $this->cleService->catalogue($request->user());

        return response()->json([
            'success' => true,
            'message' => 'Clés de jeu récupérées avec succès.',
            'soldeTotal' => array_sum(array_column($cles, 'solde')),
            'data' => $cles,
        ]);
    }

    /** Consomme une clé pour déverrouiller une salle ou un défi. */
    public function consommer(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'codeCle' => ['required', 'string', 'max:64'],
            'cibleType' => ['required', 'string', 'in:SALLE,DEFI'],
            'cibleId' => ['required', 'integer', 'min:1'],
        ]);

        $consommation = $this->cleService->consommer(
            $request->user(),
            $validated['codeCle'],
            $validated['cibleType'],
            (int) $validated['cibleId']
        );

        return response()->json([
            'success' => true,
            'message' => 'Clé utilisée : élément déverrouillé.',
            'data' => [
                'idConsommation' => $consommation->idConsommation,
                'cibleType' => $consommation->cibleType,
                'cibleId' => $consommation->cibleId,
                'dateConsommation' => $consommation->dateConsommation?->toIso8601String(),
            ],
        ], 200);
    }
}
