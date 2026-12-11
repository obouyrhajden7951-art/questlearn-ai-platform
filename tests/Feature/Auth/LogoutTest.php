<?php

namespace Tests\Feature\Auth;

use App\Models\Utilisateur;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    public function test_authenticated_user_can_logout_and_revoke_token(): void
    {
        $user = Utilisateur::create([
            'nomUtilisateur' => 'Test',
            'prenomUtilisateur' => 'Student',
            'email' => 'student@example.com',
            'motDePasse' => 'StrongPassword123',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        $token = $user->createToken('test_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/auth/logout');

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Déconnexion réussie',
            ]);

        $this->assertDatabaseCount('personal_access_tokens', 0);

        // A new HTTP request must resolve Sanctum again instead of reusing the test client's guard.
        $this->app['auth']->forgetGuards();

        $revokedTokenResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/auth/me');

        $revokedTokenResponse->assertUnauthorized();
    }

    public function test_unauthenticated_request_cannot_logout(): void
    {
        $response = $this->postJson('/api/auth/logout');

        $response->assertStatus(401);
    }
}
