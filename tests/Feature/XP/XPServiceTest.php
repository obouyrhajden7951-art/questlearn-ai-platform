<?php

namespace Tests\Feature\XP;

use App\Models\AppartenanceGroupe;
use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Defi;
use App\Models\Groupe;
use App\Models\Parcours;
use App\Models\ProgressionEtudiant;
use App\Models\RegleXP;
use App\Models\SalleJeu;
use App\Models\Tentative;
use App\Models\TransactionXP;
use App\Models\Utilisateur;
use App\Services\XPService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Tests\Support\CreatesPhase4Fixtures;
use Tests\TestCase;

class XPServiceTest extends TestCase
{
    use CreatesPhase4Fixtures;

    protected Utilisateur $etudiant;
    protected RegleXP $regleActive;
    protected Tentative $tentative;
    protected ProgressionEtudiant $progression;
    protected Parcours $parcours;
    protected XPService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = $this->phase4User(['role' => Utilisateur::ROLE_ADMIN]);
        $this->etudiant = $this->phase4User();
        $cours = $this->phase4Course([
            'idUtilisateurCreateur' => $admin->idUtilisateur,
            'statutCours' => Cours::STATUT_PUBLIE,
        ]);
        $chapitre = $this->phase4Chapter(['idCours' => $cours->idCours]);
        $salle = SalleJeu::create([
            'idChapitre' => $chapitre->idChapitre,
            'nomSalle' => 'Salle XP Service',
            'ordreSalleJeu' => 1,
            'typeSalle' => SalleJeu::TYPE_NIVEAU,
        ]);
        $this->parcours = Parcours::create([
            'idCours' => $cours->idCours,
            'nomParcours' => 'Parcours XP Service',
            'statutParcours' => Parcours::STATUT_ACTIF,
        ]);
        $groupe = Groupe::create([
            'idCours' => $cours->idCours,
            'idParcours' => $this->parcours->idParcours,
            'nomGroupe' => 'Groupe XP Service',
            'statutGroupe' => 'ACTIF',
        ]);
        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idGroupe' => $groupe->idGroupe,
            'dateDebutAppartenanceGroupe' => now(),
            'statutAppartenanceGroupe' => 'ACTIF',
        ]);
        $defi = Defi::create([
            'idSalle' => $salle->idSalle,
            'titreDefi' => 'Défi XP Service',
            'consigne' => 'Défi de fixture.',
            'typeDefi' => 'QCM',
            'contenuConfiguration' => ['fixture' => true],
            'scoreMinimum' => 5,
            'statutValidation' => Defi::STATUT_VALIDE,
        ]);
        $this->tentative = Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $defi->idDefi,
            'dateDebutTentative' => now(),
            'statutTentative' => Tentative::STATUT_EN_COURS,
        ]);
        $this->progression = ProgressionEtudiant::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idSalle' => $salle->idSalle,
            'statutProgressionEtudiant' => ProgressionEtudiant::STATUT_DEBLOQUEE,
            'dateDeblocage' => now(),
        ]);
        $this->regleActive = $this->createRule('TEST_XP', 40, true);
        $this->service = app(XPService::class);
    }

    public function test_regle_active_attribue_le_montant_enregistre_cote_serveur(): void
    {
        $resultat = $this->attribuer('test:premiere');

        $this->assertTrue($resultat['created']);
        $this->assertSame(40, $resultat['transaction']->montantXP);
        $this->assertSame('Récompense de test', $resultat['transaction']->motif);
        $this->assertNotNull($resultat['transaction']->dateTransactionXP);
        $this->assertDatabaseCount('transaction_xp', 1);
    }

    public function test_une_regle_inactive_ne_cree_aucune_transaction(): void
    {
        $regle = $this->createRule('INACTIVE_XP', 25, false);

        try {
            $this->attribuer('test:inactive', $regle);
            $this->fail('Une règle inactive doit être refusée.');
        } catch (UnprocessableEntityHttpException) {
            $this->assertDatabaseCount('transaction_xp', 0);
        }
    }

    public function test_un_utilisateur_inexistant_est_refuse(): void
    {
        $inexistant = new Utilisateur();
        $inexistant->idUtilisateur = 999999;

        $this->expectException(NotFoundHttpException::class);
        $this->service->attribuerXP(
            $inexistant,
            $this->regleActive->idRegleXP,
            'test:user-absent',
            'Motif',
            idTentative: $this->tentative->idTentative,
        );
    }

    public function test_un_compte_admin_ne_peut_pas_recevoir_des_xp_etudiant(): void
    {
        $admin = $this->phase4User(['role' => Utilisateur::ROLE_ADMIN]);

        $this->expectException(NotFoundHttpException::class);
        $this->service->attribuerXP(
            $admin,
            $this->regleActive->idRegleXP,
            'test:admin',
            'Motif',
            idTentative: $this->tentative->idTentative,
        );
    }

    public function test_une_regle_inexistante_est_refusee(): void
    {
        $this->expectException(NotFoundHttpException::class);
        $this->attribuer('test:regle-absente', null, 999999);
    }

    public function test_un_montant_de_regle_nul_est_refuse(): void
    {
        // Simule une ancienne donnée invalide pour vérifier la défense du service.
        DB::unprepared('DROP TRIGGER IF EXISTS trg_regle_xp_valeurs_update');
        DB::table('regle_xp')->where('idRegleXP', $this->regleActive->idRegleXP)->update(['montantXP' => 0]);

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->attribuer('test:montant-nul');
    }

    public function test_un_appel_repete_retourne_la_transaction_existante_sans_doublon(): void
    {
        $premier = $this->attribuer('defi:15:completion');
        $second = $this->attribuer('defi:15:completion');

        $this->assertTrue($premier['created']);
        $this->assertFalse($second['created']);
        $this->assertSame($premier['transaction']->idTransactionXP, $second['transaction']->idTransactionXP);
        $this->assertDatabaseCount('transaction_xp', 1);
    }

    public function test_la_meme_cle_est_independante_pour_deux_etudiants(): void
    {
        $autreEtudiant = $this->phase4User();
        $autreTentative = Tentative::create([
            'idUtilisateur' => $autreEtudiant->idUtilisateur,
            'idDefi' => $this->tentative->idDefi,
            'dateDebutTentative' => now(),
            'statutTentative' => Tentative::STATUT_EN_COURS,
        ]);

        $this->attribuer('defi:15:completion');
        $resultatAutre = $this->service->attribuerXP(
            $autreEtudiant,
            $this->regleActive->idRegleXP,
            'defi:15:completion',
            'Récompense de test',
            idTentative: $autreTentative->idTentative,
        );

        $this->assertTrue($resultatAutre['created']);
        $this->assertDatabaseCount('transaction_xp', 2);
    }

    public function test_meme_cle_ne_permet_pas_de_reutiliser_la_source_d_un_autre_etudiant(): void
    {
        $autreEtudiant = $this->phase4User();

        $this->expectException(NotFoundHttpException::class);
        $this->service->attribuerXP(
            $autreEtudiant,
            $this->regleActive->idRegleXP,
            'test:source-etrangere',
            'Motif',
            idTentative: $this->tentative->idTentative,
        );
    }

    public function test_total_xp_est_la_somme_des_transactions(): void
    {
        $regleSupplementaire = $this->createRule('BONUS_XP', 15, true);
        $this->attribuer('defi:15:completion');
        $this->attribuer('defi:15:bonus', $regleSupplementaire);

        $this->assertSame(55, $this->service->calculerTotalXP($this->etudiant->idUtilisateur));
        $this->assertDatabaseCount('transaction_xp', 2);
    }

    public function test_total_xp_est_zero_sans_transaction(): void
    {
        $this->assertSame(0, $this->service->calculerTotalXP($this->etudiant->idUtilisateur));
        $this->assertDatabaseCount('transaction_xp', 0);
    }

    public function test_historique_est_limite_a_l_etudiant_fourni(): void
    {
        $this->attribuer('historique:proprietaire');
        $autreEtudiant = $this->phase4User();

        $historiqueAutre = $this->service->getHistoriqueXP($autreEtudiant);

        $this->assertSame(0, $historiqueAutre->total());
        $this->assertCount(0, $historiqueAutre->items());
        $this->assertDatabaseCount('transaction_xp', 1);
    }

    public function test_historique_est_trie_du_plus_recent_au_plus_ancien_et_charge_la_regle(): void
    {
        Carbon::setTestNow(now()->startOfDay()->addHours(10));
        $ancienne = $this->attribuer('historique:ancien')['transaction'];
        Carbon::setTestNow(now()->addHour());
        $recente = $this->attribuer('historique:recent')['transaction'];
        Carbon::setTestNow();

        $historique = $this->service->getHistoriqueXP($this->etudiant);

        $this->assertSame(
            [$recente->idTransactionXP, $ancienne->idTransactionXP],
            $historique->getCollection()->pluck('idTransactionXP')->all(),
        );
        $this->assertNotNull($historique->getCollection()->first()->regle);
        $this->assertSame('Récompense de test', $historique->getCollection()->first()->motif);
    }

    public function test_historique_est_pagine(): void
    {
        foreach (['historique:1', 'historique:2', 'historique:3'] as $key) {
            $this->attribuer($key);
        }

        $page = $this->service->getHistoriqueXP($this->etudiant, 2);

        $this->assertSame(3, $page->total());
        $this->assertSame(2, $page->perPage());
        $this->assertCount(2, $page->items());
    }

    public function test_erreur_sql_est_propagee_et_ne_laisse_pas_de_transaction(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER trg_test_xp_insert_failure
            BEFORE INSERT ON transaction_xp
            WHEN NEW.motif = 'SIMULATED_SQL_FAILURE'
            BEGIN
                SELECT RAISE(ABORT, 'simulated non-unique SQL failure');
            END
        SQL);

        try {
            $this->service->attribuerXP(
                $this->etudiant,
                $this->regleActive->idRegleXP,
                'test:sql-failure',
                'SIMULATED_SQL_FAILURE',
                idTentative: $this->tentative->idTentative,
            );
            $this->fail('L’erreur SQL doit être propagée.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('simulated non-unique SQL failure', $exception->getMessage());
        }

        $this->assertDatabaseCount('transaction_xp', 0);
    }

    public function test_source_progression_et_parcours_appartiennent_a_l_etudiant(): void
    {
        $parProgression = $this->service->attribuerXP(
            $this->etudiant,
            $this->regleActive->idRegleXP,
            'progression:salle',
            'Salle terminée',
            idProgression: $this->progression->idProgression,
        );
        $parcoursRule = $this->createRule('PARCOURS_XP', 100, true);
        $parParcours = $this->service->attribuerXP(
            $this->etudiant,
            $parcoursRule->idRegleXP,
            'parcours:termine',
            'Parcours terminé',
            idParcours: $this->parcours->idParcours,
        );

        $this->assertTrue($parProgression['created']);
        $this->assertTrue($parParcours['created']);
        $this->assertDatabaseCount('transaction_xp', 2);
    }

    private function createRule(string $code, int $amount, bool $active): RegleXP
    {
        return RegleXP::create([
            'codeRegleXP' => $code,
            'nomRegleXP' => $code,
            'montantXP' => $amount,
            'actif' => $active,
        ]);
    }

    private function attribuer(string $key, ?RegleXP $rule = null, ?int $idRegleXP = null): array
    {
        return $this->service->attribuerXP(
            $this->etudiant,
            $idRegleXP ?? $rule?->idRegleXP ?? $this->regleActive->idRegleXP,
            $key,
            'Récompense de test',
            idTentative: $this->tentative->idTentative,
        );
    }
}
