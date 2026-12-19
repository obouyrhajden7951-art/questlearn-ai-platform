<?php

namespace Tests\Feature\Auth;

use App\Models\Utilisateur;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    public function test_student_can_register_with_pending_status(): void
    {
        $payload = [
            'nomUtilisateur' => 'Test',
            'prenomUtilisateur' => 'Student',
            'email' => 'student@example.com',
            'motDePasse' => 'StrongPassword123',
            'motDePasse_confirmation' => 'StrongPassword123',
            'telephone' => '+212600000000',
            'niveauEtude' => 'L2 Informatique',
            'etablissement' => 'FST',
        ];

        $response = $this->postJson('/api/auth/register', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'user' => [
                    'nomUtilisateur' => 'Test',
                    'prenomUtilisateur' => 'Student',
                    'email' => 'student@example.com',
                    'role' => 'ETUDIANT',
                    'statutCompte' => 'EN_ATTENTE',
                    'statutUtilisateur' => false,
                ],
            ])
            ->assertJsonMissingPath('token')
            ->assertJsonMissingPath('user.motDePasse')
            ->assertDontSee('StrongPassword123');

        $this->assertDatabaseHas('utilisateur', [
            'email' => 'student@example.com',
            'nomUtilisateur' => 'Test',
            'prenomUtilisateur' => 'Student',
            'role' => 'ETUDIANT',
            'statutUtilisateur' => 0,
            'statutCompte' => 'EN_ATTENTE',
            'telephone' => '+212600000000',
            'niveauEtude' => 'L2 Informatique',
            'etablissement' => 'FST',
        ]);

        $createdUser = Utilisateur::where('email', 'student@example.com')->first();
        $this->assertNotNull($createdUser);
        $this->assertTrue(Hash::check('StrongPassword123', $createdUser->motDePasse));
        $this->assertFalse($createdUser->isActive());
    }

    public function test_registration_ignores_attempts_to_register_as_admin_or_active(): void
    {
        $payload = [
            'nomUtilisateur' => 'Hacker',
            'prenomUtilisateur' => 'Evil',
            'email' => 'evil@example.com',
            'motDePasse' => 'StrongPassword123',
            'motDePasse_confirmation' => 'StrongPassword123',
            'role' => 'ADMIN',
            'statutUtilisateur' => 1,
            'statutCompte' => 'VALIDE',
        ];

        $response = $this->postJson('/api/auth/register', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('user.role', 'ETUDIANT')
            ->assertJsonPath('user.statutCompte', 'EN_ATTENTE');

        $this->assertDatabaseHas('utilisateur', [
            'email' => 'evil@example.com',
            'role' => 'ETUDIANT',
            'statutUtilisateur' => 0,
            'statutCompte' => 'EN_ATTENTE',
        ]);
    }

    public function test_registration_fails_when_fields_are_missing(): void
    {
        $response = $this->postJson('/api/auth/register', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['nomUtilisateur', 'prenomUtilisateur', 'email', 'motDePasse']);
    }

    public function test_registration_requires_matching_password_confirmation(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'nomUtilisateur' => 'Test',
            'prenomUtilisateur' => 'Student',
            'email' => 'mismatch@example.com',
            'motDePasse' => 'StrongPassword123',
            'motDePasse_confirmation' => 'DifferentPassword123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['motDePasse']);
    }

    public function test_registration_fails_with_invalid_email(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'nomUtilisateur' => 'Test',
            'prenomUtilisateur' => 'Student',
            'email' => 'not-an-email',
            'motDePasse' => 'StrongPassword123',
            'motDePasse_confirmation' => 'StrongPassword123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_registration_enforces_unique_email(): void
    {
        Utilisateur::create([
            'nomUtilisateur' => 'Existing',
            'prenomUtilisateur' => 'User',
            'email' => 'existing@example.com',
            'motDePasse' => 'ExistingPassword123',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        $response = $this->postJson('/api/auth/register', [
            'nomUtilisateur' => 'Another',
            'prenomUtilisateur' => 'Student',
            'email' => 'existing@example.com',
            'motDePasse' => 'StrongPassword123',
            'motDePasse_confirmation' => 'StrongPassword123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_registration_fails_when_password_too_short(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'nomUtilisateur' => 'Test',
            'prenomUtilisateur' => 'Student',
            'email' => 'student@example.com',
            'motDePasse' => 'short',
            'motDePasse_confirmation' => 'short',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['motDePasse']);
    }
}
