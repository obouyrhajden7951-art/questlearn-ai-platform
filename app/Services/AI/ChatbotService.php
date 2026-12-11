<?php

namespace App\Services\AI;

use App\Models\ConversationIA;
use App\Models\MessageIA;
use App\Models\Utilisateur;
use App\Models\Chapitre;
use App\Services\Rag\RagCourseChatService;
use App\Services\EtudiantCoursService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class ChatbotService
{
    public function __construct(
        protected RagCourseChatService $ragChatService,
        protected EtudiantCoursService $etudiantCoursService,
    ) {}

    /**
     * Démarrer une nouvelle conversation de cours ou récupérer une conversation active sur le chapitre.
     */
    public function startConversation(Utilisateur $etudiant, ?int $idChapitre): ConversationIA
    {
        // Cohérence conversation_ia (trigger BD) : CHATBOT_COURS exige un chapitre.
        if (! $idChapitre) {
            throw new UnprocessableEntityHttpException("Un chapitre est requis pour démarrer le tuteur de cours. Sélectionnez un chapitre puis réessayez.");
        }

        if ($idChapitre) {
            $chapitre = Chapitre::find($idChapitre);
            if (!$chapitre) {
                throw new NotFoundHttpException("Chapitre non trouvé.");
            }
            $this->etudiantCoursService->verifyCourseAccess((int) $chapitre->idCours, $etudiant);
        }

        return ConversationIA::create([
            'idUtilisateur' => $etudiant->idUtilisateur,
            'idChapitre' => $idChapitre,
            'idPersonnage' => null,
            'typeConversation' => ConversationIA::TYPE_CHATBOT_COURS,
            'dateDebutConversationIA' => now(),
            'dateFinConversationIA' => null,
        ]);
    }

    /**
     * Envoyer un message dans une conversation de cours et recevoir la réponse du tuteur IA.
     */
    public function sendMessage(Utilisateur $etudiant, int $idConversation, string $question): array
    {
        $conversation = $this->resolveOpenConversation($etudiant, $idConversation);
        $history = $this->buildHistory($conversation);

        // FastAPI is called before writes so a timeout or rejected source cannot leave a false answer in history.
        $ragResult = $this->ragChatService->answer($etudiant, $conversation, $question, $history);

        return $this->persistExchange($etudiant, $conversation, $question, $ragResult);
    }

    /**
     * Pré-contrôles du streaming (avant tout envoi d'événement SSE) :
     * conversation ouverte + accès cours vérifiés, historique construit.
     *
     * @return array{conversation: ConversationIA, history: list<array{role: string, content: string}>}
     */
    public function prepareStream(Utilisateur $etudiant, int $idConversation): array
    {
        $conversation = $this->resolveOpenConversation($etudiant, $idConversation);
        $this->ragChatService->assertCanAnswer($etudiant, $conversation);

        return [
            'conversation' => $conversation,
            'history' => $this->buildHistory($conversation),
        ];
    }

    /**
     * Exécute le streaming : les tokens sont relayés via $onEvent au fil de la génération,
     * la persistance n'intervient qu'en cas de succès complet (aucun doublon ni fausse réponse).
     *
     * @param  callable(string, array): void  $onEvent
     */
    public function executeStream(array $prepared, Utilisateur $etudiant, string $question, callable $onEvent): array
    {
        $ragResult = $this->ragChatService->answerStream(
            $etudiant,
            $prepared['conversation'],
            $question,
            $prepared['history'],
            $onEvent
        );

        $result = $this->persistExchange($etudiant, $prepared['conversation'], $question, $ragResult);
        $result['metrics'] = $ragResult['metrics'] ?? [];
        $onEvent('done', $result);

        return $result;
    }

    private function resolveOpenConversation(Utilisateur $etudiant, int $idConversation): ConversationIA
    {
        $conversation = ConversationIA::where('idConversation', $idConversation)
            ->where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('typeConversation', ConversationIA::TYPE_CHATBOT_COURS)
            ->first();

        if (!$conversation) {
            throw new NotFoundHttpException("Conversation de cours non trouvée.");
        }

        if ($conversation->isClosed()) {
            throw new UnprocessableEntityHttpException("Cette conversation est clôturée.");
        }

        return $conversation;
    }

    private function buildHistory(ConversationIA $conversation): array
    {
        return MessageIA::query()
            ->where('idConversation', $conversation->idConversation)
            ->orderByDesc('idMessage')
            ->limit(10)
            ->get()
            ->reverse()
            ->map(static fn (MessageIA $message): array => [
                'role' => $message->roleMessage === MessageIA::ROLE_ETUDIANT ? 'user' : 'assistant',
                'content' => mb_substr((string) $message->contenuMessageIA, 0, 2000),
            ])
            ->values()
            ->all();
    }

    private function persistExchange(Utilisateur $etudiant, ConversationIA $conversation, string $question, array $ragResult): array
    {
        $latestConversation = ConversationIA::query()
            ->where('idConversation', $conversation->idConversation)
            ->where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('typeConversation', ConversationIA::TYPE_CHATBOT_COURS)
            ->first();
        if (! $latestConversation) {
            throw new NotFoundHttpException('Conversation de cours non trouvée.');
        }
        if ($latestConversation->isClosed()) {
            throw new UnprocessableEntityHttpException('Cette conversation a été clôturée pendant le traitement.');
        }

        return DB::transaction(function () use ($latestConversation, $question, $ragResult) {
            $userMsg = MessageIA::create([
                'idConversation' => $latestConversation->idConversation,
                'roleMessage' => MessageIA::ROLE_ETUDIANT,
                'contenuMessageIA' => $question,
                'dateEnvoi' => now(),
            ]);

            $aiMsg = MessageIA::create([
                'idConversation' => $latestConversation->idConversation,
                'roleMessage' => MessageIA::ROLE_IA,
                'contenuMessageIA' => $ragResult['answer'],
                'dateEnvoi' => now(),
            ]);

            return [
                'userMessage' => $userMsg,
                'aiMessage' => $aiMsg,
                'sources' => $ragResult['sources'],
            ];
        });
    }

    /**
     * Liste paginée des conversations de cours de l'étudiant.
     */
    public function getConversations(Utilisateur $etudiant, int $perPage = 15): LengthAwarePaginator
    {
        return ConversationIA::where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('typeConversation', ConversationIA::TYPE_CHATBOT_COURS)
            ->with(['chapitre.cours'])
            ->orderBy('idConversation', 'desc')
            ->paginate($perPage);
    }

    /**
     * Détails complets d'une conversation avec tous ses messages.
     */
    public function getConversationDetails(Utilisateur $etudiant, int $idConversation): ConversationIA
    {
        $conv = ConversationIA::where('idConversation', $idConversation)
            ->where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('typeConversation', ConversationIA::TYPE_CHATBOT_COURS)
            ->with(['chapitre.cours', 'messages'])
            ->first();

        if (!$conv) {
            throw new NotFoundHttpException("Conversation de cours non trouvée.");
        }

        return $conv;
    }

    /**
     * Clôturer une conversation de cours.
     */
    public function closeConversation(Utilisateur $etudiant, int $idConversation): ConversationIA
    {
        $conv = $this->getConversationDetails($etudiant, $idConversation);
        $conv->update(['dateFinConversationIA' => now()]);
        return $conv;
    }
}
