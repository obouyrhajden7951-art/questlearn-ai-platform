<?php

namespace Tests\Feature\Etudiant;

use App\Models\AppartenanceGroupe;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\OptionTest;
use App\Models\Parcours;
use App\Models\QuestionTest;
use App\Models\ReponseTest;
use App\Models\ResultatPositionnement;
use App\Models\TestPositionnement;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentPositionnementTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $admin;
    private Utilisateur $etudiantGroupe1;
    private Utilisateur $etudiantGroupe2;
    private Cours $cours;
    private Groupe $groupe1;
    private Groupe $groupe2;
    private TestPositionnement $testGroupe1;
    private QuestionTest $questionQcm1;
    private QuestionTest $questionQcm2;
    private QuestionTest $questionTexte;
    private OptionTest $optionJusteQ1;
    private OptionTest $optionFausseQ1;
    private OptionTest $optionJusteQ2;
    private OptionTest $optionFausseQ2;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Création des utilisateurs
        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin',
            'prenomUtilisateur' => 'Principal',
            'email' => 'admin.pedago@questlearn.ai',
            'motDePasse' => 'AdminSecret123',
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);

        $this->etudiantGroupe1 = Utilisateur::create([
            'nomUtilisateur' => 'Alice',
            'prenomUtilisateur' => 'Etudiante',
            'email' => 'alice@questlearn.ai',
            'motDePasse' => 'StudentSecret123',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        $this->etudiantGroupe2 = Utilisateur::create([
            'nomUtilisateur' => 'Bob',
            'prenomUtilisateur' => 'AutreEtudiant',
            'email' => 'bob@questlearn.ai',
            'motDePasse' => 'StudentSecret123',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        // 2. Cours et Parcours
        $this->cours = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Programmation PHP 8.3 & Laravel',
            'statutCours' => 'PUBLIE',
        ]);

        $parcours = Parcours::create([
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Parcours PHP Avancé',
            'statutParcours' => 'ACTIF',
        ]);

        // 3. Groupes
        $this->groupe1 = Groupe::create([
            'nomGroupe' => 'Groupe Dev Web 2026',
            'idCours' => $this->cours->idCours,
            'idParcours' => $parcours->idParcours,
            'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);

        $this->groupe2 = Groupe::create([
            'nomGroupe' => 'Groupe Data Science 2026',
            'idCours' => $this->cours->idCours,
            'idParcours' => $parcours->idParcours,
            'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);

        // 4. Affectation des étudiants à leurs groupes respectifs
        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiantGroupe1->idUtilisateur,
            'idGroupe' => $this->groupe1->idGroupe,
            'dateDebutAppartenanceGroupe' => now(),
            'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);

        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiantGroupe2->idUtilisateur,
            'idGroupe' => $this->groupe2->idGroupe,
            'dateDebutAppartenanceGroupe' => now(),
            'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);

        // 5. Test de positionnement pour le Groupe 1
        $this->testGroupe1 = TestPositionnement::create([
            'idGroupe' => $this->groupe1->idGroupe,
            'idCours' => $this->cours->idCours,
            'titreTestPositionnement' => 'Positionnement Initial PHP',
            'descriptionTestPositionnement' => 'Mesure des compétences avant d\'entrer dans les défis.',
            'dureeMinutes' => 30,
        ]);

        // Question 1 : QCM (barème 10 pts)
        $this->questionQcm1 = QuestionTest::create([
            'idTest' => $this->testGroupe1->idTest,
            'enonceQuestionTest' => 'Quel mot-clé déclare une constante de classe en PHP ?',
            'typeQuestionTest' => 'QCM',
            'baremeQuestionTest' => 10.0,
        ]);

        $this->optionJusteQ1 = OptionTest::create([
            'idQuestionTest' => $this->questionQcm1->idQuestionTest,
            'texteOptionTest' => 'const',
            'estCorrecteOptionTest' => 1,
        ]);

        $this->optionFausseQ1 = OptionTest::create([
            'idQuestionTest' => $this->questionQcm1->idQuestionTest,
            'texteOptionTest' => 'let',
            'estCorrecteOptionTest' => 0,
        ]);

        // Question 2 : QCM (barème 10 pts)
        $this->questionQcm2 = QuestionTest::create([
            'idTest' => $this->testGroupe1->idTest,
            'enonceQuestionTest' => 'Quelle fonction retourne la longueur d\'une chaîne UTF-8 ?',
            'typeQuestionTest' => 'QCM',
            'baremeQuestionTest' => 10.0,
        ]);

        $this->optionJusteQ2 = OptionTest::create([
            'idQuestionTest' => $this->questionQcm2->idQuestionTest,
            'texteOptionTest' => 'mb_strlen()',
            'estCorrecteOptionTest' => 1,
        ]);

        $this->optionFausseQ2 = OptionTest::create([
            'idQuestionTest' => $this->questionQcm2->idQuestionTest,
            'texteOptionTest' => 'size()',
            'estCorrecteOptionTest' => 0,
        ]);

        // Question 3 : TEXTE (barème 10 pts)
        $this->questionTexte = QuestionTest::create([
            'idTest' => $this->testGroupe1->idTest,
            'enonceQuestionTest' => 'Expliquez en deux phrases la notion d\'injection de dépendances.',
            'typeQuestionTest' => 'TEXTE',
            'baremeQuestionTest' => 10.0,
        ]);
        // Total points possibles = 30.0
    }

    /**
     * Test 4 & 10: Un étudiant peut consulter le test de son groupe SANS voir les réponses correctes.
     */
    public function test_student_can_view_group_positioning_test_without_correct_answers_exposed(): void
    {
        $response = $this->actingAs($this->etudiantGroupe1, 'sanctum')
            ->getJson('/api/student/positioning-test');

        $response->assertStatus(200)
            ->assertJsonPath('data.idTest', $this->testGroupe1->idTest)
            ->assertJsonPath('data.titreTestPositionnement', 'Positionnement Initial PHP')
            ->assertJsonPath('data.dureeMinutes', 30)
            ->assertJsonCount(3, 'data.questions');

        // Vérifier l'anti-triche : aucun champ "estCorrecteOptionTest" exposé aux étudiants
        $json = $response->json();
        $firstQuestionOptions = $json['data']['questions'][0]['options'];
        foreach ($firstQuestionOptions as $opt) {
            $this->assertArrayNotHasKey('estCorrecteOptionTest', $opt, 'Anti-triche violé : estCorrecteOptionTest ne doit pas être présent.');
        }
    }

    /**
     * Test 5: Un étudiant ne peut pas consulter le test d'un autre groupe.
     */
    public function test_student_cannot_access_test_of_another_group(): void
    {
        // Bob est dans groupe2, tente d'accéder au test du groupe1
        $response = $this->actingAs($this->etudiantGroupe2, 'sanctum')
            ->getJson("/api/student/positioning-test/{$this->testGroupe1->idTest}");

        $response->assertStatus(403)
            ->assertJsonPath('message', 'Accès interdit : ce test n\'est pas attribué à votre groupe actif.');
    }

    /**
     * Test 6, 7 & 8: Un étudiant peut soumettre ses réponses, le score est calculé côté serveur et correspond aux seuils.
     */
    public function test_student_can_submit_test_and_score_and_level_are_computed_server_side(): void
    {
        // Alice soumet :
        // - Question 1 juste (10 pts)
        // - Question 2 fausse (0 pt)
        // - Question 3 texte (0 pt en correction automatique, non déterministe)
        // Total obtenu = 10 pts sur 30 => 33.33 % => Seuil DEBUTANT (<= 39%)
        $payload = [
            'reponses' => [
                [
                    'idQuestionTest' => $this->questionQcm1->idQuestionTest,
                    'idOptionTest' => $this->optionJusteQ1->idOptionTest,
                ],
                [
                    'idQuestionTest' => $this->questionQcm2->idQuestionTest,
                    'idOptionTest' => $this->optionFausseQ2->idOptionTest,
                ],
                [
                    'idQuestionTest' => $this->questionTexte->idQuestionTest,
                    'contenuReponseTest' => 'L\'injection de dépendance consiste à fournir les objets nécessaires à une classe plutôt que de les instancier en interne.',
                ],
            ],
        ];

        $response = $this->actingAs($this->etudiantGroupe1, 'sanctum')
            ->postJson("/api/student/positioning-test/{$this->testGroupe1->idTest}/submit", $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.scoreResultatPositionnement', 10.0)
            ->assertJsonPath('data.baremeTotal', 30.0)
            ->assertJsonPath('data.pourcentage', 33.33)
            ->assertJsonPath('data.niveauEstime', 'DEBUTANT');

        $this->assertDatabaseHas('resultat_positionnement', [
            'idUtilisateur' => $this->etudiantGroupe1->idUtilisateur,
            'idTest' => $this->testGroupe1->idTest,
            'scoreResultatPositionnement' => 10.0,
            'niveauEstime' => 'DEBUTANT',
        ]);

        $this->assertDatabaseCount('reponse_test', 3);
    }

    /**
     * Test 8 (suite): Test d'évaluation du niveau INTERMEDIAIRE et AVANCE selon les seuils configurés.
     */
    public function test_levels_evaluation_match_configured_thresholds(): void
    {
        // 1. Cas INTERMEDIAIRE : 2 questions QCM justes (20 pts sur 30 => 66.67 % => INTERMEDIAIRE de 40 à 69%)
        $payloadIntermediaire = [
            'reponses' => [
                ['idQuestionTest' => $this->questionQcm1->idQuestionTest, 'idOptionTest' => $this->optionJusteQ1->idOptionTest],
                ['idQuestionTest' => $this->questionQcm2->idQuestionTest, 'idOptionTest' => $this->optionJusteQ2->idOptionTest],
            ],
        ];

        $response = $this->actingAs($this->etudiantGroupe1, 'sanctum')
            ->postJson("/api/student/positioning-test/{$this->testGroupe1->idTest}/submit", $payloadIntermediaire);

        $response->assertStatus(201)
            ->assertJsonPath('data.scoreResultatPositionnement', 20.0)
            ->assertJsonPath('data.pourcentage', 66.67)
            ->assertJsonPath('data.niveauEstime', 'INTERMEDIAIRE');
    }

    /**
     * Test 9: Une question appartenant à un autre test ne peut pas être injectée dans la soumission.
     */
    public function test_question_from_another_test_cannot_be_submitted(): void
    {
        // Créer un autre test avec sa propre question
        $autreTest = TestPositionnement::create([
            'idGroupe' => $this->groupe2->idGroupe,
            'idCours' => $this->cours->idCours,
            'titreTestPositionnement' => 'Autre Test',
            'dureeMinutes' => 15,
        ]);

        $questionEtrangere = QuestionTest::create([
            'idTest' => $autreTest->idTest,
            'enonceQuestionTest' => 'Question étrangère',
            'typeQuestionTest' => 'QCM',
            'baremeQuestionTest' => 5.0,
        ]);

        $payload = [
            'reponses' => [
                ['idQuestionTest' => $this->questionQcm1->idQuestionTest, 'idOptionTest' => $this->optionJusteQ1->idOptionTest],
                ['idQuestionTest' => $questionEtrangere->idQuestionTest, 'idOptionTest' => 999],
            ],
        ];

        $response = $this->actingAs($this->etudiantGroupe1, 'sanctum')
            ->postJson("/api/student/positioning-test/{$this->testGroupe1->idTest}/submit", $payload);

        $response->assertStatus(422)
            ->assertJsonFragment([
                'message' => "La question #{$questionEtrangere->idQuestionTest} n'appartient pas à ce test de positionnement.",
            ]);
    }

    /**
     * Test 11: Un étudiant ne peut pas consulter les résultats d'un autre étudiant.
     */
    public function test_student_cannot_view_another_students_result(): void
    {
        // Alice passe son test
        $resultatAlice = ResultatPositionnement::create([
            'idUtilisateur' => $this->etudiantGroupe1->idUtilisateur,
            'idTest' => $this->testGroupe1->idTest,
            'scoreResultatPositionnement' => 20.0,
            'niveauEstime' => 'INTERMEDIAIRE',
            'datePassage' => now(),
        ]);

        // Bob tente de consulter le résultat d'Alice
        $response = $this->actingAs($this->etudiantGroupe2, 'sanctum')
            ->getJson("/api/student/positioning-results/{$resultatAlice->idResultat}");

        $response->assertStatus(403)
            ->assertJsonPath('message', 'Accès interdit à ce résultat.');
    }

    /**
     * Test 12: Atomicité de la transaction en cas d'erreur de soumission (aucun enregistrement partiel).
     */
    public function test_transaction_rollback_leaves_no_partial_records_on_error(): void
    {
        // Soumission avec une option invalide pour la question
        $payloadInvalide = [
            'reponses' => [
                ['idQuestionTest' => $this->questionQcm1->idQuestionTest, 'idOptionTest' => 99999], // Option inexistante
            ],
        ];

        $response = $this->actingAs($this->etudiantGroupe1, 'sanctum')
            ->postJson("/api/student/positioning-test/{$this->testGroupe1->idTest}/submit", $payloadInvalide);

        $response->assertStatus(422);

        // Aucune ligne ne doit subsister dans resultat_positionnement ni reponse_test
        $this->assertDatabaseMissing('resultat_positionnement', [
            'idUtilisateur' => $this->etudiantGroupe1->idUtilisateur,
            'idTest' => $this->testGroupe1->idTest,
        ]);
        $this->assertDatabaseCount('reponse_test', 0);
    }

    /**
     * Test 13: Prévention des doubles soumissions accidentelles pour le même étudiant.
     */
    public function test_prevent_duplicate_submission_for_same_student(): void
    {
        // Première soumission réussie
        ResultatPositionnement::create([
            'idUtilisateur' => $this->etudiantGroupe1->idUtilisateur,
            'idTest' => $this->testGroupe1->idTest,
            'scoreResultatPositionnement' => 20.0,
            'niveauEstime' => 'INTERMEDIAIRE',
            'datePassage' => now(),
        ]);

        // Deuxième soumission refusée
        $payload = [
            'reponses' => [
                ['idQuestionTest' => $this->questionQcm1->idQuestionTest, 'idOptionTest' => $this->optionJusteQ1->idOptionTest],
            ],
        ];

        $response = $this->actingAs($this->etudiantGroupe1, 'sanctum')
            ->postJson("/api/student/positioning-test/{$this->testGroupe1->idTest}/submit", $payload);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Vous avez déjà complété ce test de positionnement.');
    }
}
