<?php

namespace Tests\Feature\Admin;

use App\Models\Cours;
use App\Models\Defi;
use App\Models\EtapeParcoursDefi;
use App\Models\Groupe;
use App\Models\HistoriqueActivite;
use App\Models\Parcours;
use App\Models\ProgressionEtudiant;
use App\Models\SalleJeu;
use App\Models\Tentative;
use App\Models\TransactionEtoile;
use App\Models\Utilisateur;
use App\Services\Statistics\HistoriqueActiviteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $admin;
    private Utilisateur $etudiant;
    private Utilisateur $etudiant2;
    private Cours $cours;
    private Groupe $groupe;
    private Parcours $parcours;
    private SalleJeu $salle;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Utilisateur::create([
            'nomUtilisateur'    => 'Admin',
            'prenomUtilisateur' => 'Dashboard',
            'email'             => 'admin.dash@questlearn.ai',
            'motDePasse'        => 'AdminSecret123',
            'role'              => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);

        $this->etudiant = Utilisateur::create([
            'nomUtilisateur'    => 'Etudiant',
            'prenomUtilisateur' => 'Un',
            'email'             => 'etudiant1.dash@questlearn.ai',
            'motDePasse'        => 'Secret123',
            'role'              => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        $this->etudiant2 = Utilisateur::create([
            'nomUtilisateur'    => 'Etudiant',
            'prenomUtilisateur' => 'Deux',
            'email'             => 'etudiant2.dash@questlearn.ai',
            'motDePasse'        => 'Secret123',
            'role'              => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        $this->cours = Cours::create([
            'titreCours'            => 'Cours Tableau de Bord',
            'descriptionCours'      => 'Test',
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'statutCours'           => 'PUBLIE',
        ]);

        $this->parcours = Parcours::create([
            'nomParcours'         => 'Parcours Test',
            'descriptionParcours' => 'Test',
            'idCours'             => $this->cours->idCours,
            'statutParcours'      => Parcours::STATUT_ACTIF,
        ]);

        $this->groupe = Groupe::create([
            'nomGroupe'    => 'Groupe Alpha',
            'idCours'      => $this->cours->idCours,
            'idParcours'   => $this->parcours->idParcours,
            'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);

        \App\Models\AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idGroupe' => $this->groupe->idGroupe,
            'dateDebutAppartenanceGroupe' => now(),
            'statutAppartenanceGroupe' => 'ACTIF',
        ]);
        \App\Models\AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant2->idUtilisateur,
            'idGroupe' => $this->groupe->idGroupe,
            'dateDebutAppartenanceGroupe' => now(),
            'statutAppartenanceGroupe' => 'ACTIF',
        ]);

        $this->salle = SalleJeu::create([
            'nomSalle'      => 'Salle 1',
            'ordreSalleJeu' => 1,
            'typeSalle'     => SalleJeu::TYPE_NIVEAU,
        ]);
    }

    // =========================================================================
    // TEST 1 : HistoriqueActiviteService::connexionEtudiant() crée une ligne
    // =========================================================================
    public function test_connexion_etudiant_insere_historique(): void
    {
        $service = app(HistoriqueActiviteService::class);
        $service->connexionEtudiant($this->etudiant->idUtilisateur);

        $this->assertDatabaseHas('historique_activite', [
            'idEtudiant'    => $this->etudiant->idUtilisateur,
            'typeActivite'  => HistoriqueActivite::TYPE_CONNEXION,
        ]);
    }

    // =========================================================================
    // TEST 2 : Admin accède au dashboard global → 200 avec structure attendue
    // =========================================================================
    public function test_admin_dashboard_global_retourne_200(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/dashboard');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'etudiants_actifs',
                    'groupes',
                    'cours_publies',
                    'defis_valides',
                    'tentatives_total',
                    'taux_reussite_global',
                    'score_moyen_global',
                ],
            ]);
    }

    // =========================================================================
    // TEST 3 : GET /api/admin/statistics/global → 200 avec structure attendue
    // =========================================================================
    public function test_admin_statistics_global_retourne_200(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/statistics/global');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'etudiants_actifs',
                    'groupes',
                    'cours_publies',
                    'defis_valides',
                    'tentatives_total',
                    'taux_reussite_global',
                    'score_moyen_global',
                ],
            ]);
    }

    // =========================================================================
    // TEST 4 : Taux de réussite = (réussies / terminées) × 100
    // 2 réussies + 1 échouée → 66.67%
    // =========================================================================
    public function test_taux_reussite_calcule_correctement(): void
    {
        $defi = Defi::create([
            'titreDefi'        => 'Défi Taux',
            'consigne'         => 'Consigne test taux',
            'typeDefi'         => 'QCM',
            'idSalle'          => $this->salle->idSalle,
            'statutValidation' => 'VALIDE',
            'scoreMinimum'     => 5,
            'contenuConfiguration' => [],
        ]);

        Tentative::create([
            'idUtilisateur'    => $this->etudiant->idUtilisateur,
            'idDefi'           => $defi->idDefi,
            'statutTentative'  => 'REUSSIE',
            'scoreTentative'   => 8.0,
        ]);
        Tentative::create([
            'idUtilisateur'    => $this->etudiant->idUtilisateur,
            'idDefi'           => $defi->idDefi,
            'statutTentative'  => 'REUSSIE',
            'scoreTentative'   => 9.0,
        ]);
        Tentative::create([
            'idUtilisateur'    => $this->etudiant2->idUtilisateur,
            'idDefi'           => $defi->idDefi,
            'statutTentative'  => 'ECHOUEE',
            'scoreTentative'   => 3.0,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/statistics/global');

        $response->assertStatus(200);
        $taux = $response->json('data.taux_reussite_global');
        // 2 sur 3 terminées = 66.67
        $this->assertEqualsWithDelta(66.67, $taux, 0.5);
    }

    // =========================================================================
    // TEST 5 : Score moyen calculé correctement
    // =========================================================================
    public function test_score_moyen_calcule_correctement(): void
    {
        $defi = Defi::create([
            'titreDefi'        => 'Défi Score',
            'consigne'         => 'Consigne test score',
            'typeDefi'         => 'QCM',
            'idSalle'          => $this->salle->idSalle,
            'statutValidation' => 'VALIDE',
            'scoreMinimum'     => 5,
            'contenuConfiguration' => [],
        ]);

        Tentative::create([
            'idUtilisateur'    => $this->etudiant->idUtilisateur,
            'idDefi'           => $defi->idDefi,
            'statutTentative'  => 'REUSSIE',
            'scoreTentative'   => 6.0,
        ]);
        Tentative::create([
            'idUtilisateur'    => $this->etudiant2->idUtilisateur,
            'idDefi'           => $defi->idDefi,
            'statutTentative'  => 'REUSSIE',
            'scoreTentative'   => 10.0,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/statistics/global');

        $response->assertStatus(200);
        $scoreMoyen = $response->json('data.score_moyen_global');
        $this->assertEqualsWithDelta(8.0, $scoreMoyen, 0.1);
    }

    // =========================================================================
    // TEST 6 : GET /api/admin/statistics/groups → liste des groupes avec stats
    // =========================================================================
    public function test_admin_statistics_groups_retourne_liste(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/statistics/groups');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'data' => [
                        '*' => [
                            'idGroupe',
                            'nomGroupe',
                            'nb_etudiants_actifs',
                        ],
                    ],
                ],
            ]);
    }

    // =========================================================================
    // TEST 7 : GET /api/admin/statistics/groups/{id} → stats d'un groupe
    // =========================================================================
    public function test_admin_statistics_groupe_retourne_detail(): void
    {
        $groupId = $this->groupe->idGroupe;

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/admin/statistics/groups/{$groupId}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'groupe' => ['idGroupe', 'nomGroupe'],
                'statistiques' => [
                    'etudiants_actifs',
                    'taux_reussite',
                    'score_moyen',
                    'tentatives_total',
                ],
            ]);
    }

    // =========================================================================
    // TEST 8 : GET /api/admin/statistics/students/{id} → stats d'un étudiant
    // =========================================================================
    public function test_admin_statistics_etudiant_retourne_detail(): void
    {
        $etudiantId = $this->etudiant->idUtilisateur;

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/admin/statistics/students/{$etudiantId}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'etudiant' => ['idUtilisateur', 'email'],
                'statistiques' => [
                    'defis_realises',
                    'taux_reussite',
                    'score_moyen',
                    'solde_etoiles',
                    'salles_terminees',
                ],
            ]);
    }

    // =========================================================================
    // TEST 9 : Filtre par idGroupe sur /api/admin/activity-history
    // =========================================================================
    public function test_filtre_groupe_historique_admin(): void
    {
        // Créer un étudiant hors groupe
        $horsGroupe = Utilisateur::create([
            'nomUtilisateur'    => 'Hors',
            'prenomUtilisateur' => 'Groupe',
            'email'             => 'hors.groupe@questlearn.ai',
            'motDePasse'        => 'Secret123',
            'role'              => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        // Enregistrer une activité pour chaque étudiant
        $service = app(HistoriqueActiviteService::class);
        $service->connexionEtudiant($this->etudiant->idUtilisateur);
        $service->connexionEtudiant($horsGroupe->idUtilisateur);

        $groupId = $this->groupe->idGroupe;
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/admin/activity-history?idGroupe={$groupId}");

        $response->assertStatus(200);

        // Toutes les activités retournées doivent appartenir à des membres du groupe
        $activites = $response->json('data');
        foreach ($activites as $activite) {
            $this->assertEquals(
                $this->etudiant->idUtilisateur,
                $activite['idEtudiant'],
                "L'historique ne devrait contenir que les étudiants du groupe {$groupId}"
            );
        }
    }

    // =========================================================================
    // TEST 10 : Filtre par dateDebut / dateFin sur /api/admin/activity-history
    // =========================================================================
    public function test_filtre_date_historique_admin(): void
    {
        $service = app(HistoriqueActiviteService::class);
        $service->connexionEtudiant($this->etudiant->idUtilisateur);

        $hier    = now()->subDay()->format('Y-m-d');
        $demain  = now()->addDay()->format('Y-m-d');
        $semaine = now()->subWeek()->format('Y-m-d');

        // Plage incluant aujourd'hui → doit retourner des résultats
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/admin/activity-history?dateDebut={$hier}&dateFin={$demain}");
        $response->assertStatus(200);
        $this->assertGreaterThan(0, count($response->json('data') ?? []));

        // Plage dans le passé lointain → doit retourner 0 résultat
        $response2 = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/admin/activity-history?dateDebut={$semaine}&dateFin={$hier}");
        $response2->assertStatus(200);
        $this->assertEquals(0, count($response2->json('data') ?? []));
    }

    // =========================================================================
    // TEST 11 : Aucune erreur quand aucune donnée n'existe (divisions par 0)
    // =========================================================================
    public function test_aucune_erreur_sans_donnees(): void
    {
        // Groupe sans tentatives ni historique
        $groupeVide = Groupe::create([
            'nomGroupe'    => 'Groupe Vide',
            'idCours'      => $this->cours->idCours,
            'idParcours'   => $this->parcours->idParcours,
            'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/admin/statistics/groups/{$groupeVide->idGroupe}");

        $response->assertStatus(200);
        $this->assertSame(0.0, (float) $response->json('statistiques.taux_reussite'));
        $this->assertSame(0.0, (float) $response->json('statistiques.score_moyen'));
    }

    // =========================================================================
    // TEST 12 : Analyse des défis → structure correcte
    // =========================================================================
    public function test_admin_statistics_challenges_retourne_analyse(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/statistics/challenges');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'defis_plus_reussis',
                    'defis_plus_echoues',
                    'defis_plus_tentatives',
                    'defis_plus_indices',
                    'salles_plus_difficiles',
                ],
            ]);
    }

    // =========================================================================
    // TEST 13 : Un étudiant NE peut PAS accéder au dashboard admin
    // =========================================================================
    public function test_etudiant_ne_peut_pas_acceder_dashboard_admin(): void
    {
        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/admin/dashboard');

        $response->assertStatus(403);
    }

    // =========================================================================
    // TEST 14 : GET /api/admin/activity-history/{id} → détail d'une activité
    // =========================================================================
    public function test_admin_peut_voir_detail_activite(): void
    {
        $service = app(HistoriqueActiviteService::class);
        $service->connexionEtudiant($this->etudiant->idUtilisateur);

        $activite = HistoriqueActivite::first();
        $this->assertNotNull($activite, 'Une activité doit exister pour ce test');

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/admin/activity-history/{$activite->idActivite}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'idActivite',
                    'typeActivite',
                    'descriptionActivite',
                    'dateActivite',
                    'idEtudiant',
                ],
            ]);
    }

    // =========================================================================
    // TEST 15 : Performance — dashboard global complété en < 2 secondes
    // =========================================================================
    public function test_dashboard_global_performance(): void
    {
        $debut = microtime(true);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/statistics/global')
            ->assertStatus(200);

        $duree = microtime(true) - $debut;
        $this->assertLessThan(2.0, $duree, "Le dashboard global prend trop de temps : {$duree}s");
    }
}
