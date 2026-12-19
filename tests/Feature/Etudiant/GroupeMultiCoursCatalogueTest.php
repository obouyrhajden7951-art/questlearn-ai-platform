<?php

namespace Tests\Feature\Etudiant;

use App\Models\AppartenanceGroupe;
use App\Models\Chapitre;
use App\Models\ConversationIA;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\Lecon;
use App\Models\Parcours;
use App\Models\ResultatPositionnement;
use App\Models\TestPositionnement;
use App\Models\Utilisateur;
use App\Services\Rag\RagCourseChatService;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Groupe multi-cours (pivot groupe_cours) + catalogue visible par tous
 * les étudiants (lecture réservée au groupe) + compte en attente de
 * validation admin (affectation à un groupe puis activation).
 */
class GroupeMultiCoursCatalogueTest extends TestCase
{
    private Utilisateur $admin;
    private Utilisateur $etudiant;
    private Cours $coursA;
    private Cours $coursB;
    private Cours $coursC;
    private Cours $coursBrouillon;
    private Groupe $groupe;
    private Parcours $parcoursA;
    private Chapitre $chapitreA;
    private Chapitre $chapitreB;
    private Chapitre $chapitreC;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin', 'prenomUtilisateur' => 'Multi',
            'email' => 'admin.multi@questlearn.ai', 'motDePasse' => 'AdminSecret123',
            'role' => Utilisateur::ROLE_ADMIN, 'statutUtilisateur' => 1,
        ]);
        $this->etudiant = Utilisateur::create([
            'nomUtilisateur' => 'Etudiant', 'prenomUtilisateur' => 'Multi',
            'email' => 'etudiant.multi@questlearn.ai', 'motDePasse' => 'StudentSecret123',
            'role' => Utilisateur::ROLE_ETUDIANT, 'statutUtilisateur' => 1,
        ]);

        $make = fn (string $titre, string $statut) => Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => $titre,
            'statutCours' => $statut,
        ]);
        $this->coursA = $make('Cours A principal', Cours::STATUT_PUBLIE);
        $this->coursB = $make('Cours B pivot', Cours::STATUT_PUBLIE);
        $this->coursC = $make('Cours C autre groupe', Cours::STATUT_PUBLIE);
        $this->coursBrouillon = $make('Cours D brouillon', Cours::STATUT_BROUILLON);

        $this->parcoursA = Parcours::create([
            'idCours' => $this->coursA->idCours,
            'nomParcours' => 'Parcours A',
            'statutParcours' => Parcours::STATUT_ACTIF,
        ]);

        $this->groupe = Groupe::create([
            'idCours' => $this->coursA->idCours,
            'idParcours' => $this->parcoursA->idParcours,
            'nomGroupe' => 'Groupe multi',
            'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);
        // Pivot multi-cours : le groupe lit aussi le cours B.
        $this->groupe->coursAssocies()->attach([$this->coursA->idCours, $this->coursB->idCours]);

        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idGroupe' => $this->groupe->idGroupe,
            'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);

        // Verrou de positionnement (par cours + groupe) : test publié et
        // résultat de l'étudiant pour les cours A et B uniquement.
        foreach ([$this->coursA, $this->coursB] as $cours) {
            $test = TestPositionnement::create([
                'idGroupe' => $this->groupe->idGroupe,
                'idCours' => $cours->idCours,
                'titreTestPositionnement' => 'Positionnement '.$cours->titreCours,
                'dureeMinutes' => 10,
                'statutTestPositionnement' => TestPositionnement::STATUT_PUBLIE,
            ]);
            ResultatPositionnement::create([
                'idUtilisateur' => $this->etudiant->idUtilisateur,
                'idTest' => $test->idTest,
                'scoreResultatPositionnement' => 10,
                'niveauEstime' => ResultatPositionnement::NIVEAU_AVANCE,
                'datePassage' => now(),
            ]);
        }

        $makeChapter = fn (Cours $cours, string $titre) => Chapitre::create([
            'idCours' => $cours->idCours,
            'titreChapitre' => $titre,
            'ordreChapitre' => 1,
        ]);
        $this->chapitreA = $makeChapter($this->coursA, 'Chapitre A');
        $this->chapitreB = $makeChapter($this->coursB, 'Chapitre B');
        $this->chapitreC = $makeChapter($this->coursC, 'Chapitre C');
    }

    private function leconOf(Chapitre $chapitre): Lecon
    {
        return Lecon::create([
            'idChapitre' => $chapitre->idChapitre,
            'titreLecon' => 'Leçon '.$chapitre->titreChapitre,
            'contenuLecon' => 'Contenu',
            'ordreLecon' => 1,
        ]);
    }

    public function test_catalogue_shows_all_published_courses_with_access_flags(): void
    {
        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/etudiant/cours/catalogue');

        $response->assertStatus(200);

        $byId = collect($response->json('cours'))->keyBy('idCours');
        $this->assertTrue($byId[$this->coursA->idCours]['estAccessible']);
        $this->assertTrue($byId[$this->coursB->idCours]['estAccessible']);
        $this->assertFalse($byId[$this->coursC->idCours]['estAccessible']);
        $this->assertArrayNotHasKey($this->coursBrouillon->idCours, $byId);
    }

    public function test_accessible_courses_include_pivot_course_only(): void
    {
        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/etudiant/cours');

        $response->assertStatus(200);
        $ids = collect($response->json('cours'))->pluck('idCours')->all();
        $this->assertContains($this->coursA->idCours, $ids);
        $this->assertContains($this->coursB->idCours, $ids);
        $this->assertNotContains($this->coursC->idCours, $ids);
    }

    public function test_student_reads_pivot_course_but_not_other_group_course(): void
    {
        $leconB = $this->leconOf($this->chapitreB);
        $leconC = $this->leconOf($this->chapitreC);

        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson("/api/etudiant/lecons/{$leconB->idLecon}")
            ->assertStatus(200);

        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson("/api/etudiant/lecons/{$leconC->idLecon}")
            ->assertStatus(403);

        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson("/api/etudiant/cours/{$this->coursC->idCours}")
            ->assertStatus(403);
    }

    public function test_chat_scope_includes_pivot_course(): void
    {
        config([
            'services.rag.base_url' => 'http://rag.internal:8010',
            'services.rag.token' => 'test-rag-secret',
            'services.rag.timeout' => 3,
        ]);

        $captured = null;
        Http::fake(function (ClientRequest $request) use (&$captured) {
            $captured = $request->data();

            return Http::response([
                'answer' => 'Réponse multi-cours.',
                'sources' => [[
                    'document_id' => 'chapter:'.$this->chapitreB->idChapitre,
                    'course_id' => $this->coursB->idCours,
                    'group_ids' => [$this->groupe->idGroupe],
                    'chapter_id' => $this->chapitreB->idChapitre,
                    'lesson_id' => null,
                    'title' => 'Chapitre B',
                    'document_type' => 'CHAPITRE',
                    'chunk_id' => 'chunk-1',
                    'excerpt' => 'Extrait du cours pivot.',
                    'score' => 0.9,
                ]],
                'model' => 'llama3.2:3b',
                'embedding_model' => 'bge-m3',
                'request_id' => $captured['request_id'] ?? 'test',
            ]);
        });

        $conversation = ConversationIA::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idChapitre' => $this->chapitreB->idChapitre,
            'typeConversation' => ConversationIA::TYPE_CHATBOT_COURS,
        ]);

        $result = app(RagCourseChatService::class)->answer(
            $this->etudiant, $conversation, 'Question sur le cours B', []
        );

        $this->assertSame('Réponse multi-cours.', $result['answer']);
        $this->assertContains($this->coursA->idCours, $captured['allowed_course_ids']);
        $this->assertContains($this->coursB->idCours, $captured['allowed_course_ids']);
        $this->assertNotContains($this->coursC->idCours, $captured['allowed_course_ids']);
    }

    public function test_registered_account_waits_for_group_assignment_then_activation(): void
    {
        $this->postJson('/api/auth/register', [
            'nomUtilisateur' => 'Nouveau',
            'prenomUtilisateur' => 'Etudiant',
            'email' => 'nouveau.multi@questlearn.ai',
            'motDePasse' => 'StrongPassword123',
        ])->assertStatus(201);

        $nouveau = Utilisateur::where('email', 'nouveau.multi@questlearn.ai')->firstOrFail();
        $this->assertFalse($nouveau->isActive());

        // Connexion refusée tant que le compte est en attente.
        $this->postJson('/api/auth/login', [
            'email' => 'nouveau.multi@questlearn.ai',
            'motDePasse' => 'StrongPassword123',
        ])->assertStatus(403);

        // Activation sans groupe : refusée.
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/admin/etudiants/{$nouveau->idUtilisateur}/statut", [
                'statutUtilisateur' => 1,
            ])
            ->assertStatus(422);

        // Affectation au groupe puis activation : acceptées.
        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/groupes/{$this->groupe->idGroupe}/etudiants", [
                'idUtilisateur' => $nouveau->idUtilisateur,
            ])
            ->assertStatus(201);

        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/admin/etudiants/{$nouveau->idUtilisateur}/statut", [
                'statutUtilisateur' => 1,
            ])
            ->assertStatus(200)
            ->assertJsonPath('etudiant.statutUtilisateur', true);

        $this->postJson('/api/auth/login', [
            'email' => 'nouveau.multi@questlearn.ai',
            'motDePasse' => 'StrongPassword123',
        ])->assertStatus(200);
    }

    public function test_admin_group_creation_and_update_sync_pivot_courses(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/admin/groupes', [
                'nomGroupe' => 'Groupe API multi',
                'idCours' => $this->coursA->idCours,
                'idParcours' => $this->parcoursA->idParcours,
                'idCoursMultiples' => [$this->coursB->idCours, $this->coursC->idCours],
            ]);

        $response->assertStatus(201);
        $newGroupeId = $response->json('groupe.idGroupe');
        $this->assertDatabaseHas('groupe_cours', ['idGroupe' => $newGroupeId, 'idCours' => $this->coursA->idCours]);
        $this->assertDatabaseHas('groupe_cours', ['idGroupe' => $newGroupeId, 'idCours' => $this->coursB->idCours]);
        $this->assertDatabaseHas('groupe_cours', ['idGroupe' => $newGroupeId, 'idCours' => $this->coursC->idCours]);
        $this->assertCount(3, $response->json('groupe.coursAssocies'));

        // Mise à jour : la sélection multiple remplace l'ensemble (+ principal).
        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/admin/groupes/{$newGroupeId}", [
                'idCoursMultiples' => [$this->coursC->idCours],
            ])
            ->assertStatus(200);

        $this->assertDatabaseMissing('groupe_cours', ['idGroupe' => $newGroupeId, 'idCours' => $this->coursB->idCours]);
        $this->assertDatabaseHas('groupe_cours', ['idGroupe' => $newGroupeId, 'idCours' => $this->coursA->idCours]);
        $this->assertDatabaseHas('groupe_cours', ['idGroupe' => $newGroupeId, 'idCours' => $this->coursC->idCours]);
    }
}
