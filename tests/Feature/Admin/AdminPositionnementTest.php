<?php

namespace Tests\Feature\Admin;

use App\Models\AppartenanceGroupe;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\OptionTest;
use App\Models\Parcours;
use App\Models\QuestionTest;
use App\Models\ResultatPositionnement;
use App\Models\TestPositionnement;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPositionnementTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $admin;
    private Utilisateur $etudiant;
    private Cours $cours;
    private Groupe $groupe;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin',
            'prenomUtilisateur' => 'System',
            'email' => 'admin.pos@questlearn.ai',
            'motDePasse' => 'AdminSecret123',
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);

        $this->etudiant = Utilisateur::create([
            'nomUtilisateur' => 'Student',
            'prenomUtilisateur' => 'Test',
            'email' => 'student.pos@questlearn.ai',
            'motDePasse' => 'StudentSecret123',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        $this->cours = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Cours Développement Web',
            'statutCours' => 'PUBLIE',
        ]);

        $parcours = Parcours::create([
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Parcours Test Web',
            'statutParcours' => 'ACTIF',
        ]);

        $this->groupe = Groupe::create([
            'nomGroupe' => 'Groupe Test Alpha',
            'idCours' => $this->cours->idCours,
            'idParcours' => $parcours->idParcours,
            'statutGroupe' => 'ACTIF',
        ]);

        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idGroupe' => $this->groupe->idGroupe,
            'dateDebutAppartenanceGroupe' => now(),
            'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);
    }

    /**
     * Test 1: Un administrateur peut créer un test de positionnement.
     */
    public function test_admin_can_create_positioning_test(): void
    {
        $payload = [
            'idGroupe' => $this->groupe->idGroupe,
            'idCours' => $this->cours->idCours,
            'titreTestPositionnement' => 'Test Initial Groupe Alpha',
            'descriptionTestPositionnement' => 'Évaluation du niveau d\'entrée en programmation.',
            'dureeMinutes' => 45,
        ];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/admin/positioning-tests', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.titreTestPositionnement', 'Test Initial Groupe Alpha')
            ->assertJsonPath('data.dureeMinutes', 45);

        $this->assertDatabaseHas('test_positionnement', [
            'idGroupe' => $this->groupe->idGroupe,
            'idCours' => $this->cours->idCours,
            'titreTestPositionnement' => 'Test Initial Groupe Alpha',
        ]);
    }

    /**
     * Test 2: Un administrateur peut ajouter des questions avec options à un test.
     */
    public function test_admin_can_add_questions_to_positioning_test(): void
    {
        $test = TestPositionnement::create([
            'idGroupe' => $this->groupe->idGroupe,
            'idCours' => $this->cours->idCours,
            'titreTestPositionnement' => 'Test Base',
            'dureeMinutes' => 30,
        ]);

        $payloadQcm = [
            'enonceQuestionTest' => 'Quelle est l\'extension standard d\'un script PHP ?',
            'typeQuestionTest' => 'QCM',
            'baremeQuestionTest' => 5.0,
            'options' => [
                ['texteOptionTest' => '.html', 'estCorrecteOptionTest' => false],
                ['texteOptionTest' => '.php', 'estCorrecteOptionTest' => true],
                ['texteOptionTest' => '.js', 'estCorrecteOptionTest' => false],
            ],
        ];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/positioning-tests/{$test->idTest}/questions", $payloadQcm);

        $response->assertStatus(201)
            ->assertJsonPath('data.enonceQuestionTest', 'Quelle est l\'extension standard d\'un script PHP ?')
            ->assertJsonCount(3, 'data.options');

        $this->assertDatabaseHas('question_test', [
            'idTest' => $test->idTest,
            'typeQuestionTest' => 'QCM',
        ]);
        $this->assertDatabaseHas('option_test', [
            'texteOptionTest' => '.php',
            'estCorrecteOptionTest' => 1,
        ]);
    }

    /**
     * Test 3: Un administrateur peut modifier et supprimer un test sans résultats.
     */
    public function test_admin_can_update_and_delete_positioning_test(): void
    {
        $test = TestPositionnement::create([
            'idGroupe' => $this->groupe->idGroupe,
            'idCours' => $this->cours->idCours,
            'titreTestPositionnement' => 'Test Temporaire',
            'dureeMinutes' => 20,
        ]);

        // Mise à jour
        $updateResponse = $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/admin/positioning-tests/{$test->idTest}", [
                'titreTestPositionnement' => 'Test Modifié',
                'dureeMinutes' => 40,
            ]);

        $updateResponse->assertStatus(200)
            ->assertJsonPath('data.titreTestPositionnement', 'Test Modifié')
            ->assertJsonPath('data.dureeMinutes', 40);

        // Suppression
        $deleteResponse = $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/admin/positioning-tests/{$test->idTest}");

        $deleteResponse->assertStatus(200);
        $this->assertDatabaseMissing('test_positionnement', ['idTest' => $test->idTest]);
    }

    /**
     * Test 4: Un administrateur ne peut pas supprimer un test contenant déjà des résultats.
     */
    public function test_admin_cannot_delete_test_with_existing_results(): void
    {
        $test = TestPositionnement::create([
            'idGroupe' => $this->groupe->idGroupe,
            'idCours' => $this->cours->idCours,
            'titreTestPositionnement' => 'Test Avec Resultats',
            'dureeMinutes' => 30,
        ]);

        ResultatPositionnement::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idTest' => $test->idTest,
            'scoreResultatPositionnement' => 15.0,
            'niveauEstime' => ResultatPositionnement::NIVEAU_INTERMEDIAIRE,
            'datePassage' => now(),
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/admin/positioning-tests/{$test->idTest}");

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Impossible de supprimer un test contenant déjà des résultats d\'étudiants.');

        $this->assertDatabaseHas('test_positionnement', ['idTest' => $test->idTest]);
    }

    /**
     * Test 5: Un administrateur peut consulter les résultats des étudiants pour un test.
     */
    public function test_admin_can_view_student_results_for_a_test(): void
    {
        $test = TestPositionnement::create([
            'idGroupe' => $this->groupe->idGroupe,
            'idCours' => $this->cours->idCours,
            'titreTestPositionnement' => 'Test Results Query',
            'dureeMinutes' => 30,
        ]);

        ResultatPositionnement::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idTest' => $test->idTest,
            'scoreResultatPositionnement' => 20.0,
            'niveauEstime' => ResultatPositionnement::NIVEAU_AVANCE,
            'datePassage' => now(),
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/admin/positioning-tests/{$test->idTest}/results");

        $response->assertStatus(200)
            ->assertJsonPath('test.idTest', $test->idTest)
            ->assertJsonCount(1, 'resultats')
            ->assertJsonPath('resultats.0.scoreResultatPositionnement', 20.0)
            ->assertJsonPath('resultats.0.niveauEstime', 'AVANCE');
    }

    /**
     * Test 6: Un étudiant ne peut pas accéder aux routes administrateur de positionnement.
     */
    public function test_student_cannot_access_admin_positioning_endpoints(): void
    {
        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/admin/positioning-tests');

        $response->assertStatus(403);
    }
}
