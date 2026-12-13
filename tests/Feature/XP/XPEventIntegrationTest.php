<?php

namespace Tests\Feature\XP;

use App\Models\AppartenanceGroupe;
use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Defi;
use App\Models\EtapeParcours;
use App\Models\Groupe;
use App\Models\Indice;
use App\Models\OptionReponse;
use App\Models\Parcours;
use App\Models\ProgressionEtudiant;
use App\Models\QuestionDefi;
use App\Models\RegleXP;
use App\Models\ReponseEtudiant;
use App\Models\SalleJeu;
use App\Models\Tentative;
use App\Models\TransactionXP;
use App\Models\Utilisateur;
use App\Models\UtilisationIndice;
use App\Services\ProgressionService;
use App\Services\TentativeService;
use App\Services\XPService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\Support\CreatesPhase4Fixtures;
use Tests\TestCase;

class XPEventIntegrationTest extends TestCase
{
    use RefreshDatabase;
    use CreatesPhase4Fixtures;

    private Utilisateur $etudiant;
    private Parcours $parcours;
    private SalleJeu $salle;
    private Defi $defi;
    private ProgressionEtudiant $progression;
    private Tentative $tentative;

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
        $this->salle = SalleJeu::create([
            'idChapitre' => $chapitre->idChapitre,
            'nomSalle' => 'Salle XP integration',
            'ordreSalleJeu' => 1,
            'typeSalle' => SalleJeu::TYPE_NIVEAU,
        ]);
        $this->parcours = Parcours::create([
            'idCours' => $cours->idCours,
            'nomParcours' => 'Parcours XP integration',
            'statutParcours' => Parcours::STATUT_ACTIF,
        ]);
        EtapeParcours::create([
            'idParcours' => $this->parcours->idParcours,
            'idSalle' => $this->salle->idSalle,
            'ordreEtapeParcours' => 1,
        ]);
        $groupe = Groupe::create([
            'idCours' => $cours->idCours,
            'idParcours' => $this->parcours->idParcours,
            'nomGroupe' => 'Groupe XP integration',
            'statutGroupe' => 'ACTIF',
        ]);
        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idGroupe' => $groupe->idGroupe,
            'dateDebutAppartenanceGroupe' => now(),
            'statutAppartenanceGroupe' => 'ACTIF',
        ]);
        $this->defi = Defi::create([
            'idSalle' => $this->salle->idSalle,
            'titreDefi' => 'Défi XP integration',
            'consigne' => 'Test',
            'typeDefi' => 'QCM',
            'contenuConfiguration' => ['fixture' => true],
            'scoreMinimum' => 5,
            'statutValidation' => Defi::STATUT_VALIDE,
        ]);
        $this->progression = ProgressionEtudiant::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idSalle' => $this->salle->idSalle,
            'statutProgressionEtudiant' => ProgressionEtudiant::STATUT_DEBLOQUEE,
            'dateDeblocage' => now(),
        ]);
        $this->tentative = $this->nouvelleTentative();
        $question = QuestionDefi::create([
            'idDefi' => $this->defi->idDefi,
            'enonceQuestionDefi' => 'Question de test',
            'typeQuestionDefi' => QuestionDefi::TYPE_QCM,
            'baremeQuestionDefi' => 10,
            'ordreQuestionDefi' => 1,
        ]);
        $option = OptionReponse::create([
            'idQuestion' => $question->idQuestion,
            'texteOptionReponse' => 'Réponse correcte',
            'estCorrecteOptionReponse' => true,
        ]);
        ReponseEtudiant::create([
            'idTentative' => $this->tentative->idTentative,
            'idQuestion' => $question->idQuestion,
            'idOption' => $option->idOption,
            'contenuReponseEtudiant' => $option->texteOptionReponse,
            'estCorrecteReponseEtudiant' => true,
            'numeroEssai' => 1,
            'pointsObtenus' => 10,
            'dateReponse' => now(),
        ]);
    }

    public function test_reussite_attribue_les_regles_actives_et_termine_salle_et_parcours(): void
    {
        $this->creerRegles();
        $this->soumettreCommeReussie($this->tentative);

        $this->assertDatabaseCount('transaction_xp', 5);
        $this->assertSame(51, (int) TransactionXP::where('idUtilisateur', $this->etudiant->idUtilisateur)->sum('montantXP'));
        $this->assertSame(ProgressionEtudiant::STATUT_TERMINEE, $this->progression->fresh()->statutProgressionEtudiant);
        $this->assertDatabaseHas('transaction_xp', ['cleIdempotence' => 'defi:' . $this->defi->idDefi . ':reussite']);
        $this->assertDatabaseHas('transaction_xp', ['cleIdempotence' => 'progression:' . $this->progression->idProgression . ':salle-terminee']);
        $this->assertDatabaseHas('transaction_xp', ['cleIdempotence' => 'parcours:' . $this->parcours->idParcours . ':termine']);
        $this->assertSame(10.0, (float) $this->tentative->fresh()->scoreTentative);
        $this->assertDatabaseCount('transaction_etoile', 1); // gain de performance
    }

    public function test_une_reussite_sans_regle_active_ne_bloque_pas_et_ne_cree_aucun_xp(): void
    {
        $this->soumettreCommeReussie($this->tentative);

        $this->assertSame(Tentative::STATUT_REUSSIE, $this->tentative->fresh()->statutTentative);
        $this->assertDatabaseCount('transaction_xp', 0);
    }

    public function test_une_regle_inactive_est_signalee_et_ignoree(): void
    {
        RegleXP::create([
            'codeRegleXP' => 'DEFI_REUSSI',
            'nomRegleXP' => 'Défi réussi désactivé',
            'montantXP' => 19,
            'versionRegle' => 1,
            'actif' => false,
        ]);
        Log::spy();

        $resultat = app(XPService::class)->attribuerXPParCode(
            $this->etudiant,
            'DEFI_REUSSI',
            'defi:' . $this->defi->idDefi . ':reussite',
            'Test de règle inactive',
            idTentative: (int) $this->tentative->idTentative,
        );

        $this->assertTrue($resultat['skipped']);
        $this->assertSame('inactive', $resultat['reason']);
        $this->assertDatabaseCount('transaction_xp', 0);
        Log::shouldHaveReceived('warning')->once();
    }

    public function test_bonus_sans_indice_est_refuse_si_un_indice_a_reellement_ete_consulte(): void
    {
        $this->creerRegles();
        $indice = Indice::create([
            'idDefi' => $this->defi->idDefi,
            'contenuIndice' => 'indice privé de test',
            'ordreIndice' => 1,
        ]);
        UtilisationIndice::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idIndice' => $indice->idIndice,
            'idTentative' => $this->tentative->idTentative,
            'dateUtilisation' => now(),
        ]);

        $this->soumettreCommeReussie($this->tentative);

        $this->assertDatabaseMissing('transaction_xp', [
            'cleIdempotence' => 'tentative:' . $this->tentative->idTentative . ':bonus-sans-indice',
        ]);
        $this->assertDatabaseCount('transaction_xp', 4);
    }

    public function test_premiere_reussite_est_determinee_depuis_les_tentatives_precedentes(): void
    {
        $this->creerRegles();
        $echecHistorique = $this->nouvelleTentative(Tentative::STATUT_ECHOUEE);

        $this->soumettreCommeReussie($this->tentative);

        $this->assertDatabaseHas('transaction_xp', [
            'cleIdempotence' => 'tentative:' . $this->tentative->idTentative . ':bonus-premiere-reussite',
        ]);
        $this->assertSame(Tentative::STATUT_ECHOUEE, $echecHistorique->fresh()->statutTentative);
    }

    public function test_repetition_de_validation_ne_duplique_pas_les_recompenses(): void
    {
        $this->creerRegles();
        $this->soumettreCommeReussie($this->tentative);
        app(ProgressionService::class)->validerReussiteTentative($this->etudiant, $this->tentative->fresh());

        $this->assertDatabaseCount('transaction_xp', 5);
    }

    public function test_tentative_echouee_ne_genere_aucun_xp(): void
    {
        ReponseEtudiant::where('idTentative', $this->tentative->idTentative)->update([
            'estCorrecteReponseEtudiant' => false,
            'pointsObtenus' => 0,
        ]);

        app(TentativeService::class)->soumettreTentative($this->etudiant, $this->tentative->idTentative);

        $this->assertSame(Tentative::STATUT_ECHOUEE, $this->tentative->fresh()->statutTentative);
        $this->assertDatabaseCount('transaction_xp', 0);
        $this->assertSame(ProgressionEtudiant::STATUT_DEBLOQUEE, $this->progression->fresh()->statutProgressionEtudiant);
    }

    public function test_tentative_en_cours_ne_genere_aucun_xp(): void
    {
        $this->creerRegles();

        app(ProgressionService::class)->validerReussiteTentative($this->etudiant, $this->tentative);

        $this->assertSame(Tentative::STATUT_EN_COURS, $this->tentative->fresh()->statutTentative);
        $this->assertDatabaseCount('transaction_xp', 0);
    }

    public function test_etape_incomplete_empeche_la_recompense_du_parcours(): void
    {
        $this->creerRegles();
        $salleSuivante = SalleJeu::create([
            'idChapitre' => $this->phase4Chapter(['idCours' => $this->salle->chapitre->idCours, 'ordreChapitre' => 2])->idChapitre,
            'nomSalle' => 'Salle suivante',
            'ordreSalleJeu' => 2,
            'typeSalle' => SalleJeu::TYPE_NIVEAU,
        ]);
        EtapeParcours::create([
            'idParcours' => $this->parcours->idParcours,
            'idSalle' => $salleSuivante->idSalle,
            'ordreEtapeParcours' => 2,
        ]);
        ProgressionEtudiant::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idSalle' => $salleSuivante->idSalle,
            'statutProgressionEtudiant' => ProgressionEtudiant::STATUT_VERROUILLEE,
        ]);

        $this->soumettreCommeReussie($this->tentative);

        $this->assertDatabaseMissing('transaction_xp', [
            'cleIdempotence' => 'parcours:' . $this->parcours->idParcours . ':termine',
        ]);
    }

    public function test_test_final_termine_sans_tentative_reussie_ne_valide_pas_le_parcours(): void
    {
        $this->creerRegles();
        $testFinal = SalleJeu::create([
            'idChapitre' => $this->phase4Chapter(['idCours' => $this->salle->chapitre->idCours, 'ordreChapitre' => 2])->idChapitre,
            'nomSalle' => 'Test final',
            'ordreSalleJeu' => 2,
            'typeSalle' => SalleJeu::TYPE_TEST_FINAL,
        ]);
        EtapeParcours::create([
            'idParcours' => $this->parcours->idParcours,
            'idSalle' => $testFinal->idSalle,
            'ordreEtapeParcours' => 2,
        ]);
        ProgressionEtudiant::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idSalle' => $testFinal->idSalle,
            'statutProgressionEtudiant' => ProgressionEtudiant::STATUT_TERMINEE,
            'dateCompletion' => now(),
        ]);

        $this->soumettreCommeReussie($this->tentative);

        $this->assertDatabaseMissing('transaction_xp', [
            'cleIdempotence' => 'parcours:' . $this->parcours->idParcours . ':termine',
        ]);
    }

    public function test_test_final_reussi_et_termine_permet_la_recompense_du_parcours(): void
    {
        $this->creerRegles();
        $testFinal = SalleJeu::create([
            'idChapitre' => $this->phase4Chapter(['idCours' => $this->salle->chapitre->idCours, 'ordreChapitre' => 2])->idChapitre,
            'nomSalle' => 'Test final réussi',
            'ordreSalleJeu' => 2,
            'typeSalle' => SalleJeu::TYPE_TEST_FINAL,
        ]);
        EtapeParcours::create([
            'idParcours' => $this->parcours->idParcours,
            'idSalle' => $testFinal->idSalle,
            'ordreEtapeParcours' => 2,
        ]);
        $this->soumettreCommeReussie($this->tentative);
        $progressionFinale = ProgressionEtudiant::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idSalle' => $testFinal->idSalle,
            'statutProgressionEtudiant' => ProgressionEtudiant::STATUT_DEBLOQUEE,
            'dateDeblocage' => now(),
        ]);
        $defiFinal = Defi::create([
            'idSalle' => $testFinal->idSalle,
            'titreDefi' => 'Défi final validé',
            'consigne' => 'Final',
            'typeDefi' => 'QCM',
            'contenuConfiguration' => ['fixture' => true],
            'scoreMinimum' => 5,
            'statutValidation' => Defi::STATUT_VALIDE,
        ]);
        $tentativeFinale = $this->nouvelleTentative();
        $tentativeFinale->update([
            'idDefi' => $defiFinal->idDefi,
            'statutTentative' => Tentative::STATUT_REUSSIE,
            'dateFinTentative' => now(),
        ]);

        app(ProgressionService::class)->validerReussiteTentative($this->etudiant, $tentativeFinale->fresh());

        $this->assertSame(ProgressionEtudiant::STATUT_TERMINEE, $progressionFinale->fresh()->statutProgressionEtudiant);
        $this->assertDatabaseHas('transaction_xp', [
            'cleIdempotence' => 'parcours:' . $this->parcours->idParcours . ':termine',
        ]);
    }

    public function test_erreur_d_attribution_annule_aussi_la_validation_metier(): void
    {
        $this->creerRegles();
        DB::unprepared("CREATE TRIGGER test_rejeter_xp BEFORE INSERT ON transaction_xp BEGIN SELECT RAISE(ABORT, 'erreur XP simulée'); END");

        try {
            $this->soumettreCommeReussie($this->tentative);
            $this->fail('L’erreur simulée doit remonter.');
        } catch (QueryException) {
            $this->assertSame(Tentative::STATUT_EN_COURS, $this->tentative->fresh()->statutTentative);
            $this->assertSame(ProgressionEtudiant::STATUT_DEBLOQUEE, $this->progression->fresh()->statutProgressionEtudiant);
            $this->assertDatabaseCount('transaction_xp', 0);
        }
    }

    private function soumettreCommeReussie(Tentative $tentative): void
    {
        app(TentativeService::class)->soumettreTentative($this->etudiant, $tentative->idTentative);
    }

    private function nouvelleTentative(string $statut = Tentative::STATUT_EN_COURS): Tentative
    {
        return Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defi->idDefi,
            'dateDebutTentative' => now(),
            'dateFinTentative' => $statut === Tentative::STATUT_EN_COURS ? null : now(),
            'pointsTotal' => 0,
            'nbEssais' => 0,
            'scoreTentative' => 0,
            'statutTentative' => $statut,
        ]);
    }

    private function creerRegles(): void
    {
        foreach ([
            'DEFI_REUSSI' => 11,
            'BONUS_PREMIERE_TENTATIVE' => 7,
            'BONUS_SANS_INDICE' => 3,
            'SALLE_TERMINEE' => 13,
            'PARCOURS_TERMINE' => 17,
        ] as $code => $montant) {
            RegleXP::create([
                'codeRegleXP' => $code,
                'nomRegleXP' => $code,
                'montantXP' => $montant,
                'versionRegle' => 1,
                'actif' => true,
            ]);
        }
    }
}
