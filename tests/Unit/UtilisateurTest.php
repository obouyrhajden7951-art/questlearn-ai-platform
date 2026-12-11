<?php

namespace Tests\Unit;

use App\Models\Utilisateur;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UtilisateurTest extends TestCase
{
    public function test_model_has_correct_custom_table_and_primary_key(): void
    {
        $user = new Utilisateur();

        $this->assertEquals('utilisateur', $user->getTable());
        $this->assertEquals('idUtilisateur', $user->getKeyName());
        $this->assertFalse($user->timestamps);
    }

    public function test_password_is_automatically_hashed_and_hidden_from_serialization(): void
    {
        $user = Utilisateur::create([
            'nomUtilisateur' => 'Dupont',
            'prenomUtilisateur' => 'Jean',
            'email' => 'jean.dupont@example.com',
            'motDePasse' => 'Secret12345!',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        $this->assertTrue(Hash::check('Secret12345!', $user->motDePasse));
        $this->assertNotEquals('Secret12345!', $user->motDePasse);

        $array = $user->toArray();
        $this->assertArrayNotHasKey('motDePasse', $array);
    }

    public function test_auth_password_methods_map_to_custom_mot_de_passe(): void
    {
        $user = new Utilisateur(['motDePasse' => 'hashed_string']);

        $this->assertEquals('motDePasse', $user->getAuthPasswordName());
        $this->assertEquals('idUtilisateur', $user->getAuthIdentifierName());
    }

    public function test_role_and_status_helper_methods(): void
    {
        $student = new Utilisateur([
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        $this->assertTrue($student->isEtudiant());
        $this->assertFalse($student->isAdmin());
        $this->assertTrue($student->isActive());

        $admin = new Utilisateur([
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 0,
        ]);

        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($admin->isEtudiant());
        $this->assertFalse($admin->isActive());
    }
}
