<?php

namespace App\Http\Controllers\Api\Etudiant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Etudiant\SendChatMessageRequest;
use App\Http\Resources\Etudiant\ConversationIAResource;
use App\Http\Resources\Etudiant\MessageIAResource;
use App\Services\AI\CompanionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompanionController extends Controller
{
    public function __construct(
        protected CompanionService $companionService
    ) {}

    /**
     * Démarrer ou initialiser une session avec le compagnon IA choisi.
     */
    public function start(Request $request): JsonResponse
    {
        $idSalle = $request->input('idSalle') ? (int) $request->input('idSalle') : null;
        $conversation = $this->companionService->startConversation($request->user(), $idSalle);

        return response()->json([
            'success' => true,
            'message' => "Session avec votre compagnon IA démarrée.",
            'data' => new ConversationIAResource($conversation->load(['personnage', 'messages'])),
        ], 201);
    }

    /**
     * Envoyer un message au compagnon IA.
     */
    public function sendMessage(SendChatMessageRequest $request, int $id): JsonResponse
    {
        $interaction = $this->companionService->sendMessage(
            $request->user(),
            $id,
            $request->input('message'),
            $request->input('idDefi') !== null ? (int) $request->input('idDefi') : null,
            (int) $request->input('niveauIndice', 0)
        );

        return response()->json([
            'success' => true,
            'message' => 'Réponse du compagnon générée.',
            'data' => [
                'userMessage' => new MessageIAResource($interaction['userMessage']),
                'aiMessage' => new MessageIAResource($interaction['aiMessage']),
                'sources' => $interaction['sources'],
            ],
        ], 200);
    }

    /**
     * Liste des conversations avec le compagnon.
     */
    public function index(Request $request): JsonResponse
    {
        $conversations = $this->companionService->getConversations($request->user(), (int) $request->input('per_page', 15));

        return response()->json([
            'success' => true,
            'message' => 'Historique des conversations avec le compagnon récupéré.',
            'data' => ConversationIAResource::collection($conversations)->response()->getData(true),
        ]);
    }

    /**
     * Clôturer une conversation avec le compagnon.
     */
    public function close(Request $request, int $id): JsonResponse
    {
        $conversation = $this->companionService->closeConversation($request->user(), $id);

        return response()->json([
            'success' => true,
            'message' => 'Conversation avec le compagnon clôturée.',
            'data' => new ConversationIAResource($conversation),
        ]);
    }

    /**
     * Détails d'une conversation avec le compagnon.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $conversation = $this->companionService->getConversationDetails($request->user(), $id);

        return response()->json([
            'success' => true,
            'message' => 'Détails de la conversation avec le compagnon récupérés.',
            'data' => new ConversationIAResource($conversation),
        ]);
    }
}
