<?php

namespace Tests\Feature\Rag;

use App\Models\AppartenanceGroupe;
use App\Models\Chapitre;
use App\Models\ConversationIA;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\Lecon;
use App\Models\MessageIA;
use App\Models\Parcours;
use App\Models\Ressource;
use App\Models\Transcription;
use App\Models\Utilisateur;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Support\CreatesPhase4Fixtures;
use Tests\TestCase;

class ChatbotRagIntegrationTest extends TestCase
{
    use CreatesPhase4Fixtures;

    private Utilisateur $student;
    private Cours $course;
    private Chapitre $chapter;
    private Groupe $group;
    private $ragHandler;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.rag.base_url' => 'http://rag.internal:8010',
            'services.rag.token' => 'test-rag-secret',
            'services.rag.timeout' => 3,
        ]);

        $admin = $this->phase4User(['role' => Utilisateur::ROLE_ADMIN]);
        $this->student = $this->phase4User();
        $this->course = $this->phase4Course([
            'idUtilisateurCreateur' => $admin->idUtilisateur,
            'statutCours' => Cours::STATUT_PUBLIE,
        ]);
        $this->chapter = $this->phase4Chapter(['idCours' => $this->course->idCours]);
        $path = Parcours::create([
            'idCours' => $this->course->idCours,
            'nomParcours' => 'Chatbot RAG',
            'statutParcours' => Parcours::STATUT_ACTIF,
        ]);
        $this->group = Groupe::create([
            'idCours' => $this->course->idCours,
            'idParcours' => $path->idParcours,
            'nomGroupe' => 'Groupe Chatbot',
            'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);
        AppartenanceGroupe::create([
            'idUtilisateur' => $this->student->idUtilisateur,
            'idGroupe' => $this->group->idGroupe,
            'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);

        $this->ragHandler = function (ClientRequest $request) {
            return Http::response([
                'answer' => 'Réponse non utilisée sans source.',
                'sources' => [],
                'model' => 'llama3.2:3b',
                'embedding_model' => 'bge-m3',
                'request_id' => data_get($request->data(), 'request_id'),
            ]);
        };
        Http::fake(function (ClientRequest $request) {
            return ($this->ragHandler)($request);
        });
    }

    public function test_course_chat_uses_authorized_scope_and_validates_a_chapter_source(): void
    {
        $conversation = $this->conversation();
        for ($index = 0; $index < 12; $index++) {
            MessageIA::create([
                'idConversation' => $conversation->idConversation,
                'roleMessage' => $index % 2 === 0 ? MessageIA::ROLE_ETUDIANT : MessageIA::ROLE_IA,
                'contenuMessageIA' => 'Historique '.$index,
            ]);
        }

        $capturedPayload = null;
        $this->ragHandler = function (ClientRequest $request) use (&$capturedPayload, $conversation) {
            $capturedPayload = $request->data();
            return Http::response([
                'answer' => 'Réponse fondée sur le chapitre.',
                'sources' => [[
                    'document_id' => 'chapter:'.$conversation->idChapitre,
                    'course_id' => (int) $this->course->idCours,
                    'group_ids' => [(int) $this->group->idGroupe],
                    'chapter_id' => (int) $conversation->idChapitre,
                    'lesson_id' => null,
                    'title' => 'Chapitre source',
                    'document_type' => 'CHAPITRE',
                    'chunk_id' => 'chunk-1',
                    'excerpt' => 'Extrait autorisé.',
                    'score' => 0.91,
                ]],
                'model' => 'llama3.2:3b',
                'embedding_model' => 'bge-m3',
                'request_id' => data_get($capturedPayload, 'request_id'),
            ]);
        };

        $response = $this->actingAs($this->student, 'sanctum')
            ->postJson('/api/student/ai/course-conversations/'.$conversation->idConversation.'/messages', [
                'message' => 'Explique le chapitre.',
                'allowed_course_ids' => [99999],
                'allowed_group_ids' => [99999],
            ]);

        $response->assertOk()
            ->assertJsonPath('data.aiMessage.contenuMessageIA', 'Réponse fondée sur le chapitre.')
            ->assertJsonPath('data.sources.0.document_id', 'chapter:'.$this->chapter->idChapitre)
            ->assertJsonMissingPath('data.sources.0.group_ids');
        $this->assertSame([(int) $this->course->idCours], $capturedPayload['allowed_course_ids']);
        $this->assertSame([(int) $this->group->idGroupe], $capturedPayload['allowed_group_ids']);
        $this->assertSame((int) $this->chapter->idChapitre, $capturedPayload['chapter_id']);
        $this->assertSame('Explique le chapitre.', $capturedPayload['question']);
        $this->assertCount(10, $capturedPayload['history']);
        $this->assertSame('Historique 2', $capturedPayload['history'][0]['content']);
    }

    public function test_start_with_first_message_returns_sources_without_changing_conversation_schema(): void
    {
        $response = $this->actingAs($this->student, 'sanctum')
            ->postJson('/api/student/ai/course-chat', [
                'idChapitre' => $this->chapter->idChapitre,
                'message' => 'Question initiale',
                'group_ids' => [99999],
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.interaction.sources', [])
            ->assertJsonPath('data.interaction.aiMessage.roleMessage', MessageIA::ROLE_IA);
        $this->assertDatabaseHas('conversation_ia', [
            'idUtilisateur' => $this->student->idUtilisateur,
            'idChapitre' => $this->chapter->idChapitre,
            'typeConversation' => ConversationIA::TYPE_CHATBOT_COURS,
        ]);
        $this->assertDatabaseCount('message_ia', 2);
    }

    public function test_transcription_source_is_revalidated_through_its_pedagogical_relations(): void
    {
        $lesson = Lecon::create([
            'idChapitre' => $this->chapter->idChapitre,
            'titreLecon' => 'Leçon transcrite',
            'contenuLecon' => 'Contenu de leçon.',
            'ordreLecon' => 1,
        ]);
        $resource = Ressource::create([
            'idLecon' => $lesson->idLecon,
            'titreRessource' => 'Vidéo de cours',
            'typeRessource' => Ressource::TYPE_VIDEO,
            'cheminFichier' => 'ressources_pedagogiques/video.mp4',
        ]);
        $transcription = Transcription::create([
            'idRessource' => $resource->idRessource,
            'texte' => 'Explication parlée.',
            'langue' => 'fr',
            'statutTranscription' => Transcription::STATUT_TERMINEE,
        ]);
        $conversation = $this->conversation();
        $this->ragHandler = function (ClientRequest $request) use ($lesson, $transcription) {
            return Http::response([
                'answer' => 'Explication issue de la transcription.',
                'sources' => [[
                    'document_id' => 'transcription:'.$transcription->idTranscription,
                    'course_id' => (int) $this->course->idCours,
                    'group_ids' => [(int) $this->group->idGroupe],
                    'chapter_id' => (int) $this->chapter->idChapitre,
                    'lesson_id' => (int) $lesson->idLecon,
                    'title' => 'Transcription — Vidéo de cours',
                    'document_type' => 'TRANSCRIPTION',
                    'chunk_id' => 'chunk-1',
                    'excerpt' => 'Explication parlée.',
                    'score' => 0.92,
                ]],
                'model' => 'llama3.2:3b',
                'embedding_model' => 'bge-m3',
                'request_id' => data_get($request->data(), 'request_id'),
            ]);
        };

        $this->actingAs($this->student, 'sanctum')
            ->postJson('/api/student/ai/course-conversations/'.$conversation->idConversation.'/messages', ['message' => 'Question'])
            ->assertOk()
            ->assertJsonPath('data.sources.0.document_type', 'TRANSCRIPTION')
            ->assertJsonMissingPath('data.sources.0.group_ids');
    }

    public function test_inaccessible_chapter_is_rejected_before_fastapi_is_called(): void
    {
        $otherCourse = $this->phase4Course(['statutCours' => Cours::STATUT_PUBLIE]);
        $otherChapter = $this->phase4Chapter(['idCours' => $otherCourse->idCours]);

        $this->actingAs($this->student, 'sanctum')
            ->postJson('/api/student/ai/course-chat', ['idChapitre' => $otherChapter->idChapitre])
            ->assertForbidden();
        Http::assertNothingSent();
        $this->assertDatabaseMissing('conversation_ia', [
            'idUtilisateur' => $this->student->idUtilisateur,
            'idChapitre' => $otherChapter->idChapitre,
        ]);
    }

    public function test_unauthorized_source_is_rejected_and_never_saved_to_conversation(): void
    {
        $conversation = $this->conversation();
        $this->ragHandler = function (ClientRequest $request) use ($conversation) {
            return Http::response([
                'answer' => 'Réponse fondée sur une source interdite.',
                'sources' => [[
                    'document_id' => 'chapter:'.$conversation->idChapitre,
                    'course_id' => (int) $this->course->idCours,
                    'group_ids' => [99999],
                    'chapter_id' => (int) $conversation->idChapitre,
                    'lesson_id' => null,
                    'title' => 'Source interdite',
                    'document_type' => 'CHAPITRE',
                    'chunk_id' => 'chunk-1',
                    'excerpt' => 'Contenu interdit.',
                    'score' => 0.99,
                ]],
                'model' => 'llama3.2:3b',
                'embedding_model' => 'bge-m3',
                'request_id' => data_get($request->data(), 'request_id'),
            ]);
        };

        $this->actingAs($this->student, 'sanctum')
            ->postJson('/api/student/ai/course-conversations/'.$conversation->idConversation.'/messages', ['message' => 'Question'])
            ->assertStatus(503)
            ->assertJsonMissingPath('data.aiMessage');
        $this->assertDatabaseMissing('message_ia', ['idConversation' => $conversation->idConversation]);
    }

    public function test_fastapi_failure_does_not_save_user_or_ai_messages(): void
    {
        $conversation = $this->conversation();
        $this->ragHandler = fn () => Http::response(['detail' => 'internal token detail'], 401);

        $response = $this->actingAs($this->student, 'sanctum')
            ->postJson('/api/student/ai/course-conversations/'.$conversation->idConversation.'/messages', ['message' => 'Question']);

        $response->assertStatus(503)
            ->assertJsonPath('message', 'Le tuteur pédagogique est temporairement indisponible. Réessaie plus tard.')
            ->assertJsonMissing(['detail' => 'internal token detail']);
        $this->assertDatabaseMissing('message_ia', ['idConversation' => $conversation->idConversation]);
    }

    public function test_failed_first_message_does_not_leave_an_empty_conversation(): void
    {
        $this->ragHandler = fn () => Http::response(['detail' => 'unavailable'], 503);

        $this->actingAs($this->student, 'sanctum')
            ->postJson('/api/student/ai/course-chat', [
                'idChapitre' => $this->chapter->idChapitre,
                'message' => 'Question initiale',
            ])
            ->assertStatus(503);

        $this->assertDatabaseMissing('conversation_ia', [
            'idUtilisateur' => $this->student->idUtilisateur,
            'typeConversation' => ConversationIA::TYPE_CHATBOT_COURS,
        ]);
        $this->assertDatabaseCount('message_ia', 0);
    }

    public function test_no_sources_returns_a_fixed_no_context_answer(): void
    {
        $conversation = $this->conversation();
        $response = $this->actingAs($this->student, 'sanctum')
            ->postJson('/api/student/ai/course-conversations/'.$conversation->idConversation.'/messages', ['message' => 'Question hors sujet']);

        $response->assertOk()
            ->assertJsonPath('data.sources', [])
            ->assertJsonPath('data.aiMessage.contenuMessageIA', 'Je ne trouve pas d’information suffisante dans les cours et ressources auxquels tu as accès pour répondre avec fiabilité.');
    }

    public function test_unauthenticated_student_is_rejected_before_fastapi(): void
    {
        $this->postJson('/api/student/ai/course-chat', ['idChapitre' => $this->chapter->idChapitre])
            ->assertUnauthorized();
        Http::assertNothingSent();
    }

    public function test_another_students_conversation_is_not_sent_to_fastapi(): void
    {
        $otherStudent = $this->phase4User();
        $conversation = ConversationIA::create([
            'idUtilisateur' => $otherStudent->idUtilisateur,
            'idChapitre' => $this->chapter->idChapitre,
            'typeConversation' => ConversationIA::TYPE_CHATBOT_COURS,
        ]);

        $this->actingAs($this->student, 'sanctum')
            ->postJson('/api/student/ai/course-conversations/'.$conversation->idConversation.'/messages', ['message' => 'Question'])
            ->assertNotFound();
        Http::assertNothingSent();
    }

    private function conversation(): ConversationIA
    {
        return ConversationIA::create([
            'idUtilisateur' => $this->student->idUtilisateur,
            'idChapitre' => $this->chapter->idChapitre,
            'typeConversation' => ConversationIA::TYPE_CHATBOT_COURS,
        ]);
    }
}
