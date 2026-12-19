<?php

namespace Tests\Feature\Etudiant;

use App\Models\CommentaireUtilisateur;
use App\Models\Utilisateur;
use Tests\TestCase;

/**
 * Barre de commentaires des utilisateurs (fin de page étudiant).
 */
class CommentairesTest extends TestCase
{
    private Utilisateur $etudiant;
    private Utilisateur $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->etudiant = Utilisateur::factory()->create([
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
            'nomUtilisateur' => 'Testeur',
            'prenomUtilisateur' => 'QA',
        ]);
        $this->admin = Utilisateur::factory()->create([
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);
    }

    public function test_student_can_post_and_list_comments_latest_first(): void
    {
        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson('/api/etudiant/commentaires', ['contenu' => 'Premier commentaire QA'])
            ->assertStatus(201)
            ->assertJsonPath('data.contenu', 'Premier commentaire QA')
            ->assertJsonPath('data.auteur.nom', 'Testeur');

        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson('/api/etudiant/commentaires', ['contenu' => 'Deuxième commentaire'])
            ->assertStatus(201);

        $response = $this->actingAs($this->etudiant, 'sanctum')->getJson('/api/etudiant/commentaires');
        $response->assertStatus(200)
            ->assertJsonPath('data.0.contenu', 'Deuxième commentaire')
            ->assertJsonPath('data.1.contenu', 'Premier commentaire QA');

        $this->assertSame(2, CommentaireUtilisateur::count());
    }

    public function test_empty_or_too_long_comment_is_rejected(): void
    {
        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson('/api/etudiant/commentaires', ['contenu' => ''])
            ->assertStatus(422);

        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson('/api/etudiant/commentaires', ['contenu' => str_repeat('a', 501)])
            ->assertStatus(422);

        $this->assertSame(0, CommentaireUtilisateur::count());
    }

    public function test_comments_require_student_authentication(): void
    {
        $this->getJson('/api/etudiant/commentaires')->assertStatus(401);

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/etudiant/commentaires', ['contenu' => 'Je suis admin'])
            ->assertStatus(403);
    }
}
