<?php

namespace Tests\Feature\Auth;

use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Google Sign-In (OAuth 2.0) — flux complet simulé (aucun vrai appel Google,
 * aucun secret réel : identifiants de test injectés par config).
 */
class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.frontend_url' => 'http://localhost:5173',
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect_uri' => 'http://localhost:8080/api/auth/google/callback',
        ]);
    }

    private function fakeGoogleOk(array $profile): void
    {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'ya29.test-token'], 200),
            'openidconnect.googleapis.com/v1/userinfo' => Http::response($profile, 200),
        ]);
    }

    private function seedState(string $state = 'test-state-1234567890'): string
    {
        Cache::put('google_oauth_state:'.$state, true, now()->addMinutes(10));

        return $state;
    }

    public function test_redirect_without_configuration_goes_to_frontend_error(): void
    {
        config(['services.google.client_id' => '', 'services.google.client_secret' => '']);

        $response = $this->get('/api/auth/google/redirect');

        $response->assertStatus(302);
        $this->assertStringContainsString(
            'http://localhost:5173/auth/google/callback#error=google_not_configured',
            $response->headers->get('Location') ?? ''
        );
    }

    public function test_redirect_to_google_with_state_when_configured(): void
    {
        $response = $this->get('/api/auth/google/redirect');

        $response->assertStatus(302);
        $location = $response->headers->get('Location') ?? '';
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $location);
        $this->assertStringContainsString('client_id=test-client-id', $location);
        $this->assertStringContainsString('scope=openid+email+profile', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertNotEmpty($query['state'] ?? null);
        $this->assertTrue(Cache::has('google_oauth_state:'.$query['state']));
    }

    public function test_callback_with_invalid_state_is_rejected(): void
    {
        $this->fakeGoogleOk(['email' => 'a@example.com', 'email_verified' => true]);

        $response = $this->get('/api/auth/google/callback?code=abc&state=mauvais-etat');

        $response->assertStatus(302);
        $this->assertStringContainsString('#error=state_invalide', $response->headers->get('Location') ?? '');
        Http::assertNothingSent();
    }

    public function test_callback_creates_student_and_returns_working_token(): void
    {
        $this->fakeGoogleOk([
            'email' => 'nouveau.google@example.com',
            'email_verified' => true,
            'given_name' => 'Gina',
            'family_name' => 'Google',
        ]);
        $state = $this->seedState();

        $response = $this->get('/api/auth/google/callback?code=code123&state='.$state);

        $response->assertStatus(302);
        $location = $response->headers->get('Location') ?? '';
        $this->assertStringContainsString('http://localhost:5173/auth/google/callback#token=', $location);

        $fragment = (string) parse_url($location, PHP_URL_FRAGMENT);
        parse_str($fragment, $params);
        $token = $params['token'] ?? null;
        $this->assertNotEmpty($token);

        $user = Utilisateur::where('email', 'nouveau.google@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('ETUDIANT', $user->role);
        $this->assertTrue($user->isActive());
        $this->assertSame('Gina', $user->prenomUtilisateur);
        $this->assertNotEmpty($user->motDePasse);

        $this->withToken($token)->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'nouveau.google@example.com')
            ->assertJsonPath('user.role', 'ETUDIANT');
    }

    public function test_callback_logs_in_existing_user_by_email_without_duplicate(): void
    {
        $existing = Utilisateur::create([
            'nomUtilisateur' => 'Existant',
            'prenomUtilisateur' => 'Etudiant',
            'email' => 'deja.la@example.com',
            'motDePasse' => 'Secret12345',
            'role' => 'ETUDIANT',
            'statutUtilisateur' => 1,
        ]);

        $this->fakeGoogleOk([
            'email' => 'deja.la@example.com',
            'email_verified' => true,
            'given_name' => 'Autre',
            'family_name' => 'Nom',
        ]);
        $state = $this->seedState();

        $response = $this->get('/api/auth/google/callback?code=code123&state='.$state);

        $response->assertStatus(302);
        $this->assertSame(1, Utilisateur::where('email', 'deja.la@example.com')->count());
        $this->assertSame($existing->idUtilisateur, Utilisateur::where('email', 'deja.la@example.com')->first()->idUtilisateur);
    }

    public function test_callback_rejects_unverified_email(): void
    {
        $this->fakeGoogleOk([
            'email' => 'non.verifie@example.com',
            'email_verified' => false,
            'given_name' => 'Bad',
            'family_name' => 'Actor',
        ]);
        $state = $this->seedState();

        $response = $this->get('/api/auth/google/callback?code=code123&state='.$state);

        $response->assertStatus(302);
        $this->assertStringContainsString('#error=email_non_verifie', $response->headers->get('Location') ?? '');
        $this->assertDatabaseMissing('utilisateur', ['email' => 'non.verifie@example.com']);
    }

    public function test_redirect_not_configured_uses_validated_return_url(): void
    {
        config(['services.google.client_id' => '', 'services.google.client_secret' => '']);

        $response = $this->get('/api/auth/google/redirect?return_url='.urlencode('http://localhost:5173/auth/google/callback'));

        $response->assertStatus(302);
        $this->assertStringContainsString(
            'http://localhost:5173/auth/google/callback#error=google_not_configured',
            $response->headers->get('Location') ?? ''
        );
    }

    public function test_callback_lands_on_stored_return_url(): void
    {
        $this->fakeGoogleOk([
            'email' => 'retour.frontend@example.com',
            'email_verified' => true,
            'given_name' => 'Retour',
            'family_name' => 'Frontend',
        ]);

        $redirect = $this->get('/api/auth/google/redirect?return_url='.urlencode('http://127.0.0.1:5173/auth/google/callback'));
        $redirect->assertStatus(302);
        parse_str((string) parse_url($redirect->headers->get('Location') ?? '', PHP_URL_QUERY), $query);
        $state = $query['state'] ?? null;
        $this->assertNotEmpty($state);
        $this->assertSame('http://127.0.0.1:5173/auth/google/callback', Cache::get('google_oauth_state:'.$state)['return_url'] ?? null);

        $response = $this->get('/api/auth/google/callback?code=code123&state='.$state);

        $response->assertStatus(302);
        $this->assertStringContainsString('http://127.0.0.1:5173/auth/google/callback#token=', $response->headers->get('Location') ?? '');
    }

    public function test_external_return_url_is_ignored(): void
    {
        $redirect = $this->get('/api/auth/google/redirect?return_url='.urlencode('https://evil.example/auth/google/callback'));
        $redirect->assertStatus(302);
        parse_str((string) parse_url($redirect->headers->get('Location') ?? '', PHP_URL_QUERY), $query);
        $state = $query['state'] ?? null;
        $this->assertNotEmpty($state);
        $this->assertNull(Cache::get('google_oauth_state:'.$state)['return_url'] ?? null);

        $this->fakeGoogleOk([
            'email' => 'pas.de.piege@example.com',
            'email_verified' => true,
            'given_name' => 'Pas',
            'family_name' => 'DePiege',
        ]);

        $response = $this->get('/api/auth/google/callback?code=code123&state='.$state);

        $response->assertStatus(302);
        $this->assertStringContainsString('http://localhost:5173/auth/google/callback#token=', $response->headers->get('Location') ?? '');
    }
}
