<?php

namespace Tests\Feature\Auth;

use App\Models\NotificationUtilisateur;
use App\Models\Utilisateur;
use Tests\TestCase;

class AccountValidationTest extends TestCase
{
    private Utilisateur $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin',
            'prenomUtilisateur' => 'Principal',
            'email' => 'admin.val@questlearn.test',
            'motDePasse' => 'AdminPassword123!',
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
            'statutCompte' => Utilisateur::STATUT_VALIDE,
        ]);
    }

    public function test_pending_student_is_blocked_from_login_and_protected_routes_and_notifies_admin(): void
    {
        $this->postJson('/api/auth/register', [
            'nomUtilisateur' => 'Benali',
            'prenomUtilisateur' => 'Salma',
            'email' => 'salma.pending@questlearn.test',
            'motDePasse' => 'StudentPass123!',
            'motDePasse_confirmation' => 'StudentPass123!',
            'niveauEtude' => 'Master 1',
        ])->assertStatus(201);

        $student = Utilisateur::where('email', 'salma.pending@questlearn.test')->firstOrFail();
        $this->assertSame(Utilisateur::STATUT_EN_ATTENTE, $student->statutCompte);

        // Notification envoyée à l'admin
        $this->assertDatabaseHas('notification_utilisateur', [
            'idUtilisateurDestinataire' => $this->admin->idUtilisateur,
            'typeNotification' => NotificationUtilisateur::TYPE_NOUVELLE_INSCRIPTION,
            'estLue' => false,
        ]);

        // Connexion refusée avant validation
        $this->postJson('/api/auth/login', [
            'email' => 'salma.pending@questlearn.test',
            'motDePasse' => 'StudentPass123!',
        ])->assertStatus(403)
            ->assertJsonFragment(['message' => 'Votre compte est en attente de validation par un administrateur.']);

        // Routes protégées refusées même avec actingAs
        $this->actingAs($student, 'sanctum')->getJson('/api/etudiant/cours')->assertStatus(403);
        $this->actingAs($student, 'sanctum')->getJson('/api/etudiant/defis')->assertStatus(403);
        $this->actingAs($student, 'sanctum')->getJson('/api/etudiant/mon-parcours')->assertStatus(403);
    }

    public function test_admin_can_list_pending_and_validate_suspend_reactivate_refuse_with_history_and_notifications(): void
    {
        $this->postJson('/api/auth/register', [
            'nomUtilisateur' => 'El Amrani',
            'prenomUtilisateur' => 'Youssef',
            'email' => 'youssef.val@questlearn.test',
            'motDePasse' => 'StudentPass123!',
            'motDePasse_confirmation' => 'StudentPass123!',
        ])->assertStatus(201);

        $student = Utilisateur::where('email', 'youssef.val@questlearn.test')->firstOrFail();

        // Un étudiant ne peut jamais accéder aux endpoints admin de validation
        $otherValidStudent = Utilisateur::create([
            'nomUtilisateur' => 'Valid',
            'prenomUtilisateur' => 'Peer',
            'email' => 'peer@questlearn.test',
            'motDePasse' => 'StudentPass123!',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);
        $this->actingAs($otherValidStudent, 'sanctum')
            ->postJson("/api/admin/etudiants/{$student->idUtilisateur}/valider")
            ->assertStatus(403);

        // L'admin consulte la file d'attente
        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/inscriptions?statutCompte=EN_ATTENTE')
            ->assertOk()
            ->assertJsonFragment(['email' => 'youssef.val@questlearn.test']);

        // Validation par admin
        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/etudiants/{$student->idUtilisateur}/valider", [
                'motif' => 'Dossier complet',
            ])
            ->assertOk()
            ->assertJsonPath('etudiant.statutCompte', Utilisateur::STATUT_VALIDE)
            ->assertJsonPath('etudiant.statutUtilisateur', true);

        // Connexion désormais autorisée
        $loginRes = $this->postJson('/api/auth/login', [
            'email' => 'youssef.val@questlearn.test',
            'motDePasse' => 'StudentPass123!',
        ])->assertOk();
        $token = $loginRes->json('token');
        $this->assertNotEmpty($token);

        // L'étudiant reçoit sa notification de validation (réinitialiser le guard actingAs précédent)
        app('auth')->forgetGuards();
        $this->withToken($token)
            ->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonFragment(['typeNotification' => NotificationUtilisateur::TYPE_COMPTE_VALIDE]);

        // Suspension par admin (motif requis)
        app('auth')->forgetGuards();
        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/etudiants/{$student->idUtilisateur}/suspendre", [])
            ->assertStatus(422);

        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/etudiants/{$student->idUtilisateur}/suspendre", [
                'motif' => 'Comportement non conforme',
            ])
            ->assertOk()
            ->assertJsonPath('etudiant.statutCompte', Utilisateur::STATUT_SUSPENDU)
            ->assertJsonPath('etudiant.statutUtilisateur', false);

        // Tokens révoqués immédiatement -> 401/403
        $this->assertSame(0, $student->tokens()->count());
        $this->postJson('/api/auth/login', [
            'email' => 'youssef.val@questlearn.test',
            'motDePasse' => 'StudentPass123!',
        ])->assertStatus(403);

        // Réactivation par admin
        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/etudiants/{$student->idUtilisateur}/reactiver", [
                'motif' => 'Régularisation effectuée',
            ])
            ->assertOk()
            ->assertJsonPath('etudiant.statutCompte', Utilisateur::STATUT_VALIDE);

        // Historique complet des décisions consultable
        $decisionsRes = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/admin/etudiants/{$student->idUtilisateur}/decisions")
            ->assertOk();
        $this->assertCount(3, $decisionsRes->json('decisions'));

        // Refus d'un autre candidat
        $this->postJson('/api/auth/register', [
            'nomUtilisateur' => 'Refused',
            'prenomUtilisateur' => 'Candidate',
            'email' => 'refused@questlearn.test',
            'motDePasse' => 'StudentPass123!',
            'motDePasse_confirmation' => 'StudentPass123!',
        ])->assertStatus(201);
        $refused = Utilisateur::where('email', 'refused@questlearn.test')->firstOrFail();

        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/etudiants/{$refused->idUtilisateur}/refuser", [
                'motif' => 'Inscription hors cohorte',
            ])
            ->assertOk()
            ->assertJsonPath('etudiant.statutCompte', Utilisateur::STATUT_REFUSE);

        $this->postJson('/api/auth/login', [
            'email' => 'refused@questlearn.test',
            'motDePasse' => 'StudentPass123!',
        ])->assertStatus(403);
    }
}
