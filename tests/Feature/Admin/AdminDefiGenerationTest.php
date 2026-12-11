<?php

namespace Tests\Feature\Admin;

use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Defi;
use App\Models\Lecon;
use App\Models\SalleJeu;
use App\Models\Utilisateur;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\Support\CreatesPhase4Fixtures;
use Tests\TestCase;

class AdminDefiGenerationTest extends TestCase
{
    use CreatesPhase4Fixtures;

    private Utilisateur $admin;
    private SalleJeu $salle;
    private Lecon $lecon;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config([
            'services.ai.provider' => 'gemini',
            'services.ai.api_key' => 'synthetic-test-api-key',
            'services.ai.model' => 'test-model',
            'services.ai.base_url' => 'https://ai-provider.invalid/v1beta',
            'services.ai.timeout' => 1,
        ]);

        $this->admin = $this->phase4User([
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);
        $cours = $this->phase4Course([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'statutCours' => Cours::STATUT_PUBLIE,
            'descriptionCours' => 'Notions de variables, types et conditions.',
        ]);
        $chapitre = $this->phase4Chapter([
            'idCours' => $cours->idCours,
            'descriptionChapitre' => 'Un programme manipule des valeurs typées.',
        ]);
        $this->lecon = Lecon::create([
            'idChapitre' => $chapitre->idChapitre,
            'titreLecon' => 'Variables et conditions',
            'contenuLecon' => 'Une variable associe un nom à une valeur. Une condition choisit un chemin selon une expression booléenne.',
            'ordreLecon' => 1,
        ]);
        $this->salle = SalleJeu::create([
            'idChapitre' => $chapitre->idChapitre,
            'nomSalle' => 'Salle des variables',
            'ordreSalleJeu' => 1,
            'typeSalle' => 'NIVEAU',
        ]);
    }

    public function test_admin_can_generate_and_save_a_valid_qcm_draft(): void
    {
        Http::fake(['*' => $this->providerResponse($this->validPayload())]);

        $response = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/defis/generer', [
            'idSalle' => $this->salle->idSalle,
            'idLecon' => $this->lecon->idLecon,
            'typeDefi' => 'QCM',
            'difficulte' => 'MOYENNE',
            'nombreQuestions' => 1,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.statutValidation', 'A_VALIDER')
            ->assertJsonPath('data.typeDefi', 'QCM')
            ->assertJsonCount(1, 'data.questions');

        $this->assertDatabaseHas('defi', [
            'idSalle' => $this->salle->idSalle,
            'statutValidation' => 'A_VALIDER',
            'idUtilisateurValidateur' => null,
        ]);
        $this->assertDatabaseHas('question_defi', [
            'enonceQuestionDefi' => 'Que contient une variable ?',
            'typeQuestionDefi' => 'QCM',
        ]);
        $this->assertDatabaseCount('option_reponse', 2);

        Http::assertSent(function (ClientRequest $request): bool {
            $prompt = data_get($request->data(), 'contents.0.parts.0.text', '');

            return $request->url() === 'https://ai-provider.invalid/v1beta/models/test-model:generateContent'
                && ! str_contains($request->url(), 'synthetic-test-api-key')
                && $request->hasHeader('x-goog-api-key', 'synthetic-test-api-key')
                && str_contains($prompt, 'Variables et conditions')
                && str_contains($prompt, 'expression booléenne');
        });
    }

    public function test_generated_response_with_wrong_shape_is_rejected_without_persistence(): void
    {
        Http::fake(['*' => $this->providerResponse([
            'titreDefi' => 'Défi mal formé',
            'consigne' => 'Consigne',
            'questions' => [],
        ])]);

        $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/defis/generer', $this->validRequest())
            ->assertStatus(502);

        $this->assertDatabaseCount('defi', 0);
        $this->assertDatabaseCount('question_defi', 0);
    }

    public function test_generated_html_or_code_is_rejected_without_persistence(): void
    {
        $payload = $this->validPayload();
        $payload['questions'][0]['enonceQuestionDefi'] = '<script>alert(1)</script>';
        Http::fake(['*' => $this->providerResponse($payload)]);

        $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/defis/generer', $this->validRequest())
            ->assertStatus(502);

        $this->assertDatabaseCount('defi', 0);
    }

