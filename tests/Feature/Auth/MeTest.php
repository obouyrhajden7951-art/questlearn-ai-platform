<?php

namespace Tests\Feature\Auth;

use App\Models\Utilisateur;
use Tests\TestCase;

class MeTest extends TestCase
{
    public function test_authenticated_user_can_retrieve_profile(): void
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

        // Test GET /api/auth/me
        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/auth/me');

        $response->assertStatus(200)
            ->assertJson([
                'user' => [
                    'idUtilisateur' => $user->idUtilisateur,
                    'nomUtilisateur' => 'Test',
                    'prenomUtilisateur' => 'Student',
                    'email' => 'student@example.com',
                    'role' => 'ETUDIANT',
                ],
            ])
            ->assertJsonMissingPath('user.motDePasse')
            ->assertDontSee('StrongPassword123');

        // Test GET /api/utilisateur/me
        $responseAlt = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/utilisateur/me');

        $responseAlt->assertStatus(200)
            ->assertJson([
                'user' => [
                    'idUtilisateur' => $user->idUtilisateur,
                ],
            ]);
    }

    public function test_unauthenticated_request_is_rejected(): void
    {
        $response = $this->getJson('/api/auth/me');

        $response->assertStatus(401);
    }

    public function test_student_profile_only_returns_the_authenticated_students_data(): void
    {
        $student = Utilisateur::create([
            'nomUtilisateur' => 'Current',
            'prenomUtilisateur' => 'Student',
            'email' => 'current.student@example.com',
            'motDePasse' => 'CurrentPassword123',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        $otherStudent = Utilisateur::create([
            'nomUtilisateur' => 'Other',
            'prenomUtilisateur' => 'Student',
            'email' => 'other.student@example.com',
            'motDePasse' => 'OtherPassword123',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        $token = $student->createToken('profile_test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/auth/me');

        $response->assertOk()
            ->assertJsonPath('user.idUtilisateur', $student->idUtilisateur)
            ->assertJsonPath('user.email', 'current.student@example.com')
            ->assertJsonMissing(['idUtilisateur' => $otherStudent->idUtilisateur])
            ->assertJsonMissing(['email' => 'other.student@example.com'])
            ->assertJsonMissingPath('user.motDePasse')
            ->assertDontSee('CurrentPassword123')
            ->assertDontSee('OtherPassword123');
    }

    public function test_inactive_authenticated_user_is_blocked_by_active_middleware(): void
    {
        $user = Utilisateur::create([
            'nomUtilisateur' => 'Inactive',
            'prenomUtilisateur' => 'Student',
            'email' => 'inactive@example.com',
            'motDePasse' => 'StrongPassword123',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 0, // Inactive
        ]);

        $token = $user->createToken('test_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/auth/me');

        $response->assertStatus(403)
            ->assertJson([
                'message' => 'Ce compte est inactif ou désactivé.',
            ]);
    }
}
