<?php

namespace Tests\Feature\Etudiant;

use App\Models\AvisUtilisateur;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserFeedbackTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $student;
    private Utilisateur $otherStudent;
    private Utilisateur $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->student = Utilisateur::factory()->create(['role' => Utilisateur::ROLE_ETUDIANT]);
        $this->otherStudent = Utilisateur::factory()->create(['role' => Utilisateur::ROLE_ETUDIANT]);
        $this->admin = Utilisateur::factory()->create(['role' => Utilisateur::ROLE_ADMIN]);
    }

    public function test_student_feedback_is_saved_to_the_authenticated_user_and_visible_only_to_admins(): void
    {
        $this->actingAs($this->student, 'sanctum')
            ->postJson('/api/etudiant/feedback', [
                'note' => 5,
                'commentaire' => 'Navigation claire.',
                'idUtilisateur' => $this->otherStudent->idUtilisateur,
            ])
            ->assertCreated()
            ->assertJsonPath('message', 'Merci pour votre avis.');

        $this->assertDatabaseHas('avis_utilisateur', [
            'idUtilisateur' => $this->student->idUtilisateur,
            'note' => 5,
            'commentaire' => 'Navigation claire.',
        ]);
        $this->assertDatabaseMissing('avis_utilisateur', [
            'idUtilisateur' => $this->otherStudent->idUtilisateur,
        ]);

        $this->actingAs($this->student, 'sanctum')
            ->getJson('/api/etudiant/commentaires')
            ->assertOk()
            ->assertDontSee('Navigation claire.');

        $this->actingAs($this->student, 'sanctum')
            ->getJson('/api/admin/feedback')
            ->assertForbidden();

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/feedback')
            ->assertOk()
            ->assertJsonPath('data.0.note', 5)
            ->assertJsonPath('data.0.auteur', trim($this->student->prenomUtilisateur.' '.$this->student->nomUtilisateur));
    }

    public function test_feedback_requires_an_active_student_and_a_valid_rating(): void
    {
        $this->postJson('/api/etudiant/feedback', ['note' => 4])->assertUnauthorized();

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/etudiant/feedback', ['note' => 4])
            ->assertForbidden();

        $this->actingAs($this->student, 'sanctum')
            ->postJson('/api/etudiant/feedback', ['note' => 6])
            ->assertUnprocessable();

        $this->actingAs($this->student, 'sanctum')
            ->postJson('/api/etudiant/feedback', [
                'note' => 4,
                'commentaire' => str_repeat('a', 1001),
            ])
            ->assertUnprocessable();

        $this->assertSame(0, AvisUtilisateur::count());
    }
}