    public function test_missing_api_key_returns_503_without_sending_a_request(): void
    {
        config(['services.ai.api_key' => '']);

        $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/defis/generer', $this->validRequest())
            ->assertStatus(503)
            ->assertJsonMissing(['api_key' => 'synthetic-test-api-key']);

        Http::assertNothingSent();
        $this->assertDatabaseCount('defi', 0);
    }

    public function test_provider_errors_return_safe_503_and_do_not_log_response_body_or_key(): void
    {
        Http::fake(['*' => Http::response(['error' => 'private-provider-body'], 500)]);
        Log::shouldReceive('warning')
            ->twice()
            ->withArgs(function (string $message, array $context = []): bool {
                $logEntry = json_encode([$message, $context]);

                return ! str_contains((string) $logEntry, 'private-provider-body')
                    && ! str_contains((string) $logEntry, 'synthetic-test-api-key');
            });

        $response = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/defis/generer', $this->validRequest());

        $response->assertStatus(503)
            ->assertDontSee('private-provider-body')
            ->assertDontSee('synthetic-test-api-key');
        $this->assertDatabaseCount('defi', 0);
    }

    public function test_provider_timeout_returns_safe_503_without_persisting_or_leaking_the_url(): void
    {
        Http::fake(function (ClientRequest $request) {
            throw new ConnectionException('Timed out for ' . $request->url() . '?key=synthetic-test-api-key');
        });
        Log::shouldReceive('error')
            ->once()
            ->withArgs(function (string $message, array $context = []): bool {
                return ! str_contains(json_encode([$message, $context]), 'synthetic-test-api-key');
            });
        Log::shouldReceive('warning')->once();

        $response = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/defis/generer', $this->validRequest());

        $response->assertStatus(503)->assertDontSee('synthetic-test-api-key');
        $this->assertDatabaseCount('defi', 0);
    }

    public function test_invalid_generation_parameters_or_mismatched_lesson_are_rejected_before_ai_call(): void
    {
        Http::fake();

        $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/defis/generer', [
            'idSalle' => $this->salle->idSalle,
            'typeDefi' => 'VIDEO_INTERACTIVE',
        ])->assertStatus(422);

        $otherChapter = $this->phase4Chapter([
            'idCours' => $this->lecon->chapitre->idCours,
            'ordreChapitre' => 2,
        ]);
        $otherLesson = Lecon::create([
            'idChapitre' => $otherChapter->idChapitre,
            'titreLecon' => 'Leçon sans lien avec la salle',
            'contenuLecon' => 'Contenu pédagogique de cette autre leçon.',
            'ordreLecon' => 1,
        ]);

        $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/defis/generer', [
            ...$this->validRequest(),
            'idLecon' => $otherLesson->idLecon,
        ])->assertStatus(422);

        Http::assertNothingSent();
        $this->assertDatabaseCount('defi', 0);
    }

    private function validRequest(): array
    {
        return [
            'idSalle' => $this->salle->idSalle,
            'idLecon' => $this->lecon->idLecon,
            'typeDefi' => 'QCM',
            'difficulte' => 'MOYENNE',
            'nombreQuestions' => 1,
        ];
    }

    private function validPayload(): array
    {
        return [
            'titreDefi' => 'Défi sur les variables',
            'consigne' => 'Choisissez la bonne définition.',
            'questions' => [[
                'enonceQuestionDefi' => 'Que contient une variable ?',
                'options' => [
                    ['texteOptionReponse' => 'Une valeur associée à un nom.', 'estCorrecteOptionReponse' => true],
                    ['texteOptionReponse' => 'Uniquement une instruction.', 'estCorrecteOptionReponse' => false],
                ],
            ]],
        ];
    }

    private function providerResponse(array $payload): array
    {
        return [
            'candidates' => [[
                'content' => [
                    'parts' => [[
                        'text' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    ]],
                ],
            ]],
        ];
    }
}
