<?php

namespace App\Http\Controllers\Api\Etudiant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Etudiant\StartCourseChatRequest;
use App\Http\Requests\Etudiant\SendChatMessageRequest;
use App\Http\Resources\Etudiant\ConversationIAResource;
use App\Http\Resources\Etudiant\MessageIAResource;
use App\Services\AI\ChatbotService;
use App\Exceptions\RagServiceException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatbotController extends Controller
{
    public function __construct(
        protected ChatbotService $chatbotService
    ) {}

    /**
     * Démarrer une nouvelle conversation avec le chatbot de cours.
     */
    public function start(StartCourseChatRequest $request): JsonResponse
    {
        $idChapitre = $request->input('idChapitre') ? (int) $request->input('idChapitre') : null;
        $conversation = $this->chatbotService->startConversation($request->user(), $idChapitre);

        // Si un premier message est fourni directement
        $messagesData = null;
        if ($request->filled('message')) {
            try {
                $messagesData = $this->chatbotService->sendMessage(
                    $request->user(),
                    $conversation->idConversation,
                    $request->input('message')
                );
            } catch (RagServiceException) {
                $conversation->delete();
                return $this->ragUnavailable();
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Conversation avec le tuteur de cours démarrée.',
            'data' => [
                'conversation' => new ConversationIAResource($conversation->load(['chapitre.cours', 'messages'])),
                'interaction' => $messagesData ? [
                    'userMessage' => new MessageIAResource($messagesData['userMessage']),
                    'aiMessage' => new MessageIAResource($messagesData['aiMessage']),
                    'sources' => $messagesData['sources'],
                ] : null,
            ],
        ], 201);
    }

    /**
     * Envoyer un message dans une conversation de cours.
     */
    public function sendMessage(SendChatMessageRequest $request, int $id): JsonResponse
    {
        try {
            $interaction = $this->chatbotService->sendMessage(
                $request->user(),
                $id,
                $request->input('message')
            );
        } catch (RagServiceException) {
            return $this->ragUnavailable();
        }

        return response()->json([
            'success' => true,
            'message' => 'Réponse du tuteur pédagogique générée.',
            'data' => [
                'userMessage' => new MessageIAResource($interaction['userMessage']),
                'aiMessage' => new MessageIAResource($interaction['aiMessage']),
                'sources' => $interaction['sources'],
            ],
        ], 200);
    }

    /**
     * Liste des conversations de cours de l'étudiant.
     */
    public function index(Request $request): JsonResponse
    {
        $conversations = $this->chatbotService->getConversations($request->user(), (int) $request->input('per_page', 15));

        return response()->json([
            'success' => true,
            'message' => 'Historique des conversations de cours récupéré.',
            'data' => ConversationIAResource::collection($conversations)->response()->getData(true),
        ]);
    }

    /**
     * Consulter une conversation de cours avec ses messages.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $conversation = $this->chatbotService->getConversationDetails($request->user(), $id);

        return response()->json([
            'success' => true,
            'message' => 'Détails de la conversation récupérés.',
            'data' => new ConversationIAResource($conversation),
        ]);
    }

    /**
     * Clôturer une conversation de cours.
     */
    public function close(Request $request, int $id): JsonResponse
    {
        $conversation = $this->chatbotService->closeConversation($request->user(), $id);

        return response()->json([
            'success' => true,
            'message' => 'Conversation clôturée avec succès.',
            'data' => new ConversationIAResource($conversation),
        ]);
    }

    private function ragUnavailable(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Le tuteur pédagogique est temporairement indisponible. Réessaie plus tard.',
        ], 503);
    }
}
