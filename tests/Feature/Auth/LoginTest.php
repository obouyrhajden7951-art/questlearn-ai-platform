<?php

namespace Tests\Feature\Auth;

use App\Models\Utilisateur;
use Tests\TestCase;

class LoginTest extends TestCase
{
    private Utilisateur $activeUser;
    private Utilisateur $inactiveUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activeUser = Utilisateur::create([
            'nomUtilisateur' => 'Test',
            'prenomUtilisateur' => 'Student',
            'email' => 'student@example.com',
            'motDePasse' => 'StrongPassword123',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        $this->inactiveUser = Utilisateur::create([
            'nomUtilisateur' => 'Banned',
            'prenomUtilisateur' => 'Student',
            'email' => 'banned@example.com',
            'motDePasse' => 'StrongPassword123',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 0,
        ]);
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'student@example.com',
            'motDePasse' => 'StrongPassword123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'token',
                'user' => [
                    'idUtilisateur',
                    'nomUtilisateur',
                    'prenomUtilisateur',
                    'email',
                    'role',
                ],
            ])
            ->assertJson([
                'message' => 'Connexion réussie',
                'user' => [
                    'idUtilisateur' => $this->activeUser->idUtilisateur,
                    'nomUtilisateur' => 'Test',
                    'prenomUtilisateur' => 'Student',
                    'email' => 'student@example.com',
                    'role' => 'ETUDIANT',
                ],
            ])
            ->assertJsonMissingPath('user.motDePasse')
            ->assertDontSee('StrongPassword123');

        $this->assertNotEmpty($response->json('token'));
    }

    public function test_admin_can_login_with_valid_credentials(): void
    {
        $admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin',
            'prenomUtilisateur' => 'QuestLearn',
            'email' => 'admin@example.com',
            'motDePasse' => 'AdminPassword123',
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'admin@example.com',
            'motDePasse' => 'AdminPassword123',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.idUtilisateur', $admin->idUtilisateur)
            ->assertJsonPath('user.role', Utilisateur::ROLE_ADMIN)
            ->assertJsonMissingPath('user.motDePasse')
            ->assertDontSee('AdminPassword123');

        $this->assertNotEmpty($response->json('token'));
    }

    public function test_login_fails_with_invalid_password(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'student@example.com',
            'motDePasse' => 'WrongPassword',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'message' => 'Identifiants invalides.',
            ]);
    }

    public function test_login_fails_with_non_existent_email(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'nobody@example.com',
            'motDePasse' => 'StrongPassword123',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'message' => 'Identifiants invalides.',
            ]);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'banned@example.com',
            'motDePasse' => 'StrongPassword123',
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'message' => 'Ce compte est inactif ou désactivé.',
            ]);
    }

    public function test_login_validates_required_fields(): void
    {
        $response = $this->postJson('/api/auth/login', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'motDePasse']);
    }
}
