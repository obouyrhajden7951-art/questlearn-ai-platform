<?php

namespace Tests\Feature\Badges;

use App\Models\AppartenanceGroupe;
use App\Models\Badge;
use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Defi;
use App\Models\EtapeParcours;
use App\Models\Groupe;
use App\Models\Indice;
use App\Models\ObtentionBadge;
use App\Models\Parcours;
use App\Models\ProgressionEtudiant;
use App\Models\SalleJeu;
use App\Models\Tentative;
use App\Models\Utilisateur;
use App\Models\UtilisationIndice;
use App\Services\BadgeService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Support\CreatesPhase4Fixtures;
use Tests\TestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class BadgeServiceTest extends TestCase
{
    use RefreshDatabase;
    use CreatesPhase4Fixtures;

    private Utilisateur $etudiant;
    private Cours $cours;
    private Parcours $parcours;
    private SalleJeu $salle;
    private Defi $defi;
    private ProgressionEtudiant $progression;
    private BadgeService $service;
    private int $ordreChapitre = 2;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = $this->phase4User(['role' => Utilisateur::ROLE_ADMIN]);
        $this->etudiant = $this->phase4User();
        $this->cours = $this->phase4Course([
            'idUtilisateurCreateur' => $admin->idUtilisateur,
            'statutCours' => Cours::STATUT_PUBLIE,
        ]);
        $chapitre = $this->phase4Chapter(['idCours' => $this->cours->idCours]);
        $this->salle = $this->creerSalle($chapitre);
        $this->parcours = Parcours::create([
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Parcours badges',
            'statutParcours' => Parcours::STATUT_ACTIF,
        ]);
        EtapeParcours::create([
            'idParcours' => $this->parcours->idParcours,
            'idSalle' => $this->salle->idSalle,
            'ordreEtapeParcours' => 1,
        ]);
        $groupe = Groupe::create([
            'idCours' => $this->cours->idCours,
            'idParcours' => $this->parcours->idParcours,
            'nomGroupe' => 'Groupe badges',
            'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);
        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idGroupe' => $groupe->idGroupe,
            'dateDebutAppartenanceGroupe' => now(),
            'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);
        $this->defi = $this->creerDefi($this->salle);
        $this->progression = ProgressionEtudiant::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idSalle' => $this->salle->idSalle,
            'statutProgressionEtudiant' => ProgressionEtudiant::STATUT_DEBLOQUEE,
            'dateDeblocage' => now(),
        ]);
        $this->creerCatalogue();
        $this->service = app(BadgeService::class);
    }

    public function test_premier_defi_requiert_une_reussite_validee(): void
    {
        $this->tentative($this->defi, Tentative::STATUT_ECHOUEE);
        $this->tentative($this->defi, Tentative::STATUT_REUSSIE, 9);
        $resultat = $this->service->verifierEtAttribuer($this->etudiant);

        $this->assertContains('PREMIER_DEFI', $resultat['attribues']->pluck('codeBadge'));
        $this->assertSame(1, ObtentionBadge::where('idUtilisateur', $this->etudiant->idUtilisateur)
            ->where('idBadge', $this->badgeId('PREMIER_DEFI'))->count());
    }

    public function test_reussite_d_un_defi_non_valide_ne_compte_pas(): void
    {
        $this->defi->update(['statutValidation' => Defi::STATUT_A_VALIDER]);
        $this->tentative($this->defi, Tentative::STATUT_REUSSIE, 10);

        $resultat = $this->service->verifierEtAttribuer($this->etudiant);

        $this->assertCount(0, $resultat['attribues']);
        $this->assertDatabaseCount('obtention_badge', 0);
    }

    public function test_reussites_repetant_un_defi_ne_comptent_qu_une_fois(): void
    {
        $this->tentative($this->defi, Tentative::STATUT_REUSSIE, 9);
        $this->tentative($this->defi, Tentative::STATUT_REUSSIE, 9);

        $resultat = $this->service->verifierEtAttribuer($this->etudiant);

        $this->assertNotContains('CINQ_DEFIS', $resultat['attribues']->pluck('codeBadge'));
        $this->assertNotContains('DIX_DEFIS', $resultat['attribues']->pluck('codeBadge'));
        $this->assertSame(2, Tentative::where('idUtilisateur', $this->etudiant->idUtilisateur)->count());
    }

    public function test_premiere_salle_requiert_la_progression_terminee(): void
    {
        $this->service->verifierEtAttribuer($this->etudiant);
        $this->assertDatabaseMissing('obtention_badge', ['idBadge' => $this->badgeId('PREMIERE_SALLE')]);

        $this->progression->update(['statutProgressionEtudiant' => ProgressionEtudiant::STATUT_TERMINEE]);
        $resultat = $this->service->verifierEtAttribuer($this->etudiant);

        $this->assertContains('PREMIERE_SALLE', $resultat['attribues']->pluck('codeBadge'));
        $this->assertContains('PARCOURS_TERMINE', $resultat['attribues']->pluck('codeBadge'));
    }

    public function test_cinq_defis_distincts_sont_requis_pour_cinq_defis(): void
    {
        foreach ($this->defisDistincts(4) as $defi) {
            $this->tentative($defi, Tentative::STATUT_REUSSIE, 9);
        }
        $this->service->verifierEtAttribuer($this->etudiant);
        $this->assertDatabaseMissing('obtention_badge', ['idBadge' => $this->badgeId('CINQ_DEFIS')]);

        $this->tentative($this->creerDefiDansNouvelleSalle(), Tentative::STATUT_REUSSIE, 9);
        $resultat = $this->service->verifierEtAttribuer($this->etudiant);
        $this->assertContains('CINQ_DEFIS', $resultat['attribues']->pluck('codeBadge'));
    }

    public function test_dix_defis_distincts_sont_requis_pour_dix_defis(): void
    {
        foreach ($this->defisDistincts(10) as $defi) {
            $this->tentative($defi, Tentative::STATUT_REUSSIE, 9);
        }

        $resultat = $this->service->verifierEtAttribuer($this->etudiant);

        $this->assertContains('CINQ_DEFIS', $resultat['attribues']->pluck('codeBadge'));
        $this->assertContains('DIX_DEFIS', $resultat['attribues']->pluck('codeBadge'));
        $this->assertSame(10, Tentative::where('idUtilisateur', $this->etudiant->idUtilisateur)
            ->where('statutTentative', Tentative::STATUT_REUSSIE)
            ->whereHas('defi', fn ($query) => $query->where('statutValidation', Defi::STATUT_VALIDE))
            ->distinct('idDefi')->count('idDefi'));
    }

    public function test_reussite_sans_indice_utilise_les_consultations_reelles(): void
    {
        $tentative = $this->tentative($this->defi, Tentative::STATUT_REUSSIE, 9);
        $resultat = $this->service->verifierEtAttribuer($this->etudiant);
        $this->assertContains('SANS_INDICE', $resultat['attribues']->pluck('codeBadge'));

        $badge = Badge::where('codeBadge', 'SANS_INDICE')->firstOrFail();
        ObtentionBadge::where('idUtilisateur', $this->etudiant->idUtilisateur)->where('idBadge', $badge->idBadge)->delete();
        $indice = Indice::create(['idDefi' => $this->defi->idDefi, 'contenuIndice' => 'indice', 'ordreIndice' => 1]);
        UtilisationIndice::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idIndice' => $indice->idIndice,
            'idTentative' => $tentative->idTentative,
            'dateUtilisation' => now(),
        ]);
        $resultat = $this->service->verifierEtAttribuer($this->etudiant);
        $this->assertNotContains('SANS_INDICE', $resultat['attribues']->pluck('codeBadge'));
    }

    public function test_parcours_incomplet_ne_donne_pas_le_badge(): void
    {
        $this->progression->update(['statutProgressionEtudiant' => ProgressionEtudiant::STATUT_TERMINEE]);
        $chapitre = $this->phase4Chapter(['idCours' => $this->cours->idCours, 'ordreChapitre' => $this->ordreChapitre++]);
        $salle = $this->creerSalle($chapitre);
        EtapeParcours::create(['idParcours' => $this->parcours->idParcours, 'idSalle' => $salle->idSalle, 'ordreEtapeParcours' => 2]);
        ProgressionEtudiant::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idSalle' => $salle->idSalle,
            'statutProgressionEtudiant' => ProgressionEtudiant::STATUT_VERROUILLEE,
        ]);

        $resultat = $this->service->verifierEtAttribuer($this->etudiant);

        $this->assertNotContains('PARCOURS_TERMINE', $resultat['attribues']->pluck('codeBadge'));
    }

    public function test_test_final_incomplet_ou_non_reussi_bloque_le_badge_parcours(): void
    {
        $this->progression->update(['statutProgressionEtudiant' => ProgressionEtudiant::STATUT_TERMINEE]);
        $final = $this->creerSalle($this->phase4Chapter([
            'idCours' => $this->cours->idCours,
            'ordreChapitre' => $this->ordreChapitre++,
        ]), SalleJeu::TYPE_TEST_FINAL);
        EtapeParcours::create(['idParcours' => $this->parcours->idParcours, 'idSalle' => $final->idSalle, 'ordreEtapeParcours' => 2]);
        ProgressionEtudiant::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idSalle' => $final->idSalle,
            'statutProgressionEtudiant' => ProgressionEtudiant::STATUT_TERMINEE,
        ]);
        $defiFinal = $this->creerDefi($final);
        $this->tentative($defiFinal, Tentative::STATUT_ECHOUEE);
        $resultat = $this->service->verifierEtAttribuer($this->etudiant);

        $this->assertNotContains('PARCOURS_TERMINE', $resultat['attribues']->pluck('codeBadge'));

        $this->tentative($defiFinal, Tentative::STATUT_REUSSIE, 9);
        $resultat = $this->service->verifierEtAttribuer($this->etudiant);
        $this->assertContains('PARCOURS_TERMINE', $resultat['attribues']->pluck('codeBadge'));
    }

    public function test_progression_remarquable_exige_cinq_reussites_conformes_consecutives(): void
    {
        foreach ($this->defisDistincts(5) as $index => $defi) {
            $this->tentative($defi, Tentative::STATUT_REUSSIE, 8, Carbon::parse('2026-01-01')->addMinutes($index));
        }

        $resultat = $this->service->verifierEtAttribuer($this->etudiant);

        $this->assertContains('PROGRESSION_REMARQUABLE', $resultat['attribues']->pluck('codeBadge'));
    }

    public function test_un_echec_intermediaire_interrompt_la_serie(): void
    {
        $defis = $this->defisDistincts(5);
        foreach (array_slice($defis, 0, 2) as $index => $defi) {
            $this->tentative($defi, Tentative::STATUT_REUSSIE, 9, Carbon::parse('2026-01-01')->addMinutes($index));
        }
        $this->tentative($this->creerDefiDansNouvelleSalle(), Tentative::STATUT_ECHOUEE, 0, Carbon::parse('2026-01-01')->addMinutes(2));
        foreach (array_slice($defis, 2) as $index => $defi) {
            $this->tentative($defi, Tentative::STATUT_REUSSIE, 9, Carbon::parse('2026-01-01')->addMinutes($index + 3));
        }

        $resultat = $this->service->verifierEtAttribuer($this->etudiant);
        $this->assertNotContains('PROGRESSION_REMARQUABLE', $resultat['attribues']->pluck('codeBadge'));
    }

    public function test_score_inferieur_a_huit_interrompt_la_serie(): void
    {
        foreach ($this->defisDistincts(5) as $index => $defi) {
            $this->tentative($defi, Tentative::STATUT_REUSSIE, $index === 2 ? 7.99 : 9, Carbon::parse('2026-01-01')->addMinutes($index));
        }
        $resultat = $this->service->verifierEtAttribuer($this->etudiant);

        $this->assertNotContains('PROGRESSION_REMARQUABLE', $resultat['attribues']->pluck('codeBadge'));
    }

    public function test_reussite_apres_une_tentative_precedente_ne_compte_pas_comme_premier_essai(): void
    {
        $defis = $this->defisDistincts(5);
        foreach (array_slice($defis, 0, 2) as $index => $defi) {
            $this->tentative($defi, Tentative::STATUT_REUSSIE, 9, Carbon::parse('2026-01-01')->addMinutes($index));
        }
        $reprise = $defis[2];
        $this->tentative($reprise, Tentative::STATUT_ECHOUEE, 0, Carbon::parse('2026-01-01')->addMinutes(2));
        $this->tentative($reprise, Tentative::STATUT_REUSSIE, 9, Carbon::parse('2026-01-01')->addMinutes(3));
        foreach (array_slice($defis, 3) as $index => $defi) {
            $this->tentative($defi, Tentative::STATUT_REUSSIE, 9, Carbon::parse('2026-01-01')->addMinutes($index + 4));
        }
        $resultat = $this->service->verifierEtAttribuer($this->etudiant);

        $this->assertNotContains('PROGRESSION_REMARQUABLE', $resultat['attribues']->pluck('codeBadge'));
    }

    public function test_consultation_indice_interrompt_la_serie(): void
    {
        $defis = $this->defisDistincts(5);
        foreach ($defis as $index => $defi) {
            $tentative = $this->tentative($defi, Tentative::STATUT_REUSSIE, 9, Carbon::parse('2026-01-01')->addMinutes($index));
            if ($index === 3) {
                $indice = Indice::create(['idDefi' => $defi->idDefi, 'contenuIndice' => 'indice', 'ordreIndice' => 1]);
                UtilisationIndice::create([
                    'idUtilisateur' => $this->etudiant->idUtilisateur,
                    'idIndice' => $indice->idIndice,
                    'idTentative' => $tentative->idTentative,
                    'dateUtilisation' => now(),
                ]);
            }
        }
        $resultat = $this->service->verifierEtAttribuer($this->etudiant);

        $this->assertNotContains('PROGRESSION_REMARQUABLE', $resultat['attribues']->pluck('codeBadge'));
    }

    public function test_repetition_du_meme_defi_interrompt_la_serie(): void
    {
        $defis = $this->defisDistincts(4);
        foreach ($defis as $index => $defi) {
            $this->tentative($defi, Tentative::STATUT_REUSSIE, 9, Carbon::parse('2026-01-01')->addMinutes($index));
        }
        $this->tentative($defis[3], Tentative::STATUT_REUSSIE, 9, Carbon::parse('2026-01-01')->addMinutes(4));
        $resultat = $this->service->verifierEtAttribuer($this->etudiant);

        $this->assertNotContains('PROGRESSION_REMARQUABLE', $resultat['attribues']->pluck('codeBadge'));
    }

    public function test_etudiant_sans_condition_n_obtient_aucun_badge(): void
    {
        $resultat = $this->service->verifierEtAttribuer($this->etudiant);

        $this->assertCount(0, $resultat['attribues']);
        $this->assertCount(0, $resultat['dejaObtenus']);
        $this->assertDatabaseCount('obtention_badge', 0);
    }

    public function test_une_attribution_est_unique_et_une_verification_repetee_retourne_deja_obtenu(): void
    {
        $this->tentative($this->defi, Tentative::STATUT_REUSSIE, 9);
        $premier = $this->service->verifierEtAttribuer($this->etudiant);
        $second = $this->service->verifierEtAttribuer($this->etudiant);

        $this->assertContains('PREMIER_DEFI', $premier['attribues']->pluck('codeBadge'));
        $this->assertNotContains('PREMIER_DEFI', $second['attribues']->pluck('codeBadge'));
        $this->assertContains('PREMIER_DEFI', $second['dejaObtenus']->pluck('codeBadge'));
        $this->assertSame(1, ObtentionBadge::where('idUtilisateur', $this->etudiant->idUtilisateur)
            ->where('idBadge', $this->badgeId('PREMIER_DEFI'))->count());
    }

    public function test_deux_etudiants_conservent_des_obtentions_independantes(): void
    {
        $autre = $this->phase4User();
        $this->tentative($this->defi, Tentative::STATUT_REUSSIE, 9);

        $premier = $this->service->verifierEtAttribuer($this->etudiant);
        $second = $this->service->verifierEtAttribuer($autre);

        $this->assertContains('PREMIER_DEFI', $premier['attribues']->pluck('codeBadge'));
        $this->assertCount(0, $second['attribues']);
        $this->assertSame(2, ObtentionBadge::where('idUtilisateur', $this->etudiant->idUtilisateur)->count());
        $this->assertSame(0, ObtentionBadge::where('idUtilisateur', $autre->idUtilisateur)->count());
    }

    public function test_badge_inactif_est_signale_et_non_attribue(): void
    {
        Badge::where('codeBadge', 'PREMIER_DEFI')->update(['actif' => false]);
        $this->tentative($this->defi, Tentative::STATUT_REUSSIE, 9);

        $resultat = $this->service->verifierEtAttribuer($this->etudiant);

        $this->assertContains('PREMIER_DEFI', $resultat['indisponibles']);
        $this->assertDatabaseMissing('obtention_badge', ['idBadge' => $this->badgeId('PREMIER_DEFI')]);
    }

    public function test_compte_non_etudiant_ne_peut_pas_demander_une_attribution(): void
    {
        $admin = $this->phase4User(['role' => Utilisateur::ROLE_ADMIN]);

        $this->expectException(NotFoundHttpException::class);
        $this->service->verifierEtAttribuer($admin);
    }

    public function test_erreur_sql_annule_toutes_les_obtentions_de_la_verification(): void
    {
        $this->tentative($this->defi, Tentative::STATUT_REUSSIE, 9);
        DB::unprepared("CREATE TRIGGER test_rejeter_badge BEFORE INSERT ON obtention_badge BEGIN SELECT RAISE(ABORT, 'erreur badge simulée'); END");

        try {
            $this->service->verifierEtAttribuer($this->etudiant);
            $this->fail('L’erreur SQL doit remonter.');
        } catch (QueryException) {
            $this->assertDatabaseCount('obtention_badge', 0);
        }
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
                'descriptionBadge' => 'Fixture de test pour ' . $code,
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
        $defis = [$this->defi];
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

        return $this->creerDefi($this->creerSalle($chapitre));
    }

    private function creerSalle(Chapitre $chapitre, string $type = SalleJeu::TYPE_NIVEAU): SalleJeu
    {
        return SalleJeu::create([
            'idChapitre' => $chapitre->idChapitre,
            'nomSalle' => 'Salle badge ' . $chapitre->idChapitre,
            'ordreSalleJeu' => 1,
            'typeSalle' => $type,
        ]);
    }

    private function creerDefi(SalleJeu $salle): Defi
    {
        return Defi::create([
            'idSalle' => $salle->idSalle,
            'titreDefi' => 'Défi badge ' . $salle->idSalle,
            'consigne' => 'Fixture de défi',
            'typeDefi' => Defi::TYPE_QCM,
            'contenuConfiguration' => ['fixture' => true],
            'scoreMinimum' => 5,
            'statutValidation' => Defi::STATUT_VALIDE,
        ]);
    }

    private function tentative(
        Defi $defi,
        string $statut,
        float $score = 9,
        ?Carbon $date = null,
    ): Tentative {
        $date ??= Carbon::parse('2026-01-01')->addSeconds(Tentative::count());

        return Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $defi->idDefi,
            'dateDebutTentative' => $date,
            'dateFinTentative' => $date->copy()->addMinute(),
            'pointsTotal' => $score,
            'nbEssais' => 1,
            'scoreTentative' => $score,
            'statutTentative' => $statut,
        ]);
    }
}
