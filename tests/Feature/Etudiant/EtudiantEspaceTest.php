<?php

namespace Tests\Feature\Etudiant;

use App\Models\AppartenanceGroupe;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\Parcours;
use App\Models\Utilisateur;
use Tests\TestCase;

class EtudiantEspaceTest extends TestCase
{
    private Utilisateur $admin;
    private Utilisateur $etudiant1;
    private Utilisateur $etudiant2;
    private Utilisateur $etudiantInactif;
    private Groupe $groupe;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin',
            'prenomUtilisateur' => 'Root',
            'email' => 'root.admin@questlearn.ai',
            'motDePasse' => 'AdminSecret123',
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);

        $this->etudiant1 = Utilisateur::create([
            'nomUtilisateur' => 'Dupont',
            'prenomUtilisateur' => 'Alice',
            'email' => 'alice.dupont@questlearn.ai',
            'motDePasse' => 'AliceSecret123',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        $this->etudiant2 = Utilisateur::create([
            'nomUtilisateur' => 'Martin',
            'prenomUtilisateur' => 'Bob',
            'email' => 'bob.martin@questlearn.ai',
            'motDePasse' => 'BobSecret123',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        $this->etudiantInactif = Utilisateur::create([
            'nomUtilisateur' => 'Banned',
            'prenomUtilisateur' => 'Charlie',
            'email' => 'charlie.banned@questlearn.ai',
            'motDePasse' => 'CharlieSecret123',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 0, // Inactif
        ]);

        $cours = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Intelligence Artificielle & Gamification',
            'descriptionCours' => 'Cours complet',
            'statutCours' => 'PUBLIE',
        ]);

        $parcours = Parcours::create([
            'idCours' => $cours->idCours,
            'nomParcours' => 'Parcours Héros',
            'descriptionParcours' => 'Aventure principale',
            'statutParcours' => 'ACTIF',
        ]);

        $this->groupe = Groupe::create([
            'idCours' => $cours->idCours,
            'idParcours' => $parcours->idParcours,
            'nomGroupe' => 'Équipe Phénix',
            'descriptionGroupe' => 'Groupe dynamique',
            'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);

        // Assign both Alice and Bob to the group
        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant1->idUtilisateur,
            'idGroupe' => $this->groupe->idGroupe,
            'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);

        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant2->idUtilisateur,
            'idGroupe' => $this->groupe->idGroupe,
            'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);
    }

    /**
     * 12. Un étudiant peut consulter son groupe, son cours, son parcours et la liste de ses camarades.
     * Respect de la vie privée : l'email ou les infos privées des autres membres ne sont pas exposées.
     */
    public function test_student_can_view_their_group_without_exposing_private_info_of_others(): void
    {
        $response = $this->actingAs($this->etudiant1, 'sanctum')
            ->getJson('/api/etudiant/mon-groupe');

        $response->assertStatus(200)
            ->assertJson([
                'groupe' => [
                    'idGroupe' => $this->groupe->idGroupe,
                    'nomGroupe' => 'Équipe Phénix',
                    'cours' => [
                        'titreCours' => 'Intelligence Artificielle & Gamification',
                    ],
                    'parcours' => [
                        'nomParcours' => 'Parcours Héros',
                    ],
                    'membres' => [
                        [
                            'idUtilisateur' => $this->etudiant1->idUtilisateur,
                            'nomUtilisateur' => 'Dupont',
                            'prenomUtilisateur' => 'Alice',
                        ],
                        [
                            'idUtilisateur' => $this->etudiant2->idUtilisateur,
                            'nomUtilisateur' => 'Martin',
                            'prenomUtilisateur' => 'Bob',
                        ],
                    ],
                ],
            ])
            // Ensure Bob's email is NOT exposed in the group members list
            ->assertJsonMissing(['bob.martin@questlearn.ai']);
    }

    /**
     * Test student profile endpoint.
     */
    public function test_student_can_view_their_profile_with_current_group(): void
    {
        $response = $this->actingAs($this->etudiant1, 'sanctum')
            ->getJson('/api/etudiant/profil');

        $response->assertStatus(200)
            ->assertJson([
                'profil' => [
                    'idUtilisateur' => $this->etudiant1->idUtilisateur,
                    'nomUtilisateur' => 'Dupont',
                    'prenomUtilisateur' => 'Alice',
                    'email' => 'alice.dupont@questlearn.ai',
                    'role' => 'ETUDIANT',
                    'groupeActuel' => [
                        'idGroupe' => $this->groupe->idGroupe,
                        'nomGroupe' => 'Équipe Phénix',
                    ],
                ],
            ]);
    }

    /**
     * 13. Un étudiant ne peut pas accéder aux routes administrateur (403 Forbidden).
     */
    public function test_student_cannot_access_admin_routes(): void
    {
        // Attempt to access admin student list
        $responseEtudiants = $this->actingAs($this->etudiant1, 'sanctum')
            ->getJson('/api/admin/etudiants');
        $responseEtudiants->assertStatus(403);

        // Attempt to access admin group list
        $responseGroupes = $this->actingAs($this->etudiant1, 'sanctum')
            ->getJson('/api/admin/groupes');
        $responseGroupes->assertStatus(403);

        // Attempt to create a group
        $responseCreate = $this->actingAs($this->etudiant1, 'sanctum')
            ->postJson('/api/admin/groupes', [
                'idCours' => 1,
                'idParcours' => 1,
                'nomGroupe' => 'Hack Group',
            ]);
        $responseCreate->assertStatus(403);
    }

    /**
     * 14. Un compte désactivé ne peut plus utiliser les routes protégées (403 Forbidden).
     */
    public function test_deactivated_account_cannot_access_protected_routes(): void
    {
        $response = $this->actingAs($this->etudiantInactif, 'sanctum')
            ->getJson('/api/etudiant/mon-groupe');

        $response->assertStatus(403)
            ->assertJson([
                'message' => 'Ce compte est inactif ou désactivé.',
            ]);
    }

    public function test_unauthenticated_users_cannot_access_admin_or_student_routes(): void
    {
        $this->getJson('/api/admin/etudiants')->assertUnauthorized();
        $this->getJson('/api/admin/groupes')->assertUnauthorized();
        $this->getJson('/api/etudiant/mon-groupe')->assertUnauthorized();
    }
}
