<?php

namespace Tests\Feature\Etudiant;

use App\Models\AppartenanceGroupe;
use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Defi;
use App\Models\DecisionAdmin;
use App\Models\EtapeParcours;
use App\Models\Groupe;
use App\Models\OptionReponse;
use App\Models\Parcours;
use App\Models\ProgressionEtudiant;
use App\Models\QuestionDefi;
use App\Models\ReponseEtudiant;
use App\Models\SalleJeu;
use App\Models\Tentative;
use App\Models\Utilisateur;
use App\Models\NotificationAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesPhase4Fixtures;
use Tests\TestCase;

class TentativeCorrectionTest extends TestCase
{
    use RefreshDatabase;
    use CreatesPhase4Fixtures;

    protected Utilisateur $etudiant;
    protected Utilisateur $autreEtudiant;
    protected Utilisateur $admin;
    protected Cours $cours;
    protected Parcours $parcours;
    protected Groupe $groupe;
    protected SalleJeu $salle1;
    protected SalleJeu $salle2;
    protected Defi $defiValide;
    protected Defi $defiNonValide;
    protected QuestionDefi $question1;
    protected QuestionDefi $question2;
    protected OptionReponse $optionQ1Juste;
    protected OptionReponse $optionQ1Fausse;
    protected OptionReponse $optionQ2Juste;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->phase4User(['role' => 'ADMIN']);
        $this->etudiant = $this->phase4User(['role' => 'ETUDIANT']);
        $this->autreEtudiant = $this->phase4User(['role' => 'ETUDIANT']);

        $this->cours = $this->phase4Course(['idUtilisateurCreateur' => $this->admin->idUtilisateur, 'statutCours' => 'PUBLIE']);
        $chapitre1 = $this->phase4Chapter(['idCours' => $this->cours->idCours, 'ordreChapitre' => 1]);
        $chapitre2 = $this->phase4Chapter(['idCours' => $this->cours->idCours, 'ordreChapitre' => 2]);

        $this->parcours = Parcours::create([
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Parcours Gamifié Phase 6',
            'statutParcours' => 'ACTIF',
        ]);

        $this->salle1 = SalleJeu::create([
            'idChapitre' => $chapitre1->idChapitre,
            'nomSalle' => 'Salle Ouverte',
            'ordreSalleJeu' => 1,
            'typeSalle' => 'NIVEAU',
        ]);

        $this->salle2 = SalleJeu::create([
            'idChapitre' => $chapitre2->idChapitre,
            'nomSalle' => 'Salle Verrouillee',
            'ordreSalleJeu' => 2,
            'typeSalle' => 'NIVEAU',
        ]);

        EtapeParcours::create(['idParcours' => $this->parcours->idParcours, 'idSalle' => $this->salle1->idSalle, 'ordreEtapeParcours' => 1]);
        EtapeParcours::create(['idParcours' => $this->parcours->idParcours, 'idSalle' => $this->salle2->idSalle, 'ordreEtapeParcours' => 2]);

