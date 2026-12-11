<?php

namespace Tests\Feature\Etudiant;

use App\Models\AnalyseIA;
use App\Models\AppartenanceGroupe;
use App\Models\Chapitre;
use App\Models\ConversationIA;
use App\Models\Cours;
use App\Models\DifficulteEtudiant;
use App\Models\Groupe;
use App\Models\MaitriseNotion;
use App\Models\MessageIA;
use App\Models\NotionPedagogique;
use App\Models\Parcours;
use App\Models\PersonnageIA;
use App\Models\ChoixPersonnage;
use App\Models\Utilisateur;
use App\Services\AI\AIServiceInterface;
use App\Services\AI\DifficultyTrackingService;
use App\Exceptions\AIProviderException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AIChatbotCompanionTest extends TestCase
{
    use RefreshDatabase;

    protected Utilisateur $etudiant;
    protected Utilisateur $autreEtudiant;
    protected Utilisateur $admin;
    protected Cours $cours;
    protected Chapitre $chapitre;
    protected PersonnageIA $personnage1;
    protected PersonnageIA $personnage2;
    protected NotionPedagogique $notion;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.rag.base_url' => 'http://rag.internal:8010',
            'services.rag.token' => 'test-rag-secret',
            'services.rag.timeout' => 3,
        ]);
        Http::fake(function (ClientRequest $request) {
            return Http::response([
                'answer' => 'Réponse factuelle du service RAG.',
                'sources' => [],
                'model' => 'llama3.2:3b',
                'embedding_model' => 'bge-m3',
                'request_id' => data_get($request->data(), 'request_id'),
            ]);
        });

        $this->admin = Utilisateur::factory()->create(['role' => 'ADMIN', 'statutUtilisateur' => 'ACTIF']);
        $this->etudiant = Utilisateur::factory()->create(['role' => 'ETUDIANT', 'statutUtilisateur' => 'ACTIF']);
        $this->autreEtudiant = Utilisateur::factory()->create(['role' => 'ETUDIANT', 'statutUtilisateur' => 'ACTIF']);

        $this->cours = Cours::factory()->create(['idUtilisateurCreateur' => $this->admin->idUtilisateur, 'statutCours' => 'PUBLIE']);
        $this->chapitre = Chapitre::factory()->create([
            'idCours' => $this->cours->idCours,
            'titreChapitre' => 'Architecture de la Mémoire',
            'ordreChapitre' => 1,
        ]);

        $parcours = Parcours::create(['idCours' => $this->cours->idCours, 'nomParcours' => 'Parcours Phase 8', 'statutParcours' => 'ACTIF']);
        $groupe = Groupe::create(['idCours' => $this->cours->idCours, 'idParcours' => $parcours->idParcours, 'nomGroupe' => 'Groupe IA', 'statutGroupe' => 'ACTIF']);
        AppartenanceGroupe::create(['idUtilisateur' => $this->etudiant->idUtilisateur, 'idGroupe' => $groupe->idGroupe, 'statutAppartenanceGroupe' => 'ACTIF']);

        // Personnages IA
        $this->personnage1 = PersonnageIA::create([
            'nomPersonnageIA' => 'Aria la Sage',
            'typePersonnage' => 'FEMININ',
            'descriptionPersonnageIA' => 'Guide bienveillante et experte.',
            'imagePersonnage' => 'personnages/aria.png',
        ]);

        $this->personnage2 = PersonnageIA::create([
            'nomPersonnageIA' => 'Kaelen l\'Ingénieur',
            'typePersonnage' => 'MASCULIN',
            'descriptionPersonnageIA' => 'Inventeur pragmatique.',
            'imagePersonnage' => 'personnages/kaelen.png',
        ]);

        // Choix de personnage pour $this->etudiant (Phase 4)
        ChoixPersonnage::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idPersonnage' => $this->personnage1->idPersonnage,
        ]);
        $this->etudiant->update(['dateChoixPersonnage' => now()]);

        // Notion pédagogique
        $this->notion = NotionPedagogique::create([
            'idAnalyse' => 1,
            'nomNotion' => 'Mémoire RAM',
            'definition' => 'Mémoire vive volatile d\'un ordinateur.',
            'difficulteEstimee' => 'MOYENNE',
        ]);

        // Mock par défaut pour l'interface IA
        $mockAI = $this->createMock(AIServiceInterface::class);
        $mockAI->method('generateResponse')->willReturn("Explication pédagogique générée par le modèle IA.");
        $this->app->instance(AIServiceInterface::class, $mockAI);
    }

    public function test_1_etudiant_peut_creer_conversation_chatbot_cours(): void
    {
        $response = $this->actingAs($this->etudiant, 'sanctum')->postJson('/api/student/ai/course-chat', [
            'idChapitre' => $this->chapitre->idChapitre,
            'message' => 'Peux-tu m\'expliquer la mémoire cache ?',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.conversation.typeConversation', 'CHATBOT_COURS')
            ->assertJsonPath('data.conversation.idChapitre', $this->chapitre->idChapitre);

        $this->assertDatabaseHas('conversation_ia', [
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'typeConversation' => 'CHATBOT_COURS',
            'idChapitre' => $this->chapitre->idChapitre,
        ]);
    }

    public function test_2_etudiant_peut_creer_conversation_compagnon_jeu_et_4_utilise_personnage_choisi(): void
    {
        $response = $this->actingAs($this->etudiant, 'sanctum')->postJson('/api/student/ai/companion-chat');

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.typeConversation', 'COMPAGNON_JEU')
            ->assertJsonPath('data.idPersonnage', $this->personnage1->idPersonnage);

        $this->assertDatabaseHas('conversation_ia', [
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'typeConversation' => 'COMPAGNON_JEU',
            'idPersonnage' => $this->personnage1->idPersonnage,
        ]);
    }

    public function test_3_conversation_de_cours_liee_au_chapitre(): void
    {
        $response = $this->actingAs($this->etudiant, 'sanctum')->postJson('/api/student/ai/course-chat', [
            'idChapitre' => $this->chapitre->idChapitre,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.conversation.chapitre.titreChapitre', 'Architecture de la Mémoire');
    }

    public function test_5_etudiant_ne_peut_pas_utiliser_personnage_non_choisi(): void
    {
        // Une conversation associée à un autre personnage
        $convAutrePerso = ConversationIA::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idPersonnage' => $this->personnage2->idPersonnage, // Pas son personnage choisi
            'typeConversation' => 'COMPAGNON_JEU',
        ]);

        $response = $this->actingAs($this->etudiant, 'sanctum')->postJson("/api/student/ai/companion-conversations/{$convAutrePerso->idConversation}/messages", [
            'message' => 'Bonjour compagnon !',
        ]);

        $response->assertStatus(422);
    }

    public function test_6_messages_sont_correctement_enregistres(): void
    {
        $conv = ConversationIA::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idChapitre' => $this->chapitre->idChapitre,
            'typeConversation' => 'CHATBOT_COURS',
        ]);

        $response = $this->actingAs($this->etudiant, 'sanctum')->postJson("/api/student/ai/course-conversations/{$conv->idConversation}/messages", [
            'message' => 'Qu\'est-ce qu\'un bus de données ?',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.userMessage.contenuMessageIA', 'Qu\'est-ce qu\'un bus de données ?')
            ->assertJsonPath('data.aiMessage.roleMessage', 'IA');

        $this->assertDatabaseHas('message_ia', [
            'idConversation' => $conv->idConversation,
            'roleMessage' => 'ETUDIANT',
            'contenuMessageIA' => 'Qu\'est-ce qu\'un bus de données ?',
        ]);

        $this->assertDatabaseHas('message_ia', [
            'idConversation' => $conv->idConversation,
            'roleMessage' => 'IA',
        ]);
    }

    public function test_7_historique_accessible_uniquement_au_proprietaire(): void
    {
        $conv = ConversationIA::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idChapitre' => $this->chapitre->idChapitre,
            'typeConversation' => 'CHATBOT_COURS',
        ]);

        // Autre étudiant tente d'accéder à la conversation
        $response = $this->actingAs($this->autreEtudiant, 'sanctum')->getJson("/api/student/ai/course-conversations/{$conv->idConversation}");
        $response->assertStatus(404);
    }

    public function test_8_contexte_pedagogique_correspond_au_chapitre(): void
    {
        $contextService = app(\App\Services\AI\PedagogicalContextService::class);
        $prompt = $contextService->buildCourseChatContext($this->chapitre->idChapitre);

        $this->assertStringContainsString('Architecture de la Mémoire', $prompt);
        $this->assertStringContainsString('le tuteur pédagogique intelligent', $prompt);
    }

    public function test_9_chapitre_inexistant_est_rejete(): void
    {
        $response = $this->actingAs($this->etudiant, 'sanctum')->postJson('/api/student/ai/course-chat', [
            'idChapitre' => 99999, // Inexistant
        ]);

        $response->assertStatus(422);
    }

    public function test_10_indisponibilite_fastapi_est_geree_sans_enregistrer_de_fausse_reponse(): void
    {
        $conv = ConversationIA::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idChapitre' => $this->chapitre->idChapitre,
            'typeConversation' => 'CHATBOT_COURS',
        ]);

        // Le fake HTTP global du setUp (réponse 200) primerait sur tout nouveau
        // Http::fake() : on simule la panne en remplaçant le client RAG par un mock.
        $ragClient = $this->createMock(\App\Services\Rag\RagServiceClient::class);
        $ragClient->method('chat')->willThrowException(new \App\Exceptions\RagServiceException('Service RAG indisponible'));
        $this->app->instance(\App\Services\Rag\RagServiceClient::class, $ragClient);

        $response = $this->actingAs($this->etudiant, 'sanctum')->postJson("/api/student/ai/course-conversations/{$conv->idConversation}/messages", [
            'message' => 'Test panne',
        ]);

        $response->assertStatus(503)
            ->assertJsonPath('success', false)
            ->assertJsonMissingPath('trace');
        $this->assertDatabaseMissing('message_ia', ['idConversation' => $conv->idConversation]);
    }

    public function test_11_cle_api_absente_ne_provoque_pas_de_fausse_reponse(): void
    {
        config(['services.ai.api_key' => '']); // Aucune clé configurée
        $providerService = new \App\Services\AI\AIProviderService();

        $this->expectException(AIProviderException::class);
        $providerService->generateResponse("System prompt", [['role' => 'user', 'content' => 'Test']]);
    }

    public function test_12_difficultes_sont_creees_ou_mises_a_jour_correctement(): void
    {
        $trackingService = app(DifficultyTrackingService::class);

        // 1ère détection
        $d1 = $trackingService->detecterOuMettreAJourDifficulte(
            $this->etudiant,
            $this->notion->idNotion,
            "Confond volatile et non-volatile",
            DifficulteEtudiant::NIVEAU_FAIBLE
        );
        $this->assertEquals(1, $d1->nombreOccurrences);

        // 2ème détection -> Incrémente occurrences
        $d2 = $trackingService->detecterOuMettreAJourDifficulte(
            $this->etudiant,
            $this->notion->idNotion,
            "Échec répété sur la notion",
            DifficulteEtudiant::NIVEAU_ELEVE
        );

        $this->assertEquals(2, $d2->nombreOccurrences);
        $this->assertEquals('ELEVE', $d2->niveauDifficulte);
        $this->assertEquals(1, DifficulteEtudiant::where('idUtilisateur', $this->etudiant->idUtilisateur)->count());
    }

    public function test_13_score_moyen_de_maitrise_est_calcule_correctement(): void
    {
        $trackingService = app(DifficultyTrackingService::class);

        // 1er score : 4.00 -> NON_ACQUISE
        $m1 = $trackingService->updateMaitriseNotion($this->etudiant, $this->notion->idNotion, 4.00);
        $this->assertEquals(4.00, $m1->scoreMoyen);
        $this->assertEquals('NON_ACQUISE', $m1->niveauMaitrise);

        // 2ème score : 10.00 -> Moyenne (4 + 10)/2 = 7.00 -> EN_COURS
        $m2 = $trackingService->updateMaitriseNotion($this->etudiant, $this->notion->idNotion, 10.00);
        $this->assertEquals(7.00, $m2->scoreMoyen);
        $this->assertEquals('EN_COURS', $m2->niveauMaitrise);

        // 3ème score : 9.00 -> Moyenne (7 + 9)/2 = 8.00 -> ACQUISE
        $m3 = $trackingService->updateMaitriseNotion($this->etudiant, $this->notion->idNotion, 9.00);
        $this->assertEquals(8.00, $m3->scoreMoyen);
        $this->assertEquals('ACQUISE', $m3->niveauMaitrise);
    }

    public function test_14_utilisateur_non_autorise_ne_peut_pas_acceder_aux_donnees_administratives(): void
    {
        // Un étudiant tente d'accéder aux routes admin de difficultés
        $response = $this->actingAs($this->etudiant, 'sanctum')->getJson("/api/admin/ai/students/{$this->autreEtudiant->idUtilisateur}/difficulties");
        $response->assertStatus(403);

        // Un admin peut accéder
        $responseAdmin = $this->actingAs($this->admin, 'sanctum')->getJson("/api/admin/ai/students/{$this->etudiant->idUtilisateur}/difficulties");
        $responseAdmin->assertStatus(200);
    }

    public function test_15_course_chat_sans_chapitre_est_refuse_en_422_sans_creer_de_conversation(): void
    {
        // Règle BD (trigger conversation_ia) : CHATBOT_COURS exige idChapitre.
        // L'API doit répondre 422 propre plutôt qu'une erreur SQL 45000 (500).
        $response = $this->actingAs($this->etudiant, 'sanctum')->postJson('/api/student/ai/course-chat', [
            'message' => 'Bonjour sans chapitre',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['idChapitre']);

        $this->assertDatabaseMissing('conversation_ia', [
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'typeConversation' => 'CHATBOT_COURS',
        ]);
    }

    public function test_16_conversation_resource_handles_null_chapter_relation(): void
    {
        // COMPAGNON_JEU : idChapitre NULL par conception ; la ressource ne doit pas planter.
        $conversation = ConversationIA::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idChapitre' => null,
            'idPersonnage' => $this->personnage1->idPersonnage,
            'typeConversation' => 'COMPAGNON_JEU',
        ]);
        $conversation->setRelation('chapitre', null);
        $conversation->setRelation('personnage', null);

        $data = (new \App\Http\Resources\Etudiant\ConversationIAResource($conversation))->resolve();

        $this->assertNull($data['chapitre'] ?? null);
    }
}
