<?php

namespace Tests\Feature\Auth;

use App\Models\Utilisateur;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    public function test_admin_routes_are_limited_to_admin_users(): void
    {
        $admin = $this->createUser(Utilisateur::ROLE_ADMIN, 'admin');
        $student = $this->createUser(Utilisateur::ROLE_ETUDIANT, 'student');

        $adminResponse = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/statistics/students');

        $adminResponse->assertOk();

        $studentResponse = $this->actingAs($student, 'sanctum')
            ->getJson('/api/admin/statistics/students');

        $studentResponse->assertForbidden();
    }

    public function test_student_routes_are_limited_to_student_users(): void
    {
        $student = $this->createUser(Utilisateur::ROLE_ETUDIANT, 'student');
        $admin = $this->createUser(Utilisateur::ROLE_ADMIN, 'admin');

        $studentResponse = $this->actingAs($student, 'sanctum')
            ->getJson('/api/etudiant/profil');

        $studentResponse->assertOk()
            ->assertJsonPath('profil.idUtilisateur', $student->idUtilisateur)
            ->assertJsonMissingPath('profil.motDePasse');

        $adminResponse = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/etudiant/profil');

        $adminResponse->assertForbidden();
    }

    private function createUser(string $role, string $prefix): Utilisateur
    {
        return Utilisateur::create([
            'nomUtilisateur' => ucfirst($prefix),
            'prenomUtilisateur' => 'Test',
            'email' => $prefix . '@example.com',
            'motDePasse' => 'StrongPassword123',
            'role' => $role,
            'statutUtilisateur' => 1,
        ]);
    }
}
