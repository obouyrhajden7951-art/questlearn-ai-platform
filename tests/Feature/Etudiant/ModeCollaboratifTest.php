<?php

namespace Tests\Feature\Etudiant;

use App\Models\AppartenanceGroupe;
use App\Models\Chapitre;
use App\Models\ContributionEquipe;
use App\Models\Cours;
use App\Models\Defi;
use App\Models\EquipeDefi;
use App\Models\Groupe;
use App\Models\OptionReponse;
use App\Models\Parcours;
use App\Models\QuestionDefi;
use App\Models\ResultatEquipe;
use App\Models\SalleJeu;
use App\Models\TransactionEtoile;
use App\Models\Utilisateur;
use App\Services\RoomValidationService;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Mode collaboratif facultatif : équipes, contributions individuelles,
 * résultat collectif et validation de salle par l'équipe.
 */
class ModeCollaboratifTest extends TestCase
{
    private Utilisateur $etudiantA;
    private Utilisateur $etudiantB;
    private Utilisateur $etudiantC;
    private Defi $defi;
    private SalleJeu $salle;
    private QuestionDefi $question;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin', 'prenomUtilisateur' => 'Prof', 'email' => 'admin.collab@questlearn.test',
            'motDePasse' => 'Password123!', 'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1, 'statutCompte' => Utilisateur::STATUT_VALIDE,
        ]);
        $this->etudiantA = $this->creerEtudiant('a.collab@questlearn.test');
        $this->etudiantB = $this->creerEtudiant('b.collab@questlearn.test');
        $this->etudiantC = $this->creerEtudiant('c.collab@questlearn.test');

        $cours = Cours::create(['idUtilisateurCreateur' => $admin->idUtilisateur, 'titreCours' => 'Cours Collab', 'statutCours' => Cours::STATUT_PUBLIE]);
        $chapitre = Chapitre::create(['idCours' => $cours->idCours, 'titreChapitre' => 'Chapitre Collab', 'ordreChapitre' => 1, 'statutPublication' => Chapitre::STATUT_PUBLIE]);
        $this->salle = SalleJeu::create(['idChapitre' => $chapitre->idChapitre, 'nomSalle' => 'Salle Collab', 'ordreSalleJeu' => 1, 'typeSalle' => SalleJeu::TYPE_NIVEAU]);
        $parcours = Parcours::create(['idCours' => $cours->idCours, 'nomParcours' => 'Parcours Collab', 'statutParcours' => Parcours::STATUT_ACTIF]);
        \App\Models\EtapeParcours::create(['idParcours' => $parcours->idParcours, 'idSalle' => $this->salle->idSalle, 'ordreEtapeParcours' => 1]);
        $groupe = Groupe::create(['idCours' => $cours->idCours, 'idParcours' => $parcours->idParcours, 'nomGroupe' => 'Groupe Collab', 'statutGroupe' => Groupe::STATUT_ACTIF]);
        foreach ([$this->etudiantA, $this->etudiantB, $this->etudiantC] as $etudiant) {
            AppartenanceGroupe::create([
                'idUtilisateur' => $etudiant->idUtilisateur, 'idGroupe' => $groupe->idGroupe,
                'dateDebutAppartenanceGroupe' => now(), 'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
            ]);
        }

        $this->defi = Defi::create([
            'idSalle' => $this->salle->idSalle, 'idUtilisateurValidateur' => $admin->idUtilisateur,
            'titreDefi' => 'Défi collectif', 'consigne' => 'Répondez ensemble', 'typeDefi' => Defi::TYPE_QCM,
            'contenuConfiguration' => [], 'scoreMinimum' => 5, 'statutValidation' => Defi::STATUT_VALIDE, 'dateValidation' => now(),
            'estCollaboratif' => true, 'tailleEquipeMax' => 2,
        ]);
        $this->question = QuestionDefi::create([
            'idDefi' => $this->defi->idDefi, 'enonceQuestionDefi' => 'Question collective ?',
            'typeQuestionDefi' => QuestionDefi::TYPE_QCM, 'baremeQuestionDefi' => 10, 'ordreQuestionDefi' => 1,
            'notionLiee' => 'Travail d’équipe',
        ]);
        OptionReponse::create(['idQuestion' => $this->question->idQuestion, 'texteOptionReponse' => 'Bonne', 'estCorrecteOptionReponse' => true]);
        OptionReponse::create(['idQuestion' => $this->question->idQuestion, 'texteOptionReponse' => 'Mauvaise', 'estCorrecteOptionReponse' => false]);
    }

    private function creerEtudiant(string $email): Utilisateur
    {
        $etudiant = Utilisateur::create([
            'nomUtilisateur' => 'Nom', 'prenomUtilisateur' => 'Prénom', 'email' => $email,
            'motDePasse' => 'Password123!', 'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1, 'statutCompte' => Utilisateur::STATUT_VALIDE,
        ]);
        TransactionEtoile::create([
            'idUtilisateur' => $etudiant->idUtilisateur, 'typeTransaction' => TransactionEtoile::TYPE_GAIN,
            'nombre' => 5, 'motif' => 'Capital initial test',
        ]);

        return $etudiant;
    }

    private function comme(Utilisateur $utilisateur): void
    {
        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($utilisateur);
    }

    private function demarrer(Utilisateur $utilisateur): int
    {
        $this->comme($utilisateur);

        return (int) $this->postJson("/api/etudiant/defis/{$this->defi->idDefi}/start")->assertStatus(200)->json('data.idTentative');
    }

    private function repondre(int $idTentative, bool $correcte): void
    {
        $option = $this->question->options()->where('estCorrecteOptionReponse', $correcte)->first();
        $this->postJson("/api/etudiant/tentatives/{$idTentative}/reponses", [
            'idQuestion' => $this->question->idQuestion, 'idOption' => $option->idOption,
        ])->assertStatus(201);
    }

    public function test_equipe_contributions_individuelles_et_validation_collective(): void
    {
        $this->comme($this->etudiantA);
        $creation = $this->postJson('/api/etudiant/equipes', [
            'idDefi' => $this->defi->idDefi, 'nomEquipe' => 'Les Explorateurs',
        ])->assertStatus(201);
        $idEquipe = (int) $creation->json('data.idEquipe');
        $code = (string) $creation->json('data.codeInvitation');

        $this->comme($this->etudiantB);
        $this->postJson('/api/etudiant/equipes/rejoindre', ['codeInvitation' => $code])->assertStatus(200);

        // Équipe complète (2 membres max) et accès détail refusé au non-membre.
        $this->comme($this->etudiantC);
        $this->postJson('/api/etudiant/equipes/rejoindre', ['codeInvitation' => $code])->assertStatus(422);
        $this->getJson("/api/etudiant/equipes/{$idEquipe}")->assertStatus(403);

        // Un défi collaboratif ne démarre pas sans équipe.
        $this->postJson("/api/etudiant/defis/{$this->defi->idDefi}/start")->assertStatus(422);

        // A et B jouent chacun leur tentative, liée à la même équipe.
        $tentativeA = $this->demarrer($this->etudiantA);
        $this->repondre($tentativeA, true);
        $tentativeB = $this->demarrer($this->etudiantB);
        $this->repondre($tentativeB, false);

        $this->assertSame(2, ContributionEquipe::where('idEquipe', $idEquipe)->count());

        $this->comme($this->etudiantA);
        $this->postJson("/api/etudiant/tentatives/{$tentativeA}/submit")->assertStatus(200);

        $resultat = ResultatEquipe::where('idEquipe', $idEquipe)->firstOrFail();
        $this->assertSame(ResultatEquipe::STATUT_VALIDEE, $resultat->statutResultatEquipe);
        $this->assertSame(10.0, (float) $resultat->scoreEquipe);

        // La salle est validée pour B grâce au résultat collectif, malgré sa tentative échouée.
        $evalB = app(RoomValidationService::class)->evaluerConditionsSalle($this->etudiantB, $this->salle->fresh());
        $this->assertTrue($evalB['validee']);
        app(RoomValidationService::class)->synchroniserEtatSalle($this->etudiantB, (int) $this->salle->idSalle);
        $this->assertDatabaseHas('progression_etudiant', [
            'idUtilisateur' => $this->etudiantB->idUtilisateur,
            'idSalle' => $this->salle->idSalle,
            'statutProgressionEtudiant' => 'TERMINEE',
        ]);
    }

    public function test_un_defi_non_collaboratif_ne_permet_pas_de_creer_une_equipe(): void
    {
        $this->defi->update(['estCollaboratif' => false]);

        $this->comme($this->etudiantA);
        $this->postJson('/api/etudiant/equipes', [
            'idDefi' => $this->defi->idDefi, 'nomEquipe' => 'Équipe interdite',
        ])->assertStatus(422);

        $this->assertSame(0, EquipeDefi::count());
    }
}
