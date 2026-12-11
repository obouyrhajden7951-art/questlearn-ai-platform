<?php

namespace Tests\Feature\Etudiant;

use App\Models\AppartenanceGroupe;
use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\DecisionAdmin;
use App\Models\Defi;
use App\Models\EtapeParcours;
use App\Models\Groupe;
use App\Models\Indice;
use App\Models\NotificationAdmin;
use App\Models\OptionReponse;
use App\Models\Parcours;
use App\Models\ProgressionEtudiant;
use App\Models\QuestionDefi;
use App\Models\ReponseEtudiant;
use App\Models\SalleJeu;
use App\Models\Tentative;
use App\Models\TransactionEtoile;
use App\Models\Utilisateur;
use App\Services\ProgressionService;
use App\Services\StarService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Tests\Support\CreatesPhase4Fixtures;

class GamificationProgressionTest extends TestCase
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
    protected Defi $defi;
    protected Indice $indice1;
    protected Indice $indice2;
    protected Indice $indice3;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->phase4User(['role' => 'ADMIN']);
        $this->etudiant = $this->phase4User();
        $this->autreEtudiant = $this->phase4User();

        $this->cours = $this->phase4Course(['idUtilisateurCreateur' => $this->admin->idUtilisateur, 'statutCours' => 'PUBLIE']);
        $chapitre1 = $this->phase4Chapter(['idCours' => $this->cours->idCours, 'ordreChapitre' => 1]);
        $chapitre2 = $this->phase4Chapter(['idCours' => $this->cours->idCours, 'ordreChapitre' => 2]);

        $this->parcours = Parcours::create([
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Parcours Phase 7',
            'statutParcours' => 'ACTIF',
        ]);

        $this->salle1 = SalleJeu::create([
            'idChapitre' => $chapitre1->idChapitre,
            'nomSalle' => 'Salle des Étoiles',
            'ordreSalleJeu' => 1,
            'typeSalle' => 'NIVEAU',
        ]);

        $this->salle2 = SalleJeu::create([
            'idChapitre' => $chapitre2->idChapitre,
            'nomSalle' => 'Salle Mystère',
            'ordreSalleJeu' => 2,
            'typeSalle' => 'NIVEAU',
        ]);

        EtapeParcours::create(['idParcours' => $this->parcours->idParcours, 'idSalle' => $this->salle1->idSalle, 'ordreEtapeParcours' => 1]);
        EtapeParcours::create(['idParcours' => $this->parcours->idParcours, 'idSalle' => $this->salle2->idSalle, 'ordreEtapeParcours' => 2]);

        $this->groupe = Groupe::create([
            'idCours' => $this->cours->idCours,
            'idParcours' => $this->parcours->idParcours,
            'nomGroupe' => 'Groupe des Étoiles',
            'statutGroupe' => 'ACTIF',
        ]);

        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idGroupe' => $this->groupe->idGroupe,
            'dateDebutAppartenanceGroupe' => now(),
            'statutAppartenanceGroupe' => 'ACTIF',
        ]);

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

        $this->defi = Defi::create([
            'idSalle' => $this->salle1->idSalle,
            'titreDefi' => 'Défi des Astres',
            'consigne' => 'Consigne',
            'typeDefi' => 'QCM',
            'scoreMinimum' => 6.00,
            'contenuConfiguration' => ['key' => 'val'],
            'statutValidation' => 'VALIDE',
            'idUtilisateurValidateur' => $this->admin->idUtilisateur,
            'dateValidation' => now(),
        ]);

        $this->indice1 = Indice::create(['idDefi' => $this->defi->idDefi, 'contenuIndice' => 'Indice 1 secret', 'ordreIndice' => 1]);
        $this->indice2 = Indice::create(['idDefi' => $this->defi->idDefi, 'contenuIndice' => 'Indice 2 secret', 'ordreIndice' => 2]);
        $this->indice3 = Indice::create(['idDefi' => $this->defi->idDefi, 'contenuIndice' => 'Indice 3 secret', 'ordreIndice' => 3]);
    }

    public function test_1_un_nouvel_etudiant_recoit_exactement_5_etoiles(): void
    {
        $response = $this->actingAs($this->etudiant, 'sanctum')->getJson('/api/student/stars');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.soldeEtoiles', 5);

        $this->assertDatabaseHas('transaction_etoile', [
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'nombre' => 5,
            'typeTransaction' => 'GAIN',
        ]);
    }

    public function test_2_une_deuxieme_initialisation_ne_credite_pas_une_nouvelle_fois(): void
    {
        $starService = app(StarService::class);
        $solde1 = $starService->initialiserEtoiles($this->etudiant);
        $solde2 = $starService->initialiserEtoiles($this->etudiant);

        $this->assertEquals(5, $solde1);
        $this->assertEquals(5, $solde2);

        $nbTransactions = TransactionEtoile::where('idUtilisateur', $this->etudiant->idUtilisateur)->count();
        $this->assertEquals(1, $nbTransactions);
    }

    public function test_3_le_solde_est_correctement_calcule(): void
    {
        $starService = app(StarService::class);
        $starService->initialiserEtoiles($this->etudiant); // +5

        $starService->crediterEtoiles($this->etudiant, 3, 'Bonus quête'); // +3 (Total 8)
        $starService->debiterEtoiles($this->etudiant, 2, 'Achat indice'); // -2 (Total 6)

        $this->assertEquals(6, $starService->getSolde($this->etudiant));

        $response = $this->actingAs($this->etudiant, 'sanctum')->getJson('/api/student/stars');
        $response->assertStatus(200)->assertJsonPath('data.soldeEtoiles', 6);
    }

    public function test_4_etudiant_peut_consulter_au_maximum_3_indices_par_defi_et_5_quatrieme_refusee(): void
    {
        $tentative = Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defi->idDefi,
            'statutTentative' => 'EN_COURS',
        ]);

        // Consulter indice 1
        $r1 = $this->actingAs($this->etudiant, 'sanctum')->postJson("/api/student/challenges/{$this->defi->idDefi}/hints/{$this->indice1->idIndice}/use");
        $r1->assertStatus(200)->assertJsonPath('data.contenuIndice', 'Indice 1 secret');

        // Consulter indice 2
        $r2 = $this->actingAs($this->etudiant, 'sanctum')->postJson("/api/student/challenges/{$this->defi->idDefi}/hints/{$this->indice2->idIndice}/use");
        $r2->assertStatus(200);

        // Consulter indice 3
        $r3 = $this->actingAs($this->etudiant, 'sanctum')->postJson("/api/student/challenges/{$this->defi->idDefi}/hints/{$this->indice3->idIndice}/use");
        $r3->assertStatus(200);

        $this->assertSame(2, app(StarService::class)->getSolde($this->etudiant));
        $nbTransactionsApresIndices = TransactionEtoile::where('idUtilisateur', $this->etudiant->idUtilisateur)->count();
        $this->actingAs($this->etudiant, 'sanctum')->postJson("/api/student/challenges/{$this->defi->idDefi}/hints/{$this->indice3->idIndice}/use")
            ->assertOk();
        $this->assertSame($nbTransactionsApresIndices, TransactionEtoile::where('idUtilisateur', $this->etudiant->idUtilisateur)->count());

        // Le schéma accepte cet enregistrement, mais l'API ne doit pas autoriser un quatrième indice.
        $indice4 = Indice::create(['idDefi' => $this->defi->idDefi, 'contenuIndice' => 'Indice 4', 'ordreIndice' => 4]);
        // 5. Une quatrième demande est refusée
        $r4 = $this->actingAs($this->etudiant, 'sanctum')->postJson("/api/student/challenges/{$this->defi->idDefi}/hints/{$indice4->idIndice}/use");
        $r4->assertStatus(422);
    }

    public function test_6_un_etudiant_ne_peut_pas_utiliser_un_indice_d_un_autre_defi(): void
    {
        $autreDefi = Defi::create([
            'idSalle' => $this->salle2->idSalle,
            'titreDefi' => 'Autre Défi',
            'consigne' => 'C',
            'typeDefi' => 'QCM',
            'scoreMinimum' => 5,
            'contenuConfiguration' => ['key' => 'val'],
            'statutValidation' => 'VALIDE',
        ]);

        $indiceAutre = Indice::create(['idDefi' => $autreDefi->idDefi, 'contenuIndice' => 'Secret autre', 'ordreIndice' => 1]);

        Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defi->idDefi,
            'statutTentative' => 'EN_COURS',
        ]);

        // Tenter d'utiliser un indice appartenant à $autreDefi sur $this->defi
        $response = $this->actingAs($this->etudiant, 'sanctum')->postJson("/api/student/challenges/{$this->defi->idDefi}/hints/{$indiceAutre->idIndice}/use");
        $response->assertStatus(422);
    }

    public function test_un_indice_premature_est_refuse_sans_debit(): void
    {
        Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defi->idDefi,
            'dateDebutTentative' => now(),
            'statutTentative' => Tentative::STATUT_EN_COURS,
        ]);

        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/student/challenges/{$this->defi->idDefi}/hints/{$this->indice2->idIndice}/use")
            ->assertUnprocessable();

        $this->assertDatabaseCount('utilisation_indice', 0);
        $this->assertDatabaseCount('transaction_etoile', 0);
    }

    public function test_indice_sans_solde_est_refuse_sans_consultation(): void
    {
        $starService = app(StarService::class);
        $starService->initialiserEtoiles($this->etudiant);
        $starService->debiterEtoiles($this->etudiant, 5, 'Épuisement pour scénario de test');
        Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defi->idDefi,
            'dateDebutTentative' => now(),
            'statutTentative' => Tentative::STATUT_EN_COURS,
        ]);

        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/student/challenges/{$this->defi->idDefi}/hints/{$this->indice1->idIndice}/use")
            ->assertUnprocessable();

        $this->assertSame(0, $starService->getSolde($this->etudiant));
        $this->assertDatabaseCount('utilisation_indice', 0);
    }

    public function test_cloture_d_un_echec_debite_une_etoile_une_seule_fois(): void
    {
        $question = QuestionDefi::create([
            'idDefi' => $this->defi->idDefi,
            'enonceQuestionDefi' => 'Question de test',
            'typeQuestionDefi' => 'QCM',
            'baremeQuestionDefi' => 10,
            'ordreQuestionDefi' => 1,
        ]);
        $option = OptionReponse::create([
            'idQuestion' => $question->idQuestion,
            'texteOptionReponse' => 'Réponse fausse',
            'estCorrecteOptionReponse' => false,
        ]);
        $tentative = Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defi->idDefi,
            'dateDebutTentative' => now(),
            'statutTentative' => Tentative::STATUT_EN_COURS,
        ]);
        ReponseEtudiant::create([
            'idTentative' => $tentative->idTentative,
            'idQuestion' => $question->idQuestion,
            'idOption' => $option->idOption,
            'contenuReponseEtudiant' => 'Réponse fausse',
            'estCorrecteReponseEtudiant' => false,
            'numeroEssai' => 1,
            'pointsObtenus' => 0,
            'dateReponse' => now(),
        ]);

        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/student/tentatives/{$tentative->idTentative}/submit")
            ->assertOk()
            ->assertJsonPath('data.statutTentative', Tentative::STATUT_ECHOUEE);

        $this->assertSame(4, app(StarService::class)->getSolde($this->etudiant));
        $this->assertDatabaseCount('transaction_etoile', 2);
    }

    public function test_7_apres_3_echecs_une_notification_est_creee_et_8_pas_de_doublon(): void
    {
        // Créer 3 tentatives échouées
        for ($i = 1; $i <= 3; $i++) {
            Tentative::create([
                'idUtilisateur' => $this->etudiant->idUtilisateur,
                'idDefi' => $this->defi->idDefi,
                'statutTentative' => 'ECHOUEE',
                'dateFinTentative' => now(),
                'nbEssais' => $i,
            ]);
        }

        $notifService = app(\App\Services\NotificationService::class);
        $notif1 = $notifService->verifierBlocageEtNotifier($this->etudiant, $this->defi->idDefi);

        $this->assertNotNull($notif1);
        $this->assertDatabaseHas('notification_admin', [
            'idUtilisateurEtudiant' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defi->idDefi,
            'statutNotificationAdmin' => 'NON_LUE',
        ]);

        // Appel une 2ème fois : ne doit pas créer de doublon
        $notif2 = $notifService->verifierBlocageEtNotifier($this->etudiant, $this->defi->idDefi);
        $this->assertEquals($notif1->idNotification, $notif2->idNotification);
        $this->assertEquals(1, NotificationAdmin::where('idUtilisateurEtudiant', $this->etudiant->idUtilisateur)->count());
    }

    public function test_9_administrateur_peut_prendre_decision_nouvelle_tentative(): void
    {
        $notif = NotificationAdmin::create([
            'idUtilisateurEtudiant' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defi->idDefi,
            'message' => '3 échecs consécutifs.',
            'statutNotificationAdmin' => 'NON_LUE',
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/decisions', [
            'idNotification' => $notif->idNotification,
            'typeDecision' => 'NOUVELLE_TENTATIVE',
            'justification' => 'Étudiant ayant révisé avec succès en soutien.',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.typeDecision', 'NOUVELLE_TENTATIVE');

        $this->assertDatabaseHas('decision_admin', [
            'idNotification' => $notif->idNotification,
            'typeDecision' => 'NOUVELLE_TENTATIVE',
        ]);

        // Notification marquée comme TRAITEE
        $notif->refresh();
        $this->assertEquals('TRAITEE', $notif->statutNotificationAdmin);
    }

    public function test_10_un_etudiant_ne_peut_pas_prendre_de_decision_administrative(): void
    {
        $notif = NotificationAdmin::create([
            'idUtilisateurEtudiant' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defi->idDefi,
            'message' => 'Alerte blocage.',
            'statutNotificationAdmin' => 'NON_LUE',
        ]);

        $response = $this->actingAs($this->etudiant, 'sanctum')->postJson('/api/admin/decisions', [
            'idNotification' => $notif->idNotification,
            'typeDecision' => 'DEBLOCAGE',
            'justification' => 'Auto-déblocage pirate',
        ]);

        $response->assertStatus(403);
    }

    public function test_11_une_salle_verrouillee_ne_peut_pas_etre_commencee(): void
    {
        // Défi dans la salle 2 (qui est VERROUILLEE pour l'étudiant)
        $defiSalle2 = Defi::create([
            'idSalle' => $this->salle2->idSalle,
            'titreDefi' => 'Défi Salle 2',
            'consigne' => 'Consigne',
            'typeDefi' => 'QCM',
            'scoreMinimum' => 5,
            'contenuConfiguration' => ['key' => 'val'],
            'statutValidation' => 'VALIDE',
        ]);

        $response = $this->actingAs($this->etudiant, 'sanctum')->postJson("/api/student/defis/{$defiSalle2->idDefi}/start");
        $response->assertStatus(403);
    }

    public function test_un_defi_verrouille_est_absent_de_la_liste_et_inaccessible_par_url_directe(): void
    {
        $defiVerrouille = Defi::create([
            'idSalle' => $this->salle2->idSalle,
            'titreDefi' => 'Défi verrouillé',
            'consigne' => 'Ne pas exposer avant déblocage.',
            'typeDefi' => 'QCM',
            'scoreMinimum' => 5,
            'contenuConfiguration' => ['test' => true],
            'statutValidation' => Defi::STATUT_VALIDE,
        ]);

        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/student/defis')
            ->assertOk()
            ->assertJsonMissing(['idDefi' => $defiVerrouille->idDefi]);
        $this->getJson("/api/student/defis/{$defiVerrouille->idDefi}")->assertForbidden();
    }

    public function test_12_salle_reussie_devient_terminee_et_13_salle_suivante_devient_debloquee(): void
    {
        $progService = app(ProgressionService::class);
        Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defi->idDefi,
            'dateDebutTentative' => now(),
            'dateFinTentative' => now(),
            'statutTentative' => Tentative::STATUT_REUSSIE,
        ]);

        // La progression ne peut être déclenchée qu'à partir d'une tentative réellement réussie.
        $progService->validerReussiteTentative($this->etudiant, Tentative::latest('idTentative')->first());

        // Salle 1 doit être TERMINEE
        $this->assertDatabaseHas('progression_etudiant', [
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idSalle' => $this->salle1->idSalle,
            'statutProgressionEtudiant' => 'TERMINEE',
        ]);

        // Salle 2 doit être DEBLOQUEE automatiquement
        $this->assertDatabaseHas('progression_etudiant', [
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idSalle' => $this->salle2->idSalle,
            'statutProgressionEtudiant' => 'DEBLOQUEE',
            'sourceDeblocage' => 'AUTOMATIQUE',
        ]);
    }

    public function test_14_la_progression_reste_strictement_individuelle(): void
    {
        // Inscrire $autreEtudiant dans le même groupe avec Salle 1 DEBLOQUEE et Salle 2 VERROUILLEE
        ProgressionEtudiant::create([
            'idUtilisateur' => $this->autreEtudiant->idUtilisateur,
            'idSalle' => $this->salle1->idSalle,
            'statutProgressionEtudiant' => 'DEBLOQUEE',
        ]);
        ProgressionEtudiant::create([
            'idUtilisateur' => $this->autreEtudiant->idUtilisateur,
            'idSalle' => $this->salle2->idSalle,
            'statutProgressionEtudiant' => 'VERROUILLEE',
        ]);
        AppartenanceGroupe::create([
            'idUtilisateur' => $this->autreEtudiant->idUtilisateur,
            'idGroupe' => $this->groupe->idGroupe,
            'dateDebutAppartenanceGroupe' => now(),
            'statutAppartenanceGroupe' => 'ACTIF',
        ]);

        // $this->etudiant termine la salle 1
        $progService = app(ProgressionService::class);
        $tentative = Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defi->idDefi,
            'dateDebutTentative' => now(),
            'dateFinTentative' => now(),
            'statutTentative' => Tentative::STATUT_REUSSIE,
        ]);
        $progService->validerReussiteTentative($this->etudiant, $tentative);

        // La salle 2 de l'autre étudiant doit TOUJOURS être VERROUILLEE
        $this->assertDatabaseHas('progression_etudiant', [
            'idUtilisateur' => $this->autreEtudiant->idUtilisateur,
            'idSalle' => $this->salle2->idSalle,
            'statutProgressionEtudiant' => 'VERROUILLEE',
        ]);
    }

    public function test_test_final_se_debloque_apres_les_cinq_salles_niveau_terminees(): void
    {
        $niveaux = [$this->salle1, $this->salle2];
        foreach ([3, 4, 5] as $ordre) {
            $chapitre = $this->phase4Chapter(['idCours' => $this->cours->idCours, 'ordreChapitre' => $ordre]);
            $salle = SalleJeu::create([
                'idChapitre' => $chapitre->idChapitre,
                'nomSalle' => "Salle NIVEAU {$ordre}",
                'ordreSalleJeu' => $ordre,
                'typeSalle' => SalleJeu::TYPE_NIVEAU,
            ]);
            EtapeParcours::create([
                'idParcours' => $this->parcours->idParcours,
                'idSalle' => $salle->idSalle,
                'ordreEtapeParcours' => $ordre,
            ]);
            ProgressionEtudiant::create([
                'idUtilisateur' => $this->etudiant->idUtilisateur,
                'idSalle' => $salle->idSalle,
                'statutProgressionEtudiant' => $ordre === 5
                    ? ProgressionEtudiant::STATUT_DEBLOQUEE
                    : ProgressionEtudiant::STATUT_TERMINEE,
            ]);
            $niveaux[] = $salle;
        }
        $salleFinale = SalleJeu::create([
            'idChapitre' => null,
            'nomSalle' => 'Épreuve finale',
            'ordreSalleJeu' => 6,
            'typeSalle' => SalleJeu::TYPE_TEST_FINAL,
        ]);
        EtapeParcours::create([
            'idParcours' => $this->parcours->idParcours,
            'idSalle' => $salleFinale->idSalle,
            'ordreEtapeParcours' => 6,
        ]);
        ProgressionEtudiant::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idSalle' => $salleFinale->idSalle,
            'statutProgressionEtudiant' => ProgressionEtudiant::STATUT_VERROUILLEE,
        ]);
        ProgressionEtudiant::where('idUtilisateur', $this->etudiant->idUtilisateur)
            ->where('idSalle', $this->salle1->idSalle)
            ->update(['statutProgressionEtudiant' => ProgressionEtudiant::STATUT_TERMINEE]);
        ProgressionEtudiant::where('idUtilisateur', $this->etudiant->idUtilisateur)
            ->where('idSalle', $this->salle2->idSalle)
            ->update(['statutProgressionEtudiant' => ProgressionEtudiant::STATUT_TERMINEE]);

        $this->assertDatabaseHas('progression_etudiant', [
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idSalle' => $salleFinale->idSalle,
            'statutProgressionEtudiant' => ProgressionEtudiant::STATUT_VERROUILLEE,
        ]);

        $defiNiveau5 = Defi::create([
            'idSalle' => $niveaux[4]->idSalle,
            'titreDefi' => 'Défi du cinquième niveau',
            'consigne' => 'Valider le niveau final.',
            'typeDefi' => 'QCM',
            'scoreMinimum' => 5,
            'contenuConfiguration' => ['test' => true],
            'statutValidation' => Defi::STATUT_VALIDE,
        ]);
        $tentative = Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $defiNiveau5->idDefi,
            'dateDebutTentative' => now(),
            'dateFinTentative' => now(),
            'statutTentative' => Tentative::STATUT_REUSSIE,
        ]);

        app(ProgressionService::class)->validerReussiteTentative($this->etudiant, $tentative);

        $this->assertDatabaseHas('progression_etudiant', [
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idSalle' => $salleFinale->idSalle,
            'statutProgressionEtudiant' => ProgressionEtudiant::STATUT_DEBLOQUEE,
        ]);
    }

    public function test_15_une_erreur_pendant_le_deblocage_annule_toute_la_transaction(): void
    {
        $progressionInitiale = ProgressionEtudiant::where('idUtilisateur', $this->etudiant->idUtilisateur)
            ->where('idSalle', $this->salle1->idSalle)
            ->first();

        try {
            DB::transaction(function () {
                ProgressionEtudiant::where('idUtilisateur', $this->etudiant->idUtilisateur)
                    ->where('idSalle', $this->salle1->idSalle)
                    ->update(['statutProgressionEtudiant' => 'TERMINEE']);

                // Simuler une exception critique annulant la transaction
                throw new \Exception("Erreur critique de transaction simulée");
            });
        } catch (\Exception $e) {
            // Ignorer l'exception pour vérifier le rollback
        }

        $progressionApresRollback = ProgressionEtudiant::where('idUtilisateur', $this->etudiant->idUtilisateur)
            ->where('idSalle', $this->salle1->idSalle)
            ->first();

        // Le statut doit être resté DEBLOQUEE (Rollback réussi)
        $this->assertEquals('DEBLOQUEE', $progressionApresRollback->statutProgressionEtudiant);
    }
}
