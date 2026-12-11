<?php

namespace Tests\Feature\Admin;

use App\Models\AppartenanceGroupe;
use App\Models\Defi;
use App\Models\EtapeParcours;
use App\Models\Groupe;
use App\Models\Indice;
use App\Models\OptionReponse;
use App\Models\Parcours;
use App\Models\ProgressionEtudiant;
use App\Models\QuestionDefi;
use App\Models\ReponseEtudiant;
use App\Models\SalleJeu;
use App\Models\Tentative;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesPhase4Fixtures;
use Tests\TestCase;

class DefiRetraitTest extends TestCase
{
    use RefreshDatabase;
    use CreatesPhase4Fixtures;

    private Utilisateur $admin;
    private Utilisateur $etudiant;
    private Utilisateur $autreEtudiant;
    private Defi $defi;
    private QuestionDefi $question;
    private OptionReponse $bonneOption;
    private OptionReponse $mauvaiseOption;
    private Indice $indice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->phase4User(['role' => 'ADMIN', 'statutUtilisateur' => 1]);
        $this->etudiant = $this->phase4User(['role' => 'ETUDIANT', 'statutUtilisateur' => 1]);
        $this->autreEtudiant = $this->phase4User(['role' => 'ETUDIANT', 'statutUtilisateur' => 1]);

