<?php

namespace Tests\Feature\Etudiant;

use App\Models\AppartenanceGroupe;
use App\Models\Cours;
use App\Models\Defi;
use App\Models\EtapeParcours;
use App\Models\Groupe;
use App\Models\Lecon;
use App\Models\OptionReponse;
use App\Models\Parcours;
use App\Models\ProgressionLecon;
use App\Models\ProgressionEtudiant;
use App\Models\QuestionDefi;
use App\Models\SalleJeu;
use App\Models\Tentative;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesPhase4Fixtures;
use Tests\TestCase;

/**
 * E2E V1 — Parcours étudiant complet sur base isolée (SQLite :memory: via phpunit.xml).
 * Aucune écriture sur la base principale questlearn_ai.
 *
 * Scenario : login réel → cours pilote → leçon réelle → défis corrects/incorrects →
 * 3 échecs = blocage → reprise après relogin → scores persistés → progression →
 * cohérence admin → accès non autorisés.
 */
class ParcoursEtudiantV1E2ETest extends TestCase
{
    use RefreshDatabase;
    use CreatesPhase4Fixtures;

    private Utilisateur $admin;
    private Utilisateur $etudiant;
    private Utilisateur $autreEtudiant;
    private Cours $cours;
    private Lecon $lecon;
    private Defi $defi;
    private QuestionDefi $question1;
    private QuestionDefi $question2;
    private OptionReponse $juste1;
    private OptionReponse $fausse1;
    private OptionReponse $juste2;
    private OptionReponse $fausse2;
    private SalleJeu $salle1;
    private SalleJeu $salle2;

