<?php

namespace Tests\Feature\Gamification;

use App\Models\AppartenanceGroupe;
use App\Models\AttributionRecompense;
use App\Models\Badge;
use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Defi;
use App\Models\Groupe;
use App\Models\ObtentionBadge;
use App\Models\OptionReponse;
use App\Models\Parcours;
use App\Models\QuestionDefi;
use App\Models\SalleJeu;
use App\Models\TransactionEtoile;
use App\Models\Utilisateur;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Règles de récompenses configurables : badge et étoiles attribués une seule
 * fois par réussite, selon des conditions définies par l'admin.
 */
class RecompensesConfigurablesTest extends TestCase
{
    private Utilisateur $admin;
    private Utilisateur $etudiant;
    private SalleJeu $salle;
    private Defi $defi;
    private Badge $badge;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin', 'prenomUtilisateur' => 'Prof', 'email' => 'admin.recomp@questlearn.test',
            'motDePasse' => 'Password123!', 'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1, 'statutCompte' => Utilisateur::STATUT_VALIDE,
        ]);
        $this->etudiant = Utilisateur::create([
            'nomUtilisateur' => 'Etudiant', 'prenomUtilisateur' => 'Test', 'email' => 'etudiant.recomp@questlearn.test',
            'motDePasse' => 'Password123!', 'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1, 'statutCompte' => Utilisateur::STATUT_VALIDE,
        ]);
        TransactionEtoile::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur, 'typeTransaction' => TransactionEtoile::TYPE_GAIN,
            'nombre' => 5, 'motif' => 'Capital initial test',
        ]);

        $this->badge = Badge::create([
            'codeBadge' => 'PREMIER_DEFI', 'nomBadge' => 'Premier défi',
            'descriptionBadge' => 'Premier défi réussi.', 'categorieBadge' => 'DEFIS', 'actif' => true,
        ]);

        $cours = Cours::create(['idUtilisateurCreateur' => $this->admin->idUtilisateur, 'titreCours' => 'Cours Récompenses', 'statutCours' => Cours::STATUT_PUBLIE]);
        $chapitre = Chapitre::create(['idCours' => $cours->idCours, 'titreChapitre' => 'Chapitre Récompenses', 'ordreChapitre' => 1, 'statutPublication' => Chapitre::STATUT_PUBLIE]);
        $this->salle = SalleJeu::create(['idChapitre' => $chapitre->idChapitre, 'nomSalle' => 'Salle Récompenses', 'ordreSalleJeu' => 1, 'typeSalle' => SalleJeu::TYPE_NIVEAU]);
        $parcours = Parcours::create(['idCours' => $cours->idCours, 'nomParcours' => 'Parcours Récompenses', 'statutParcours' => Parcours::STATUT_ACTIF]);
        \App\Models\EtapeParcours::create(['idParcours' => $parcours->idParcours, 'idSalle' => $this->salle->idSalle, 'ordreEtapeParcours' => 1]);
        $groupe = Groupe::create(['idCours' => $cours->idCours, 'idParcours' => $parcours->idParcours, 'nomGroupe' => 'Groupe Récompenses', 'statutGroupe' => Groupe::STATUT_ACTIF]);
        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur, 'idGroupe' => $groupe->idGroupe,
            'dateDebutAppartenanceGroupe' => now(), 'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);

        $this->defi = Defi::create([
            'idSalle' => $this->salle->idSalle, 'idUtilisateurValidateur' => $this->admin->idUtilisateur,
            'titreDefi' => 'Défi récompense', 'consigne' => 'Réponds', 'typeDefi' => Defi::TYPE_QCM,
            'contenuConfiguration' => [], 'scoreMinimum' => 5,
            'statutValidation' => Defi::STATUT_VALIDE, 'dateValidation' => now(),
        ]);
        $question = QuestionDefi::create([
            'idDefi' => $this->defi->idDefi, 'enonceQuestionDefi' => 'Question ?',
            'typeQuestionDefi' => QuestionDefi::TYPE_QCM, 'baremeQuestionDefi' => 10, 'ordreQuestionDefi' => 1,
        ]);
        OptionReponse::create(['idQuestion' => $question->idQuestion, 'texteOptionReponse' => 'Bonne', 'estCorrecteOptionReponse' => true]);
        OptionReponse::create(['idQuestion' => $question->idQuestion, 'texteOptionReponse' => 'Mauvaise', 'estCorrecteOptionReponse' => false]);
    }

    private function jouerDefi(): void
    {
        Sanctum::actingAs($this->etudiant);
        $start = $this->postJson("/api/etudiant/defis/{$this->defi->idDefi}/start")->assertStatus(200);
        $idTentative = (int) $start->json('data.idTentative');
        $question = $this->defi->questions()->first();
        $option = $question->options()->where('estCorrecteOptionReponse', true)->first();

        $this->postJson("/api/etudiant/tentatives/{$idTentative}/reponses", [
            'idQuestion' => $question->idQuestion, 'idOption' => $option->idOption,
        ])->assertStatus(201);
        $this->postJson("/api/etudiant/tentatives/{$idTentative}/submit")->assertStatus(200);
    }

    public function test_regles_badge_et_etoiles_configurees_par_admin_sont_idempotentes(): void
    {
        Sanctum::actingAs($this->admin);

        $this->postJson('/api/admin/recompenses', [
            'codeRegleRecompense' => 'BADGE_PREMIER_DEFI',
            'nomRegleRecompense' => 'Badge premier défi',
            'typeRecompense' => 'BADGE',
            'codeRecompense' => 'PREMIER_DEFI',
            'conditionType' => 'DEFI_REUSSI',
            'conditionIdDefi' => $this->defi->idDefi,
        ])->assertStatus(201);

        $this->postJson('/api/admin/recompenses', [
            'codeRegleRecompense' => 'ETOILES_SCORE_8',
            'nomRegleRecompense' => 'Étoiles score 8+',
            'typeRecompense' => 'ETOILE',
            'montantEtoiles' => 3,
            'conditionType' => 'SCORE_MIN',
            'conditionIdSalle' => $this->salle->idSalle,
            'conditionScoreMin' => 8,
        ])->assertStatus(201);

        $this->jouerDefi();

        $this->assertSame(1, ObtentionBadge::where('idBadge', $this->badge->idBadge)->count());
        $this->assertSame(1, TransactionEtoile::where('motif', 'Récompense : Étoiles score 8+')->count());
        $this->assertSame(2, AttributionRecompense::count());

        // Recalculs répétés : aucune récompense en double.
        $this->getJson("/api/etudiant/cours/{$this->defi->salle->chapitre->idCours}/parcours")->assertStatus(200);
        $this->postJson("/api/etudiant/chapitres/{$this->defi->salle->chapitre->idChapitre}/terminer")->assertStatus(200);
        $this->assertSame(1, ObtentionBadge::where('idBadge', $this->badge->idBadge)->count());
        $this->assertSame(1, TransactionEtoile::where('motif', 'Récompense : Étoiles score 8+')->count());
        $this->assertSame(2, AttributionRecompense::count());
    }

    public function test_suppression_d_une_regle_deja_attribuee_refusee_et_acces_admin_protege(): void
    {
        Sanctum::actingAs($this->admin);
        $idRegle = (int) $this->postJson('/api/admin/recompenses', [
            'codeRegleRecompense' => 'BADGE_UNIQUE',
            'nomRegleRecompense' => 'Badge unique',
            'typeRecompense' => 'BADGE',
            'codeRecompense' => 'PREMIER_DEFI',
            'conditionType' => 'DEFI_REUSSI',
        ])->assertStatus(201)->json('data.idRegleRecompense');

        $this->jouerDefi();

        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($this->admin);
        $this->deleteJson("/api/admin/recompenses/{$idRegle}")->assertStatus(422);

        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($this->etudiant);
        $this->getJson('/api/admin/recompenses')->assertStatus(403);
    }
}
