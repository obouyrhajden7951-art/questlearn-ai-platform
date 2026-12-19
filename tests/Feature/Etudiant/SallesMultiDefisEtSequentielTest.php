<?php

namespace Tests\Feature\Etudiant;

use App\Models\AppartenanceGroupe;
use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Defi;
use App\Models\Groupe;
use App\Models\Lecon;
use App\Models\OptionReponse;
use App\Models\Parcours;
use App\Models\ProgressionChapitre;
use App\Models\QuestionDefi;
use App\Models\SalleJeu;
use App\Models\Tentative;
use App\Models\TransactionEtoile;
use App\Models\Utilisateur;
use App\Services\RoomValidationService;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Salles multi-défis : ordre configurable, obligatoire/facultatif,
 * déblocage séquentiel contrôlé côté serveur.
 */
class SallesMultiDefisEtSequentielTest extends TestCase
{
    private Utilisateur $admin;
    private Utilisateur $etudiant;
    private Cours $cours;
    private Chapitre $chapitre;
    private Lecon $lecon;
    private SalleJeu $salle;
    private Defi $defi1;
    private Defi $defi2;
    private Defi $defi3;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin', 'prenomUtilisateur' => 'Prof', 'email' => 'admin.multi@questlearn.test',
            'motDePasse' => 'Password123!', 'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1, 'statutCompte' => Utilisateur::STATUT_VALIDE,
        ]);
        $this->etudiant = Utilisateur::create([
            'nomUtilisateur' => 'Etudiant', 'prenomUtilisateur' => 'Test', 'email' => 'etudiant.multi@questlearn.test',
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
            'titreCours' => 'Cours Multi-Défis', 'statutCours' => Cours::STATUT_PUBLIE,
        ]);
        $this->chapitre = Chapitre::create([
            'idCours' => $this->cours->idCours, 'titreChapitre' => 'Chapitre unique',
            'ordreChapitre' => 1, 'statutPublication' => Chapitre::STATUT_PUBLIE,
        ]);
        $this->lecon = Lecon::create([
            'idChapitre' => $this->chapitre->idChapitre, 'titreLecon' => 'Leçon',
            'contenuLecon' => 'Contenu', 'ordreLecon' => 1, 'statutPublication' => Lecon::STATUT_PUBLIE,
        ]);
        $this->salle = SalleJeu::create([
            'idChapitre' => $this->chapitre->idChapitre, 'nomSalle' => 'Salle multi',
            'ordreSalleJeu' => 1, 'typeSalle' => SalleJeu::TYPE_NIVEAU,
        ]);

        $parcours = Parcours::create([
            'idCours' => $this->cours->idCours, 'nomParcours' => 'Parcours multi', 'statutParcours' => Parcours::STATUT_ACTIF,
        ]);
        \App\Models\EtapeParcours::create(['idParcours' => $parcours->idParcours, 'idSalle' => $this->salle->idSalle, 'ordreEtapeParcours' => 1]);
        $groupe = Groupe::create([
            'idCours' => $this->cours->idCours, 'idParcours' => $parcours->idParcours,
            'nomGroupe' => 'Groupe multi', 'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);
        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur, 'idGroupe' => $groupe->idGroupe,
            'dateDebutAppartenanceGroupe' => now(), 'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);

        $this->defi1 = $this->creerDefi('Défi QCM', Defi::TYPE_QCM, 1);
        $this->defi2 = $this->creerDefi('Défi Énigme', Defi::TYPE_ENIGME, 2);
        $this->defi3 = $this->creerDefi('Défi Association', Defi::TYPE_ASSOCIATION, 3);
    }

    private function creerDefi(string $titre, string $type, int $ordre): Defi
    {
        $defi = Defi::create([
            'idSalle' => $this->salle->idSalle,
            'idUtilisateurValidateur' => $this->admin->idUtilisateur,
            'titreDefi' => $titre,
            'consigne' => 'Consigne',
            'typeDefi' => $type,
            'contenuConfiguration' => [],
            'scoreMinimum' => 5.0,
            'statutValidation' => Defi::STATUT_VALIDE,
            'dateValidation' => now(),
            'ordreDefi' => $ordre,
        ]);

        $question = QuestionDefi::create([
            'idDefi' => $defi->idDefi,
            'enonceQuestionDefi' => 'Question '.$titre,
            'typeQuestionDefi' => QuestionDefi::TYPE_QCM,
            'baremeQuestionDefi' => 10,
            'ordreQuestionDefi' => 1,
        ]);
        OptionReponse::create(['idQuestion' => $question->idQuestion, 'texteOptionReponse' => 'Bonne', 'estCorrecteOptionReponse' => true]);
        OptionReponse::create(['idQuestion' => $question->idQuestion, 'texteOptionReponse' => 'Mauvaise', 'estCorrecteOptionReponse' => false]);

        return $defi;
    }

    private function terminerLecon(): void
    {
        Sanctum::actingAs($this->etudiant);
        $this->postJson("/api/etudiant/lecons/{$this->lecon->idLecon}/progression", [
            'statutLecon' => 'TERMINEE', 'pourcentage' => 100,
        ])->assertStatus(200);
    }

    private function jouerDefi(Defi $defi): Tentative
    {
        $start = $this->postJson("/api/etudiant/defis/{$defi->idDefi}/start")->assertStatus(200);
        $idTentative = (int) $start->json('data.idTentative');
        $question = $defi->questions()->first();
        $option = $question->options()->where('estCorrecteOptionReponse', true)->first();

        $this->postJson("/api/etudiant/tentatives/{$idTentative}/reponses", [
            'idQuestion' => $question->idQuestion,
            'idOption' => $option->idOption,
        ])->assertStatus(201);
        $this->postJson("/api/etudiant/tentatives/{$idTentative}/submit")->assertStatus(200);

        return Tentative::findOrFail($idTentative);
    }

    public function test_une_salle_accepte_plusieurs_defis_mais_un_seul_par_type(): void
    {
        Sanctum::actingAs($this->admin);

        $this->postJson('/api/admin/defis', [
            'idSalle' => $this->salle->idSalle,
            'titreDefi' => 'Vidéo interactive',
            'consigne' => 'Regarde la vidéo',
            'typeDefi' => Defi::TYPE_VIDEO_INTERACTIVE,
            'contenuConfiguration' => ['urlVideo' => 'https://example.com/video.mp4'],
            'scoreMinimum' => 5,
        ])->assertStatus(201);

        // Un deuxième QCM dans la même salle reste interdit.
        $this->postJson('/api/admin/defis', [
            'idSalle' => $this->salle->idSalle,
            'titreDefi' => 'QCM en double',
            'consigne' => 'Consigne',
            'typeDefi' => Defi::TYPE_QCM,
            'contenuConfiguration' => [],
            'scoreMinimum' => 5,
        ])->assertStatus(422);

        $this->assertSame(4, Defi::where('idSalle', $this->salle->idSalle)->count());
        $this->assertSame(
            [1, 2, 3, 4],
            Defi::where('idSalle', $this->salle->idSalle)->orderBy('ordreDefi')->pluck('ordreDefi')->map(fn ($v) => (int) $v)->all()
        );
    }

    public function test_ordre_des_defis_configurable_par_admin_et_protege_apres_tentative(): void
    {
        Sanctum::actingAs($this->admin);

        $this->putJson("/api/admin/salles-jeu/{$this->salle->idSalle}/defis/ordre", [
            'ordre' => [$this->defi3->idDefi, $this->defi1->idDefi, $this->defi2->idDefi],
        ])->assertStatus(200);

        $this->assertSame(1, (int) $this->defi3->fresh()->ordreDefi);
        $this->assertSame(2, (int) $this->defi1->fresh()->ordreDefi);
        $this->assertSame(3, (int) $this->defi2->fresh()->ordreDefi);

        // Liste incomplète refusée.
        $this->putJson("/api/admin/salles-jeu/{$this->salle->idSalle}/defis/ordre", [
            'ordre' => [$this->defi1->idDefi],
        ])->assertStatus(422);

        // Après une tentative, l'ordre est gelé pour préserver l'historique.
        $this->terminerLecon();
        $this->jouerDefi($this->defi3);

        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($this->admin);
        $this->putJson("/api/admin/salles-jeu/{$this->salle->idSalle}/defis/ordre", [
            'ordre' => [$this->defi1->idDefi, $this->defi2->idDefi, $this->defi3->idDefi],
        ])->assertStatus(409);
    }

    public function test_deblocage_sequentiel_des_defis_controle_cote_serveur(): void
    {
        $this->salle->update(['deblocageSequentielDefis' => true]);
        $this->terminerLecon();

        $this->getJson("/api/etudiant/chapitres/{$this->chapitre->idChapitre}/escape-game")
            ->assertStatus(200)
            ->assertJsonPath('data.progressionDefis.0.statut', 'DISPONIBLE')
            ->assertJsonPath('data.progressionDefis.1.statut', 'VERROUILLE')
            ->assertJsonPath('data.progressionDefis.2.statut', 'VERROUILLE');

        $this->postJson("/api/etudiant/defis/{$this->defi2->idDefi}/start")->assertStatus(403);

        $this->jouerDefi($this->defi1);

        $this->postJson("/api/etudiant/defis/{$this->defi2->idDefi}/start")->assertStatus(200);
    }

    public function test_un_defi_facultatif_ne_bloque_ni_le_suivant_ni_la_validation(): void
    {
        $this->salle->update(['deblocageSequentielDefis' => true]);
        $this->defi2->update(['estObligatoire' => false]);

        $this->terminerLecon();
        $this->jouerDefi($this->defi1);

        // Le défi 2 facultatif n'est pas fait, mais le défi 3 est déjà accessible.
        $this->getJson("/api/etudiant/chapitres/{$this->chapitre->idChapitre}/escape-game")
            ->assertStatus(200)
            ->assertJsonPath('data.progressionDefis.1.statut', 'DISPONIBLE')
            ->assertJsonPath('data.progressionDefis.2.statut', 'DISPONIBLE');

        // Validation de salle : seuls les défis obligatoires comptent.
        $eval = app(RoomValidationService::class)->evaluerConditionsSalle($this->etudiant, $this->salle->fresh());
        $this->assertSame(1, $eval['nbReussis']);
        $this->assertSame(2, $eval['nbRequis']);
        $this->assertFalse($eval['validee']);

        $this->jouerDefi($this->defi3);
        $eval2 = app(RoomValidationService::class)->evaluerConditionsSalle($this->etudiant, $this->salle->fresh());
        $this->assertSame(2, $eval2['nbReussis']);
        $this->assertTrue($eval2['validee']);
    }

    public function test_chapitre_non_termine_ne_debloque_pas_les_defis_de_sa_salle(): void
    {
        $this->salle->update(['deblocageSequentielDefis' => true]);
        Sanctum::actingAs($this->etudiant);

        $this->postJson("/api/etudiant/defis/{$this->defi1->idDefi}/start")->assertStatus(403);
        $this->getJson("/api/etudiant/progress/rooms/{$this->salle->idSalle}")->assertStatus(403);
        $this->assertSame(
            ProgressionChapitre::STATUT_DEBLOQUEE,
            ProgressionChapitre::where('idUtilisateur', $this->etudiant->idUtilisateur)
                ->where('idChapitre', $this->chapitre->idChapitre)->value('statutProgressionChapitre')
        );
    }
}
