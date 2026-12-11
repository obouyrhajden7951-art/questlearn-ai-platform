<?php

namespace App\Http\Controllers\Api\Etudiant;

use App\Http\Controllers\Controller;
use App\Services\HintService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HintController extends Controller
{
    public function __construct(
        protected HintService $hintService
    ) {}

    /**
     * Consulter les indices associés à un défi accessible (sans dévoiler le contenu non débloqué).
     */
    public function index(Request $request, int $idDefi): JsonResponse
    {
        $data = $this->hintService->getIndicesPourEtudiant($request->user(), $idDefi);

        return response()->json([
            'success' => true,
            'message' => 'Indices du défi récupérés avec succès.',
            'data' => $data,
        ]);
    }

    /**
     * Utiliser / débloquer un indice pour une tentative en cours.
     */
    public function useHint(Request $request, int $idDefi, int $hintId): JsonResponse
    {
        $utilisation = $this->hintService->utiliserIndice($request->user(), $idDefi, $hintId);

        return response()->json([
            'success' => true,
            'message' => 'Indice consulté avec succès.',
            'data' => [
                'idUtilisation' => $utilisation->idUtilisation,
                'idIndice' => $utilisation->idIndice,
                'idTentative' => $utilisation->idTentative,
                'contenuIndice' => $utilisation->indice->contenuIndice,
                'dateUtilisation' => $utilisation->dateUtilisation,
            ],
        ], 200);
    }
}
