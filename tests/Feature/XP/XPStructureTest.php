<?php

namespace Tests\Feature\XP;

use App\Models\Defi;
use App\Models\Parcours;
use App\Models\ProgressionEtudiant;
use App\Models\RegleXP;
use App\Models\SalleJeu;
use App\Models\Tentative;
use App\Models\TransactionXP;
use App\Models\Utilisateur;
use Illuminate\Database\QueryException;
use Tests\Support\CreatesPhase4Fixtures;
use Tests\TestCase;

class XPStructureTest extends TestCase
{
    use CreatesPhase4Fixtures;

    protected Utilisateur $etudiant;
    protected RegleXP $regle;
    protected Tentative $tentative;
    protected ProgressionEtudiant $progression;
    protected Parcours $parcours;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = $this->phase4User(['role' => Utilisateur::ROLE_ADMIN]);
        $this->etudiant = $this->phase4User();
        $cours = $this->phase4Course([
            'idUtilisateurCreateur' => $admin->idUtilisateur,
            'statutCours' => 'PUBLIE',
        ]);
        $chapitre = $this->phase4Chapter(['idCours' => $cours->idCours]);
        $salle = SalleJeu::create([
            'idChapitre' => $chapitre->idChapitre,
            'nomSalle' => 'Salle XP',
            'ordreSalleJeu' => 1,
            'typeSalle' => SalleJeu::TYPE_NIVEAU,
        ]);
        $this->parcours = Parcours::create([
            'idCours' => $cours->idCours,
            'nomParcours' => 'Parcours XP',
            'statutParcours' => Parcours::STATUT_ACTIF,
        ]);
        $defi = Defi::create([
            'idSalle' => $salle->idSalle,
            'titreDefi' => 'Défi XP',
            'consigne' => 'Réussir le défi.',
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
        $this->regle = RegleXP::create([
            'codeRegleXP' => 'DEFI_REUSSI',
            'nomRegleXP' => 'Défi réussi',
            'descriptionRegleXP' => 'Règle de test inactive par défaut.',
            'montantXP' => 20,
        ]);
    }

    public function test_regle_xp_est_creee_avec_version_initiale_et_inactive(): void
    {
        $this->regle->refresh();

        $this->assertSame(1, $this->regle->versionRegle);
        $this->assertFalse($this->regle->actif);
        $this->assertNotNull($this->regle->dateCreationRegleXP);
        $this->assertNotNull($this->regle->dateMiseAJourRegleXP);
        $this->assertSame('regle_xp', $this->regle->getTable());
        $this->assertSame('idRegleXP', $this->regle->getKeyName());
    }

    public function test_transaction_xp_et_relations_etudiant_regle_tentative(): void
    {
        $transaction = $this->createTransaction(['idTentative' => $this->tentative->idTentative]);
        $transaction->refresh()->load(['utilisateur', 'regle', 'tentative']);

        $this->assertSame($this->etudiant->idUtilisateur, $transaction->utilisateur->idUtilisateur);
        $this->assertSame($this->regle->idRegleXP, $transaction->regle->idRegleXP);
        $this->assertSame($this->tentative->idTentative, $transaction->tentative->idTentative);
        $this->assertSame(20, $transaction->montantXP);
        $this->assertNotNull($transaction->dateTransactionXP);
        $this->assertSame('idTransactionXP', $transaction->getKeyName());
    }

    public function test_transaction_xp_peut_referencer_une_progression(): void
    {
        $transaction = $this->createTransaction(['idProgression' => $this->progression->idProgression]);

        $this->assertSame($this->progression->idProgression, $transaction->progression->idProgression);
    }

    public function test_transaction_xp_peut_referencer_un_parcours(): void
    {
        $transaction = $this->createTransaction(['idParcours' => $this->parcours->idParcours]);

        $this->assertSame($this->parcours->idParcours, $transaction->parcours->idParcours);
    }

    public function test_regle_xp_retrouve_ses_transactions(): void
    {
        $this->createTransaction(['idTentative' => $this->tentative->idTentative]);

        $this->assertCount(1, $this->regle->transactions);
        $this->assertInstanceOf(TransactionXP::class, $this->regle->transactions->first());
    }

    public function test_cle_idempotence_est_unique_par_etudiant(): void
    {
        $this->createTransaction(['idTentative' => $this->tentative->idTentative]);

        $this->expectException(QueryException::class);
        $this->createTransaction(['idTentative' => $this->tentative->idTentative]);
    }

    public function test_code_regle_xp_est_unique(): void
    {
        $this->expectException(QueryException::class);
        RegleXP::create([
            'codeRegleXP' => $this->regle->codeRegleXP,
            'nomRegleXP' => 'Code dupliqué',
            'montantXP' => 10,
        ]);
    }

    public function test_cle_idempotence_peut_etre_reutilisee_par_un_autre_etudiant(): void
    {
        $this->createTransaction(['idTentative' => $this->tentative->idTentative]);
        $autreEtudiant = $this->phase4User();

        $transaction = $this->createTransaction([
            'idUtilisateur' => $autreEtudiant->idUtilisateur,
            'idParcours' => $this->parcours->idParcours,
        ]);

        $this->assertSame('defi:' . $this->tentative->defi->idDefi . ':reussite', $transaction->cleIdempotence);
    }

    public function test_cles_etrangeres_refusent_un_etudiant_inexistant(): void
    {
        $this->expectException(QueryException::class);
        $this->createTransaction([
            'idUtilisateur' => 999999,
            'idParcours' => $this->parcours->idParcours,
        ]);
    }

    public function test_cles_etrangeres_refusent_une_regle_inexistante(): void
    {
        $this->expectException(QueryException::class);
        $this->createTransaction([
            'idRegleXP' => 999999,
            'idParcours' => $this->parcours->idParcours,
        ]);
    }

    public function test_cles_etrangeres_refusent_une_source_inexistante(): void
    {
        $this->expectException(QueryException::class);
        $this->createTransaction(['idTentative' => 999999]);
    }

    public function test_cle_etrangere_refuse_une_progression_inexistante(): void
    {
        $this->expectException(QueryException::class);
        $this->createTransaction(['idProgression' => 999999]);
    }

    public function test_cle_etrangere_refuse_un_parcours_inexistant(): void
    {
        $this->expectException(QueryException::class);
        $this->createTransaction(['idParcours' => 999999]);
    }

    public function test_montant_transaction_xp_doit_etre_positif(): void
    {
        $this->expectException(QueryException::class);
        $this->createTransaction([
            'montantXP' => 0,
            'idTentative' => $this->tentative->idTentative,
        ]);
    }

    public function test_montant_transaction_xp_negatif_est_refuse(): void
    {
        $this->expectException(QueryException::class);
        $this->createTransaction([
            'montantXP' => -1,
            'idTentative' => $this->tentative->idTentative,
        ]);
    }

    public function test_transaction_xp_exige_exactement_une_source(): void
    {
        $this->expectException(QueryException::class);
        $this->createTransaction();
    }

    public function test_transaction_xp_refuse_plusieurs_sources(): void
    {
        $this->expectException(QueryException::class);
        $this->createTransaction([
            'idTentative' => $this->tentative->idTentative,
            'idParcours' => $this->parcours->idParcours,
        ]);
    }

    public function test_montant_d_une_regle_xp_doit_etre_positif(): void
    {
        $this->expectException(QueryException::class);
        RegleXP::create([
            'codeRegleXP' => 'REGLE_ZERO',
            'nomRegleXP' => 'Règle invalide',
            'montantXP' => 0,
        ]);
    }

    private function createTransaction(array $overrides = []): TransactionXP
    {
        return TransactionXP::create(array_merge([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idRegleXP' => $this->regle->idRegleXP,
            'montantXP' => 20,
            'cleIdempotence' => 'defi:' . $this->tentative->defi->idDefi . ':reussite',
            'motif' => 'Défi réussi',
        ], $overrides));
    }
}