        $this->groupe = Groupe::create([
            'idCours' => $this->cours->idCours,
            'idParcours' => $this->parcours->idParcours,
            'nomGroupe' => 'Groupe des Conquérants',
            'statutGroupe' => 'ACTIF',
        ]);

        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idGroupe' => $this->groupe->idGroupe,
            'dateDebutAppartenanceGroupe' => now(),
            'statutAppartenanceGroupe' => 'ACTIF',
        ]);

        // Progression de l'étudiant : Salle 1 DEBLOQUEE, Salle 2 VERROUILLEE
        ProgressionEtudiant::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idSalle' => $this->salle1->idSalle,
            'statutProgressionEtudiant' => 'DEBLOQUEE',
            'dateDeblocage' => now(),
        ]);

        ProgressionEtudiant::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idSalle' => $this->salle2->idSalle,
            'statutProgressionEtudiant' => 'VERROUILLEE',
            'dateDeblocage' => null,
        ]);

        // Défi 1 (Validé, scoreMinimum = 6.00)
        $this->defiValide = Defi::create([
            'idSalle' => $this->salle1->idSalle,
            'titreDefi' => 'Défi Logique 1',
            'consigne' => 'Résolvez pour avancer.',
            'typeDefi' => 'QCM',
            'scoreMinimum' => 6.00,
            'contenuConfiguration' => ['timer' => 10],
            'statutValidation' => 'VALIDE',
            'idUtilisateurValidateur' => $this->admin->idUtilisateur,
            'dateValidation' => now(),
        ]);

        // Questions avec barème : 2 questions de 10 points (total = 20 points)
        $this->question1 = QuestionDefi::create([
            'idDefi' => $this->defiValide->idDefi,
            'enonceQuestionDefi' => 'Question 1 : 2 + 2 = ?',
            'typeQuestionDefi' => 'QCM',
            'baremeQuestionDefi' => 10.00,
            'ordreQuestionDefi' => 1,
        ]);

        $this->optionQ1Juste = OptionReponse::create([
            'idQuestion' => $this->question1->idQuestion,
            'texteOptionReponse' => '4',
            'estCorrecteOptionReponse' => true,
        ]);

        $this->optionQ1Fausse = OptionReponse::create([
            'idQuestion' => $this->question1->idQuestion,
            'texteOptionReponse' => '5',
            'estCorrecteOptionReponse' => false,
        ]);

        $this->question2 = QuestionDefi::create([
            'idDefi' => $this->defiValide->idDefi,
            'enonceQuestionDefi' => 'Question 2 : Capitale de la France ?',
            'typeQuestionDefi' => 'QCM',
            'baremeQuestionDefi' => 10.00,
            'ordreQuestionDefi' => 2,
        ]);

        $this->optionQ2Juste = OptionReponse::create([
            'idQuestion' => $this->question2->idQuestion,
            'texteOptionReponse' => 'Paris',
            'estCorrecteOptionReponse' => true,
        ]);

        // Défi non validé
        $this->defiNonValide = Defi::create([
            'idSalle' => $this->salle2->idSalle,
            'titreDefi' => 'Défi Salle Verrouillee',
            'consigne' => 'Consigne',
            'typeDefi' => 'QCM',
            'scoreMinimum' => 5.00,
            'contenuConfiguration' => ['key' => 'val'],
            'statutValidation' => 'A_VALIDER',
        ]);
    }

    public function test_1_demarrage_d_une_tentative(): void
    {
        $response = $this->actingAs($this->etudiant, 'sanctum')->postJson("/api/student/defis/{$this->defiValide->idDefi}/start");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.idDefi', $this->defiValide->idDefi)
            ->assertJsonPath('data.statutTentative', 'EN_COURS');

        $this->assertDatabaseHas('tentative', [
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defiValide->idDefi,
            'statutTentative' => 'EN_COURS',
        ]);

        // Le démarrage ne modifie pas la progression (hors périmètre Phase 6).
        $this->assertDatabaseHas('progression_etudiant', [
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idSalle' => $this->salle1->idSalle,
            'statutProgressionEtudiant' => 'DEBLOQUEE',
        ]);
    }

    public function test_2_reprise_d_une_tentative_existante(): void
    {
        // Créer une première tentative en cours
        $tentative1 = Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defiValide->idDefi,
            'statutTentative' => 'EN_COURS',
            'nbEssais' => 1,
        ]);

        // Appeler start à nouveau -> Doit retourner la tentative existante
        $response = $this->actingAs($this->etudiant, 'sanctum')->postJson("/api/student/defis/{$this->defiValide->idDefi}/start");

        $response->assertStatus(200)
            ->assertJsonPath('data.idTentative', $tentative1->idTentative);

        // Une seule tentative en base
        $this->assertEquals(1, Tentative::where('idUtilisateur', $this->etudiant->idUtilisateur)->count());
    }

    public function test_3_refus_acces_a_un_defi_non_valide(): void
    {
        $response = $this->actingAs($this->etudiant, 'sanctum')->postJson("/api/student/defis/{$this->defiNonValide->idDefi}/start");

        $response->assertStatus(403);
    }

    public function test_4_refus_acces_a_une_salle_verrouillee(): void
    {
        // Valider le défi de la salle 2
        $this->defiNonValide->update(['statutValidation' => 'VALIDE']);

        // Mais la salle 2 est VERROUILLEE dans progression_etudiant
        $response = $this->actingAs($this->etudiant, 'sanctum')->postJson("/api/student/defis/{$this->defiNonValide->idDefi}/start");

        $response->assertStatus(403);
    }

    public function test_5_enregistrement_d_une_reponse_qcm_correcte(): void
    {
        $tentative = Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defiValide->idDefi,
            'statutTentative' => 'EN_COURS',
            'nbEssais' => 1,
        ]);

        $response = $this->actingAs($this->etudiant, 'sanctum')->postJson("/api/student/tentatives/{$tentative->idTentative}/reponses", [
            'idQuestion' => $this->question1->idQuestion,
            'idOption' => $this->optionQ1Juste->idOption,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('reponse_etudiant', [
            'idTentative' => $tentative->idTentative,
            'idQuestion' => $this->question1->idQuestion,
            'idOption' => $this->optionQ1Juste->idOption,
            'estCorrecteReponseEtudiant' => 1,
            'pointsObtenus' => 10.00,
        ]);
    }

    public function test_6_enregistrement_d_une_reponse_qcm_incorrecte(): void
    {
        $tentative = Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defiValide->idDefi,
            'statutTentative' => 'EN_COURS',
            'nbEssais' => 1,
        ]);

        $response = $this->actingAs($this->etudiant, 'sanctum')->postJson("/api/student/tentatives/{$tentative->idTentative}/reponses", [
            'idQuestion' => $this->question1->idQuestion,
            'idOption' => $this->optionQ1Fausse->idOption,
        ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('reponse_etudiant', [
            'idTentative' => $tentative->idTentative,
            'idQuestion' => $this->question1->idQuestion,
            'idOption' => $this->optionQ1Fausse->idOption,
            'estCorrecteReponseEtudiant' => 0,
            'pointsObtenus' => 0.00,
        ]);
    }

    public function test_7_refus_d_une_option_appartenant_a_une_autre_question(): void
    {
        $tentative = Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defiValide->idDefi,
            'statutTentative' => 'EN_COURS',
            'nbEssais' => 1,
        ]);

        // Envoyer l'option de Q2 pour la question Q1
        $response = $this->actingAs($this->etudiant, 'sanctum')->postJson("/api/student/tentatives/{$tentative->idTentative}/reponses", [
            'idQuestion' => $this->question1->idQuestion,
            'idOption' => $this->optionQ2Juste->idOption,
        ]);

        $response->assertStatus(422);
    }

    public function test_8_calcul_du_score_et_9_reussite_quand_score_atteint_seuil(): void
    {
        $tentative = Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defiValide->idDefi,
            'statutTentative' => 'EN_COURS',
            'nbEssais' => 1,
        ]);

        // Répondre juste aux deux questions : 20 / 20 points -> 10/10 (Seuil requis = 6.00)
        ReponseEtudiant::create([
            'idTentative' => $tentative->idTentative,
            'idQuestion' => $this->question1->idQuestion,
            'idOption' => $this->optionQ1Juste->idOption,
            'contenuReponseEtudiant' => '4',
            'estCorrecteReponseEtudiant' => 1,
            'numeroEssai' => 1,
            'pointsObtenus' => 10.00,
        ]);

        ReponseEtudiant::create([
            'idTentative' => $tentative->idTentative,
            'idQuestion' => $this->question2->idQuestion,
            'idOption' => $this->optionQ2Juste->idOption,
            'contenuReponseEtudiant' => 'Paris',
            'estCorrecteReponseEtudiant' => 1,
            'numeroEssai' => 1,
            'pointsObtenus' => 10.00,
        ]);

        $response = $this->actingAs($this->etudiant, 'sanctum')->postJson("/api/student/tentatives/{$tentative->idTentative}/submit");

        $response->assertStatus(200)
            ->assertJsonPath('data.scoreTentative', 10)
            ->assertJsonPath('data.pointsTotal', 20)
            ->assertJsonPath('data.statutTentative', 'REUSSIE');

        $this->assertDatabaseHas('tentative', [
            'idTentative' => $tentative->idTentative,
            'statutTentative' => 'REUSSIE',
            'scoreTentative' => 10.00,
        ]);
    }

    public function test_10_echec_quand_score_inferieur_au_seuil(): void
    {
        $tentative = Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defiValide->idDefi,
            'statutTentative' => 'EN_COURS',
            'nbEssais' => 1,
        ]);

        // Répondre faux à Q1 (0 pt) et juste à Q2 (10 pts) -> 10 / 20 = 5/10 (Seuil requis = 6.00)
        ReponseEtudiant::create([
            'idTentative' => $tentative->idTentative,
            'idQuestion' => $this->question1->idQuestion,
            'idOption' => $this->optionQ1Fausse->idOption,
            'contenuReponseEtudiant' => '5',
            'estCorrecteReponseEtudiant' => 0,
            'numeroEssai' => 1,
            'pointsObtenus' => 0.00,
        ]);

        ReponseEtudiant::create([
            'idTentative' => $tentative->idTentative,
            'idQuestion' => $this->question2->idQuestion,
            'idOption' => $this->optionQ2Juste->idOption,
            'contenuReponseEtudiant' => 'Paris',
            'estCorrecteReponseEtudiant' => 1,
            'numeroEssai' => 1,
            'pointsObtenus' => 10.00,
        ]);

        $response = $this->actingAs($this->etudiant, 'sanctum')->postJson("/api/student/tentatives/{$tentative->idTentative}/submit");

        $response->assertStatus(200)
            ->assertJsonPath('data.scoreTentative', 5)
            ->assertJsonPath('data.statutTentative', 'ECHOUEE');

        $this->assertDatabaseHas('tentative', [
            'idTentative' => $tentative->idTentative,
            'statutTentative' => 'ECHOUEE',
            'scoreTentative' => 5.00,
        ]);
    }

    public function test_11_refus_de_soumission_repetee(): void
    {
        $tentative = Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defiValide->idDefi,
            'statutTentative' => 'REUSSIE', // Déjà clôturée
            'dateFinTentative' => now(),
            'scoreTentative' => 10.00,
        ]);

        $response = $this->actingAs($this->etudiant, 'sanctum')->postJson("/api/student/tentatives/{$tentative->idTentative}/submit");

        $response->assertStatus(422);
    }

    public function test_12_refus_de_modification_apres_cloture(): void
    {
        $tentative = Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defiValide->idDefi,
            'statutTentative' => 'REUSSIE',
            'dateFinTentative' => now(),
            'scoreTentative' => 10.00,
        ]);

        $response = $this->actingAs($this->etudiant, 'sanctum')->postJson("/api/student/tentatives/{$tentative->idTentative}/reponses", [
            'idQuestion' => $this->question1->idQuestion,
            'idOption' => $this->optionQ1Juste->idOption,
        ]);

        $response->assertStatus(422);
    }

    public function test_13_protection_des_donnees_entre_etudiants(): void
    {
        $tentative = Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defiValide->idDefi,
            'statutTentative' => 'EN_COURS',
        ]);

        // Autre étudiant tente de répondre sur la tentative de l'étudiant
        $response = $this->actingAs($this->autreEtudiant, 'sanctum')->postJson("/api/student/tentatives/{$tentative->idTentative}/reponses", [
            'idQuestion' => $this->question1->idQuestion,
            'idOption' => $this->optionQ1Juste->idOption,
        ]);

        $response->assertStatus(404);

        // Autre étudiant tente de soumettre la tentative
        $responseSubmit = $this->actingAs($this->autreEtudiant, 'sanctum')->postJson("/api/student/tentatives/{$tentative->idTentative}/submit");
        $responseSubmit->assertStatus(404);

        // Autre étudiant tente de lire le détail
        $responseShow = $this->actingAs($this->autreEtudiant, 'sanctum')->getJson("/api/student/tentatives/{$tentative->idTentative}");
        $responseShow->assertStatus(404);
    }

    public function test_14_reponses_correctes_non_visibles_pendant_tentative_en_cours(): void
    {
        $tentative = Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defiValide->idDefi,
            'statutTentative' => 'EN_COURS',
        ]);

        $rep = ReponseEtudiant::create([
            'idTentative' => $tentative->idTentative,
            'idQuestion' => $this->question1->idQuestion,
            'idOption' => $this->optionQ1Juste->idOption,
            'contenuReponseEtudiant' => '4',
            'estCorrecteReponseEtudiant' => 1,
            'numeroEssai' => 1,
            'pointsObtenus' => 10.00,
        ]);

        $response = $this->actingAs($this->etudiant, 'sanctum')->getJson("/api/student/tentatives/{$tentative->idTentative}");
        $response->assertStatus(200);

        // Pendant que la tentative est EN_COURS, le Resource masque estCorrecteReponseEtudiant et pointsObtenus
        $json = $response->getContent();
        $this->assertStringNotContainsString('"estCorrecteReponseEtudiant":true', $json);
        $this->assertStringNotContainsString('"pointsObtenus":10', $json);
    }

    public function test_15_etudiant_non_authentifie_ne_peut_pas_demarrer(): void
    {
        $this->postJson("/api/student/defis/{$this->defiValide->idDefi}/start")
            ->assertUnauthorized();
    }

    public function test_16_defi_inexistant_est_introuvable(): void
    {
        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson('/api/student/defis/999999/start')
            ->assertNotFound();
    }

    public function test_17_identite_de_tentative_est_imposee_par_authentification(): void
    {
        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/student/defis/{$this->defiValide->idDefi}/start", [
                'idUtilisateur' => $this->autreEtudiant->idUtilisateur,
            ]);

        $response->assertOk()->assertJsonPath('data.idUtilisateur', $this->etudiant->idUtilisateur);
        $this->assertDatabaseHas('tentative', [
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defiValide->idDefi,
        ]);
    }

    public function test_18_defi_reussi_ne_peut_plus_etre_rejoue(): void
    {
        $tentative = Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defiValide->idDefi,
            'statutTentative' => 'REUSSIE',
            'dateFinTentative' => now(),
            'scoreTentative' => 10,
        ]);

        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/student/defis/{$this->defiValide->idDefi}/start")
            ->assertForbidden();
        $this->assertDatabaseHas('tentative', ['idTentative' => $tentative->idTentative]);
    }

    public function test_19_trois_echecs_bloquent_et_creent_une_notification_admin(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $start = $this->actingAs($this->etudiant, 'sanctum')
                ->postJson("/api/student/defis/{$this->defiValide->idDefi}/start");
            $start->assertOk();
            $idTentative = $start->json('data.idTentative');

            $this->postJson("/api/student/tentatives/{$idTentative}/reponses", [
                'idQuestion' => $this->question1->idQuestion,
                'idOption' => $this->optionQ1Fausse->idOption,
            ])->assertCreated();

            $this->postJson("/api/student/tentatives/{$idTentative}/submit")->assertOk();
        }

        $this->assertDatabaseCount('notification_admin', 1);
        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/student/defis/{$this->defiValide->idDefi}/start")
            ->assertForbidden();
    }

    public function test_20_decision_nouvelle_tentative_autorise_trois_essais_supplementaires(): void
    {
        for ($i = 0; $i < 3; $i++) {
            Tentative::create([
                'idUtilisateur' => $this->etudiant->idUtilisateur,
                'idDefi' => $this->defiValide->idDefi,
                'statutTentative' => 'ECHOUEE',
                'dateFinTentative' => now(),
            ]);
        }
        $notification = NotificationAdmin::create([
            'idUtilisateurEtudiant' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defiValide->idDefi,
            'message' => 'Décision autorisant des tentatives supplémentaires.',
            'dateCreationNotificationAdmin' => now(),
            'statutNotificationAdmin' => NotificationAdmin::STATUT_TRAITEE,
        ]);
        DecisionAdmin::create([
            'idNotification' => $notification->idNotification,
            'idUtilisateurAdmin' => $this->admin->idUtilisateur,
            'idUtilisateurEtudiant' => $this->etudiant->idUtilisateur,
            'idSalle' => $this->salle1->idSalle,
            'typeDecision' => DecisionAdmin::TYPE_NOUVELLE_TENTATIVE,
            'justification' => 'Autorisation conforme aux règles.',
            'dateDecision' => now(),
        ]);

        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/student/defis/{$this->defiValide->idDefi}/start")
            ->assertOk();
    }

    public function test_21_numero_d_essai_et_points_sont_calcules_par_le_serveur(): void
    {
        $tentative = Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defiValide->idDefi,
            'statutTentative' => 'EN_COURS',
        ]);

        $path = "/api/student/tentatives/{$tentative->idTentative}/reponses";
        $this->actingAs($this->etudiant, 'sanctum')->postJson($path, [
            'idQuestion' => $this->question1->idQuestion,
            'idOption' => $this->optionQ1Fausse->idOption,
            'pointsObtenus' => 100,
            'estCorrecteReponseEtudiant' => true,
        ])->assertCreated();
        $this->postJson($path, [
            'idQuestion' => $this->question1->idQuestion,
            'idOption' => $this->optionQ1Juste->idOption,
        ])->assertCreated();
        $this->postJson($path, [
            'idQuestion' => $this->question1->idQuestion,
            'idOption' => $this->optionQ1Juste->idOption,
        ])->assertCreated();

        $this->assertDatabaseHas('reponse_etudiant', [
            'idTentative' => $tentative->idTentative,
            'numeroEssai' => 1,
            'estCorrecteReponseEtudiant' => 0,
            'pointsObtenus' => 0,
        ]);
        $this->assertDatabaseHas('reponse_etudiant', [
            'idTentative' => $tentative->idTentative,
            'numeroEssai' => 2,
            'estCorrecteReponseEtudiant' => 1,
            'pointsObtenus' => 5,
        ]);
        $this->assertDatabaseHas('reponse_etudiant', [
            'idTentative' => $tentative->idTentative,
            'numeroEssai' => 3,
            'estCorrecteReponseEtudiant' => 1,
            'pointsObtenus' => 2,
        ]);
        $this->assertDatabaseHas('tentative', ['idTentative' => $tentative->idTentative, 'nbEssais' => 3]);

        $this->postJson("/api/student/tentatives/{$tentative->idTentative}/submit")
            ->assertOk()
            ->assertJsonPath('data.pointsTotal', 7)
            ->assertJsonPath('data.nbEssais', 3)
            ->assertJsonPath('data.scoreTentative', 2.33);
    }

    public function test_22_finalisation_sans_reponse_est_refusee_et_tentative_reste_ouverte(): void
    {
        $tentative = Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defiValide->idDefi,
            'statutTentative' => 'EN_COURS',
        ]);

        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/student/tentatives/{$tentative->idTentative}/submit")
            ->assertUnprocessable();
        $this->assertDatabaseHas('tentative', [
            'idTentative' => $tentative->idTentative,
            'statutTentative' => 'EN_COURS',
            'dateFinTentative' => null,
        ]);
    }

    public function test_23_reponses_toutes_incorrectes_donnent_zero(): void
    {
        $tentative = Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defiValide->idDefi,
            'statutTentative' => 'EN_COURS',
        ]);
        $this->actingAs($this->etudiant, 'sanctum')->postJson("/api/student/tentatives/{$tentative->idTentative}/reponses", [
            'idQuestion' => $this->question1->idQuestion,
            'idOption' => $this->optionQ1Fausse->idOption,
        ])->assertCreated();

        $this->postJson("/api/student/tentatives/{$tentative->idTentative}/submit")
            ->assertOk()
            ->assertJsonPath('data.pointsTotal', 0)
            ->assertJsonPath('data.scoreTentative', 0)
            ->assertJsonPath('data.statutTentative', 'ECHOUEE');
    }

    public function test_24_question_texte_non_pris_en_charge_n_est_pas_corrige_automatiquement(): void
    {
        $questionTexte = QuestionDefi::create([
            'idDefi' => $this->defiValide->idDefi,
            'enonceQuestionDefi' => 'Réponse libre',
            'typeQuestionDefi' => 'TEXTE',
            'baremeQuestionDefi' => 10,
            'ordreQuestionDefi' => 3,
        ]);
        $tentative = Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defiValide->idDefi,
            'statutTentative' => 'EN_COURS',
        ]);

        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/student/tentatives/{$tentative->idTentative}/reponses", [
                'idQuestion' => $questionTexte->idQuestion,
                'contenuReponseEtudiant' => 'texte quelconque',
            ])
            ->assertUnprocessable();
        $this->assertDatabaseMissing('reponse_etudiant', ['idTentative' => $tentative->idTentative]);
    }

    public function test_25_admin_ne_consulte_que_les_tentatives_de_ses_cours(): void
    {
        $tentative = Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defiValide->idDefi,
            'statutTentative' => 'EN_COURS',
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')->getJson('/api/admin/tentatives');
        $response->assertOk()->assertJsonPath('data.data.0.idTentative', $tentative->idTentative);

        $autreAdmin = $this->phase4User(['role' => 'ADMIN']);
        $this->actingAs($autreAdmin, 'sanctum')
            ->getJson("/api/admin/tentatives/{$tentative->idTentative}")
            ->assertNotFound();
    }

    public function test_26_etudiant_hors_du_groupe_ne_peut_pas_demarrer_le_defi(): void
    {
        $this->actingAs($this->autreEtudiant, 'sanctum')
            ->postJson("/api/student/defis/{$this->defiValide->idDefi}/start")
            ->assertForbidden();
        $this->assertDatabaseCount('tentative', 0);
    }

    public function test_27_option_est_obligatoire_pour_une_reponse_qcm(): void
    {
        $tentative = Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defiValide->idDefi,
            'statutTentative' => 'EN_COURS',
        ]);

        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/student/tentatives/{$tentative->idTentative}/reponses", [
                'idQuestion' => $this->question1->idQuestion,
            ])
            ->assertUnprocessable();
        $this->assertDatabaseMissing('reponse_etudiant', ['idTentative' => $tentative->idTentative]);
    }

    public function test_28_admin_ne_peut_pas_utiliser_les_routes_etudiant(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/student/tentatives')
            ->assertForbidden();
    }
}