    protected function setUp(): void
    {
        parent::setUp();

        // Règles XP attendues par les services (aucun seeder fourni dans le repo)
        foreach ([['DEFI_REUSSI', 100], ['BONUS_PREMIERE_TENTATIVE', 20], ['BONUS_SANS_INDICE', 10], ['SALLE_TERMINEE', 50], ['PARCOURS_TERMINE', 200]] as [$code, $montant]) {
            \App\Models\RegleXP::create(['codeRegleXP' => $code, 'nomRegleXP' => $code, 'montantXP' => $montant, 'actif' => true]);
        }

        $this->admin = $this->phase4User(['role' => 'ADMIN', 'email' => 'e2e.admin.v1@questlearn.ai']);
        $this->etudiant = $this->phase4User(['role' => 'ETUDIANT', 'email' => 'e2e.etudiant.v1@questlearn.ai']);
        $this->autreEtudiant = $this->phase4User(['role' => 'ETUDIANT', 'email' => 'e2e.autre.v1@questlearn.ai']);

        $this->cours = $this->phase4Course([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'statutCours' => 'PUBLIE',
            'titreCours' => 'Cours Pilote V1',
        ]);
        $chapitre = $this->phase4Chapter(['idCours' => $this->cours->idCours, 'ordreChapitre' => 1, 'titreChapitre' => 'Chapitre Pilote']);

        $this->lecon = Lecon::create([
            'idChapitre' => $chapitre->idChapitre,
            'titreLecon' => 'Leçon Pilote',
            'contenuLecon' => 'CONTENU_PILOTE_LECON_V1 : les boucles permettent de répéter des instructions.',
            'ordreLecon' => 1,
        ]);

        // Apprentissage du chapitre déjà effectué : la salle associée est débloquée.
        ProgressionLecon::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idLecon' => $this->lecon->idLecon,
            'statutLecon' => ProgressionLecon::STATUT_TERMINEE,
            'pourcentage' => 100,
            'dateDebut' => now(),
            'dateCompletion' => now(),
        ]);

        $parcours = Parcours::create([
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Parcours Pilote V1',
            'statutParcours' => 'ACTIF',
        ]);

        $this->salle1 = SalleJeu::create(['idChapitre' => $chapitre->idChapitre, 'nomSalle' => 'Salle Pilote 1', 'ordreSalleJeu' => 1, 'typeSalle' => 'NIVEAU']);
        // salle_jeu.idChapitre est unique : une seule salle par chapitre.
        $this->salle2 = SalleJeu::create(['nomSalle' => 'Salle Pilote 2', 'ordreSalleJeu' => 2, 'typeSalle' => 'NIVEAU']);

        EtapeParcours::create(['idParcours' => $parcours->idParcours, 'idSalle' => $this->salle1->idSalle, 'ordreEtapeParcours' => 1]);
        EtapeParcours::create(['idParcours' => $parcours->idParcours, 'idSalle' => $this->salle2->idSalle, 'ordreEtapeParcours' => 2]);

        $groupe = Groupe::create([
            'idCours' => $this->cours->idCours,
            'idParcours' => $parcours->idParcours,
            'nomGroupe' => 'Groupe Pilote V1',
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
            'idSalle' => $this->salle1->idSalle,
            'statutProgressionEtudiant' => 'DEBLOQUEE',
            'dateDeblocage' => now(),
        ]);
        ProgressionEtudiant::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idSalle' => $this->salle2->idSalle,
            'statutProgressionEtudiant' => 'VERROUILLEE',
            'dateDeblocage' => null,
        ]);

        $this->defi = Defi::create([
            'idSalle' => $this->salle1->idSalle,
            'titreDefi' => 'Défi Pilote V1',
            'consigne' => 'Répondez aux deux questions.',
            'typeDefi' => 'QCM',
            'scoreMinimum' => 6.00,
            'contenuConfiguration' => [],
            'statutValidation' => 'VALIDE',
            'idUtilisateurValidateur' => $this->admin->idUtilisateur,
            'dateValidation' => now(),
        ]);

        $this->question1 = QuestionDefi::create([
            'idDefi' => $this->defi->idDefi,
            'enonceQuestionDefi' => 'Combien vaut 2 + 2 ?',
            'typeQuestionDefi' => 'QCM',
            'baremeQuestionDefi' => 10.00,
            'ordreQuestionDefi' => 1,
        ]);
        $this->juste1 = OptionReponse::create(['idQuestion' => $this->question1->idQuestion, 'texteOptionReponse' => '4', 'estCorrecteOptionReponse' => true]);
        $this->fausse1 = OptionReponse::create(['idQuestion' => $this->question1->idQuestion, 'texteOptionReponse' => '5', 'estCorrecteOptionReponse' => false]);

        $this->question2 = QuestionDefi::create([
            'idDefi' => $this->defi->idDefi,
            'enonceQuestionDefi' => 'Quelle structure répète une instruction ?',
            'typeQuestionDefi' => 'QCM',
            'baremeQuestionDefi' => 10.00,
            'ordreQuestionDefi' => 2,
        ]);
        $this->juste2 = OptionReponse::create(['idQuestion' => $this->question2->idQuestion, 'texteOptionReponse' => 'La boucle', 'estCorrecteOptionReponse' => true]);
        $this->fausse2 = OptionReponse::create(['idQuestion' => $this->question2->idQuestion, 'texteOptionReponse' => 'La condition', 'estCorrecteOptionReponse' => false]);
    }

    private function resetAuthGuard(): void
    {
        // Le login réel fixe l'utilisateur sur le garde : entre deux identités de test,
        // on repart d'un garde vierge pour que le Bearer token décide seul.
        $this->app->make('auth')->forgetGuards();
    }

    private function loginEtudiant(): string
    {
        $this->resetAuthGuard();
        $response = $this->postJson('/api/auth/login', [
            'email' => 'e2e.etudiant.v1@questlearn.ai',
            'motDePasse' => 'Secret12345',
        ]);
        $response->assertStatus(200)->assertJsonPath('user.role', 'ETUDIANT');

        return $response->json('token');
    }

    private function startAndAnswer(string $token, OptionReponse $opt1, OptionReponse $opt2): int
    {
        $start = $this->withToken($token)
            ->postJson("/api/etudiant/defis/{$this->defi->idDefi}/start");
        $start->assertStatus(200)->assertJsonPath('data.statutTentative', 'EN_COURS');
        $idTentative = (int) $start->json('data.idTentative');

        $this->withToken($token)->postJson("/api/etudiant/tentatives/{$idTentative}/reponses", [
            'idQuestion' => $this->question1->idQuestion,
            'idOption' => $opt1->idOption,
        ])->assertStatus(201);

        $this->withToken($token)->postJson("/api/etudiant/tentatives/{$idTentative}/reponses", [
            'idQuestion' => $this->question2->idQuestion,
            'idOption' => $opt2->idOption,
        ])->assertStatus(201);

        return $idTentative;
    }

    public function test_parcours_complet_reponses_correctes_progression_persistance_et_coherence_admin(): void
    {
        $token = $this->loginEtudiant();

        // --- Cours pilote consultable, leçon réelle lue et tracée ---
        $this->withToken($token)->getJson('/api/etudiant/cours')
            ->assertStatus(200)
            ->assertJsonPath('cours.0.titreCours', 'Cours Pilote V1');

        $this->withToken($token)->getJson("/api/etudiant/cours/{$this->cours->idCours}")
            ->assertStatus(200)
            ->assertJsonPath('cours.chapitres.0.titreChapitre', 'Chapitre Pilote');

        $this->withToken($token)->getJson("/api/etudiant/lecons/{$this->lecon->idLecon}")
            ->assertStatus(200)
            ->assertJsonPath('lecon.contenuLecon', 'CONTENU_PILOTE_LECON_V1 : les boucles permettent de répéter des instructions.')
            ->assertJsonPath('lecon.chapitre.titreChapitre', 'Chapitre Pilote')
            ->assertJsonPath('lecon.chapitre.cours.titreCours', 'Cours Pilote V1');

        $this->assertDatabaseHas('historique_activite', [
            'idEtudiant' => $this->etudiant->idUtilisateur,
            'typeActivite' => 'lecture_lecon',
        ]);

        // --- Défi accessible, corrigé masqué ---
        $defiJson = $this->withToken($token)->getJson("/api/etudiant/defis/{$this->defi->idDefi}")
            ->assertStatus(200)
            ->json('data');
        $this->assertArrayNotHasKey('estCorrecteOptionReponse', $defiJson['questions'][0]['options'][0]);

        // --- Réponses correctes puis soumission : score serveur = 10 ---
        $idTentative = $this->startAndAnswer($token, $this->juste1, $this->juste2);

        $this->withToken($token)->postJson("/api/etudiant/tentatives/{$idTentative}/submit")
            ->assertStatus(200)
            ->assertJsonPath('data.statutTentative', 'REUSSIE')
            ->assertJsonPath('data.scoreTentative', 10);

        // --- Persistance : note, réponses, progression, XP ---
        $this->assertDatabaseHas('tentative', [
            'idTentative' => $idTentative,
            'statutTentative' => 'REUSSIE',
            'scoreTentative' => 10,
        ]);
        $this->assertDatabaseCount('reponse_etudiant', 2);
        $this->assertDatabaseHas('progression_etudiant', [
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idSalle' => $this->salle1->idSalle,
            'statutProgressionEtudiant' => 'TERMINEE',
        ]);
        $this->assertDatabaseHas('progression_etudiant', [
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idSalle' => $this->salle2->idSalle,
            'statutProgressionEtudiant' => 'DEBLOQUEE',
        ]);
        $this->assertDatabaseHas('transaction_xp', [
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idTentative' => $idTentative,
        ]);

        // --- Résultats côté étudiant ---
        $this->withToken($token)->getJson('/api/etudiant/score-evolution')
            ->assertStatus(200)
            ->assertJsonPath('data.0.titreDefi', 'Défi Pilote V1')
            ->assertJsonPath('data.0.score', 10);

        $this->withToken($token)->getJson('/api/etudiant/progression')
            ->assertStatus(200)
            ->assertJsonPath('data.pourcentage', 50);

        // --- Persistance après déconnexion/reconnexion ---
        $this->withToken($token)->postJson('/api/auth/logout')->assertStatus(200);
        $token2 = $this->loginEtudiant();

        $this->withToken($token2)->getJson("/api/etudiant/tentatives/{$idTentative}")
            ->assertStatus(200)
            ->assertJsonPath('data.statutTentative', 'REUSSIE')
            ->assertJsonPath('data.scoreTentative', 10);

        $this->withToken($token2)->getJson('/api/etudiant/dashboard')
            ->assertStatus(200)
            ->assertJsonPath('data.indicateurs.defis_reussis', 1)
            ->assertJsonPath('data.indicateurs.salles_terminees', 1);

        // --- Cohérence vue admin ---
        $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/admin/tentatives/{$idTentative}")
            ->assertStatus(200);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/admin/statistics/students/{$this->etudiant->idUtilisateur}")
            ->assertStatus(200)
            ->assertJsonPath('statistiques.defis_realises', 1)
            ->assertJsonPath('statistiques.score_moyen', 10);
    }

    public function test_reponses_incorrectes_trois_echecs_puis_blocage(): void
    {
        $token = $this->loginEtudiant();

        for ($i = 1; $i <= 3; $i++) {
            $idTentative = $this->startAndAnswer($token, $this->fausse1, $this->fausse2);

            $this->withToken($token)->postJson("/api/etudiant/tentatives/{$idTentative}/submit")
                ->assertStatus(200)
                ->assertJsonPath('data.statutTentative', 'ECHOUEE')
                ->assertJsonPath('data.scoreTentative', 0);
        }

        $this->assertDatabaseCount('tentative', 3);
        $this->assertDatabaseHas('progression_etudiant', [
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idSalle' => $this->salle1->idSalle,
            'statutProgressionEtudiant' => 'EN_COURS',
        ]);
        // Notification admin créée après le 3ᵉ échec, étoiles débitées (solde initial 5)
        $this->assertDatabaseHas('notification_admin', [
            'idUtilisateurEtudiant' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defi->idDefi,
            'statutNotificationAdmin' => 'NON_LUE',
        ]);
        $this->assertEquals(3, (int) \Illuminate\Support\Facades\DB::table('transaction_etoile')
            ->where('idUtilisateur', $this->etudiant->idUtilisateur)
            ->where('typeTransaction', 'PERTE')
            ->count());

        // 4ᵉ démarrage refusé : aucune nouvelle tentative créée
        $this->withToken($token)->postJson("/api/etudiant/defis/{$this->defi->idDefi}/start")
            ->assertStatus(403);
        $this->assertDatabaseCount('tentative', 3);

        // Admin voit la notification
        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/notifications')
            ->assertStatus(200);
    }

    public function test_reprise_tentative_en_cours_apres_reconnexion(): void
    {
        $token = $this->loginEtudiant();

        $start = $this->withToken($token)->postJson("/api/etudiant/defis/{$this->defi->idDefi}/start")
            ->assertStatus(200);
        $idTentative = (int) $start->json('data.idTentative');

        $this->withToken($token)->postJson("/api/etudiant/tentatives/{$idTentative}/reponses", [
            'idQuestion' => $this->question1->idQuestion,
            'idOption' => $this->juste1->idOption,
        ])->assertStatus(201);

        // Déconnexion puis reconnexion réelle
        $this->withToken($token)->postJson('/api/auth/logout')->assertStatus(200);
        $token2 = $this->loginEtudiant();

        // Redémarrer reprend la même tentative EN_COURS avec sa réponse persistée
        $resume = $this->withToken($token2)->postJson("/api/etudiant/defis/{$this->defi->idDefi}/start")
            ->assertStatus(200)
            ->assertJsonPath('data.idTentative', $idTentative)
            ->assertJsonPath('data.statutTentative', 'EN_COURS');
        $this->assertCount(1, $resume->json('data.reponses'));

        $this->withToken($token2)->postJson("/api/etudiant/tentatives/{$idTentative}/reponses", [
            'idQuestion' => $this->question2->idQuestion,
            'idOption' => $this->juste2->idOption,
        ])->assertStatus(201);

        $this->withToken($token2)->postJson("/api/etudiant/tentatives/{$idTentative}/submit")
            ->assertStatus(200)
            ->assertJsonPath('data.statutTentative', 'REUSSIE')
            ->assertJsonPath('data.scoreTentative', 10);

        $this->assertDatabaseCount('tentative', 1);
    }

    public function test_acces_non_autorises_et_erreurs_metier(): void
    {
        // Vérifié avant tout login de ce test (le garde d'auth du framework persiste ensuite)
        $this->getJson('/api/etudiant/cours')->assertStatus(401);

        $token = $this->loginEtudiant();
        $this->resetAuthGuard();
        $loginAutre = $this->postJson('/api/auth/login', [
            'email' => 'e2e.autre.v1@questlearn.ai',
            'motDePasse' => 'Secret12345',
        ])->assertStatus(200);
        $tokenAutre = $loginAutre->json('token');

        // Étudiant sans groupe cohérent : aucun cours, accès refusés
        $this->withToken($tokenAutre)->getJson('/api/etudiant/cours')
            ->assertStatus(200)
            ->assertJsonPath('cours', []);
        $this->withToken($tokenAutre)->getJson("/api/etudiant/cours/{$this->cours->idCours}")
            ->assertStatus(403);
        $this->withToken($tokenAutre)->getJson("/api/etudiant/lecons/{$this->lecon->idLecon}")
            ->assertStatus(403);
        $this->withToken($tokenAutre)->getJson("/api/etudiant/defis/{$this->defi->idDefi}")
            ->assertStatus(403);
        $this->withToken($tokenAutre)->postJson("/api/etudiant/defis/{$this->defi->idDefi}/start")
            ->assertStatus(403);

        // Tentative d'un autre étudiant : introuvable (404, pas de fuite)
        $this->resetAuthGuard();
        $idTentative = $this->startAndAnswer($token, $this->juste1, $this->juste2);
        $this->resetAuthGuard();
        $this->withToken($tokenAutre)->getJson("/api/etudiant/tentatives/{$idTentative}")
            ->assertStatus(404);
        $this->resetAuthGuard();

        // Option d'une autre question refusée (422)
        $this->withToken($token)->postJson("/api/etudiant/tentatives/{$idTentative}/reponses", [
            'idQuestion' => $this->question1->idQuestion,
            'idOption' => $this->juste2->idOption,
        ])->assertStatus(422);

        // Double soumission refusée après clôture (422 TentativeClosed)
        $this->withToken($token)->postJson("/api/etudiant/tentatives/{$idTentative}/submit")
            ->assertStatus(200);
        $this->withToken($token)->postJson("/api/etudiant/tentatives/{$idTentative}/submit")
            ->assertStatus(422);

        // Mauvais rôle (en fin de test : actingAs persiste le garde d'auth du framework)
        $this->actingAs($this->admin, 'sanctum')->getJson('/api/etudiant/cours')->assertStatus(403);
        $this->actingAs($this->etudiant, 'sanctum')->getJson('/api/admin/dashboard')->assertStatus(403);
    }
}
