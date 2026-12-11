<?php

namespace Tests\Feature\Etudiant;

use App\Models\AppartenanceGroupe;
use App\Models\Cours;
use App\Models\Defi;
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

class StudentDashboardTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $admin;
    private Utilisateur $etudiant;
    private Utilisateur $autreEtudiant;
    private Cours $cours;
    private Groupe $groupe;
    private Parcours $parcours;
    private SalleJeu $salle;
    private Defi $defi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Utilisateur::create([
            'nomUtilisateur'    => 'Admin',
            'prenomUtilisateur' => 'StudentTest',
            'email'             => 'admin.student@questlearn.ai',
            'motDePasse'        => 'AdminSecret123',
            'role'              => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);

        $this->etudiant = Utilisateur::create([
            'nomUtilisateur'    => 'Etudiant',
            'prenomUtilisateur' => 'Principal',
            'email'             => 'etudiant.principal@questlearn.ai',
            'motDePasse'        => 'Secret123',
            'role'              => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        $this->autreEtudiant = Utilisateur::create([
            'nomUtilisateur'    => 'Autre',
            'prenomUtilisateur' => 'Etudiant',
            'email'             => 'autre.etudiant@questlearn.ai',
            'motDePasse'        => 'Secret123',
            'role'              => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        $this->cours = Cours::create([
            'titreCours'       => 'Cours Student Dashboard',
            'descriptionCours' => 'Test',
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'statutCours'      => Cours::STATUT_PUBLIE,
        ]);

        $this->parcours = Parcours::create([
            'nomParcours'         => 'Parcours Student Test',
            'descriptionParcours' => 'Test',
            'idCours'             => $this->cours->idCours,
            'statutParcours'      => Parcours::STATUT_ACTIF,
        ]);

        $this->groupe = Groupe::create([
            'nomGroupe'        => 'Groupe Student',
            'idAdministrateur' => $this->admin->idUtilisateur,
            'idCours'          => $this->cours->idCours,
            'idParcours'       => $this->parcours->idParcours,
            'statutGroupe'     => Groupe::STATUT_ACTIF,
        ]);

        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idGroupe' => $this->groupe->idGroupe,
            'dateDebutAppartenanceGroupe' => now(),
            'statutAppartenanceGroupe' => 'ACTIF',
        ]);

        $this->salle = SalleJeu::create([
            'nomSalle'         => 'Salle Dashboard',
            'ordreSalleJeu'    => 1,
            'typeSalle'        => SalleJeu::TYPE_NIVEAU,
        ]);

        $this->defi = Defi::create([
            'titreDefi'        => 'Défi Dashboard',
            'consigne'         => 'Consigne de test',
            'typeDefi'         => 'QCM',
            'idSalle'          => $this->salle->idSalle,
            'statutValidation' => 'VALIDE',
            'contenuConfiguration' => [],
            'scoreMinimum'     => 5,
        ]);
    }

    // =========================================================================
    // TEST 1 : Étudiant peut voir son propre historique d'activité
    // =========================================================================
    public function test_etudiant_peut_voir_son_historique(): void
    {
        $service = app(HistoriqueActiviteService::class);
        $service->connexionEtudiant($this->etudiant->idUtilisateur);

        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/student/activity-history');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'idActivite',
                        'typeActivite',
                        'descriptionActivite',
                        'dateActivite',
                    ],
                ],
                'meta',
            ]);
    }

    // =========================================================================
    // TEST 2 : L'historique d'un étudiant ne contient que ses propres activités
    // =========================================================================
    public function test_historique_etudiant_contient_seulement_ses_activites(): void
    {
        $service = app(HistoriqueActiviteService::class);
        $service->connexionEtudiant($this->etudiant->idUtilisateur);
        $service->connexionEtudiant($this->autreEtudiant->idUtilisateur);

        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/student/activity-history');

        $response->assertStatus(200);
        $activites = $response->json('data');

        foreach ($activites as $activite) {
            $this->assertEquals(
                $this->etudiant->idUtilisateur,
                $activite['idEtudiant'],
                "L'historique contient une activité qui n'appartient pas à l'étudiant connecté"
            );
        }
    }

    // =========================================================================
    // TEST 3 : Étudiant accède à son dashboard → 200 avec structure correcte
    // =========================================================================
    public function test_etudiant_dashboard_retourne_200(): void
    {
        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/student/dashboard');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'indicateurs',
                    'progression',
                    'evolution_scores',
                    'activites_recentes',
                ],
            ]);
    }

    // =========================================================================
    // TEST 4 : GET /api/student/statistics → indicateurs personnels
    // =========================================================================
    public function test_etudiant_statistics_retourne_indicateurs(): void
    {
        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/student/statistics');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'defis_termines',
                    'taux_reussite',
                    'score_moyen',
                    'solde_etoiles',
                    'salles_terminees',
                    'salles_restantes',
                ],
            ]);
    }

    // =========================================================================
    // TEST 5 : Progression salles = (TERMINEE / total) × 100
    // =========================================================================
    public function test_progression_salles_calcul_correct(): void
    {
        // Créer 2 salles avec étapes dans le parcours, 1 terminée
        $salle2 = SalleJeu::create([
            'nomSalle'      => 'Salle 2',
            'ordreSalleJeu' => 2,
            'typeSalle'     => SalleJeu::TYPE_NIVEAU,
        ]);

        \App\Models\EtapeParcours::create([
            'idParcours' => $this->parcours->idParcours,
            'idSalle' => $this->salle->idSalle,
            'ordreEtapeParcours' => 1,
        ]);
        \App\Models\EtapeParcours::create([
            'idParcours' => $this->parcours->idParcours,
            'idSalle' => $salle2->idSalle,
            'ordreEtapeParcours' => 2,
        ]);

        ProgressionEtudiant::create([
            'idUtilisateur'               => $this->etudiant->idUtilisateur,
            'idSalle'                     => $this->salle->idSalle,
            'idParcours'                  => $this->parcours->idParcours,
            'statutProgressionEtudiant'   => 'TERMINEE',
            'scoreProgressionEtudiant'    => 8.0,
        ]);

        ProgressionEtudiant::create([
            'idUtilisateur'               => $this->etudiant->idUtilisateur,
            'idSalle'                     => $salle2->idSalle,
            'idParcours'                  => $this->parcours->idParcours,
            'statutProgressionEtudiant'   => 'EN_COURS',
            'scoreProgressionEtudiant'    => 0,
        ]);

        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/student/progression');

        $response->assertStatus(200);
        $progression = $response->json('data.pourcentage');
        // 1 terminée / 2 total = 50%
        $this->assertEqualsWithDelta(50.0, $progression, 1.0);
    }

    // =========================================================================
    // TEST 6 : Solde étoiles = sum(GAIN) - sum(PERTE)
    // =========================================================================
    public function test_solde_etoiles_calcul_correct(): void
    {
        TransactionEtoile::create([
            'idUtilisateur'  => $this->etudiant->idUtilisateur,
            'typeTransaction' => 'GAIN',
            'nombre'         => 15,
            'motif'          => 'Réussite défi',
        ]);

        TransactionEtoile::create([
            'idUtilisateur'  => $this->etudiant->idUtilisateur,
            'typeTransaction' => 'PERTE',
            'nombre'         => 5,
            'motif'          => 'Utilisation indice',
        ]);

        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/student/statistics');

        $response->assertStatus(200);
        $solde = $response->json('data.solde_etoiles');
        // 15 - 5 = 10
        $this->assertEquals(10, $solde);
    }

    // =========================================================================
    // TEST 7 : GET /api/student/progression → liste des salles
    // =========================================================================
    public function test_etudiant_progression_retourne_salles(): void
    {
        \App\Models\EtapeParcours::create([
            'idParcours' => $this->parcours->idParcours,
            'idSalle' => $this->salle->idSalle,
            'ordreEtapeParcours' => 1,
        ]);

        ProgressionEtudiant::create([
            'idUtilisateur'               => $this->etudiant->idUtilisateur,
            'idSalle'                     => $this->salle->idSalle,
            'idParcours'                  => $this->parcours->idParcours,
            'statutProgressionEtudiant'   => 'EN_COURS',
            'scoreProgressionEtudiant'    => 0,
        ]);

        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/student/progression');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'pourcentage',
                    'total_salles',
                    'salles' => [
                        '*' => [
                            'idSalle',
                            'nomSalle',
                            'statut',
                        ],
                    ],
                ],
            ]);
    }

    // =========================================================================
    // TEST 8 : GET /api/student/score-evolution → évolution chronologique
    // =========================================================================
    public function test_etudiant_score_evolution_retourne_liste(): void
    {
        Tentative::create([
            'idUtilisateur'    => $this->etudiant->idUtilisateur,
            'idDefi'           => $this->defi->idDefi,
            'statutTentative'  => 'REUSSIE',
            'scoreTentative'   => 7.5,
        ]);

        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/student/score-evolution');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'date',
                        'score',
                    ],
                ],
            ]);
    }

    // =========================================================================
    // TEST 9 : Pagination → per_page=2 avec 3 activités → last_page=2
    // =========================================================================
    public function test_pagination_historique_etudiant(): void
    {
        $service = app(HistoriqueActiviteService::class);
        $service->connexionEtudiant($this->etudiant->idUtilisateur);
        $service->connexionEtudiant($this->etudiant->idUtilisateur);
        $service->connexionEtudiant($this->etudiant->idUtilisateur);

        $this->assertEquals(3, HistoriqueActivite::where('idEtudiant', $this->etudiant->idUtilisateur)->count());

        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/student/activity-history?per_page=2');

        $response->assertStatus(200);
        $lastPage = $response->json('meta.last_page');
        $this->assertEquals(2, $lastPage, "Avec 3 activités et per_page=2, last_page doit être 2");
    }

    // =========================================================================
    // TEST 10 : Aucune erreur quand étudiant n'a aucune donnée
    // =========================================================================
    public function test_aucune_erreur_etudiant_sans_donnees(): void
    {
        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/student/statistics');

        $response->assertStatus(200);
        $this->assertSame(0.0, (float) $response->json('data.taux_reussite'));
        $this->assertSame(0.0, (float) $response->json('data.score_moyen'));
        $this->assertSame(0, (int) $response->json('data.solde_etoiles'));
        $this->assertSame(0, (int) $response->json('data.defis_termines'));
    }

    // =========================================================================
    // TEST 11 : Filtre typeActivite sur l'historique étudiant
    // =========================================================================
    public function test_filtre_type_activite_historique_etudiant(): void
    {
        $service = app(HistoriqueActiviteService::class);
        $service->connexionEtudiant($this->etudiant->idUtilisateur);
        // Ajouter une autre activité de type différent si possible
        $service->messageChatIA($this->etudiant->idUtilisateur, 'CHATBOT_COURS', 1);

        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/student/activity-history?typeActivite=connexion');

        $response->assertStatus(200);
        $activites = $response->json('data') ?? [];
        foreach ($activites as $activite) {
            $this->assertEquals(
                HistoriqueActivite::TYPE_CONNEXION,
                $activite['typeActivite'],
                'Le filtre typeActivite=CONNEXION doit ne retourner que des connexions'
            );
        }
    }

    // =========================================================================
    // TEST 12 : Un étudiant NE peut PAS accéder au dashboard admin
    // =========================================================================
    public function test_etudiant_ne_peut_pas_acceder_admin_routes(): void
    {
        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/admin/statistics/global');

        $response->assertStatus(403);
    }

    // =========================================================================
    // TEST 13 : Les routes /api/etudiant/... et /api/student/... sont équivalentes
    // =========================================================================
    public function test_routes_etudiant_et_student_equivalentes(): void
    {
        $r1 = $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/etudiant/dashboard');

        $r2 = $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/student/dashboard');

        $r1->assertStatus(200);
        $r2->assertStatus(200);
        $this->assertEquals(
            array_keys($r1->json('data')),
            array_keys($r2->json('data'))
        );
    }

    // =========================================================================
    // TEST 14 : HistoriqueActiviteService — pas de doublons métier (idempotence)
    // =========================================================================
    public function test_deux_connexions_creent_deux_lignes_distinctes(): void
    {
        $service = app(HistoriqueActiviteService::class);
        $service->connexionEtudiant($this->etudiant->idUtilisateur);
        $service->connexionEtudiant($this->etudiant->idUtilisateur);

        // Chaque appel est intentionnellement une ligne séparée (connexions multiples = OK)
        $count = HistoriqueActivite::where('idEtudiant', $this->etudiant->idUtilisateur)
            ->where('typeActivite', HistoriqueActivite::TYPE_CONNEXION)
            ->count();

        $this->assertEquals(2, $count, 'Chaque connexion doit créer une ligne dans historique_activite');
    }

    // =========================================================================
    // TEST 15 : Performance — dashboard étudiant complété en < 2 secondes
    // =========================================================================
    public function test_dashboard_etudiant_performance(): void
    {
        $debut = microtime(true);

        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/student/dashboard')
            ->assertStatus(200);

        $duree = microtime(true) - $debut;
        $this->assertLessThan(2.0, $duree, "Le dashboard étudiant prend trop de temps : {$duree}s");
    }
}
