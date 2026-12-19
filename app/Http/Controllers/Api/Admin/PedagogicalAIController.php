<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\DefiResource;
use App\Services\AI\PedagogicalAIGeneratorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PedagogicalAIController extends Controller
{
    public function __construct(
        private readonly PedagogicalAIGeneratorService $generator
    ) {}

    public function capabilities(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->generator->getCapabilities($request->user()),
        ]);
    }

    public function generateActivity(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'idChapitre' => ['required', 'integer', 'exists:chapitre,idChapitre'],
            'idLecon' => ['nullable', 'integer', 'exists:lecon,idLecon'],
            'idSalle' => ['nullable', 'integer', 'exists:salle_jeu,idSalle'],
            'typeActivite' => ['required', 'string', 'in:'.implode(',', PedagogicalAIGeneratorService::SUPPORTED_TYPES)],
            'niveauDifficulte' => ['nullable', 'string', 'in:DEBUTANT,INTERMEDIAIRE,AVANCE,EXPERT'],
            'nombreQuestions' => ['nullable', 'integer', 'between:1,10'],
            'langue' => ['nullable', 'string', 'max:15'],
            'dureeEstimeeMinutes' => ['nullable', 'integer', 'between:3,90'],
            'objectifs' => ['nullable', 'array'],
            'urlVideo' => ['nullable', 'url', 'max:500'],
            'modele' => ['nullable', 'string', 'max:150'],
            'autoPublier' => ['nullable', 'boolean'],
        ]);

        $res = $this->generator->generateActivity($request->user(), $validated);
        if (($res['kind'] ?? '') === 'DEFI' && ! empty($res['defi'])) {
            $res['defi'] = new DefiResource($res['defi']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Activité pédagogique générée en brouillon pour validation administrative.',
            'data' => $res,
        ], 201);
    }

    public function regenerateDefi(Request $request, int $idDefi): JsonResponse
    {
        $validated = $request->validate([
            'niveauDifficulte' => ['nullable', 'string', 'in:DEBUTANT,INTERMEDIAIRE,AVANCE,EXPERT'],
            'nombreQuestions' => ['nullable', 'integer', 'between:1,10'],
            'langue' => ['nullable', 'string', 'max:15'],
            'modele' => ['nullable', 'string', 'max:150'],
        ]);

        $res = $this->generator->regenerateDefi($request->user(), $idDefi, $validated);
        if (($res['kind'] ?? '') === 'DEFI' && ! empty($res['defi'])) {
            $res['defi'] = new DefiResource($res['defi']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Nouvelle version générée (statut A_VALIDER).',
            'data' => $res,
        ]);
    }

    public function history(Request $request): JsonResponse
    {
        $chapitreId = $request->integer('idChapitre') ?: null;

        return response()->json([
            'success' => true,
            'data' => $this->generator->getHistory($chapitreId),
        ]);
    }
}
