<?php

namespace Tests\Feature\Etudiant;

use App\Models\AppartenanceGroupe;
use App\Models\Cours;
use App\Models\Examen;
use App\Models\Groupe;
use App\Models\OptionExamen;
use App\Models\Parcours;
use App\Models\QuestionExamen;
use App\Models\ReponseExamen;
use App\Models\SoumissionExamen;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentExamTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $admin;
    private Utilisateur $etudiant;
    private Utilisateur $autreEtudiant;
    private Cours $cours;
    private Groupe $groupe;
    private Groupe $autreGroupe;
    private Examen $examen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Utilisateur::create([
            'nomUtilisateur'    => 'Professeur',
            'prenomUtilisateur' => 'Admin',
            'email'             => 'admin.studentexam@questlearn.ai',
            'motDePasse'        => 'AdminSecret123',
            'role'              => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);

        $this->etudiant = Utilisateur::create([
            'nomUtilisateur'    => 'Martin',
            'prenomUtilisateur' => 'Lucas',
            'email'             => 'lucas.martin@questlearn.ai',
            'motDePasse'        => 'Secret123',
            'role'              => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        $this->autreEtudiant = Utilisateur::create([
            'nomUtilisateur'    => 'Dupont',
            'prenomUtilisateur' => 'Sophie',
            'email'             => 'sophie.dupont@questlearn.ai',
            'motDePasse'        => 'Secret123',
            'role'              => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        $this->cours = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours'       => 'Programmation Orientée Objet',
            'descriptionCours' => 'Cours PHP/Laravel',
            'statutCours' => Cours::STATUT_PUBLIE,
        ]);

        $parcours = Parcours::create([
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Parcours examen',
            'statutParcours' => Parcours::STATUT_ACTIF,
        ]);

        $this->groupe = Groupe::create([
            'nomGroupe' => 'Groupe A',
            'idCours' => $this->cours->idCours,
            'idParcours' => $parcours->idParcours,
            'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);

        $this->autreGroupe = Groupe::create([
            'nomGroupe' => 'Groupe B',
            'idCours' => $this->cours->idCours,
            'idParcours' => $parcours->idParcours,
            'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);

        // Assigner l'étudiant à son groupe actif
        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idGroupe' => $this->groupe->idGroupe,
            'dateDebutAppartenanceGroupe' => now(),
            'statutAppartenanceGroupe' => 'ACTIF',
        ]);

        // Assigner l'autre étudiant au groupe B
        AppartenanceGroupe::create([
            'idUtilisateur' => $this->autreEtudiant->idUtilisateur,
            'idGroupe' => $this->autreGroupe->idGroupe,
            'dateDebutAppartenanceGroupe' => now(),
            'statutAppartenanceGroupe' => 'ACTIF',
        ]);

        // Créer un examen publié pour le Groupe A
        $this->examen = Examen::create([
            'idCours'          => $this->cours->idCours,
            'idGroupe'         => $this->groupe->idGroupe,
            'idAdministrateur' => $this->admin->idUtilisateur,
            'titreExamen'      => 'Examen Final POO',
            'descriptionExamen'=> 'Consignes : durée 60 minutes.',
            'dureeMinutes'     => 60,
            'baremeTotal'      => 20.00,
            'statutExamen'     => Examen::STATUT_PUBLIE,
        ]);
    }

    // =========================================================================
    // TEST 1 : Accès d'un étudiant autorisé aux examens de son groupe
    // =========================================================================
    public function test_etudiant_autorise_peut_consulter_les_examens_de_son_groupe(): void
    {
        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/student/exams');

        $response->assertStatus(200)
            ->assertJsonPath('statut', 'succes')
            ->assertJsonPath('donnees.0.titreExamen', 'Examen Final POO');
    }

    // =========================================================================
    // TEST 2 : Refus d'accès d'un étudiant non concerné par le groupe
    // =========================================================================
    public function test_refus_dacces_etudiant_dun_autre_groupe(): void
    {
        $response = $this->actingAs($this->autreEtudiant, 'sanctum')
            ->getJson("/api/student/exams/{$this->examen->idExamen}");

        $response->assertStatus(403)
            ->assertJsonPath('statut', 'erreur');
    }

    // =========================================================================
    // TEST 3 : Masquage des réponses correctes et corrigés types pour l'étudiant
    // =========================================================================
    public function test_etudiant_ne_voit_jamais_les_reponses_correctes(): void
    {
        $qcm = QuestionExamen::create([
            'idExamen'           => $this->examen->idExamen,
            'enonceQuestion'     => 'Que signifie OOP ?',
            'typeQuestion'       => 'QCM',
            'baremeQuestion'     => 5,
            'reponseAttendue'    => 'Réponse secrète prof',
            'criteresCorrection' => 'Critères secrets prof',
        ]);

        $optCorrecte = OptionExamen::create([
            'idQuestionExamen' => $qcm->idQuestionExamen,
            'texteOption'      => 'Object Oriented Programming',
            'estCorrecte'      => 1,
        ]);

        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->getJson("/api/student/exams/{$this->examen->idExamen}");

        $response->assertStatus(200);

        // Vérifier l'absence absolue de reponseAttendue, criteresCorrection et estCorrecte
        $json = $response->json();
        $this->assertArrayNotHasKey('reponseAttendue', $json['donnees']['questions'][0]);
        $this->assertArrayNotHasKey('criteresCorrection', $json['donnees']['questions'][0]);
        $this->assertArrayNotHasKey('estCorrecte', $json['donnees']['questions'][0]['options'][0]);
    }

    // =========================================================================
    // TEST 4 : Démarrage d'un examen autorisé
    // =========================================================================
    public function test_etudiant_peut_demarrer_un_examen(): void
    {
        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/student/exams/{$this->examen->idExamen}/start");

        $response->assertStatus(200)
            ->assertJsonPath('statut', 'succes')
            ->assertJsonStructure([
                'statut',
                'donnees' => [
                    'idSoumission',
                    'dateDebut',
                    'dureeMinutes',
                ],
            ]);

        $this->assertDatabaseHas('soumission_examen', [
            'idExamen'         => $this->examen->idExamen,
            'idEtudiant'       => $this->etudiant->idUtilisateur,
            'statutSoumission' => SoumissionExamen::STATUT_EN_COURS,
        ]);
    }

    // =========================================================================
    // TEST 5 : Soumission d'un examen et correction automatique immédiate du QCM
    // =========================================================================
    public function test_soumission_examen_avec_correction_automatique_qcm(): void
    {
        // 1. Préparer une question QCM
        $qcm = QuestionExamen::create([
            'idExamen'       => $this->examen->idExamen,
            'enonceQuestion' => 'Quelle instruction affiche du texte en PHP ?',
            'typeQuestion'   => 'QCM',
            'baremeQuestion' => 4.0,
        ]);

        $opt1 = OptionExamen::create([
            'idQuestionExamen' => $qcm->idQuestionExamen,
            'texteOption'      => 'echo',
            'estCorrecte'      => 1,
        ]);
        $opt2 = OptionExamen::create([
            'idQuestionExamen' => $qcm->idQuestionExamen,
            'texteOption'      => 'print_view',
            'estCorrecte'      => 0,
        ]);

        // Démarrer l'examen
        $soumission = SoumissionExamen::create([
            'idExamen'         => $this->examen->idExamen,
            'idEtudiant'       => $this->etudiant->idUtilisateur,
            'dateDebut'        => now(),
            'statutSoumission' => SoumissionExamen::STATUT_EN_COURS,
        ]);

        // Soumettre avec la bonne option
        $payload = [
            'reponses' => [
                [
                    'idQuestionExamen' => $qcm->idQuestionExamen,
                    'idOptionExamen'   => $opt1->idOptionExamen,
                ],
            ],
        ];

        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/student/exams/{$this->examen->idExamen}/submit", $payload);

        $response->assertStatus(200)
            ->assertJsonPath('statut', 'succes')
            ->assertJsonPath('donnees.statutSoumission', SoumissionExamen::STATUT_SOUMIS);

        // Vérifier que la réponse a été enregistrée et corrigée automatiquement
        $this->assertDatabaseHas('reponse_examen', [
            'idSoumission'     => $soumission->idSoumission,
            'idQuestionExamen' => $qcm->idQuestionExamen,
            'idOptionExamen'   => $opt1->idOptionExamen,
            'scoreObtenu'      => 4.0,
            'statutCorrection' => ReponseExamen::STATUT_VALIDEE,
        ]);
    }

    // =========================================================================
    // TEST 5bis-A : Rejet d'une question provenant d'un autre examen
    // =========================================================================
    public function test_soumission_question_provenant_dun_autre_examen_est_rejetee(): void
    {
        $autreExamen = Examen::create([
            'idCours'          => $this->cours->idCours,
            'idAdministrateur' => $this->admin->idUtilisateur,
            'titreExamen'      => 'Autre Examen Infiltré',
            'dureeMinutes'     => 60,
            'baremeTotal'      => 10,
            'statutExamen'     => Examen::STATUT_PUBLIE,
        ]);

        $questionAutre = QuestionExamen::create([
            'idExamen'       => $autreExamen->idExamen,
            'enonceQuestion' => 'Question pirate d\'un autre examen ?',
            'typeQuestion'   => 'TEXTE',
            'baremeQuestion' => 5,
        ]);

        $soumission = SoumissionExamen::create([
            'idExamen'         => $this->examen->idExamen,
            'idEtudiant'       => $this->etudiant->idUtilisateur,
            'dateDebut'        => now(),
            'statutSoumission' => SoumissionExamen::STATUT_EN_COURS,
        ]);

        $payload = [
            'reponses' => [
                [
                    'idQuestionExamen' => $questionAutre->idQuestionExamen,
                    'texteReponse'     => 'Tentative frauduleuse',
                ],
            ],
        ];

        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/student/exams/{$this->examen->idExamen}/submit", $payload);

        $response->assertStatus(422)
            ->assertJsonPath('statut', 'erreur');
    }

    // =========================================================================
    // TEST 5bis-B : Rejet d'une option provenant d'une autre question
    // =========================================================================
    public function test_soumission_option_provenant_dune_autre_question_est_rejetee(): void
    {
        $q1 = QuestionExamen::create([
            'idExamen'       => $this->examen->idExamen,
            'enonceQuestion' => 'Question 1',
            'typeQuestion'   => 'QCM',
            'baremeQuestion' => 2,
        ]);

        $q2 = QuestionExamen::create([
            'idExamen'       => $this->examen->idExamen,
            'enonceQuestion' => 'Question 2',
            'typeQuestion'   => 'QCM',
            'baremeQuestion' => 2,
        ]);

        $optionQ2 = OptionExamen::create([
            'idQuestionExamen' => $q2->idQuestionExamen,
            'texteOption'      => 'Option liée à Q2 uniquement',
            'estCorrecte'      => 1,
        ]);

        $soumission = SoumissionExamen::create([
            'idExamen'         => $this->examen->idExamen,
            'idEtudiant'       => $this->etudiant->idUtilisateur,
            'dateDebut'        => now(),
            'statutSoumission' => SoumissionExamen::STATUT_EN_COURS,
        ]);

        // On soumet Q1 avec l'option de Q2
        $payload = [
            'reponses' => [
                [
                    'idQuestionExamen' => $q1->idQuestionExamen,
                    'idOptionExamen'   => $optionQ2->idOptionExamen,
                ],
            ],
        ];

        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/student/exams/{$this->examen->idExamen}/submit", $payload);

        $response->assertStatus(422)
            ->assertJsonPath('statut', 'erreur');
    }

    // =========================================================================
    // TEST 5bis-C : Rejet des réponses répétées pour une même question
    // =========================================================================
    public function test_soumission_reponses_repetees_est_rejetee(): void
    {
        $q = QuestionExamen::create([
            'idExamen'       => $this->examen->idExamen,
            'enonceQuestion' => 'Question unique',
            'typeQuestion'   => 'TEXTE',
            'baremeQuestion' => 5,
        ]);

        $soumission = SoumissionExamen::create([
            'idExamen'         => $this->examen->idExamen,
            'idEtudiant'       => $this->etudiant->idUtilisateur,
            'dateDebut'        => now(),
            'statutSoumission' => SoumissionExamen::STATUT_EN_COURS,
        ]);

        // Deux réponses pour la même question $q
        $payload = [
            'reponses' => [
                [
                    'idQuestionExamen' => $q->idQuestionExamen,
                    'texteReponse'     => 'Première réponse',
                ],
                [
                    'idQuestionExamen' => $q->idQuestionExamen,
                    'texteReponse'     => 'Deuxième réponse contradictoire',
                ],
            ],
        ];

        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/student/exams/{$this->examen->idExamen}/submit", $payload);

        $response->assertStatus(422);
    }

    // =========================================================================
    // TEST 5bis-D : Rejet de la soumission d'un examen expiré (durée dépassée)
    // =========================================================================
    public function test_soumission_examen_expire_est_rejetee(): void
    {
        $q = QuestionExamen::create([
            'idExamen'       => $this->examen->idExamen,
            'enonceQuestion' => 'Question rapide',
            'typeQuestion'   => 'TEXTE',
            'baremeQuestion' => 5,
        ]);

        // Examen de 60 minutes commencé il y a 90 minutes
        $soumission = SoumissionExamen::create([
            'idExamen'         => $this->examen->idExamen,
            'idEtudiant'       => $this->etudiant->idUtilisateur,
            'dateDebut'        => now()->subMinutes(90),
            'statutSoumission' => SoumissionExamen::STATUT_EN_COURS,
        ]);

        $payload = [
            'reponses' => [
                [
                    'idQuestionExamen' => $q->idQuestionExamen,
                    'texteReponse'     => 'Réponse trop tardive',
                ],
            ],
        ];

        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/student/exams/{$this->examen->idExamen}/submit", $payload);

        $response->assertStatus(422)
            ->assertJsonPath('statut', 'erreur');
    }

    // =========================================================================
    // TEST 5bis-E : Contrôle des examens globaux (idGroupe = null)
    // =========================================================================
    public function test_acces_aux_examens_globaux_selon_cours(): void
    {
        // Examen global au cours de POO ($this->cours)
        $examenGlobal = Examen::create([
            'idCours'          => $this->cours->idCours,
            'idGroupe'         => null, // Accessible à tout étudiant inscrit au cours
            'idAdministrateur' => $this->admin->idUtilisateur,
            'titreExamen'      => 'Examen Global POO Promotion',
            'dureeMinutes'     => 120,
            'baremeTotal'      => 20,
            'statutExamen'     => Examen::STATUT_PUBLIE,
        ]);

        // 1. $this->etudiant est inscrit dans un groupe du cours -> ACCÈS AUTORISÉ (200)
        $resAutorise = $this->actingAs($this->etudiant, 'sanctum')
            ->getJson("/api/student/exams/{$examenGlobal->idExamen}");
        $resAutorise->assertStatus(200);

        // 2. Créer un étudiant inscrit à un autre cours totalement indépendant
        $autreCours = Cours::create([
            'titreCours'       => 'Histoire de l\'Art',
            'descriptionCours' => 'Autre matière',
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'statutCours'      => Cours::STATUT_PUBLIE,
        ]);
        $autreParcours = Parcours::create([
            'idCours' => $autreCours->idCours,
            'nomParcours' => 'Parcours Art',
            'statutParcours' => Parcours::STATUT_ACTIF,
        ]);
        $groupeAutreCours = Groupe::create([
            'nomGroupe'        => 'Classe Art',
            'idAdministrateur' => $this->admin->idUtilisateur,
            'idCours'          => $autreCours->idCours,
            'idParcours'       => $autreParcours->idParcours,
            'statutGroupe'     => Groupe::STATUT_ACTIF,
        ]);
        $etudiantEtranger = Utilisateur::create([
            'nomUtilisateur'    => 'Etranger',
            'prenomUtilisateur' => 'Paul',
            'email'             => 'paul.etranger@questlearn.ai',
            'motDePasse'        => 'Secret123',
            'role'              => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);
        AppartenanceGroupe::create([
            'idUtilisateur' => $etudiantEtranger->idUtilisateur,
            'idGroupe' => $groupeAutreCours->idGroupe,
            'dateDebutAppartenanceGroupe' => now(),
            'statutAppartenanceGroupe' => 'ACTIF',
        ]);

        // L'étudiant étranger au cours ne doit PAS pouvoir accéder à l'examen global
        $resRefuse = $this->actingAs($etudiantEtranger, 'sanctum')
            ->getJson("/api/student/exams/{$examenGlobal->idExamen}");
        $resRefuse->assertStatus(403);
    }

    // =========================================================================
    // TEST 6 : Impossibilité de consulter la note AVANT publication officielle
    // =========================================================================
    public function test_etudiant_ne_peut_pas_voir_la_note_avant_publication(): void
    {
        $soumission = SoumissionExamen::create([
            'idExamen'         => $this->examen->idExamen,
            'idEtudiant'       => $this->etudiant->idUtilisateur,
            'statutSoumission' => SoumissionExamen::STATUT_CORRIGE, // Enseignant a corrigé mais pas publié !
            'scoreTotal'       => 18.0,
            'commentaireEnseignant' => 'Excellent travail.',
        ]);

        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->getJson("/api/student/exam-submissions/{$soumission->idSoumission}/result");

        $response->assertStatus(403)
            ->assertJsonPath('statut', 'erreur');
    }

    // =========================================================================
    // TEST 7 : Consultation autorisée APRÈS publication officielle
    // =========================================================================
    public function test_etudiant_peut_consulter_la_note_apres_publication(): void
    {
        $soumission = SoumissionExamen::create([
            'idExamen'               => $this->examen->idExamen,
            'idEtudiant'             => $this->etudiant->idUtilisateur,
            'statutSoumission'       => SoumissionExamen::STATUT_PUBLIE,
            'scoreTotal'             => 18.5,
            'commentaireEnseignant'  => 'Bravo pour votre rigueur.',
            'idEnseignantValidateur' => $this->admin->idUtilisateur,
            'dateValidation'         => now(),
            'datePublication'        => now(),
        ]);

        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->getJson("/api/student/exam-submissions/{$soumission->idSoumission}/result");

        $response->assertStatus(200)
            ->assertJsonPath('statut', 'succes')
            ->assertJsonPath('donnees.scoreTotal', 18.5)
            ->assertJsonPath('donnees.commentaireEnseignant', 'Bravo pour votre rigueur.');
    }

    // =========================================================================
    // TEST 8 : Protection contre la consultation des résultats d'un autre étudiant
    // =========================================================================
    public function test_etudiant_ne_peut_pas_consulter_la_copie_dun_autre(): void
    {
        $soumissionAutre = SoumissionExamen::create([
            'idExamen'         => $this->examen->idExamen,
            'idEtudiant'       => $this->autreEtudiant->idUtilisateur,
            'statutSoumission' => SoumissionExamen::STATUT_PUBLIE,
            'scoreTotal'       => 19.0,
            'datePublication'  => now(),
        ]);

        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->getJson("/api/student/exam-submissions/{$soumissionAutre->idSoumission}/result");

        $response->assertStatus(404);
    }
}
