<?php

namespace Tests\Feature\Admin;

use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\ObjectifPedagogique;
use App\Models\Utilisateur;
use Tests\TestCase;

class AdminObjectifTest extends TestCase
{
    private Utilisateur $admin;
    private Chapitre $chapitre;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin',
            'prenomUtilisateur' => 'Objectif',
            'email' => 'admin.obj@questlearn.ai',
            'motDePasse' => 'AdminSecret123',
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);

        $cours = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Cours Objectifs',
        ]);

        $this->chapitre = Chapitre::create([
            'idCours' => $cours->idCours,
            'titreChapitre' => 'Chapitre Objectifs',
            'ordreChapitre' => 1,
        ]);
    }

    public function test_admin_can_crud_objectifs_pedagogiques(): void
    {
        // Create
        $createResponse = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/chapitres/{$this->chapitre->idChapitre}/objectifs", [
                'libelle' => 'Comprendre les pointeurs',
                'descriptionObjectifPedagogique' => 'Maîtriser l\'allocation mémoire',
            ]);

        $createResponse->assertStatus(201)
            ->assertJsonPath('objectif.libelle', 'Comprendre les pointeurs');

        $idObjectif = $createResponse->json('objectif.idObjectif');

        // List
        $listResponse = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/admin/chapitres/{$this->chapitre->idChapitre}/objectifs");

        $listResponse->assertStatus(200)
            ->assertJsonFragment(['libelle' => 'Comprendre les pointeurs']);

        // Update
        $updateResponse = $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/admin/objectifs/{$idObjectif}", [
                'libelle' => 'Comprendre les pointeurs et références',
            ]);

        $updateResponse->assertStatus(200)
            ->assertJsonPath('objectif.libelle', 'Comprendre les pointeurs et références');

        // Delete
        $deleteResponse = $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/admin/objectifs/{$idObjectif}");

        $deleteResponse->assertStatus(200);

        $this->assertDatabaseMissing('objectif_pedagogique', ['idObjectif' => $idObjectif]);
    }
}
