<?php

namespace App\Http\Controllers\Api\Etudiant;

use App\Http\Controllers\Controller;
use App\Services\RecommandationAdaptativeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RecommandationController extends Controller
{
    public function __construct(protected RecommandationAdaptativeService $recommandationService) {}

    /** Recommandations adaptatives (lecture seule) pour l'étudiant connecté. */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'cours' => ['nullable', 'integer', 'min:1'],
        ]);

        $data = $this->recommandationService->pourEtudiant(
            $request->user(),
            isset($validated['cours']) ? (int) $validated['cours'] : null
        );

        return response()->json([
            'success' => true,
            'message' => 'Recommandations adaptatives récupérées.',
            'data' => $data,
        ]);
    }
}
