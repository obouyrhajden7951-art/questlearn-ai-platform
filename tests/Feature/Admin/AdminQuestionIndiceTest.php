<?php

namespace Tests\Feature\Admin;

use App\Models\Defi;
use App\Models\QuestionDefi;
use App\Models\OptionReponse;
use App\Models\Indice;
use App\Models\SalleJeu;
use App\Models\Utilisateur;
use App\Models\Chapitre;
use App\Models\Cours;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Support\CreatesPhase4Fixtures;

class AdminQuestionIndiceTest extends TestCase
{
    use RefreshDatabase;
    use CreatesPhase4Fixtures;

    protected Utilisateur $admin;
    protected Defi $defi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->phase4User(['role' => 'ADMIN']);

        $cours = $this->phase4Course(['idUtilisateurCreateur' => $this->admin->idUtilisateur]);
        $chapitre = $this->phase4Chapter(['idCours' => $cours->idCours, 'ordreChapitre' => 1]);

        $salle = SalleJeu::create([
            'idChapitre' => $chapitre->idChapitre,
            'nomSalle' => 'Salle du Sphinx',
            'ordreSalleJeu' => 1,
            'typeSalle' => 'NIVEAU',
        ]);

        $this->defi = Defi::create([
            'idSalle' => $salle->idSalle,
            'titreDefi' => 'Défi Sphinx',
            'consigne' => 'Répondez avec sagesse.',
            'typeDefi' => 'QCM',
            'scoreMinimum' => 7,
            'contenuConfiguration' => ['key' => 'value'],
            'statutValidation' => 'A_VALIDER',
        ]);
    }

    public function test_question_can_be_added_to_defi(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')->postJson("/api/admin/defis/{$this->defi->idDefi}/questions", [
            'enonceQuestionDefi' => 'Quelle est la complexité de la recherche binaire ?',
            'typeQuestionDefi' => 'QCM',
            'baremeQuestionDefi' => 10,
            'ordreQuestionDefi' => 1,
            'options' => [
                ['texteOptionReponse' => 'O(log n)', 'estCorrecteOptionReponse' => true],
                ['texteOptionReponse' => 'O(n)', 'estCorrecteOptionReponse' => false],
            ]
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.enonceQuestionDefi', 'Quelle est la complexité de la recherche binaire ?')
            ->assertJsonCount(2, 'data.options');

        $this->assertDatabaseHas('question_defi', [
            'idDefi' => $this->defi->idDefi,
            'ordreQuestionDefi' => 1,
        ]);
    }

    public function test_two_questions_cannot_have_same_order_in_defi(): void
    {
        QuestionDefi::create([
            'idDefi' => $this->defi->idDefi,
            'enonceQuestionDefi' => 'Question 1',
            'typeQuestionDefi' => 'QCM',
            'baremeQuestionDefi' => 5,
            'ordreQuestionDefi' => 1,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')->postJson("/api/admin/defis/{$this->defi->idDefi}/questions", [
            'enonceQuestionDefi' => 'Question Doublon Ordre',
            'typeQuestionDefi' => 'TEXTE',
            'baremeQuestionDefi' => 5,
            'ordreQuestionDefi' => 1,
        ]);

        $response->assertStatus(422);
    }

    public function test_option_must_belong_to_existing_question(): void
    {
        $question = QuestionDefi::create([
            'idDefi' => $this->defi->idDefi,
            'enonceQuestionDefi' => 'Question avec Option',
            'typeQuestionDefi' => 'QCM',
            'baremeQuestionDefi' => 10,
            'ordreQuestionDefi' => 1,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')->postJson("/api/admin/questions-defi/{$question->idQuestion}/options", [
            'texteOptionReponse' => 'Option Alpha',
            'estCorrecteOptionReponse' => true,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.texteOptionReponse', 'Option Alpha');

        $this->assertDatabaseHas('option_reponse', [
            'idQuestion' => $question->idQuestion,
            'texteOptionReponse' => 'Option Alpha',
        ]);
    }

    public function test_indices_cannot_exceed_three(): void
    {
        // Ajout des indices 1, 2, 3
        Indice::create(['idDefi' => $this->defi->idDefi, 'contenuIndice' => 'Indice 1', 'ordreIndice' => 1]);
        Indice::create(['idDefi' => $this->defi->idDefi, 'contenuIndice' => 'Indice 2', 'ordreIndice' => 2]);
        Indice::create(['idDefi' => $this->defi->idDefi, 'contenuIndice' => 'Indice 3', 'ordreIndice' => 3]);

        // Tentative d'un 4ème indice
        $response = $this->actingAs($this->admin, 'sanctum')->postJson("/api/admin/defis/{$this->defi->idDefi}/indices", [
            'contenuIndice' => 'Indice Illégal 4',
            'ordreIndice' => 1, // ou autre
        ]);

        $response->assertStatus(422);
    }
}
