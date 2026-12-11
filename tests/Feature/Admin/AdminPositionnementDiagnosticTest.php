<?php

namespace Tests\Feature\Admin;

use App\Models\Cours;
use App\Models\ResultatPositionnement;
use App\Models\TestPositionnement;
use App\Models\Utilisateur;
use Tests\Support\CreatesPhase4Fixtures;
use Tests\TestCase;

/**
 * Validation admin des diagnostics de positionnement.
 * Le score calculé par le système ne doit jamais être modifié ici.
 */
class AdminPositionnementDiagnosticTest extends TestCase
{
    use CreatesPhase4Fixtures;

    private Utilisateur $admin;
    private Utilisateur $etudiant;
    private TestPositionnement $test;
    private ResultatPositionnement $resultat;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->phase4User(['role' => Utilisateur::ROLE_ADMIN, 'statutUtilisateur' => 1]);
        $this->etudiant = $this->phase4User(['role' => Utilisateur::ROLE_ETUDIANT, 'statutUtilisateur' => 1]);
        $cours = $this->phase4Course([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'statutCours' => Cours::STATUT_PUBLIE,
        ]);
        $chapitre = $this->phase4Chapter(['idCours' => $cours->idCours, 'ordreChapitre' => 1]);
        $groupe = \App\Models\Groupe::create([
            'idCours' => $cours->idCours,
            'idParcours' => \App\Models\Parcours::create([
                'idCours' => $cours->idCours, 'nomParcours' => 'P diag', 'statutParcours' => 'ACTIF',
            ])->idParcours,
            'nomGroupe' => 'Groupe diag',
            'statutGroupe' => 'ACTIF',
        ]);
        $this->test = TestPositionnement::create([
            'idGroupe' => $groupe->idGroupe,
            'idCours' => $cours->idCours,
            'titreTestPositionnement' => 'Test diagnostic',
            'dureeMinutes' => 30,
            'statutTestPositionnement' => TestPositionnement::STATUT_PUBLIE,
        ]);
        $this->resultat = ResultatPositionnement::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idTest' => $this->test->idTest,
            'scoreResultatPositionnement' => 14.0,
            'niveauEstime' => ResultatPositionnement::NIVEAU_INTERMEDIAIRE,
            'datePassage' => now(),
        ]);
    }

    private function validationUrl(): string
    {
        return "/api/admin/positioning-tests/{$this->test->idTest}/results/{$this->etudiant->idUtilisateur}/validation";
    }

    public function test_admin_can_validate_diagnostic_without_changing_score(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')->putJson($this->validationUrl(), [
            'statutValidation' => 'VALIDE',
            'commentaireAdmin' => 'Niveau cohérent avec les échanges en cours.',
            'scoreResultatPositionnement' => 999, // doit être ignoré
        ]);

        $response->assertOk()
            ->assertJsonPath('data.statutValidation', 'VALIDE')
            ->assertJsonPath('data.commentaireAdmin', 'Niveau cohérent avec les échanges en cours.')
            ->assertJsonPath('data.idAdminValidateur', $this->admin->idUtilisateur)
            ->assertJsonPath('data.scoreResultatPositionnement', 14.0)
            ->assertJsonPath('data.niveauEstime', 'INTERMEDIAIRE');

        $this->assertNotNull($this->resultat->fresh()->dateValidationDiagnostic);
        $this->assertDatabaseHas('historique_activite', [
            'typeActivite' => 'validation_diagnostic',
            'idAdministrateur' => $this->admin->idUtilisateur,
            'idEtudiant' => $this->etudiant->idUtilisateur,
        ]);
    }

    public function test_resubmitting_same_status_is_rejected(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->putJson($this->validationUrl(), ['statutValidation' => 'VALIDE'])
            ->assertOk();

        $this->actingAs($this->admin, 'sanctum')
            ->putJson($this->validationUrl(), ['statutValidation' => 'VALIDE'])
            ->assertStatus(422);
    }

    public function test_admin_can_revise_a_validated_diagnostic(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->putJson($this->validationUrl(), ['statutValidation' => 'VALIDE'])
            ->assertOk();

        $this->actingAs($this->admin, 'sanctum')
            ->putJson($this->validationUrl(), ['statutValidation' => 'REVISE', 'commentaireAdmin' => 'À revoir'])
            ->assertOk()
            ->assertJsonPath('data.statutValidation', 'REVISE');
    }

    public function test_invalid_status_is_rejected(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->putJson($this->validationUrl(), ['statutValidation' => 'EN_ATTENTE'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('statutValidation');
    }

    public function test_student_cannot_validate_a_diagnostic(): void
    {
        $this->actingAs($this->etudiant, 'sanctum')
            ->putJson($this->validationUrl(), ['statutValidation' => 'VALIDE'])
            ->assertStatus(403);
    }

    public function test_unknown_result_or_test_returns_404(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/admin/positioning-tests/{$this->test->idTest}/results/999999/validation", ['statutValidation' => 'VALIDE'])
            ->assertStatus(404);

        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/admin/positioning-tests/999999/results/{$this->etudiant->idUtilisateur}/validation", ['statutValidation' => 'VALIDE'])
            ->assertStatus(404);
    }
}
