<?php

namespace Tests\Feature\Badges;

use App\Models\AppartenanceGroupe;
use App\Models\Badge;
use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\DecisionAdmin;
use App\Models\Defi;
use App\Models\EtapeParcours;
use App\Models\Groupe;
use App\Models\Indice;
use App\Models\NotificationAdmin;
use App\Models\ObtentionBadge;
use App\Models\OptionReponse;
use App\Models\Parcours;
use App\Models\ProgressionEtudiant;
use App\Models\QuestionDefi;
use App\Models\ReponseEtudiant;
use App\Models\SalleJeu;
use App\Models\Tentative;
use App\Models\TransactionEtoile;
use App\Models\Utilisateur;
use App\Models\UtilisationIndice;
use App\Services\BadgeService;
use App\Services\NotificationService;
use App\Services\TentativeService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\Support\CreatesPhase4Fixtures;
use Tests\TestCase;

class BadgeEventIntegrationTest extends TestCase
{
    use RefreshDatabase;
    use CreatesPhase4Fixtures;

    private Utilisateur $admin;
    private Utilisateur $etudiant;
    private Cours $cours;
    private Parcours $parcours;
    private Groupe $groupe;
    private Defi $defiInitial;
    private ProgressionEtudiant $progressionInitiale;
    private int $ordreChapitre = 2;
    private int $ordreEtape = 2;
    private int $ordreTentative = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Log::spy();

