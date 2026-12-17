<?php

namespace Tests\Feature\Admin;

use App\Models\Cours;
use App\Models\Groupe;
use App\Models\Parcours;
use App\Models\Utilisateur;
use Tests\TestCase;

class GroupMultiCourseAndStatsTest extends TestCase
{
    private Utilisateur $admin;
    private Utilisateur $etudiant;
    private Cours $cours1;
    private Cours $cours2;
    private Parcours $parcours1;
    private Parcours $parcours2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin',
            'prenomUtilisateur' => 'Groupe',
            'email' => 'admin.multig@questlearn.test',
            'motDePasse' => 'AdminSecret123!',
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);

        $this->etudiant = Utilisateur::create([
            'nomUtilisateur' => 'Student',
            'prenomUtilisateur' => 'Multi',
            'email' => 'student.multig@questlearn.test',
            'motDePasse' => 'StudentSecret123!',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        $this->cours1 = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Algorithmique',
            'statutCours' => Cours::STATUT_PUBLIE,
        ]);
        $this->cours2 = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Réseaux',
            'statutCours' => Cours::STATUT_PUBLIE,
        ]);
        $this->parcours1 = Parcours::create([
            'idCours' => $this->cours1->idCours,
            'nomParcours' => 'Parcours Algo',
            'statutParcours' => Parcours::STATUT_ACTIF,
        ]);
        $this->parcours2 = Parcours::create([
            'idCours' => $this->cours2->idCours,
            'nomParcours' => 'Parcours Réseaux',
            'statutParcours' => Parcours::STATUT_ACTIF,
        ]);
    }

    public function test_admin_can_archive_group_and_manage_multiple_courses_without_duplicates(): void
    {
        $create = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/admin/groupes', [
                'nomGroupe' => 'Cohorte A',
                'idCours' => $this->cours1->idCours,
                'idParcours' => $this->parcours1->idParcours,
                'idCoursMultiples' => [$this->cours2->idCours],
            ])
            ->assertStatus(201);

        $groupId = (int) $create->json('groupe.idGroupe');
        $this->assertDatabaseHas('groupe_cours', ['idGroupe' => $groupId, 'idCours' => $this->cours1->idCours]);
        $this->assertDatabaseHas('groupe_cours', ['idGroupe' => $groupId, 'idCours' => $this->cours2->idCours]);

        // Retrait du cours secondaire OK, retrait du cours principal refusé (422)
        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/admin/groupes/{$groupId}/cours/{$this->cours2->idCours}")
            ->assertOk();
        $this->assertDatabaseMissing('groupe_cours', ['idGroupe' => $groupId, 'idCours' => $this->cours2->idCours]);

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/admin/groupes/{$groupId}/cours/{$this->cours1->idCours}")
            ->assertStatus(422);

        // Réassociation sans doublon
        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/groupes/{$groupId}/cours", [
                'coursIds' => [$this->cours1->idCours, $this->cours2->idCours, $this->cours2->idCours],
            ])
            ->assertOk();
        $this->assertSame(2, \DB::table('groupe_cours')->where('idGroupe', $groupId)->count());

        // Archivage du groupe
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/admin/groupes/{$groupId}/archiver")
            ->assertOk()
            ->assertJsonPath('groupe.statutGroupe', Groupe::STATUT_ARCHIVE);
    }

    public function test_student_can_belong_to_multiple_groups_without_duplicates_and_view_stats(): void
    {
        $g1 = Groupe::create([
            'idCours' => $this->cours1->idCours,
            'idParcours' => $this->parcours1->idParcours,
            'nomGroupe' => 'Groupe 1',
            'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);
        $g2 = Groupe::create([
            'idCours' => $this->cours2->idCours,
            'idParcours' => $this->parcours2->idParcours,
            'nomGroupe' => 'Groupe 2',
            'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);

        // Affectation au groupe 1
        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/groupes/{$g1->idGroupe}/etudiants", [
                'idUtilisateur' => $this->etudiant->idUtilisateur,
            ])
            ->assertStatus(201);

        // Doublon sur le même groupe interdit même avec autoriserMultiGroupes = true
        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/groupes/{$g1->idGroupe}/etudiants", [
                'idUtilisateur' => $this->etudiant->idUtilisateur,
                'autoriserMultiGroupes' => true,
            ])
            ->assertStatus(409);

        // Affectation au groupe 2 autorisée avec autoriserMultiGroupes = true
        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/groupes/{$g2->idGroupe}/etudiants", [
                'idUtilisateur' => $this->etudiant->idUtilisateur,
                'autoriserMultiGroupes' => true,
            ])
            ->assertStatus(201);

        // L'étudiant voit ses deux groupes via /api/etudiant/mes-groupes
        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/etudiant/mes-groupes')
            ->assertOk()
            ->assertJsonCount(2, 'groupes');

        // Stats et progressions du groupe
        $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/admin/groupes/{$g1->idGroupe}/statistiques")
            ->assertOk()
            ->assertJsonPath('statistiques.nombreEtudiantsActifs', 1);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/admin/groupes/{$g1->idGroupe}/progressions")
            ->assertOk()
            ->assertJsonCount(1, 'progressions');
    }
}
