<?php

namespace Tests\Feature\Etudiant;

use App\Models\AppartenanceGroupe;
use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Defi;
use App\Models\Groupe;
use App\Models\OptionReponse;
use App\Models\Parcours;
use App\Models\QuestionDefi;
use App\Models\Ressource;
use App\Models\SalleJeu;
use App\Models\TransactionEtoile;
use App\Models\Utilisateur;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Feedback pédagogique par question (notion + ressource de révision) et
 * recommandations adaptatives en lecture seule.
 */
class FeedbackEtAdaptatifTest extends TestCase
{
    private Utilisateur $etudiant;
    private Cours $cours;
    private SalleJeu $salle;
    private Defi $defi;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin', 'prenomUtilisateur' => 'Prof', 'email' => 'admin.feedback@questlearn.test',
            'motDePasse' => 'Password123!', 'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1, 'statutCompte' => Utilisateur::STATUT_VALIDE,
        ]);
        $this->etudiant = Utilisateur::create([
            'nomUtilisateur' => 'Etudiant', 'prenomUtilisateur' => 'Test', 'email' => 'etudiant.feedback@questlearn.test',
            'motDePasse' => 'Password123!', 'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1, 'statutCompte' => Utilisateur::STATUT_VALIDE,
        ]);
        TransactionEtoile::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'typeTransaction' => TransactionEtoile::TYPE_GAIN,
            'nombre' => 5, 'motif' => 'Capital initial test',
        ]);

        $this->cours = Cours::create([
            'idUtilisateurCreateur' => $admin->idUtilisateur,
            'titreCours' => 'Cours Feedback', 'statutCours' => Cours::STATUT_PUBLIE,
        ]);
        $chapitre = Chapitre::create([
            'idCours' => $this->cours->idCours, 'titreChapitre' => 'Chapitre mémoire',
            'ordreChapitre' => 1, 'statutPublication' => Chapitre::STATUT_PUBLIE,
        ]);
        $this->salle = SalleJeu::create([
            'idChapitre' => $chapitre->idChapitre, 'nomSalle' => 'Salle feedback',
            'ordreSalleJeu' => 1, 'typeSalle' => SalleJeu::TYPE_NIVEAU,
        ]);
        $parcours = Parcours::create(['idCours' => $this->cours->idCours, 'nomParcours' => 'Parcours feedback', 'statutParcours' => Parcours::STATUT_ACTIF]);
        \App\Models\EtapeParcours::create(['idParcours' => $parcours->idParcours, 'idSalle' => $this->salle->idSalle, 'ordreEtapeParcours' => 1]);
        $groupe = Groupe::create(['idCours' => $this->cours->idCours, 'idParcours' => $parcours->idParcours, 'nomGroupe' => 'Groupe feedback', 'statutGroupe' => Groupe::STATUT_ACTIF]);
        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur, 'idGroupe' => $groupe->idGroupe,
            'dateDebutAppartenanceGroupe' => now(), 'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);

        Ressource::create([
            'idChapitre' => $chapitre->idChapitre,
            'titreRessource' => 'Fiche de révision mémoire',
            'typeRessource' => Ressource::TYPE_PDF,
            'cheminFichier' => 'ressources/memoire.pdf',
        ]);

        $this->defi = Defi::create([
            'idSalle' => $this->salle->idSalle, 'idUtilisateurValidateur' => $admin->idUtilisateur,
            'titreDefi' => 'Défi mémoire', 'consigne' => 'Réponds', 'typeDefi' => Defi::TYPE_QCM,
            'contenuConfiguration' => [], 'scoreMinimum' => 5,
            'statutValidation' => Defi::STATUT_VALIDE, 'dateValidation' => now(),
            'niveauDifficulte' => 'INTERMEDIAIRE',
        ]);
        $question = QuestionDefi::create([
            'idDefi' => $this->defi->idDefi, 'enonceQuestionDefi' => 'Où est la mémoire cache ?',
            'typeQuestionDefi' => QuestionDefi::TYPE_QCM, 'baremeQuestionDefi' => 10, 'ordreQuestionDefi' => 1,
            'explicationReponse' => 'La cache est proche du processeur.',
            'notionLiee' => 'Hiérarchie mémoire',
        ]);
        OptionReponse::create(['idQuestion' => $question->idQuestion, 'texteOptionReponse' => 'Près du processeur', 'estCorrecteOptionReponse' => true]);
        OptionReponse::create(['idQuestion' => $question->idQuestion, 'texteOptionReponse' => 'Sur le disque', 'estCorrecteOptionReponse' => false]);
    }

    private function jouerFaux(): int
    {
        Sanctum::actingAs($this->etudiant);
        $start = $this->postJson("/api/etudiant/defis/{$this->defi->idDefi}/start")->assertStatus(200);
        $idTentative = (int) $start->json('data.idTentative');
        $question = $this->defi->questions()->first();
        $fausse = $question->options()->where('estCorrecteOptionReponse', false)->first();

        $this->postJson("/api/etudiant/tentatives/{$idTentative}/reponses", [
            'idQuestion' => $question->idQuestion, 'idOption' => $fausse->idOption,
        ])->assertStatus(201);
        $this->postJson("/api/etudiant/tentatives/{$idTentative}/submit")->assertStatus(200);

        return $idTentative;
    }

    public function test_feedback_par_question_avec_notion_et_ressource_de_revision(): void
    {
        $idTentative = $this->jouerFaux();

        $this->getJson("/api/etudiant/tentatives/{$idTentative}")
            ->assertStatus(200)
            ->assertJsonPath('data.reponses.0.notionLiee', 'Hiérarchie mémoire')
            ->assertJsonPath('data.reponses.0.explicationReponse', 'La cache est proche du processeur.')
            ->assertJsonPath('data.reponses.0.ressourceRevision.titreRessource', 'Fiche de révision mémoire')
            ->assertJsonStructure(['data' => ['reponses' => [['conseilRevision', 'ressourceRevision']]]]);
    }

    public function test_recommandations_adaptatives_sans_modification_des_regles(): void
    {
        $this->jouerFaux();
        $configAvant = $this->salle->fresh()->only(['scoreMinimumSalle', 'nbActivitesObligatoires', 'activitesIndispensablesJson']);

        $response = $this->getJson("/api/etudiant/ai/recommandations?cours={$this->cours->idCours}")->assertStatus(200);
        $response->assertJsonStructure(['data' => ['niveauEstime', 'scoreMoyen', 'notionsFaibles', 'defisRecommandes', 'exercicesRevision']]);

        $notions = collect($response->json('data.notionsFaibles'))->pluck('notion')->all();
        $this->assertContains('Hiérarchie mémoire', $notions);

        $exercices = collect($response->json('data.exercicesRevision'));
        $this->assertTrue($exercices->contains(fn ($e) => $e['notion'] === 'Hiérarchie mémoire' && $e['ressourceRevision'] !== null));

        // Les conditions de validation configurées par l'admin restent intactes.
        $this->assertSame($configAvant, $this->salle->fresh()->only(['scoreMinimumSalle', 'nbActivitesObligatoires', 'activitesIndispensablesJson']));
    }

    public function test_recommandations_refusees_sans_acces_au_cours(): void
    {
        $sansGroupe = Utilisateur::create([
            'nomUtilisateur' => 'Sans', 'prenomUtilisateur' => 'Groupe', 'email' => 'sans.groupe.feedback@questlearn.test',
            'motDePasse' => 'Password123!', 'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1, 'statutCompte' => Utilisateur::STATUT_VALIDE,
        ]);

        Sanctum::actingAs($sansGroupe);
        $this->getJson("/api/etudiant/ai/recommandations?cours={$this->cours->idCours}")
            ->assertStatus(200)
            ->assertJsonPath('data.defisRecommandes', []);
    }
}
