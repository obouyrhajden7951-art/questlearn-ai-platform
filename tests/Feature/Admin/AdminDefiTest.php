<?php

namespace Tests\Feature\Admin;

use App\Models\Defi;
use App\Models\SalleJeu;
use App\Models\Utilisateur;
use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Indice;
use App\Models\OptionReponse;
use App\Models\QuestionDefi;
use App\Models\Tentative;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesPhase4Fixtures;
use Tests\TestCase;

class AdminDefiTest extends TestCase
{
    use RefreshDatabase;
    use CreatesPhase4Fixtures;

    protected Utilisateur $admin;
    protected SalleJeu $salle;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->phase4User([
            'role' => 'ADMIN',
            'statutUtilisateur' => 1,
        ]);

        $cours = $this->phase4Course(['idUtilisateurCreateur' => $this->admin->idUtilisateur]);
        $chapitre = $this->phase4Chapter(['idCours' => $cours->idCours, 'ordreChapitre' => 1]);

        $this->salle = SalleJeu::create([
            'idChapitre' => $chapitre->idChapitre,
            'nomSalle' => 'Salle du Labyrinthe',
            'ordreSalleJeu' => 1,
            'typeSalle' => 'NIVEAU',
        ]);
    }

    public function test_admin_can_create_defi(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/defis', [
            'idSalle' => $this->salle->idSalle,
            'titreDefi' => 'Défi des Algorithmes',
            'consigne' => 'Résolvez les 3 énigmes de logique pour ouvrir le portail.',
            'typeDefi' => 'QCM',
            'scoreMinimum' => 6.5,
            'contenuConfiguration' => [
                'displayMode' => 'single_page',
                'timerMinutes' => 10,
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.titreDefi', 'Défi des Algorithmes')
            ->assertJsonPath('data.statutValidation', 'A_VALIDER');

        $this->assertDatabaseHas('defi', [
            'idSalle' => $this->salle->idSalle,
            'titreDefi' => 'Défi des Algorithmes',
            'statutValidation' => 'A_VALIDER',
        ]);
    }

    public function test_student_cannot_create_defi(): void
    {
        $etudiant = $this->phase4User(['role' => 'ETUDIANT', 'statutUtilisateur' => 1]);

        $response = $this->actingAs($etudiant, 'sanctum')->postJson('/api/admin/defis', [
            'idSalle' => $this->salle->idSalle,
            'titreDefi' => 'Tentative Hack',
            'consigne' => 'Consigne',
            'typeDefi' => 'QCM',
            'contenuConfiguration' => ['test' => 1],
        ]);

        $response->assertStatus(403);

        $this->actingAs($etudiant, 'sanctum')->putJson('/api/admin/defis/1', ['titreDefi' => 'Intrusion'])
            ->assertStatus(403);
        $this->actingAs($etudiant, 'sanctum')->deleteJson('/api/admin/defis/1')
            ->assertStatus(403);
        $this->actingAs($etudiant, 'sanctum')->postJson('/api/admin/defis/1/valider')
            ->assertStatus(403);
    }

    public function test_room_cannot_have_two_defis_of_same_type(): void
    {
        Defi::create([
            'idSalle' => $this->salle->idSalle,
            'titreDefi' => 'Premier Défi',
            'consigne' => 'Consigne 1',
            'typeDefi' => 'QCM',
            'scoreMinimum' => 5,
            'contenuConfiguration' => ['key' => 'val'],
            'statutValidation' => 'A_VALIDER',
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/defis', [
            'idSalle' => $this->salle->idSalle,
            'titreDefi' => 'Deuxième Défi',
            'consigne' => 'Consigne 2',
            'typeDefi' => 'QCM',
            'contenuConfiguration' => ['key' => 'val'],
        ]);

        $response->assertStatus(422);
    }

    public function test_defi_requires_valid_type(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/defis', [
            'idSalle' => $this->salle->idSalle,
            'titreDefi' => 'Défi Invalide',
            'consigne' => 'Consigne',
            'typeDefi' => 'TYPE_INCONNU',
            'contenuConfiguration' => ['test' => true],
        ]);

        $response->assertStatus(422);
    }

    public function test_invalid_json_is_rejected(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/defis', [
            'idSalle' => $this->salle->idSalle,
            'titreDefi' => 'Défi JSON Cassé',
            'consigne' => 'Consigne',
            'typeDefi' => 'ASSOCIATION',
            'contenuConfiguration' => 'CHAINE_NON_JSON',
        ]);

        $response->assertStatus(422);
    }

    public function test_score_minimum_out_of_bounds_is_rejected(): void
    {
        // Score > 10
        $response = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/defis', [
            'idSalle' => $this->salle->idSalle,
            'titreDefi' => 'Défi Trop Élevé',
            'consigne' => 'Consigne',
            'typeDefi' => 'QCM',
            'scoreMinimum' => 15, // Max 10
            'contenuConfiguration' => ['test' => true],
        ]);

        $response->assertStatus(422);

        // Score < 0
        $response2 = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/defis', [
            'idSalle' => $this->salle->idSalle,
            'titreDefi' => 'Défi Négatif',
            'consigne' => 'Consigne',
            'typeDefi' => 'QCM',
            'scoreMinimum' => -2, // Min 0
            'contenuConfiguration' => ['test' => true],
        ]);

        $response2->assertStatus(422);
    }

    public function test_only_admin_can_validate_or_reject_defi(): void
    {
        $defi = Defi::create([
            'idSalle' => $this->salle->idSalle,
            'titreDefi' => 'Défi à Valider',
            'consigne' => 'Consigne',
            'typeDefi' => 'QCM',
            'scoreMinimum' => 5,
            'contenuConfiguration' => ['key' => 'val'],
            'statutValidation' => 'A_VALIDER',
        ]);

        // Étudiant tente de valider
        $etudiant = $this->phase4User(['role' => 'ETUDIANT', 'statutUtilisateur' => 1]);
        $this->actingAs($etudiant, 'sanctum')->postJson("/api/admin/defis/{$defi->idDefi}/valider")
            ->assertStatus(403);

        $this->addValidQcmQuestion($defi);

        // Admin valide
        $response = $this->actingAs($this->admin, 'sanctum')->postJson("/api/admin/defis/{$defi->idDefi}/valider");
        $response->assertStatus(200)
            ->assertJsonPath('data.statutValidation', 'VALIDE');

        $this->assertDatabaseHas('defi', [
            'idDefi' => $defi->idDefi,
            'statutValidation' => 'VALIDE',
            'idUtilisateurValidateur' => $this->admin->idUtilisateur,
        ]);
    }

    public function test_admin_can_filter_defis_by_validation_status_and_search(): void
    {
        $pending = Defi::create([
            'idSalle' => $this->salle->idSalle,
            'titreDefi' => 'Cryptographie débutant',
            'consigne' => 'Consigne',
            'typeDefi' => 'QCM',
            'contenuConfiguration' => [],
            'statutValidation' => 'A_VALIDER',
        ]);

        $chapter = $this->phase4Chapter([
            'idCours' => $this->salle->chapitre->idCours,
            'ordreChapitre' => 2,
        ]);
        $otherRoom = SalleJeu::create([
            'idChapitre' => $chapter->idChapitre,
            'nomSalle' => 'Salle secondaire',
            'ordreSalleJeu' => 2,
            'typeSalle' => 'NIVEAU',
        ]);
        Defi::create([
            'idSalle' => $otherRoom->idSalle,
            'titreDefi' => 'Autre défi',
            'consigne' => 'Autre consigne',
            'typeDefi' => 'DEBUG',
            'contenuConfiguration' => [],
            'statutValidation' => 'VALIDE',
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/defis?statutValidation=A_VALIDER&recherche=Cryptographie')
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.idDefi', $pending->idDefi);
    }

    public function test_admin_cannot_validate_qcm_without_questions_or_valid_options(): void
    {
        $defi = $this->createPendingQcm();
        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/defis/{$defi->idDefi}/valider")
            ->assertStatus(422);

        $question = QuestionDefi::create([
            'idDefi' => $defi->idDefi,
            'enonceQuestionDefi' => 'Question sans réponse correcte',
            'typeQuestionDefi' => 'QCM',
            'baremeQuestionDefi' => 10,
            'ordreQuestionDefi' => 1,
        ]);
        OptionReponse::create([
            'idQuestion' => $question->idQuestion,
            'texteOptionReponse' => 'Unique option',
            'estCorrecteOptionReponse' => false,
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/defis/{$defi->idDefi}/valider")
            ->assertStatus(422);

        $this->assertDatabaseHas('defi', [
            'idDefi' => $defi->idDefi,
            'statutValidation' => 'A_VALIDER',
        ]);
    }

    public function test_editing_a_validated_question_returns_defi_to_review(): void
    {
        $defi = $this->createPendingQcm();
        $this->addValidQcmQuestion($defi);
        $this->actingAs($this->admin, 'sanctum')->postJson("/api/admin/defis/{$defi->idDefi}/valider")->assertOk();
        $question = $defi->questions()->firstOrFail();

        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/admin/questions-defi/{$question->idQuestion}", ['enonceQuestionDefi' => 'Texte révisé'])
            ->assertOk();

        $this->assertDatabaseHas('defi', [
            'idDefi' => $defi->idDefi,
            'statutValidation' => 'A_VALIDER',
            'idUtilisateurValidateur' => null,
            'dateValidation' => null,
        ]);
    }

    public function test_admin_can_delete_draft_and_its_questions_options_and_indices(): void
    {
        $defi = $this->createPendingQcm();
        $question = $this->addValidQcmQuestion($defi);
        $indice = Indice::create([
            'idDefi' => $defi->idDefi,
            'contenuIndice' => 'Relisez la leçon.',
            'ordreIndice' => 1,
        ]);

        $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/admin/defis/{$defi->idDefi}")->assertOk();

        $this->assertDatabaseMissing('defi', ['idDefi' => $defi->idDefi]);
        $this->assertDatabaseMissing('question_defi', ['idQuestion' => $question->idQuestion]);
        $this->assertDatabaseMissing('option_reponse', ['idQuestion' => $question->idQuestion]);
        $this->assertDatabaseMissing('indice', ['idIndice' => $indice->idIndice]);
    }

    public function test_admin_cannot_delete_defi_with_attempt_history(): void
    {
        $defi = $this->createPendingQcm();
        $student = $this->phase4User(['role' => 'ETUDIANT']);
        Tentative::create([
            'idUtilisateur' => $student->idUtilisateur,
            'idDefi' => $defi->idDefi,
            'statutTentative' => 'EN_COURS',
        ]);

        $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/admin/defis/{$defi->idDefi}")->assertStatus(409);
        $this->assertDatabaseHas('defi', ['idDefi' => $defi->idDefi]);
    }

    private function createPendingQcm(): Defi
    {
        return Defi::create([
            'idSalle' => $this->salle->idSalle,
            'titreDefi' => 'Défi QCM de test',
            'consigne' => 'Choisissez une réponse.',
            'typeDefi' => 'QCM',
            'contenuConfiguration' => [],
            'statutValidation' => 'A_VALIDER',
        ]);
    }

    private function addValidQcmQuestion(Defi $defi): QuestionDefi
    {
        $question = QuestionDefi::create([
            'idDefi' => $defi->idDefi,
            'enonceQuestionDefi' => 'Quelle option est correcte ?',
            'typeQuestionDefi' => 'QCM',
            'baremeQuestionDefi' => 10,
            'ordreQuestionDefi' => 1,
        ]);

        OptionReponse::create([
            'idQuestion' => $question->idQuestion,
            'texteOptionReponse' => 'Bonne réponse',
            'estCorrecteOptionReponse' => true,
        ]);
        OptionReponse::create([
            'idQuestion' => $question->idQuestion,
            'texteOptionReponse' => 'Mauvaise réponse',
            'estCorrecteOptionReponse' => false,
        ]);

        return $question;
    }
}
