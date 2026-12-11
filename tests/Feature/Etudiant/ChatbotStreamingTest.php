<?php

namespace Tests\Feature\Etudiant;

use App\Models\AppartenanceGroupe;
use App\Models\Chapitre;
use App\Models\ConversationIA;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\Parcours;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Streaming chatbot (P0/P1) — SSE Laravel → FastAPI → Ollama.
 * Le service RAG est simulé par Http::fake diffusant des événements SSE ;
 * les contrôles d'accès, la validation des sources et la persistance sont réels.
 */
class ChatbotStreamingTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $etudiant;
    private Cours $cours;
    private ConversationIA $conversation;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = Utilisateur::factory()->create(['role' => 'ADMIN', 'statutUtilisateur' => 1]);
        $this->etudiant = Utilisateur::factory()->create(['role' => 'ETUDIANT', 'statutUtilisateur' => 1]);

        $this->cours = Cours::factory()->create([
            'idUtilisateurCreateur' => $admin->idUtilisateur,
            'statutCours' => 'PUBLIE',
        ]);
        $chapitre = Chapitre::factory()->create([
            'idCours' => $this->cours->idCours,
            'titreChapitre' => 'Chapitre streaming',
            'ordreChapitre' => 1,
        ]);

        $parcours = Parcours::create([
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Parcours streaming',
            'statutParcours' => 'ACTIF',
        ]);
        $groupe = Groupe::create([
            'idCours' => $this->cours->idCours,
            'idParcours' => $parcours->idParcours,
            'nomGroupe' => 'Groupe streaming',
            'statutGroupe' => 'ACTIF',
        ]);
        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idGroupe' => $groupe->idGroupe,
            'statutAppartenanceGroupe' => 'ACTIF',
        ]);

        $this->conversation = ConversationIA::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idChapitre' => $chapitre->idChapitre,
            'typeConversation' => 'CHATBOT_COURS',
        ]);
    }

    private function fakeRagStream(string $sseBody): void
    {
        Http::fake([
            '*/v1/chat/stream' => Http::response($sseBody, 200, ['Content-Type' => 'text/event-stream']),
        ]);
    }

    public function test_streaming_relays_tokens_and_persists_exchange(): void
    {
        $source = [
            'document_id' => 'course:'.$this->cours->idCours,
            'course_id' => $this->cours->idCours,
            'group_ids' => [1],
            'chapter_id' => null,
            'lesson_id' => null,
            'title' => 'Cours streaming',
            'document_type' => 'COURS',
            'excerpt' => 'Extrait de cours.',
            'chunk_id' => 'chunk:1',
            'score' => 0.9,
        ];
        // Le groupe réel de l'étudiant doit être dans group_ids : on le récupère via l'appartenance.
        $source['group_ids'] = [Groupe::first()->idGroupe];

        $sse = 'data: '.json_encode(['type' => 'sources', 'sources' => [$source]])."\n\n"
            .'data: '.json_encode(['type' => 'token', 'content' => 'Bonjour '])."\n\n"
            .'data: '.json_encode(['type' => 'token', 'content' => 'le monde'])."\n\n"
            .'data: '.json_encode(['type' => 'done', 'eval_count' => 42, 'eval_duration_s' => 10.5, 'done_reason' => 'stop'])."\n\n";

        $this->fakeRagStream($sse);

        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/etudiant/ai/course-conversations/{$this->conversation->idConversation}/messages/stream", [
                'message' => 'Bonjour le tuteur',
            ]);

        $response->assertOk();
        $content = $response->streamedContent();
        $this->assertStringContainsString('"type":"token"', $content);
        $this->assertStringContainsString('Bonjour ', $content);
        $this->assertStringContainsString('"type":"done"', $content);
        $this->assertStringContainsString('Bonjour le monde', $content);

        $this->assertDatabaseHas('message_ia', [
            'idConversation' => $this->conversation->idConversation,
            'roleMessage' => 'ETUDIANT',
            'contenuMessageIA' => 'Bonjour le tuteur',
        ]);
        $this->assertDatabaseHas('message_ia', [
            'idConversation' => $this->conversation->idConversation,
            'roleMessage' => 'IA',
            'contenuMessageIA' => 'Bonjour le monde',
        ]);
    }

    public function test_streaming_error_event_persists_nothing(): void
    {
        $this->fakeRagStream(
            'data: '.json_encode(['type' => 'error', 'message' => 'Ollama indisponible', 'retryable' => true])."\n\n"
        );

        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/etudiant/ai/course-conversations/{$this->conversation->idConversation}/messages/stream", [
                'message' => 'Question qui échoue',
            ]);

        $response->assertOk();
        $this->assertStringContainsString('"type":"error"', $response->streamedContent());
        $this->assertDatabaseMissing('message_ia', [
            'idConversation' => $this->conversation->idConversation,
        ]);
    }

    public function test_streaming_refuses_conversation_of_another_student_before_streaming(): void
    {
        Http::fake();
        $autre = Utilisateur::factory()->create(['role' => 'ETUDIANT', 'statutUtilisateur' => 1]);

        $this->actingAs($autre, 'sanctum')
            ->postJson("/api/etudiant/ai/course-conversations/{$this->conversation->idConversation}/messages/stream", [
                'message' => 'Intrusion',
            ])
            ->assertStatus(404);
    }
}
