<?php

namespace Tests\Feature;

use App\Models\Utilisateur;
use App\Services\AI\Analysis\AIAnalysisService;
use App\Services\AI\Analysis\MockAnalysisProvider;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Support\CreatesPhase4Fixtures;
use Tests\TestCase;

/**
 * Sécurité S1/S2 — CORS par environnement, en-têtes, tokens Sanctum,
 * rate limiting IA, reset de mot de passe, garde démo, commande admin.
 * Base isolée uniquement (SQLite mémoire via RefreshDatabase).
 */
class SecurityV1Test extends TestCase
{
    use RefreshDatabase;
    use CreatesPhase4Fixtures;

    public function test_cors_allows_configured_origin_and_rejects_unknown_origin(): void
    {
        $allowed = $this->call('OPTIONS', '/api/etudiant/cours', [], [], [], [
            'HTTP_ORIGIN' => 'http://localhost:5173',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ]);
        $allowed->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173');

        $refused = $this->call('OPTIONS', '/api/etudiant/cours', [], [], [], [
            'HTTP_ORIGIN' => 'https://evil.example',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ]);
        $refused->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    public function test_security_headers_present_and_hsts_absent_over_http(): void
    {
        $response = $this->getJson('/api/auth/me');

        $response->assertUnauthorized()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeaderMissing('Strict-Transport-Security');
        $this->assertStringContainsString("default-src 'none'", $response->headers->get('Content-Security-Policy') ?? '');
    }

    public function test_expired_token_is_rejected(): void
    {
        $user = $this->phase4User(['role' => 'ETUDIANT']);
        $expired = $user->createToken('expired', expiresAt: now()->subMinute())->plainTextToken;

        $this->withToken($expired)->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_revoked_token_is_rejected_after_logout(): void
    {
        $user = $this->phase4User(['role' => 'ETUDIANT']);
        $created = $user->createToken('questlearn_auth_token');
        $token = $created->plainTextToken;

        $this->withToken($token)->getJson('/api/auth/me')->assertOk();
        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();

        $this->resetAuth();
        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_ai_chat_endpoint_is_rate_limited_per_user(): void
    {
        $etudiant = $this->phase4User(['role' => 'ETUDIANT']);

        $lastStatus = null;
        for ($i = 1; $i <= 31; $i++) {
            $lastStatus = $this->actingAs($etudiant, 'sanctum')
                ->postJson('/api/etudiant/ai/course-chat', [])
                ->status();
        }

        $this->assertSame(429, $lastStatus, 'La 31e requête IA dans la minute doit être limitée (429).');
    }

    public function test_named_rate_limiters_are_registered(): void
    {
        $this->assertNotNull(RateLimiter::limiter('ai-chat'));
        $this->assertNotNull(RateLimiter::limiter('ai-admin'));
        $this->assertNotNull(RateLimiter::limiter('upload'));
    }

    public function test_password_reset_flow_revokes_tokens_and_accepts_new_password(): void
    {
        Notification::fake();
        $user = $this->phase4User(['role' => 'ETUDIANT', 'email' => 'reset.me@questlearn.ai']);
        $oldToken = $user->createToken('before-reset')->plainTextToken;

        // Demande : réponse générique, notification émise
        $this->postJson('/api/auth/forgot-password', ['email' => 'reset.me@questlearn.ai'])
            ->assertOk()
            ->assertJsonPath('message', 'Si un compte existe pour cet e-mail, un lien de réinitialisation vient d’être envoyé.');

        $plainToken = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$plainToken) {
            $plainToken = $notification->token;

            return true;
        });
        $this->assertNotEmpty($plainToken);

        // E-mail inconnu : même réponse générique (anti-énumération)
        $this->postJson('/api/auth/forgot-password', ['email' => 'personne@questlearn.ai'])
            ->assertOk()
            ->assertJsonPath('message', 'Si un compte existe pour cet e-mail, un lien de réinitialisation vient d’être envoyé.');

        // Token invalide : 422
        $this->postJson('/api/auth/reset-password', [
            'token' => 'invalid-token',
            'email' => 'reset.me@questlearn.ai',
            'password' => 'NouveauMotDePasse123',
            'password_confirmation' => 'NouveauMotDePasse123',
        ])->assertStatus(422);

        // Reset réel
        $this->postJson('/api/auth/reset-password', [
            'token' => $plainToken,
            'email' => 'reset.me@questlearn.ai',
            'password' => 'NouveauMotDePasse123',
            'password_confirmation' => 'NouveauMotDePasse123',
        ])->assertOk();

        // Ancien token révoqué, ancien mot de passe refusé, nouveau accepté
        $this->resetAuth();
        $this->withToken($oldToken)->getJson('/api/auth/me')->assertUnauthorized();
        $this->postJson('/api/auth/login', ['email' => 'reset.me@questlearn.ai', 'motDePasse' => 'Secret12345'])
            ->assertUnauthorized();
        $this->postJson('/api/auth/login', ['email' => 'reset.me@questlearn.ai', 'motDePasse' => 'NouveauMotDePasse123'])
            ->assertOk();

        $this->assertTrue(Hash::check('NouveauMotDePasse123', $user->fresh()->motDePasse));
    }

    public function test_demo_seeder_is_refused_in_production(): void
    {
        config(['app.env' => 'production']);
        $this->app->instance('env', 'production');

        (new \Database\Seeders\ChatbotDemoSeeder)->run();

        $this->assertDatabaseMissing('utilisateur', ['email' => 'admin.demo@questlearn.example']);
        $this->assertDatabaseMissing('utilisateur', ['email' => 'etudiant.demo@questlearn.example']);
    }

    public function test_simulation_demo_seeder_is_refused_in_production(): void
    {
        config(['app.env' => 'production']);
        $this->app->instance('env', 'production');
        $this->expectException(\RuntimeException::class);

        (new \Database\Seeders\SimulationDemoSeeder)->run();
    }

    public function test_unconfigured_ai_analysis_does_not_fall_back_to_mock_in_production(): void
    {
        config([
            'app.env' => 'production',
            'services.ai.provider' => 'cloudflare',
            'services.agent_ai.account_id' => null,
            'services.agent_ai.api_token' => null,
            'services.agent_ai.model' => '@cf/meta/llama-3.2-3b-instruct',
        ]);
        $this->app->instance('env', 'production');

        $service = new AIAnalysisService;

        $this->assertNotInstanceOf(MockAnalysisProvider::class, $service->getProvider());
        $this->assertFalse($service->getProvider()->isConfigured());
    }

    public function test_forced_mock_analysis_is_rejected_in_production(): void
    {
        config(['app.env' => 'production']);
        $this->app->instance('env', 'production');
        $student = $this->phase4User(['role' => 'ETUDIANT']);
        $admin = $this->phase4User(['role' => 'ADMIN']);

        try {
            (new AIAnalysisService(new MockAnalysisProvider))->analyzeStudent($student, $admin, true);
            $this->fail('Production must reject forced mock analysis.');
        } catch (\App\Exceptions\AIProviderException $exception) {
            $this->assertStringContainsString('désactivé', $exception->getMessage());
        }
    }

    public function test_create_admin_command_creates_admin_from_environment_password(): void
    {
        putenv('QUESTLEARN_ADMIN_PASSWORD=NouveauAdminSecret123');
        $_ENV['QUESTLEARN_ADMIN_PASSWORD'] = 'NouveauAdminSecret123';
        $_SERVER['QUESTLEARN_ADMIN_PASSWORD'] = 'NouveauAdminSecret123';

        try {
            $code = \Illuminate\Support\Facades\Artisan::call('questlearn:create-admin', [
                '--email' => 'boss@questlearn.ai',
                '--name' => 'Big Boss',
            ]);
        } finally {
            putenv('QUESTLEARN_ADMIN_PASSWORD');
            unset($_ENV['QUESTLEARN_ADMIN_PASSWORD'], $_SERVER['QUESTLEARN_ADMIN_PASSWORD']);
        }

        $this->assertSame(0, $code);
        $admin = Utilisateur::where('email', 'boss@questlearn.ai')->first();
        $this->assertNotNull($admin);
        $this->assertSame('ADMIN', $admin->role);
        $this->assertTrue(Hash::check('NouveauAdminSecret123', $admin->motDePasse));

        // Doublon refusé
        putenv('QUESTLEARN_ADMIN_PASSWORD=NouveauAdminSecret123');
        $_ENV['QUESTLEARN_ADMIN_PASSWORD'] = 'NouveauAdminSecret123';
        try {
            $dupCode = \Illuminate\Support\Facades\Artisan::call('questlearn:create-admin', [
                '--email' => 'boss@questlearn.ai',
            ]);
        } finally {
            putenv('QUESTLEARN_ADMIN_PASSWORD');
            unset($_ENV['QUESTLEARN_ADMIN_PASSWORD']);
        }
        $this->assertSame(1, $dupCode);
    }

    private function resetAuth(): void
    {
        $this->app->make('auth')->forgetGuards();
    }
}
