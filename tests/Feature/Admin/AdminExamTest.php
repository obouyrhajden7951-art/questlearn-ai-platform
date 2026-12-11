<?php

namespace Tests\Feature\Admin;

use App\Models\Cours;
use App\Models\Examen;
use App\Models\Groupe;
use App\Models\OptionExamen;
use App\Models\QuestionExamen;
use App\Models\ReponseExamen;
use App\Models\SoumissionExamen;
use App\Models\Utilisateur;
use App\Services\Exam\AIProviderInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminExamTest extends TestCase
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
            'nomUtilisateur'    => 'Professeur',
            'prenomUtilisateur' => 'Admin',
            'email'             => 'prof.admin@questlearn.ai',
            'motDePasse'        => 'AdminSecret123',
            'role'              => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);

        $this->etudiant = Utilisateur::create([
            'nomUtilisateur'    => 'Etudiant',
            'prenomUtilisateur' => 'Test',
            'email'             => 'etudiant.test@questlearn.ai',
            'motDePasse'        => 'Secret123',
            'role'              => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        $this->cours = Cours::create([
            'titreCours'            => 'Mathématiques Avancées',
            'descriptionCours'      => 'Cours d\'examen',
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'statutCours'           => 'PUBLIE',
        ]);

        $parcours = \App\Models\Parcours::create([
            'idCours'          => $this->cours->idCours,
            'nomParcours'      => 'Parcours Examen',
            'statutParcours'   => 'ACTIF',
        ]);

        $this->groupe = Groupe::create([
            'nomGroupe'    => 'Classe Alpha',
            'idCours'      => $this->cours->idCours,
            'idParcours'   => $parcours->idParcours,
            'statutGroupe' => 'ACTIF',
        ]);
    }

    // =========================================================================
    // TEST 1 : Création d'un examen en mode BROUILLON
    // =========================================================================
    public function test_admin_peut_creer_un_examen(): void
    {
        $payload = [
            'idCours'           => $this->cours->idCours,
            'idGroupe'          => $this->groupe->idGroupe,
            'titreExamen'       => 'Examen Final Semestre 1',
            'descriptionExamen' => 'Examen sur les chapitres 1 à 4',
            'dureeMinutes'      => 90,
            'baremeTotal'       => 20.00,
        ];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/admin/exams', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('statut', 'succes')
            ->assertJsonPath('donnees.titreExamen', 'Examen Final Semestre 1')
            ->assertJsonPath('donnees.statutExamen', Examen::STATUT_BROUILLON);

        $this->assertDatabaseHas('examen', [
            'titreExamen'  => 'Examen Final Semestre 1',
            'statutExamen' => Examen::STATUT_BROUILLON,
        ]);
    }

    // =========================================================================
    // TEST 2 : Modification d'un examen existant
    // =========================================================================
    public function test_admin_peut_modifier_un_examen(): void
    {
        $examen = Examen::create([
            'idCours'          => $this->cours->idCours,
            'idGroupe'         => $this->groupe->idGroupe,
            'idAdministrateur' => $this->admin->idUtilisateur,
            'titreExamen'      => 'Titre Initial',
            'dureeMinutes'     => 60,
            'baremeTotal'      => 20,
            'statutExamen'     => Examen::STATUT_BROUILLON,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/admin/exams/{$examen->idExamen}", [
                'titreExamen'  => 'Titre Modifié',
                'dureeMinutes' => 120,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('donnees.titreExamen', 'Titre Modifié')
            ->assertJsonPath('donnees.dureeMinutes', 120);

        $this->assertDatabaseHas('examen', [
            'idExamen'     => $examen->idExamen,
            'titreExamen'  => 'Titre Modifié',
            'dureeMinutes' => 120,
        ]);
    }

    // =========================================================================
    // TEST 3 : Ajout d'une question QCM avec options
    // =========================================================================
    public function test_admin_peut_ajouter_une_question_qcm(): void
    {
        $examen = Examen::create([
            'idCours'          => $this->cours->idCours,
            'idAdministrateur' => $this->admin->idUtilisateur,
            'titreExamen'      => 'Examen QCM',
            'dureeMinutes'     => 60,
            'baremeTotal'      => 20,
        ]);

        $payload = [
            'enonceQuestion' => 'Quelle est la dérivée de x^2 ?',
            'typeQuestion'   => 'QCM',
            'baremeQuestion' => 5.0,
            'options'        => [
                ['texteOption' => '2x', 'estCorrecte' => true, 'ordreOption' => 1],
                ['texteOption' => 'x', 'estCorrecte' => false, 'ordreOption' => 2],
                ['texteOption' => 'x^3 / 3', 'estCorrecte' => false, 'ordreOption' => 3],
            ],
        ];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/exams/{$examen->idExamen}/questions", $payload);

        $response->assertStatus(201)
            ->assertJsonPath('statut', 'succes')
            ->assertJsonPath('donnees.typeQuestion', 'QCM')
            ->assertJsonPath('donnees.baremeQuestion', 5.0);

        $this->assertDatabaseHas('question_examen', [
            'idExamen'       => $examen->idExamen,
            'enonceQuestion' => 'Quelle est la dérivée de x^2 ?',
            'typeQuestion'   => 'QCM',
        ]);

        $this->assertDatabaseHas('option_examen', [
            'texteOption' => '2x',
            'estCorrecte' => 1,
        ]);
    }

    // =========================================================================
    // TEST 4 : Publication d'un examen
    // =========================================================================
    public function test_admin_peut_publier_un_examen(): void
    {
        $examen = Examen::create([
            'idCours'          => $this->cours->idCours,
            'idAdministrateur' => $this->admin->idUtilisateur,
            'titreExamen'      => 'Examen à Publier',
            'dureeMinutes'     => 60,
            'baremeTotal'      => 20,
            'statutExamen'     => Examen::STATUT_BROUILLON,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/exams/{$examen->idExamen}/publish", [
                'statutExamen' => Examen::STATUT_PUBLIE,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('donnees.statutExamen', Examen::STATUT_PUBLIE);

        $this->assertDatabaseHas('examen', [
            'idExamen'     => $examen->idExamen,
            'statutExamen' => Examen::STATUT_PUBLIE,
        ]);
    }

    // =========================================================================
    // TEST 5 : Proposition de correction IA sur une question ouverte
    // =========================================================================
    public function test_proposition_de_correction_ia(): void
    {
        // Mock du service IA
        $mockAI = $this->createMock(AIProviderInterface::class);
        $mockAI->method('evaluerReponse')->willReturn([
            'scorePropose'  => 8.5,
            'justification' => 'Bonne explication conceptuelle avec un exemple pertinent.',
        ]);
        $this->app->instance(AIProviderInterface::class, $mockAI);

        $examen = Examen::create([
            'idCours'          => $this->cours->idCours,
            'idAdministrateur' => $this->admin->idUtilisateur,
            'titreExamen'      => 'Examen IA',
            'dureeMinutes'     => 60,
            'baremeTotal'      => 10,
        ]);

        $question = QuestionExamen::create([
            'idExamen'           => $examen->idExamen,
            'enonceQuestion'     => 'Expliquez le principe de l\'encapsulation.',
            'typeQuestion'       => QuestionExamen::TYPE_TEXTE,
            'baremeQuestion'     => 10.0,
            'criteresCorrection' => 'Mentionner la visibilité privée et les accesseurs.',
        ]);

        $soumission = SoumissionExamen::create([
            'idExamen'         => $examen->idExamen,
            'idEtudiant'       => $this->etudiant->idUtilisateur,
            'statutSoumission' => SoumissionExamen::STATUT_SOUMIS,
        ]);

        $reponse = ReponseExamen::create([
            'idSoumission'     => $soumission->idSoumission,
            'idQuestionExamen' => $question->idQuestionExamen,
            'texteReponse'     => 'L\'encapsulation consiste à restreindre l\'accès direct aux données d\'un objet.',
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/exam-submissions/{$soumission->idSoumission}/ai-correction");

        $response->assertStatus(200)
            ->assertJsonPath('statut', 'succes')
            ->assertJsonPath('donnees.scoreProposeIA', 8.5);

        // La note officielle ne doit PAS être renseignée automatiquement
        $this->assertDatabaseHas('soumission_examen', [
            'idSoumission'   => $soumission->idSoumission,
            'scoreProposeIA' => 8.5,
            'scoreTotal'     => null,
        ]);
    }

    // =========================================================================
    // TEST 6 : Modification de la proposition par l'enseignant
    // =========================================================================
    public function test_enseignant_peut_modifier_la_correction(): void
    {
        $examen = Examen::create([
            'idCours'          => $this->cours->idCours,
            'idAdministrateur' => $this->admin->idUtilisateur,
            'titreExamen'      => 'Examen Révision',
            'dureeMinutes'     => 60,
            'baremeTotal'      => 10,
        ]);

        $question = QuestionExamen::create([
            'idExamen'       => $examen->idExamen,
            'enonceQuestion' => 'Question 1',
            'typeQuestion'   => 'TEXTE',
            'baremeQuestion' => 10.0,
        ]);

        $soumission = SoumissionExamen::create([
            'idExamen'         => $examen->idExamen,
            'idEtudiant'       => $this->etudiant->idUtilisateur,
            'statutSoumission' => SoumissionExamen::STATUT_EN_CORRECTION,
            'scoreProposeIA'   => 7.0,
        ]);

        $reponse = ReponseExamen::create([
            'idSoumission'     => $soumission->idSoumission,
            'idQuestionExamen' => $question->idQuestionExamen,
            'texteReponse'     => 'Ma réponse.',
            'scoreProposeIA'   => 7.0,
        ]);

        // L'enseignant décide de monter la note à 9.0 et d'ajouter un commentaire
        $response = $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/admin/exam-submissions/{$soumission->idSoumission}/correction", [
                'commentaireEnseignant' => 'Très bonne réflexion supplémentaire.',
                'reponses'              => [
                    [
                        'idReponseExamen'       => $reponse->idReponseExamen,
                        'scoreObtenu'           => 9.0,
                        'commentaireEnseignant' => 'Exemple bien choisi.',
                    ],
                ],
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('donnees.scoreTotal', 9.0)
            ->assertJsonPath('donnees.commentaireEnseignant', 'Très bonne réflexion supplémentaire.');

        $this->assertDatabaseHas('reponse_examen', [
            'idReponseExamen' => $reponse->idReponseExamen,
            'scoreObtenu'     => 9.0,
        ]);
    }

    // =========================================================================
    // TEST 7 : Interdiction de publication sans validation humaine explicite
    // =========================================================================
    public function test_publication_sans_validation_humaine_est_interdite(): void
    {
        $examen = Examen::create([
            'idCours'          => $this->cours->idCours,
            'idAdministrateur' => $this->admin->idUtilisateur,
            'titreExamen'      => 'Examen Test Publication Sans Validation',
            'dureeMinutes'     => 60,
            'baremeTotal'      => 20,
        ]);

        $soumission = SoumissionExamen::create([
            'idExamen'         => $examen->idExamen,
            'idEtudiant'       => $this->etudiant->idUtilisateur,
            'statutSoumission' => SoumissionExamen::STATUT_EN_CORRECTION,
            'scoreProposeIA'   => 14.5,
        ]);

        // Tentative directe de publication sans validation humaine préalable
        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/exam-submissions/{$soumission->idSoumission}/publish-result");

        $response->assertStatus(422)
            ->assertJsonPath('statut', 'erreur');

        // La note ne doit PAS être publiée
        $this->assertDatabaseHas('soumission_examen', [
            'idSoumission'     => $soumission->idSoumission,
            'statutSoumission' => SoumissionExamen::STATUT_EN_CORRECTION,
            'datePublication'  => null,
        ]);
    }

    // =========================================================================
    // TEST 8 : Publication réussie UNIQUEMENT après validation humaine explicite
    // =========================================================================
    public function test_publication_apres_validation_humaine_reussit(): void
    {
        $examen = Examen::create([
            'idCours'          => $this->cours->idCours,
            'idAdministrateur' => $this->admin->idUtilisateur,
            'titreExamen'      => 'Examen Final Validation',
            'dureeMinutes'     => 60,
            'baremeTotal'      => 20,
        ]);

        $soumission = SoumissionExamen::create([
            'idExamen'         => $examen->idExamen,
            'idEtudiant'       => $this->etudiant->idUtilisateur,
            'statutSoumission' => SoumissionExamen::STATUT_CORRIGE,
            'scoreTotal'       => 16.5,
        ]);

        // 1. Validation humaine préalable obligatoire
        $resValidate = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/exam-submissions/{$soumission->idSoumission}/validate");

        $resValidate->assertStatus(200)
            ->assertJsonPath('donnees.statutSoumission', SoumissionExamen::STATUT_VALIDE)
            ->assertJsonPath('donnees.idEnseignantValidateur', $this->admin->idUtilisateur);

        // 2. Publication autorisée après validation
        $resPublish = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/exam-submissions/{$soumission->idSoumission}/publish-result");

        $resPublish->assertStatus(200)
            ->assertJsonPath('donnees.statutSoumission', SoumissionExamen::STATUT_PUBLIE);

        $this->assertDatabaseHas('soumission_examen', [
            'idSoumission'     => $soumission->idSoumission,
            'statutSoumission' => SoumissionExamen::STATUT_PUBLIE,
            'scoreTotal'       => 16.5,
        ]);
    }

    // =========================================================================
    // TEST 9 : Refus d'accès aux routes admin par un étudiant
    // =========================================================================
    public function test_etudiant_ne_peut_pas_acceder_aux_routes_exam_admin(): void
    {
        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/admin/exams');

        $response->assertStatus(403);
    }
}
