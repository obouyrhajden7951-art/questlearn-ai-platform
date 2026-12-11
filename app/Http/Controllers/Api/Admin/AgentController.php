<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Agent\RunAgentRequest;
use App\Services\AI\Agent\AgentToolException;
use App\Services\AI\AgentOrchestrator;
use Illuminate\Http\JsonResponse;

/**
 * API de l'Agent IA administrateur (sans état, sans persistance).
 *
 * L'utilisateur, son rôle et le cours ciblé viennent de la session
 * authentifiée et de la validation — jamais d'un rôle, d'un groupe ou
 * d'une liste d'outils fournis par le client.
 */
class AgentController extends Controller
{
    public function __construct(
        protected AgentOrchestrator $orchestrator
    ) {
    }

    public function run(RunAgentRequest $request): JsonResponse
    {
        $validated = $request->validated();

        try {
            $result = $this->orchestrator->run(
                $request->user(),
                (string) $validated['message'],
                $validated['history'] ?? [],
                (int) $validated['cours_id']
            );
        } catch (AgentToolException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Accès refusé à l\'agent IA.',
                'data' => [
                    'error' => [
                        'category' => $e->category,
                        'message' => $e->getMessage(),
                    ],
                ],
            ], 403);
        }

        if (($result['status'] ?? null) === 'error') {
            return response()->json([
                'success' => false,
                'message' => $result['error']['message'] ?? 'Le service IA de l\'agent est momentanément indisponible.',
                'data' => $result,
            ], 503);
        }

        return response()->json([
            'success' => true,
            'message' => 'Réponse de l\'agent générée avec succès.',
            'data' => $result,
        ]);
    }
}