        $this->admin = $this->phase4User(['role' => Utilisateur::ROLE_ADMIN]);
        $this->etudiant = $this->phase4User();
        $this->cours = $this->phase4Course([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'statutCours' => Cours::STATUT_PUBLIE,
        ]);
        $chapitre = $this->phase4Chapter(['idCours' => $this->cours->idCours, 'ordreChapitre' => 1]);
        $salle = SalleJeu::create([
            'idChapitre' => $chapitre->idChapitre,
            'nomSalle' => 'Salle de départ badge',
            'ordreSalleJeu' => 1,
            'typeSalle' => SalleJeu::TYPE_NIVEAU,
        ]);
        $this->parcours = Parcours::create([
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Parcours intégration badge',
            'statutParcours' => Parcours::STATUT_ACTIF,
        ]);
        EtapeParcours::create([
            'idParcours' => $this->parcours->idParcours,
            'idSalle' => $salle->idSalle,
            'ordreEtapeParcours' => 1,
        ]);
        $this->groupe = Groupe::create([
            'idCours' => $this->cours->idCours,
            'idParcours' => $this->parcours->idParcours,
            'nomGroupe' => 'Groupe intégration badge',
            'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);
        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idGroupe' => $this->groupe->idGroupe,
            'dateDebutAppartenanceGroupe' => now(),
            'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);
        $this->progressionInitiale = ProgressionEtudiant::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idSalle' => $salle->idSalle,
            'statutProgressionEtudiant' => ProgressionEtudiant::STATUT_DEBLOQUEE,
            'dateDeblocage' => now(),
        ]);
        $this->defiInitial = $this->creerDefiDansSalle($salle);
        $this->creerCatalogue();
    }

    public function test_reussite_reelle_declenche_automatiquement_le_premier_badge(): void
    {
        $this->soumettre($this->defiInitial);

        $this->assertDatabaseHas('obtention_badge', [
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idBadge' => $this->badgeId('PREMIER_DEFI'),
        ]);
        $this->assertSame(1, ObtentionBadge::where('idUtilisateur', $this->etudiant->idUtilisateur)
            ->where('idBadge', $this->badgeId('PREMIER_DEFI'))->count());
    }

    public function test_cinq_defis_distincts_reussis_via_tentative_service_declenchent_le_badge(): void
    {
        foreach ($this->defisDistincts(5) as $defi) {
            $this->soumettre($defi);
        }

        $this->assertDatabaseHas('obtention_badge', ['idBadge' => $this->badgeId('CINQ_DEFIS')]);
    }

    public function test_dix_defis_distincts_reussis_via_tentative_service_declenchent_le_badge(): void
    {
        foreach ($this->defisDistincts(10) as $defi) {
            $this->soumettre($defi);
        }

        $this->assertDatabaseHas('obtention_badge', ['idBadge' => $this->badgeId('CINQ_DEFIS')]);
        $this->assertDatabaseHas('obtention_badge', ['idBadge' => $this->badgeId('DIX_DEFIS')]);
    }

    public function test_reussite_sans_indice_realement_consulte_declenche_le_badge(): void
    {
        $this->soumettre($this->defiInitial, consulterIndice: true);
        $this->assertDatabaseMissing('obtention_badge', ['idBadge' => $this->badgeId('SANS_INDICE')]);

        $second = $this->creerDefiDansNouvelleSalle();
        $this->soumettre($second);

        $this->assertDatabaseHas('obtention_badge', ['idBadge' => $this->badgeId('SANS_INDICE')]);
    }

    public function test_fin_reelle_d_une_salle_attribue_premiere_salle_et_fin_de_parcours(): void
    {
        $this->soumettre($this->defiInitial);

        $this->assertSame(ProgressionEtudiant::STATUT_TERMINEE, $this->progressionInitiale->fresh()->statutProgressionEtudiant);
        $this->assertDatabaseHas('obtention_badge', ['idBadge' => $this->badgeId('PREMIERE_SALLE')]);
        $this->assertDatabaseHas('obtention_badge', ['idBadge' => $this->badgeId('PARCOURS_TERMINE')]);
    }

    public function test_fin_d_un_parcours_multi_etapes_attribue_le_badge_apres_la_derniere_salle(): void
    {
        $dernierDefi = $this->creerDefiDansNouvelleSalle();
        $this->soumettre($this->defiInitial);
        $this->assertDatabaseMissing('obtention_badge', ['idBadge' => $this->badgeId('PARCOURS_TERMINE')]);

        $this->soumettre($dernierDefi);

        $this->assertDatabaseHas('obtention_badge', ['idBadge' => $this->badgeId('PARCOURS_TERMINE')]);
    }

    public function test_progression_remarquable_est_attribuee_apres_cinq_reussites_conformes(): void
    {
        foreach ($this->defisDistincts(5) as $defi) {
            $this->soumettre($defi);
        }

        $this->assertDatabaseHas('obtention_badge', ['idBadge' => $this->badgeId('PROGRESSION_REMARQUABLE')]);
        $this->assertSame(5, Tentative::where('idUtilisateur', $this->etudiant->idUtilisateur)
            ->where('statutTentative', Tentative::STATUT_REUSSIE)
            ->where('scoreTentative', '>=', 8)->count());
    }

    public function test_tentative_echouee_intermediaire_interrompt_la_serie(): void
    {
        $defis = $this->defisDistincts(6);
        $this->soumettre($defis[0]);
        $this->soumettre($defis[1]);
        $this->soumettre($defis[2], reussie: false);
        $this->soumettre($defis[3]);
        $this->soumettre($defis[4]);
        $this->soumettre($defis[5]);

        $this->assertDatabaseMissing('obtention_badge', ['idBadge' => $this->badgeId('PROGRESSION_REMARQUABLE')]);
        $this->assertSame(1, Tentative::where('idUtilisateur', $this->etudiant->idUtilisateur)
            ->where('statutTentative', Tentative::STATUT_ECHOUEE)->count());
    }

    public function test_defi_non_reussi_ne_declenche_aucun_badge_de_reussite(): void
    {
        $this->soumettre($this->defiInitial, reussie: false);

        $this->assertDatabaseMissing('obtention_badge', ['idBadge' => $this->badgeId('PREMIER_DEFI')]);
        $this->assertDatabaseMissing('obtention_badge', ['idBadge' => $this->badgeId('SANS_INDICE')]);
        $this->assertSame(ProgressionEtudiant::STATUT_DEBLOQUEE, $this->progressionInitiale->fresh()->statutProgressionEtudiant);
    }

    public function test_verification_repetee_et_double_evenement_ne_dupliquent_pas_l_obtention(): void
    {
        $this->soumettre($this->defiInitial);
        app(BadgeService::class)->verifierEtAttribuerSansBloquer($this->etudiant);
        app(BadgeService::class)->verifierEtAttribuerSansBloquer($this->etudiant);

        $this->assertSame(1, ObtentionBadge::where('idUtilisateur', $this->etudiant->idUtilisateur)
            ->where('idBadge', $this->badgeId('PREMIER_DEFI'))->count());
    }

    public function test_erreur_badge_ne_rollback_pas_la_reussite_deja_commitee(): void
    {
        DB::unprepared("CREATE TRIGGER test_rejeter_obtention BEFORE INSERT ON obtention_badge BEGIN SELECT RAISE(ABORT, 'échec attribution badge'); END");

        $reussie = $this->soumettre($this->defiInitial);

        $this->assertSame(Tentative::STATUT_REUSSIE, $reussie->fresh()->statutTentative);
        $this->assertSame(ProgressionEtudiant::STATUT_TERMINEE, $this->progressionInitiale->fresh()->statutProgressionEtudiant);
        $this->assertDatabaseCount('obtention_badge', 0);
        Log::shouldHaveReceived('error')->once();
    }

    public function test_decision_admin_qui_termine_une_salle_declenche_la_verification_badge(): void
    {
        $notification = NotificationAdmin::create([
            'idUtilisateurEtudiant' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defiInitial->idDefi,
            'message' => 'Décision de déblocage de test',
            'dateCreationNotificationAdmin' => now(),
            'statutNotificationAdmin' => NotificationAdmin::STATUT_NON_LUE,
        ]);

        app(NotificationService::class)->prendreDecision(
            $this->admin,
            $notification->idNotification,
            DecisionAdmin::TYPE_DEBLOCAGE,
            'Validation administrative du test',
        );

        $this->assertSame(ProgressionEtudiant::STATUT_TERMINEE, $this->progressionInitiale->fresh()->statutProgressionEtudiant);
        $this->assertDatabaseHas('obtention_badge', ['idBadge' => $this->badgeId('PREMIERE_SALLE')]);
    }

    public function test_etoiles_et_indices_reels_ne_sont_pas_modifies_par_le_declenchement_badge(): void
    {
        $soldeAvant = app(\App\Services\StarService::class)->initialiserEtoiles($this->etudiant);
        $this->soumettre($this->defiInitial, consulterIndice: true);
        $soldeApres = app(\App\Services\StarService::class)->getSolde($this->etudiant);

        $this->assertSame($soldeAvant + 5, $soldeApres);
        $this->assertDatabaseCount('utilisation_indice', 1);
        $this->assertDatabaseCount('transaction_etoile', 2);
        $this->assertDatabaseHas('obtention_badge', ['idBadge' => $this->badgeId('PREMIER_DEFI')]);
        $this->assertDatabaseMissing('obtention_badge', ['idBadge' => $this->badgeId('SANS_INDICE')]);
    }

    private function creerCatalogue(): void
    {
        foreach ([
            'PREMIER_DEFI',
            'PREMIERE_SALLE',
            'CINQ_DEFIS',
            'DIX_DEFIS',
            'SANS_INDICE',
            'PARCOURS_TERMINE',
            'PROGRESSION_REMARQUABLE',
        ] as $code) {
            Badge::create([
                'codeBadge' => $code,
                'nomBadge' => $code,
                'descriptionBadge' => 'Fixture de règle de test.',
                'actif' => true,
            ]);
        }
    }

    private function badgeId(string $code): int
    {
        return (int) Badge::where('codeBadge', $code)->value('idBadge');
    }

    /** @return array<int, Defi> */
    private function defisDistincts(int $nombre): array
    {
        $defis = [$this->defiInitial];
        while (count($defis) < $nombre) {
            $defis[] = $this->creerDefiDansNouvelleSalle();
        }

        return $defis;
    }

    private function creerDefiDansNouvelleSalle(): Defi
    {
        $chapitre = $this->phase4Chapter([
            'idCours' => $this->cours->idCours,
            'ordreChapitre' => $this->ordreChapitre++,
        ]);
        $salle = SalleJeu::create([
            'idChapitre' => $chapitre->idChapitre,
            'nomSalle' => 'Salle badge ' . $chapitre->idChapitre,
            'ordreSalleJeu' => 1,
            'typeSalle' => SalleJeu::TYPE_NIVEAU,
        ]);
        EtapeParcours::create([
            'idParcours' => $this->parcours->idParcours,
            'idSalle' => $salle->idSalle,
            'ordreEtapeParcours' => $this->ordreEtape++,
        ]);
        ProgressionEtudiant::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idSalle' => $salle->idSalle,
            'statutProgressionEtudiant' => ProgressionEtudiant::STATUT_DEBLOQUEE,
            'dateDeblocage' => now(),
        ]);

        return $this->creerDefiDansSalle($salle);
    }

    private function creerDefiDansSalle(SalleJeu $salle): Defi
    {
        $defi = Defi::create([
            'idSalle' => $salle->idSalle,
            'titreDefi' => 'Défi badge ' . $salle->idSalle,
            'consigne' => 'Défi QCM de test',
            'typeDefi' => Defi::TYPE_QCM,
            'contenuConfiguration' => ['test' => true],
            'scoreMinimum' => 5,
            'statutValidation' => Defi::STATUT_VALIDE,
        ]);
        $question = QuestionDefi::create([
            'idDefi' => $defi->idDefi,
            'enonceQuestionDefi' => 'Question de test',
            'typeQuestionDefi' => QuestionDefi::TYPE_QCM,
            'baremeQuestionDefi' => 10,
            'ordreQuestionDefi' => 1,
        ]);
        $options = [
            'question' => $question,
            'correcte' => OptionReponse::create([
                'idQuestion' => $question->idQuestion,
                'texteOptionReponse' => 'Correcte',
                'estCorrecteOptionReponse' => true,
            ]),
            'fausse' => OptionReponse::create([
                'idQuestion' => $question->idQuestion,
                'texteOptionReponse' => 'Fausse',
                'estCorrecteOptionReponse' => false,
            ]),
        ];
        $this->fixtures[$defi->idDefi] = $options;

        return $defi;
    }

    private array $fixtures = [];

    private function soumettre(Defi $defi, bool $reussie = true, bool $consulterIndice = false): Tentative
    {
        $dateDebut = Carbon::parse('2026-01-01 00:00:00')->addMinutes($this->ordreTentative++);
        $tentative = Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $defi->idDefi,
            'dateDebutTentative' => $dateDebut,
            'dateFinTentative' => null,
            'pointsTotal' => 0,
            'nbEssais' => 0,
            'scoreTentative' => 0,
            'statutTentative' => Tentative::STATUT_EN_COURS,
        ]);
        if ($consulterIndice) {
            $indice = Indice::create([
                'idDefi' => $defi->idDefi,
                'contenuIndice' => 'Indice utilisé pendant la tentative',
                'ordreIndice' => 1,
            ]);
            UtilisationIndice::create([
                'idUtilisateur' => $this->etudiant->idUtilisateur,
                'idIndice' => $indice->idIndice,
                'idTentative' => $tentative->idTentative,
                'dateUtilisation' => now(),
            ]);
        }

        $fixture = $this->fixtures[$defi->idDefi];
        app(TentativeService::class)->enregistrerReponse(
            $this->etudiant,
            $tentative->idTentative,
            $fixture['question']->idQuestion,
            $reussie ? $fixture['correcte']->idOption : $fixture['fausse']->idOption,
            null,
        );

        return app(TentativeService::class)->soumettreTentative($this->etudiant, $tentative->idTentative);
    }
}