        $cours = $this->phase4Course([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'statutCours' => 'PUBLIE',
        ]);
        $chapitre = $this->phase4Chapter(['idCours' => $cours->idCours, 'ordreChapitre' => 1]);
        $salle = SalleJeu::create([
            'idChapitre' => $chapitre->idChapitre,
            'nomSalle' => 'Salle de retrait',
            'ordreSalleJeu' => 1,
            'typeSalle' => 'NIVEAU',
        ]);
        $parcours = Parcours::create([
            'idCours' => $cours->idCours,
            'nomParcours' => 'Parcours de retrait',
            'statutParcours' => 'ACTIF',
        ]);
        EtapeParcours::create([
            'idParcours' => $parcours->idParcours,
            'idSalle' => $salle->idSalle,
            'ordreEtapeParcours' => 1,
        ]);
        $groupe = Groupe::create([
            'idCours' => $cours->idCours,
            'idParcours' => $parcours->idParcours,
            'nomGroupe' => 'Groupe de retrait',
            'statutGroupe' => 'ACTIF',
        ]);
        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idGroupe' => $groupe->idGroupe,
            'dateDebutAppartenanceGroupe' => now(),
            'statutAppartenanceGroupe' => 'ACTIF',
        ]);
        ProgressionEtudiant::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idSalle' => $salle->idSalle,
            'statutProgressionEtudiant' => ProgressionEtudiant::STATUT_DEBLOQUEE,
            'dateDeblocage' => now(),
        ]);

        $this->defi = Defi::create([
            'idSalle' => $salle->idSalle,
            'titreDefi' => 'Défi historique',
            'consigne' => 'Répondez à la question.',
            'typeDefi' => 'QCM',
            'scoreMinimum' => 5,
            'contenuConfiguration' => ['timerMinutes' => 5],
            'statutValidation' => 'VALIDE',
            'idUtilisateurValidateur' => $this->admin->idUtilisateur,
            'dateValidation' => now(),
        ]);
        $this->question = QuestionDefi::create([
            'idDefi' => $this->defi->idDefi,
            'enonceQuestionDefi' => 'Quelle réponse est correcte ?',
            'typeQuestionDefi' => 'QCM',
            'baremeQuestionDefi' => 10,
            'ordreQuestionDefi' => 1,
        ]);
        $this->bonneOption = OptionReponse::create([
            'idQuestion' => $this->question->idQuestion,
            'texteOptionReponse' => 'Réponse juste',
            'estCorrecteOptionReponse' => true,
        ]);
        $this->mauvaiseOption = OptionReponse::create([
            'idQuestion' => $this->question->idQuestion,
            'texteOptionReponse' => 'Réponse fausse',
            'estCorrecteOptionReponse' => false,
        ]);
        $this->indice = Indice::create([
            'idDefi' => $this->defi->idDefi,
            'contenuIndice' => 'Relisez le cours.',
            'ordreIndice' => 1,
        ]);
    }

    public function test_admin_retire_un_defi_sans_historique_sans_changer_sa_validation(): void
    {
        $dateRetrait = now();
        $this->travelTo($dateRetrait);
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson($this->route('retirer'))
            ->assertOk()
            ->assertJsonPath('data.statutValidation', 'VALIDE')
            ->assertJsonPath('data.estRetire', true);

        $dateRetraitEnregistree = $this->defi->fresh()->dateRetrait;
        $this->assertNotNull($dateRetraitEnregistree);
        $this->actingAs($this->admin, 'sanctum')->patchJson($this->route('retirer'))->assertOk();
        $this->assertSame(
            $dateRetraitEnregistree->toDateTimeString(),
            $this->defi->fresh()->dateRetrait->toDateTimeString(),
        );
        $this->assertSame('VALIDE', $this->defi->fresh()->statutValidation);
    }

    public function test_retrait_avec_tentatives_conserve_l_historique_et_le_contenu(): void
    {
        $tentative = $this->creerTentative();
        $this->agirRetrait();

        $this->assertDatabaseHas('tentative', ['idTentative' => $tentative->idTentative]);
        $this->assertDatabaseHas('reponse_etudiant', ['idTentative' => $tentative->idTentative]);
        $this->assertDatabaseHas('question_defi', ['idQuestion' => $this->question->idQuestion]);
        $this->assertDatabaseHas('option_reponse', ['idOption' => $this->bonneOption->idOption]);
        $this->assertDatabaseHas('indice', ['idIndice' => $this->indice->idIndice]);
        $this->assertSame('EN_COURS', $tentative->fresh()->statutTentative);
    }

    public function test_retrait_ne_supprime_ni_questions_options_ni_indices(): void
    {
        $this->creerTentative();
        $this->agirRetrait();

        $this->assertSame(1, QuestionDefi::where('idDefi', $this->defi->idDefi)->count());
        $this->assertSame(2, OptionReponse::where('idQuestion', $this->question->idQuestion)->count());
        $this->assertSame(1, Indice::where('idDefi', $this->defi->idDefi)->count());
    }

    public function test_un_nouveau_demarrage_est_refuse_apres_retrait(): void
    {
        $this->agirRetrait();

        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/student/defis/{$this->defi->idDefi}/start")
            ->assertForbidden();
        $this->assertSame(0, Tentative::where('idDefi', $this->defi->idDefi)->count());
    }

    public function test_defi_retire_est_absent_de_la_liste_etudiante(): void
    {
        $this->agirRetrait();

        $this->actingAs($this->etudiant, 'sanctum')->getJson('/api/student/defis')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_consultation_pedagogique_d_un_defi_retire_est_refusee(): void
    {
        $this->agirRetrait();

        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson("/api/student/defis/{$this->defi->idDefi}")
            ->assertForbidden();
    }

    public function test_tentative_en_cours_peut_etre_reprise_repondue_et_soumise_apres_retrait(): void
    {
        $start = $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/student/defis/{$this->defi->idDefi}/start")
            ->assertOk();
        $idTentative = $start->json('data.idTentative');
        $this->agirRetrait();

        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/student/defis/{$this->defi->idDefi}/start")
            ->assertOk()
            ->assertJsonPath('data.idTentative', $idTentative);
        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/student/tentatives/{$idTentative}/reponses", [
                'idQuestion' => $this->question->idQuestion,
                'idOption' => $this->bonneOption->idOption,
            ])
            ->assertCreated();
        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/student/tentatives/{$idTentative}/submit")
            ->assertOk()
            ->assertJsonPath('data.statutTentative', Tentative::STATUT_REUSSIE);
    }

    public function test_un_etudiant_ne_peut_pas_consulter_la_tentative_d_un_autre(): void
    {
        $tentative = $this->creerTentative();

        $this->actingAs($this->autreEtudiant, 'sanctum')
            ->getJson("/api/student/tentatives/{$tentative->idTentative}")
            ->assertNotFound();
        $this->actingAs($this->autreEtudiant, 'sanctum')
            ->postJson("/api/student/tentatives/{$tentative->idTentative}/submit")
            ->assertNotFound();
    }

    public function test_restaurer_reactive_le_meme_defi(): void
    {
        $this->agirRetrait();

        $this->actingAs($this->admin, 'sanctum')
            ->patchJson($this->route('restaurer'))
            ->assertOk()
            ->assertJsonPath('data.idDefi', $this->defi->idDefi)
            ->assertJsonPath('data.estRetire', false);
        $this->actingAs($this->admin, 'sanctum')->patchJson($this->route('restaurer'))->assertOk();

        $this->assertNull($this->defi->fresh()->dateRetrait);
        $this->assertSame(1, Defi::where('idSalle', $this->defi->idSalle)->count());
    }

    public function test_restaurer_ne_duplique_pas_le_contenu_du_defi(): void
    {
        $this->agirRetrait();
        $this->actingAs($this->admin, 'sanctum')->patchJson($this->route('restaurer'))->assertOk();

        $this->assertSame(1, QuestionDefi::where('idDefi', $this->defi->idDefi)->count());
        $this->assertSame(2, OptionReponse::where('idQuestion', $this->question->idQuestion)->count());
        $this->assertSame(1, Indice::where('idDefi', $this->defi->idDefi)->count());
    }

    public function test_restaurer_conserve_les_anciennes_tentatives(): void
    {
        $tentative = $this->creerTentative();
        $this->agirRetrait();
        $this->actingAs($this->admin, 'sanctum')->patchJson($this->route('restaurer'))->assertOk();

        $this->assertDatabaseHas('tentative', ['idTentative' => $tentative->idTentative]);
        $this->assertSame(1, Tentative::where('idDefi', $this->defi->idDefi)->count());
    }

    public function test_modification_du_defi_avec_historique_est_refusee_explicitement(): void
    {
        $this->creerTentative();

        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/admin/defis/{$this->defi->idDefi}", ['titreDefi' => 'Contenu réécrit'])
            ->assertStatus(409);
        $this->assertSame('Défi historique', $this->defi->fresh()->titreDefi);
    }

    public function test_modifications_des_questions_options_et_indices_sont_refusees_avec_historique(): void
    {
        $this->creerTentative();
        $admin = $this->actingAs($this->admin, 'sanctum');

        $admin->putJson("/api/admin/questions-defi/{$this->question->idQuestion}", ['enonceQuestionDefi' => 'Réécrite'])
            ->assertStatus(409);
        $admin->putJson("/api/admin/options-reponse/{$this->bonneOption->idOption}", ['texteOptionReponse' => 'Réécrite'])
            ->assertStatus(409);
        $admin->putJson("/api/admin/indices/{$this->indice->idIndice}", ['contenuIndice' => 'Réécrit'])
            ->assertStatus(409);

        $this->assertSame('Quelle réponse est correcte ?', $this->question->fresh()->enonceQuestionDefi);
        $this->assertSame('Réponse juste', $this->bonneOption->fresh()->texteOptionReponse);
        $this->assertSame('Relisez le cours.', $this->indice->fresh()->contenuIndice);
    }

    public function test_retrait_et_restauration_ne_creent_aucune_recompense(): void
    {
        $transactionsAvant = \DB::table('transaction_xp')->count();
        $badgesAvant = \DB::table('obtention_badge')->count();
        $this->agirRetrait();
        $this->actingAs($this->admin, 'sanctum')->patchJson($this->route('restaurer'))->assertOk();

        $this->assertSame($transactionsAvant, \DB::table('transaction_xp')->count());
        $this->assertSame($badgesAvant, \DB::table('obtention_badge')->count());
    }

    public function test_seul_un_administrateur_actif_peut_retirer_ou_restaurer(): void
    {
        $this->actingAs($this->etudiant, 'sanctum')->patchJson($this->route('retirer'))->assertForbidden();

        $adminInactif = $this->phase4User(['role' => 'ADMIN', 'statutUtilisateur' => 0]);
        $this->actingAs($adminInactif, 'sanctum')->patchJson($this->route('retirer'))->assertForbidden();

        $this->actingAs($this->admin, 'sanctum')->patchJson($this->route('retirer'))->assertOk();
    }

    private function creerTentative(): Tentative
    {
        $tentative = Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defi->idDefi,
            'dateDebutTentative' => now(),
            'dateFinTentative' => null,
            'pointsTotal' => 0,
            'nbEssais' => 0,
            'scoreTentative' => 0,
            'statutTentative' => Tentative::STATUT_EN_COURS,
        ]);

        ReponseEtudiant::create([
            'idTentative' => $tentative->idTentative,
            'idQuestion' => $this->question->idQuestion,
            'idOption' => $this->mauvaiseOption->idOption,
            'contenuReponseEtudiant' => $this->mauvaiseOption->texteOptionReponse,
            'estCorrecteReponseEtudiant' => false,
            'numeroEssai' => 1,
            'pointsObtenus' => 0,
            'dateReponse' => now(),
        ]);

        return $tentative;
    }

    private function agirRetrait(): void
    {
        $this->actingAs($this->admin, 'sanctum')->patchJson($this->route('retirer'))->assertOk();
    }

    private function route(string $operation): string
    {
        return "/api/admin/defis/{$this->defi->idDefi}/{$operation}";
    }
}
