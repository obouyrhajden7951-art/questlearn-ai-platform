<?php

namespace Tests\Feature\Gamification;

use App\Models\AppartenanceGroupe;
use App\Models\Chapitre;
use App\Models\CleJeu;
use App\Models\ConsommationCle;
use App\Models\Cours;
use App\Models\Defi;
use App\Models\Groupe;
use App\Models\Lecon;
use App\Models\ObtentionCle;
use App\Models\OptionReponse;
use App\Models\Parcours;
use App\Models\QuestionDefi;
use App\Models\SalleJeu;
use App\Models\TransactionEtoile;
use App\Models\Utilisateur;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Clés de jeu : conditions d'obtention, idempotence, consommation pour
 * déverrouiller une salle, attribution manuelle et contrôles admin.
 */
class ClesJeuTest extends TestCase
{
    private Utilisateur $admin;
    private Utilisateur $etudiant;
    private Cours $cours;
    private Chapitre $chap1;
    private Chapitre $chap2;
    private Lecon $lecon1;
    private SalleJeu $salle1;
    private SalleJeu $salle2;
    private Defi $defi1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin', 'prenomUtilisateur' => 'Prof', 'email' => 'admin.cles@questlearn.test',
            'motDePasse' => 'Password123!', 'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1, 'statutCompte' => Utilisateur::STATUT_VALIDE,
        ]);
        $this->etudiant = Utilisateur::create([
            'nomUtilisateur' => 'Etudiant', 'prenomUtilisateur' => 'Test', 'email' => 'etudiant.cles@questlearn.test',
            'motDePasse' => 'Password123!', 'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1, 'statutCompte' => Utilisateur::STATUT_VALIDE,
        ]);
        TransactionEtoile::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'typeTransaction' => TransactionEtoile::TYPE_GAIN,
            'nombre' => 5, 'motif' => 'Capital initial test',
        ]);

        $this->cours = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Cours Clés', 'statutCours' => Cours::STATUT_PUBLIE,
        ]);
        $this->chap1 = Chapitre::create(['idCours' => $this->cours->idCours, 'titreChapitre' => 'Chapitre 1', 'ordreChapitre' => 1, 'statutPublication' => Chapitre::STATUT_PUBLIE]);
        $this->chap2 = Chapitre::create(['idCours' => $this->cours->idCours, 'titreChapitre' => 'Chapitre 2', 'ordreChapitre' => 2, 'statutPublication' => Chapitre::STATUT_PUBLIE]);
        $this->lecon1 = Lecon::create(['idChapitre' => $this->chap1->idChapitre, 'titreLecon' => 'Leçon 1', 'contenuLecon' => 'Contenu', 'ordreLecon' => 1, 'statutPublication' => Lecon::STATUT_PUBLIE]);

        $this->salle1 = SalleJeu::create(['idChapitre' => $this->chap1->idChapitre, 'nomSalle' => 'Salle 1', 'ordreSalleJeu' => 1, 'typeSalle' => SalleJeu::TYPE_NIVEAU]);
        $this->salle2 = SalleJeu::create(['idChapitre' => $this->chap2->idChapitre, 'nomSalle' => 'Salle 2', 'ordreSalleJeu' => 2, 'typeSalle' => SalleJeu::TYPE_NIVEAU]);

        $parcours = Parcours::create(['idCours' => $this->cours->idCours, 'nomParcours' => 'Parcours clés', 'statutParcours' => Parcours::STATUT_ACTIF]);
        \App\Models\EtapeParcours::create(['idParcours' => $parcours->idParcours, 'idSalle' => $this->salle1->idSalle, 'ordreEtapeParcours' => 1]);
        \App\Models\EtapeParcours::create(['idParcours' => $parcours->idParcours, 'idSalle' => $this->salle2->idSalle, 'ordreEtapeParcours' => 2]);
        $groupe = Groupe::create(['idCours' => $this->cours->idCours, 'idParcours' => $parcours->idParcours, 'nomGroupe' => 'Groupe clés', 'statutGroupe' => Groupe::STATUT_ACTIF]);
        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur, 'idGroupe' => $groupe->idGroupe,
            'dateDebutAppartenanceGroupe' => now(), 'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);

        $this->defi1 = Defi::create([
            'idSalle' => $this->salle1->idSalle, 'idUtilisateurValidateur' => $this->admin->idUtilisateur,
            'titreDefi' => 'Défi 1', 'consigne' => 'Réponds', 'typeDefi' => Defi::TYPE_QCM,
            'contenuConfiguration' => [], 'scoreMinimum' => 5, 'statutValidation' => Defi::STATUT_VALIDE, 'dateValidation' => now(),
        ]);
        $question = QuestionDefi::create([
            'idDefi' => $this->defi1->idDefi, 'enonceQuestionDefi' => 'Question ?', 'typeQuestionDefi' => QuestionDefi::TYPE_QCM,
            'baremeQuestionDefi' => 10, 'ordreQuestionDefi' => 1,
        ]);
        OptionReponse::create(['idQuestion' => $question->idQuestion, 'texteOptionReponse' => 'Bonne', 'estCorrecteOptionReponse' => true]);
        OptionReponse::create(['idQuestion' => $question->idQuestion, 'texteOptionReponse' => 'Mauvaise', 'estCorrecteOptionReponse' => false]);
    }

    private function jouerDefi1(): void
    {
        Sanctum::actingAs($this->etudiant);
        $this->postJson("/api/etudiant/lecons/{$this->lecon1->idLecon}/progression", ['statutLecon' => 'TERMINEE', 'pourcentage' => 100])
            ->assertStatus(200);

        $start = $this->postJson("/api/etudiant/defis/{$this->defi1->idDefi}/start")->assertStatus(200);
        $idTentative = (int) $start->json('data.idTentative');
        $question = $this->defi1->questions()->first();
        $option = $question->options()->where('estCorrecteOptionReponse', true)->first();

        $this->postJson("/api/etudiant/tentatives/{$idTentative}/reponses", [
            'idQuestion' => $question->idQuestion, 'idOption' => $option->idOption,
        ])->assertStatus(201);
        $this->postJson("/api/etudiant/tentatives/{$idTentative}/submit")->assertStatus(200);
    }

    public function test_cle_attribuee_une_seule_fois_puis_consommee_pour_deverrouiller_une_salle(): void
    {
        Sanctum::actingAs($this->admin);

        $idCle = $this->postJson('/api/admin/cles', [
            'codeCle' => 'CLE_BASTION',
            'nomCle' => 'Clé du bastion',
            'conditionType' => CleJeu::CONDITION_SALLE_VALIDEE,
            'conditionIdSalle' => $this->salle1->idSalle,
        ])->assertStatus(201)->json('data.idCle');

        $this->putJson("/api/admin/salles-jeu/{$this->salle2->idSalle}", [
            'cleRequiseCode' => 'CLE_BASTION',
        ])->assertStatus(200);

        Sanctum::actingAs($this->etudiant);

        // Aucune clé : consommation et accès refusés.
        $this->postJson('/api/etudiant/cles/consommer', [
            'codeCle' => 'CLE_BASTION', 'cibleType' => 'SALLE', 'cibleId' => $this->salle2->idSalle,
        ])->assertStatus(422);

        // Validation de la salle 1 → clé attribuée automatiquement.
        $this->jouerDefi1();

        $this->getJson('/api/etudiant/cles')
            ->assertStatus(200)
            ->assertJsonPath('data.0.codeCle', 'CLE_BASTION')
            ->assertJsonPath('data.0.solde', 1);

        // Requêtes répétées : aucune seconde attribution.
        $this->getJson("/api/etudiant/cours/{$this->cours->idCours}/parcours")->assertStatus(200);
        $this->postJson("/api/etudiant/chapitres/{$this->chap1->idChapitre}/terminer")->assertStatus(200);
        $this->getJson("/api/etudiant/cles")->assertJsonPath('data.0.solde', 1);
        $this->assertSame(1, ObtentionCle::where('idCle', $idCle)->count());

        // Chapitre 2 débloqué mais salle verrouillée par la clé.
        $this->getJson("/api/etudiant/progress/rooms/{$this->salle2->idSalle}")->assertStatus(403);

        $this->postJson('/api/etudiant/cles/consommer', [
            'codeCle' => 'CLE_BASTION', 'cibleType' => 'SALLE', 'cibleId' => $this->salle2->idSalle,
        ])->assertStatus(200);

        $this->getJson("/api/etudiant/progress/rooms/{$this->salle2->idSalle}")->assertStatus(200);

        // Deuxième consommation identique : idempotente, solde inchangé.
        $this->postJson('/api/etudiant/cles/consommer', [
            'codeCle' => 'CLE_BASTION', 'cibleType' => 'SALLE', 'cibleId' => $this->salle2->idSalle,
        ])->assertStatus(200);
        $this->assertSame(1, ConsommationCle::count());
        $this->getJson('/api/etudiant/cles')->assertJsonPath('data.0.solde', 0);

        // Cible qui n'exige pas cette clé : refusée.
        $this->postJson('/api/etudiant/cles/consommer', [
            'codeCle' => 'CLE_BASTION', 'cibleType' => 'SALLE', 'cibleId' => $this->salle1->idSalle,
        ])->assertStatus(422);
    }

    public function test_attribution_manuelle_par_admin_et_controles_de_roles(): void
    {
        $cle = CleJeu::create([
            'codeCle' => 'CLE_MANUELLE', 'nomCle' => 'Clé manuelle', 'conditionType' => CleJeu::CONDITION_MANUELLE,
        ]);

        Sanctum::actingAs($this->etudiant);
        $this->postJson('/api/admin/cles', ['codeCle' => 'X', 'nomCle' => 'X'])->assertStatus(403);

        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($this->admin);
        $this->postJson("/api/admin/cles/{$cle->idCle}/attribuer", [
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'motif' => 'Récompense pédagogique',
        ])->assertStatus(201);

        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($this->etudiant);
        $this->getJson('/api/etudiant/cles')->assertJsonPath('data.0.solde', 1);

        // Clé déjà obtenue : suppression admin refusée.
        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($this->admin);
        $this->deleteJson("/api/admin/cles/{$cle->idCle}")->assertStatus(422);
    }
}
