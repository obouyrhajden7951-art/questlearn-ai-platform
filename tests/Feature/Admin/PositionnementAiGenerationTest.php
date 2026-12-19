<?php

namespace Tests\Feature\Admin;

use App\Models\Utilisateur;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Génération IA (Cloudflare Workers AI) des questions de positionnement.
 * Le fournisseur est simulé via Http::fake — aucun appel réel.
 */
class PositionnementAiGenerationTest extends TestCase
{
    private Utilisateur $admin;
    private Utilisateur $etudiant;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.agent_ai.account_id' => 'acct-test',
            'services.agent_ai.api_token' => 'tok-test',
            'services.agent_ai.model' => '@cf/test-model',
            'services.agent_ai.base_url' => 'https://api.cloudflare.com/client/v4',
        ]);

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin',
            'prenomUtilisateur' => 'Positionnement',
            'email' => 'admin.pos@questlearn.ai',
            'motDePasse' => 'AdminSecret123',
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);

        $this->etudiant = Utilisateur::create([
            'nomUtilisateur' => 'Etudiant',
            'prenomUtilisateur' => 'Positionnement',
            'email' => 'etudiant.pos@questlearn.ai',
            'motDePasse' => 'StudentSecret123',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);
    }

    private function fakeCloudflare(string $content): void
    {
        Http::fake([
            'api.cloudflare.com/*' => Http::response([
                'choices' => [
                    ['message' => ['content' => $content], 'finish_reason' => 'stop'],
                ],
                'model' => '@cf/test-model',
            ], 200),
        ]);
    }

    public function test_admin_generates_qcm_draft_via_cloudflare(): void
    {
        $payload = [
            ['enonceQuestionTest' => 'Que sont les trois couches de la Terre ?', 'options' => [
                ['texteOptionTest' => 'La croute, le manteau et le noyau', 'estCorrecteOptionTest' => true],
                ['texteOptionTest' => 'Le sol, l’eau et l’air', 'estCorrecteOptionTest' => false],
                ['texteOptionTest' => 'Le feu, la terre et le vent', 'estCorrecteOptionTest' => false],
                ['texteOptionTest' => 'Le nord, le sud et le centre', 'estCorrecteOptionTest' => false],
            ]],
            ['enonceQuestionTest' => 'Question invalide sans bonne réponse', 'options' => [
                ['texteOptionTest' => 'A', 'estCorrecteOptionTest' => false],
                ['texteOptionTest' => 'B', 'estCorrecteOptionTest' => false],
            ]],
            ['enonceQuestionTest' => 'Quelle couche protège la surface ?', 'options' => [
                ['texteOptionTest' => 'Le noyau', 'estCorrecteOptionTest' => false],
                ['texteOptionTest' => 'La croute', 'estCorrecteOptionTest' => true],
            ]],
        ];
        $this->fakeCloudflare("```json\n".json_encode($payload)."\n```");

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/admin/positioning-tests/generate-questions', [
                'theme' => 'La structure de la Terre',
                'nombreQuestions' => 3,
                'contexte' => 'Cours de sciences de la Terre',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('source', 'cloudflare');

        $questions = $response->json('questions');
        $this->assertCount(2, $questions, 'La question sans bonne réponse doit être écartée.');
        foreach ($questions as $question) {
            $this->assertSame('QCM', $question['typeQuestionTest']);
            $this->assertSame(1, collect($question['options'])->where('estCorrecteOptionTest', true)->count());
        }
        $this->assertSame('Que sont les trois couches de la Terre ?', $questions[0]['enonceQuestionTest']);

        Http::assertSent(function (Request $request): bool {
            $body = json_encode($request->data());

            return str_contains($request->url(), '/ai/v1/chat/completions')
                && str_contains((string) $body, 'La structure de la Terre');
        });
    }

    public function test_unusable_ai_response_returns_502(): void
    {
        $this->fakeCloudflare('Voici quelques questions intéressantes sur la Terre...');

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/admin/positioning-tests/generate-questions', ['theme' => 'Volcans']);

        $response->assertStatus(502)
            ->assertJsonPath('message', fn ($message): bool => str_contains((string) $message, 'inexploitable'));
    }

    public function test_generation_without_cloudflare_configuration_returns_503(): void
    {
        config(['services.agent_ai.account_id' => '']);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/admin/positioning-tests/generate-questions', ['theme' => 'Volcans']);

        $response->assertStatus(503)
            ->assertJsonPath('message', fn ($message): bool => str_contains((string) $message, 'pas configurée'));
        Http::assertNothingSent();
    }

    public function test_student_cannot_generate_questions(): void
    {
        $this->fakeCloudflare('[]');

        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->postJson('/api/admin/positioning-tests/generate-questions', ['theme' => 'Volcans']);

        $response->assertStatus(403);
        Http::assertNothingSent();
    }

    public function test_generation_requires_a_theme(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/admin/positioning-tests/generate-questions', [])
            ->assertStatus(422);
    }

    public function test_generation_uses_rag_context_when_chapter_is_provided(): void
    {
        $cours = \App\Models\Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Cours RAG Positionnement',
            'statutCours' => \App\Models\Cours::STATUT_PUBLIE,
        ]);
        $parcours = \App\Models\Parcours::create([
            'idCours' => $cours->idCours,
            'nomParcours' => 'Parcours RAG',
            'statutParcours' => 'ACTIF',
        ]);
        $groupe = \App\Models\Groupe::create([
            'idCours' => $cours->idCours,
            'idParcours' => $parcours->idParcours,
            'nomGroupe' => 'Groupe RAG',
            'statutGroupe' => 'ACTIF',
        ]);
        $chapitre = \App\Models\Chapitre::create([
            'idCours' => $cours->idCours,
            'titreChapitre' => 'La structure de la Terre',
            'ordreChapitre' => 1,
        ]);

        config([
            'services.rag.base_url' => 'http://127.0.0.1:8010',
            'services.rag.token' => 'tok-test',
            'services.rag.timeout' => 5,
        ]);

        $payload = [[
            'enonceQuestionTest' => 'Quelle couche est superficielle ?',
            'options' => [
                ['texteOptionTest' => 'La croute', 'estCorrecteOptionTest' => true],
                ['texteOptionTest' => 'Le noyau', 'estCorrecteOptionTest' => false],
            ],
        ]];
        $this->fakeCloudflare(json_encode($payload));

        Http::fake(function (\Illuminate\Http\Client\Request $request) use ($cours, $groupe, $chapitre) {
            if (str_contains($request->url(), '8010/v1/search')) {
                return Http::response([
                    'request_id' => $request->data()['request_id'] ?? 'req-test',
                    'embedding_model' => 'test-embedding',
                    'sources' => [[
                        'document_id' => 'resource:1',
                        'course_id' => $cours->idCours,
                        'group_ids' => [$groupe->idGroupe],
                        'title' => 'Fiche Volcans',
                        'document_type' => 'RESSOURCE',
                        'chunk_id' => 'chunk-1',
                        'excerpt' => 'La croute est la couche superficielle de la Terre.',
                        'score' => 0.91,
                        'chapter_id' => $chapitre->idChapitre,
                    ]],
                ], 200);
            }

            return Http::response(['choices' => [['message' => ['content' => '[]']]]], 200);
        });

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/admin/positioning-tests/generate-questions', [
                'theme' => 'Structure de la Terre',
                'idChapitre' => $chapitre->idChapitre,
            ]);

        $response->assertStatus(200)
            ->assertJsonCount(1, 'sources')
            ->assertJsonPath('sources.0.title', 'Fiche Volcans');

        Http::assertSent(function (\Illuminate\Http\Client\Request $request): bool {
            return str_contains($request->url(), '/ai/v1/chat/completions')
                && str_contains((string) json_encode($request->data()), 'couche superficielle');
        });
    }
}
