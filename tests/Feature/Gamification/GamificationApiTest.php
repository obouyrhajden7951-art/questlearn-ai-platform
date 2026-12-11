<?php

namespace Tests\Feature\Gamification;

use App\Models\AppartenanceGroupe;
use App\Models\Badge;
use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Defi;
use App\Models\EtapeParcours;
use App\Models\Groupe;
use App\Models\ObtentionBadge;
use App\Models\Parcours;
use App\Models\ProgressionEtudiant;
use App\Models\RegleXP;
use App\Models\SalleJeu;
use App\Models\Tentative;
use App\Models\TransactionXP;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesPhase4Fixtures;
use Tests\TestCase;

class GamificationApiTest extends TestCase
{
    use RefreshDatabase;
    use CreatesPhase4Fixtures;

    private Utilisateur $admin;
    private Utilisateur $etudiant;
    private Utilisateur $autreEtudiant;
    private Defi $defi;
    private RegleXP $regle;
    private Badge $badgeObtenu;
    private Badge $badgeDisponible;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->phase4User(['role' => Utilisateur::ROLE_ADMIN]);
        $this->etudiant = $this->phase4User();
        $this->autreEtudiant = $this->phase4User();
        $cours = $this->phase4Course([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'statutCours' => Cours::STATUT_PUBLIE,
        ]);
        $chapitre = $this->phase4Chapter(['idCours' => $cours->idCours]);
        $salle = SalleJeu::create([
            'idChapitre' => $chapitre->idChapitre,
            'nomSalle' => 'Salle API gamification',
            'ordreSalleJeu' => 1,
            'typeSalle' => SalleJeu::TYPE_NIVEAU,
        ]);
        $parcours = Parcours::create([
            'idCours' => $cours->idCours,
            'nomParcours' => 'Parcours API gamification',
            'statutParcours' => Parcours::STATUT_ACTIF,
        ]);
        EtapeParcours::create([
            'idParcours' => $parcours->idParcours,
            'idSalle' => $salle->idSalle,
            'ordreEtapeParcours' => 1,
        ]);
        $groupe = Groupe::create([
            'idCours' => $cours->idCours,
            'idParcours' => $parcours->idParcours,
            'nomGroupe' => 'Groupe API gamification',
            'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);
        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idGroupe' => $groupe->idGroupe,
            'dateDebutAppartenanceGroupe' => now(),
            'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);
        ProgressionEtudiant::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idSalle' => $salle->idSalle,
            'statutProgressionEtudiant' => ProgressionEtudiant::STATUT_TERMINEE,
            'dateCompletion' => now(),
        ]);
        $this->defi = Defi::create([
            'idSalle' => $salle->idSalle,
            'titreDefi' => 'Défi API gamification',
            'consigne' => 'Fixture API',
            'typeDefi' => Defi::TYPE_QCM,
            'contenuConfiguration' => ['fixture' => true],
            'scoreMinimum' => 5,
            'statutValidation' => Defi::STATUT_VALIDE,
        ]);
        Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defi->idDefi,
            'dateDebutTentative' => now()->subMinute(),
            'dateFinTentative' => now(),
            'pointsTotal' => 9,
            'nbEssais' => 1,
            'scoreTentative' => 9,
            'statutTentative' => Tentative::STATUT_REUSSIE,
        ]);
        $this->regle = RegleXP::create([
            'codeRegleXP' => 'API_TEST',
            'nomRegleXP' => 'Règle API',
            'montantXP' => 25,
            'versionRegle' => 1,
            'actif' => true,
        ]);
        $this->transaction('api:key:one', 25);
        $this->transaction('api:key:two', 10);
        $this->badgeObtenu = $this->badge('PREMIER_DEFI', 'Premier défi');
        $this->badgeDisponible = $this->badge('CINQ_DEFIS', 'Cinq défis');
        ObtentionBadge::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idBadge' => $this->badgeObtenu->idBadge,
            'dateObtention' => now(),
            'contexteObtention' => ['idDefi' => $this->defi->idDefi],
        ]);
    }

    public function test_etudiant_consulte_son_total_xp_et_le_nombre_de_transactions(): void
    {
        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/etudiant/gamification/xp')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.totalXP', 35)
            ->assertJsonPath('data.nombreTransactions', 2)
            ->assertJsonStructure(['data' => ['dateDerniereTransaction']]);
    }

    public function test_total_xp_est_zero_sans_transactions(): void
    {
        TransactionXP::where('idUtilisateur', $this->etudiant->idUtilisateur)->delete();

        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/etudiant/gamification/xp')
            ->assertOk()
            ->assertJsonPath('data.totalXP', 0)
            ->assertJsonPath('data.nombreTransactions', 0)
            ->assertJsonPath('data.dateDerniereTransaction', null);
    }

    public function test_historique_xp_est_pagine_et_ne_retourne_que_les_champs_autorises(): void
    {
        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/etudiant/gamification/xp/history?per_page=1')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 2)
            ->assertJsonPath('data.pagination.per_page', 1)
            ->assertJsonStructure(['data' => ['items' => [['montantXP', 'motif', 'regleXP' => ['code', 'nom'], 'date']], 'pagination']])
            ->assertJsonMissingPath('data.items.0.idUtilisateur');
    }

    public function test_pagination_invalide_est_refusee_et_la_page_est_limitee_a_cent(): void
    {
        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/etudiant/gamification/xp/history?per_page=0')
            ->assertUnprocessable();

        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/etudiant/gamification/xp/history?per_page=101')
            ->assertUnprocessable();

        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/etudiant/gamification/xp/history?per_page=100')
            ->assertOk()
            ->assertJsonPath('data.pagination.per_page', 100);
    }

    public function test_catalogue_indique_badges_obtenus_et_disponibles_sans_donnees_internes(): void
    {
        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/etudiant/gamification/badges')
            ->assertOk()
            ->assertJsonFragment(['code' => 'PREMIER_DEFI', 'obtenu' => true])
            ->assertJsonFragment(['code' => 'CINQ_DEFIS', 'obtenu' => false])
            ->assertJsonMissingPath('data.0.dateCreationBadge')
            ->assertJsonMissingPath('data.0.actif');
    }

    public function test_badges_obtenus_incluent_date_et_contexte_de_l_etudiant_connecte(): void
    {
        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/etudiant/gamification/badges/obtained')
            ->assertOk()
            ->assertJsonPath('data.0.badge.code', 'PREMIER_DEFI')
            ->assertJsonPath('data.0.contexte.idDefi', $this->defi->idDefi)
            ->assertJsonStructure(['data' => [['badge' => ['idBadge', 'code', 'nom'], 'dateObtention', 'contexte']]])
            ->assertJsonMissingPath('data.0.idUtilisateur');
    }

    public function test_statistiques_sont_calculees_depuis_le_journal_et_les_evenements_persistes(): void
    {
        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/etudiant/gamification/statistics')
            ->assertOk()
            ->assertJsonPath('data.totalXP', 35)
            ->assertJsonPath('data.nombreBadgesObtenus', 1)
            ->assertJsonPath('data.nombreBadgesDisponibles', 1)
            ->assertJsonPath('data.nombreDefisReussisDistincts', 1)
            ->assertJsonPath('data.nombreSallesTerminees', 1)
            ->assertJsonPath('data.nombreParcoursTermines', 1);
    }

    public function test_etudiant_non_authentifie_est_refuse(): void
    {
        $this->getJson('/api/etudiant/gamification/xp')->assertUnauthorized();
    }

    public function test_etudiant_ne_peut_pas_lire_les_donnees_d_un_autre_etudiant(): void
    {
        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/etudiant/gamification/xp/history?idUtilisateur=' . $this->autreEtudiant->idUtilisateur)
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 2);

        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/etudiant/gamification/badges?idUtilisateur=' . $this->autreEtudiant->idUtilisateur)
            ->assertOk()
            ->assertJsonFragment(['code' => 'PREMIER_DEFI', 'obtenu' => true]);
    }

    public function test_admin_consulte_total_historique_badges_et_statistiques_d_un_etudiant(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/students/' . $this->etudiant->idUtilisateur . '/gamification/xp')
            ->assertOk()
            ->assertJsonPath('data.totalXP', 35);
        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/students/' . $this->etudiant->idUtilisateur . '/gamification/xp/history?per_page=1')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 2);
        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/students/' . $this->etudiant->idUtilisateur . '/gamification/badges')
            ->assertOk()
            ->assertJsonPath('data.0.badge.code', 'PREMIER_DEFI');
        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/students/' . $this->etudiant->idUtilisateur . '/gamification/statistics')
            ->assertOk()
            ->assertJsonPath('data.nombreBadgesObtenus', 1);
    }

    public function test_identifiant_etudiant_admin_invalide_retourne_quatre_cent_quatre(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/students/999999/gamification/xp')
            ->assertNotFound();

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/students/' . $this->admin->idUtilisateur . '/gamification/xp')
            ->assertNotFound();
    }

    public function test_etudiant_ne_peut_pas_utiliser_les_routes_administrateur(): void
    {
        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/admin/students/' . $this->autreEtudiant->idUtilisateur . '/gamification/xp')
            ->assertForbidden();
    }

    public function test_aucune_route_http_ne_permet_une_attribution_libre(): void
    {
        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson('/api/etudiant/gamification/xp', ['montantXP' => 999999])
            ->assertStatus(405);

        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson('/api/etudiant/gamification/badges', ['idBadge' => $this->badgeDisponible->idBadge])
            ->assertStatus(405);

        $this->assertDatabaseCount('transaction_xp', 2);
        $this->assertDatabaseCount('obtention_badge', 1);
    }

    private function badge(string $code, string $nom): Badge
    {
        return Badge::create([
            'codeBadge' => $code,
            'nomBadge' => $nom,
            'descriptionBadge' => 'Fixture API.',
            'actif' => true,
        ]);
    }

    private function transaction(string $key, int $amount): TransactionXP
    {
        $tentativeId = Tentative::where('idUtilisateur', $this->etudiant->idUtilisateur)->value('idTentative');

        return TransactionXP::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idRegleXP' => $this->regle->idRegleXP,
            'montantXP' => $amount,
            'idTentative' => $tentativeId,
            'cleIdempotence' => $key,
            'motif' => 'Récompense de test API',
            'dateTransactionXP' => now(),
        ]);
    }
}
