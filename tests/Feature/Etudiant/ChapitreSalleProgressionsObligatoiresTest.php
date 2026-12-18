<?php

namespace Tests\Feature\Etudiant;

use App\Models\AppartenanceGroupe;
use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Defi;
use App\Models\EtapeParcours;
use App\Models\Examen;
use App\Models\Groupe;
use App\Models\Lecon;
use App\Models\OptionReponse;
use App\Models\Parcours;
use App\Models\ProgressionChapitre;
use App\Models\ProgressionEtudiant;
use App\Models\QuestionDefi;
use App\Models\RegleXP;
use App\Models\Ressource;
use App\Models\SalleJeu;
use App\Models\Tentative;
use App\Models\TransactionEtoile;
use App\Models\Utilisateur;
use App\Services\RoomValidationService;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Parcours obligatoire : Chapitre → Salle de jeu → Validation → Chapitre suivant.
 * Couvre les 12 scénarios du cahier des charges sur base isolée SQLite (:memory:).
 */
class ChapitreSalleProgressionsObligatoiresTest extends TestCase
{
    private Utilisateur $admin;
    private Utilisateur $etudiantA;
    private Utilisateur $etudiantB;
    private Utilisateur $etudiantSansGroupe;
    private Cours $cours;
    private Chapitre $chap1;
    private Chapitre $chap2;
    private Chapitre $chap3;
    private Lecon $lecon1;
    private Lecon $lecon2;
    private SalleJeu $salle1;
    private SalleJeu $salle2;
    private Defi $defi1;
    private Defi $defi2;
    private Groupe $groupe;
    private Parcours $parcours;
    private Examen $examen;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            ['DEFI_REUSSI', 100],
            ['BONUS_PREMIERE_TENTATIVE', 20],
            ['BONUS_SANS_INDICE', 10],
            ['SALLE_TERMINEE', 50],
            ['PARCOURS_TERMINE', 200],
        ] as [$code, $montant]) {
            RegleXP::create(['codeRegleXP' => $code, 'nomRegleXP' => $code, 'montantXP' => $montant, 'actif' => true]);
        }

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Prof',
            'prenomUtilisateur' => 'Admin',
            'email' => 'admin.progressions@questlearn.test',
            'motDePasse' => 'Password123!',
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
            'statutCompte' => Utilisateur::STATUT_VALIDE,
        ]);

        $this->etudiantA = $this->creerEtudiant('etudiant.a@questlearn.test');
        $this->etudiantB = $this->creerEtudiant('etudiant.b@questlearn.test');
        $this->etudiantSansGroupe = $this->creerEtudiant('etudiant.c@questlearn.test');

        $this->cours = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Cours Progressions Obligatoires',
            'descriptionCours' => 'Parcours chapitre → salle → chapitre suivant.',
            'statutCours' => Cours::STATUT_PUBLIE,
        ]);

        $this->chap1 = Chapitre::create([
            'idCours' => $this->cours->idCours,
            'titreChapitre' => 'Chapitre 1 : Fondations',
            'ordreChapitre' => 1,
            'statutPublication' => Chapitre::STATUT_PUBLIE,
        ]);
        $this->chap2 = Chapitre::create([
            'idCours' => $this->cours->idCours,
            'titreChapitre' => 'Chapitre 2 : Approfondissement',
            'ordreChapitre' => 2,
            'statutPublication' => Chapitre::STATUT_PUBLIE,
        ]);
        $this->chap3 = Chapitre::create([
            'idCours' => $this->cours->idCours,
            'titreChapitre' => 'Chapitre 3 : Maîtrise',
            'ordreChapitre' => 3,
            'statutPublication' => Chapitre::STATUT_PUBLIE,
        ]);

        $this->lecon1 = Lecon::create([
            'idChapitre' => $this->chap1->idChapitre,
            'titreLecon' => 'Leçon 1',
            'contenuLecon' => 'Contenu de la leçon 1.',
            'ordreLecon' => 1,
            'statutPublication' => Lecon::STATUT_PUBLIE,
        ]);
        $this->lecon2 = Lecon::create([
            'idChapitre' => $this->chap2->idChapitre,
            'titreLecon' => 'Leçon 2',
            'contenuLecon' => 'Contenu de la leçon 2.',
            'ordreLecon' => 1,
            'statutPublication' => Lecon::STATUT_PUBLIE,
        ]);

        $this->salle1 = SalleJeu::create([
            'idChapitre' => $this->chap1->idChapitre,
            'nomSalle' => 'Salle 1',
            'ordreSalleJeu' => 1,
            'typeSalle' => SalleJeu::TYPE_NIVEAU,
        ]);
        $this->salle2 = SalleJeu::create([
            'idChapitre' => $this->chap2->idChapitre,
            'nomSalle' => 'Salle 2',
            'ordreSalleJeu' => 2,
            'typeSalle' => SalleJeu::TYPE_NIVEAU,
        ]);

        $this->parcours = Parcours::create([
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Parcours principal',
            'statutParcours' => Parcours::STATUT_ACTIF,
        ]);
        EtapeParcours::create(['idParcours' => $this->parcours->idParcours, 'idSalle' => $this->salle1->idSalle, 'ordreEtapeParcours' => 1]);
        EtapeParcours::create(['idParcours' => $this->parcours->idParcours, 'idSalle' => $this->salle2->idSalle, 'ordreEtapeParcours' => 2]);

        $this->groupe = Groupe::create([
            'idCours' => $this->cours->idCours,
            'idParcours' => $this->parcours->idParcours,
            'nomGroupe' => 'Cohorte Progression',
            'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);

        foreach ([$this->etudiantA, $this->etudiantB] as $etudiant) {
            AppartenanceGroupe::create([
                'idUtilisateur' => $etudiant->idUtilisateur,
                'idGroupe' => $this->groupe->idGroupe,
                'dateDebutAppartenanceGroupe' => now(),
                'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
            ]);
            TransactionEtoile::create([
                'idUtilisateur' => $etudiant->idUtilisateur,
                'typeTransaction' => TransactionEtoile::TYPE_GAIN,
                'nombre' => 5,
                'motif' => 'Capital initial test',
            ]);
        }

        $this->defi1 = $this->creerDefi($this->salle1, 'Défi du chapitre 1');
        $this->defi2 = $this->creerDefi($this->salle2, 'Défi du chapitre 2');

        $this->examen = Examen::create([
            'idCours' => $this->cours->idCours,
            'idGroupe' => null,
            'idAdministrateur' => $this->admin->idUtilisateur,
            'titreExamen' => 'Examen final du cours',
            'dureeMinutes' => 60,
            'baremeTotal' => 20,
            'statutExamen' => Examen::STATUT_PUBLIE,
            'dateCreationExamen' => now(),
        ]);
    }

    private function creerEtudiant(string $email): Utilisateur
    {
        return Utilisateur::create([
            'nomUtilisateur' => 'Nom',
            'prenomUtilisateur' => 'Prénom',
            'email' => $email,
            'motDePasse' => 'Password123!',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
            'statutCompte' => Utilisateur::STATUT_VALIDE,
        ]);
    }

    private function creerDefi(SalleJeu $salle, string $titre, int $nbQuestions = 1, string $typeDefi = Defi::TYPE_QCM): Defi
    {
        $defi = Defi::create([
            'idSalle' => $salle->idSalle,
            'idUtilisateurValidateur' => $this->admin->idUtilisateur,
            'titreDefi' => $titre,
            'consigne' => 'Répondez correctement.',
            'typeDefi' => $typeDefi,
            'contenuConfiguration' => [],
            'scoreMinimum' => 5.0,
            'statutValidation' => Defi::STATUT_VALIDE,
            'dateValidation' => now(),
        ]);

        for ($i = 1; $i <= $nbQuestions; $i++) {
            $question = QuestionDefi::create([
                'idDefi' => $defi->idDefi,
                'enonceQuestionDefi' => "Question {$i}",
                'typeQuestionDefi' => QuestionDefi::TYPE_QCM,
                'baremeQuestionDefi' => 10,
                'ordreQuestionDefi' => $i,
            ]);
            OptionReponse::create(['idQuestion' => $question->idQuestion, 'texteOptionReponse' => 'Bonne réponse', 'estCorrecteOptionReponse' => true]);
            OptionReponse::create(['idQuestion' => $question->idQuestion, 'texteOptionReponse' => 'Mauvaise réponse', 'estCorrecteOptionReponse' => false]);
        }

        return $defi;
    }

    private function terminerLecon(Lecon $lecon): void
    {
        $this->postJson("/api/etudiant/lecons/{$lecon->idLecon}/progression", [
            'statutLecon' => 'TERMINEE',
            'pourcentage' => 100,
        ])->assertStatus(200);
    }

    /** Joue un défi et répond correctement (ou non) à toutes ses questions. */
    private function jouerDefi(Defi $defi, bool $correct = true): Tentative
    {
        $start = $this->postJson("/api/etudiant/defis/{$defi->idDefi}/start")->assertStatus(200);
        $idTentative = (int) $start->json('data.idTentative');

        foreach ($defi->questions()->with('options')->get() as $question) {
            $option = $question->options->firstWhere('estCorrecteOptionReponse', $correct);
            $this->postJson("/api/etudiant/tentatives/{$idTentative}/reponses", [
                'idQuestion' => $question->idQuestion,
                'idOption' => $option->idOption,
            ])->assertStatus(201);
        }

        $this->postJson("/api/etudiant/tentatives/{$idTentative}/submit")->assertStatus(200);

        return Tentative::findOrFail($idTentative);
    }

    private function progressionChapitre(Utilisateur $etudiant, Chapitre $chapitre): ?ProgressionChapitre
    {
        return ProgressionChapitre::where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('idChapitre', $chapitre->idChapitre)
            ->first();
    }

    // 1, 2, 5 et 6 : chaîne complète et accès direct refusé.
    public function test_chapitre_termine_debloque_sa_salle_puis_salle_validee_debloque_le_chapitre_suivant(): void
    {
        Sanctum::actingAs($this->etudiantA);

        // Premier chapitre accessible, chapitre suivant et sa salle refusés côté serveur.
        $this->getJson("/api/etudiant/chapitres/{$this->chap1->idChapitre}")->assertStatus(200);
        $this->getJson("/api/etudiant/chapitres/{$this->chap2->idChapitre}")->assertStatus(403);
        $this->getJson("/api/etudiant/chapitres/{$this->chap2->idChapitre}/escape-game")->assertStatus(403);

        // Fin du chapitre 1 → sa salle est débloquée automatiquement.
        $this->postJson("/api/etudiant/chapitres/{$this->chap1->idChapitre}/terminer")
            ->assertStatus(200)
            ->assertJsonPath('data.salleDebloquee', true);

        $this->getJson("/api/etudiant/chapitres/{$this->chap1->idChapitre}/escape-game")
            ->assertStatus(200)
            ->assertJsonPath('data.salle.idSalle', $this->salle1->idSalle);
        $this->assertDatabaseHas('progression_etudiant', [
            'idUtilisateur' => $this->etudiantA->idUtilisateur,
            'idSalle' => $this->salle1->idSalle,
            'statutProgressionEtudiant' => ProgressionEtudiant::STATUT_DEBLOQUEE,
        ]);

        // Validation de la salle 1 → chapitre 2 débloqué.
        $tentative = $this->jouerDefi($this->defi1);
        $this->assertSame(Tentative::STATUT_REUSSIE, $tentative->statutTentative);

        $this->getJson("/api/etudiant/chapitres/{$this->chap2->idChapitre}")->assertStatus(200);

        $this->assertSame(ProgressionChapitre::STATUT_TERMINEE, $this->progressionChapitre($this->etudiantA, $this->chap1)?->statutProgressionChapitre);
        $this->assertSame(ProgressionChapitre::STATUT_DEBLOQUEE, $this->progressionChapitre($this->etudiantA, $this->chap2)?->statutProgressionChapitre);
        $this->assertDatabaseHas('progression_etudiant', [
            'idUtilisateur' => $this->etudiantA->idUtilisateur,
            'idSalle' => $this->salle1->idSalle,
            'statutProgressionEtudiant' => ProgressionEtudiant::STATUT_TERMINEE,
        ]);
    }

    // 3 : une salle verrouillée reste inaccessible.
    public function test_un_etudiant_ne_peut_pas_acceder_a_une_salle_verrouillee(): void
    {
        Sanctum::actingAs($this->etudiantA);

        $this->postJson("/api/etudiant/defis/{$this->defi2->idDefi}/start")->assertStatus(403);
        $this->getJson("/api/etudiant/progress/rooms/{$this->salle2->idSalle}")->assertStatus(403);
    }

    // 4 : un échec ne débloque pas le chapitre suivant, la salle reste jouable.
    public function test_salle_echouee_ne_debloque_pas_le_chapitre_suivant_et_reste_rejouable(): void
    {
        Sanctum::actingAs($this->etudiantA);
        $this->postJson("/api/etudiant/chapitres/{$this->chap1->idChapitre}/terminer")->assertStatus(200);

        $tentative = $this->jouerDefi($this->defi1, correct: false);
        $this->assertSame(Tentative::STATUT_ECHOUEE, $tentative->statutTentative);

        $this->getJson("/api/etudiant/chapitres/{$this->chap2->idChapitre}")->assertStatus(403);
        $this->assertSame(ProgressionChapitre::STATUT_VERROUILLEE, $this->progressionChapitre($this->etudiantA, $this->chap2)?->statutProgressionChapitre);

        // La salle reste accessible pour une nouvelle tentative.
        $this->getJson("/api/etudiant/chapitres/{$this->chap1->idChapitre}/escape-game")->assertStatus(200);

        // Nouvelle tentative réussie → déblocage.
        $this->jouerDefi($this->defi1);
        $this->getJson("/api/etudiant/chapitres/{$this->chap2->idChapitre}")->assertStatus(200);
    }

    // 7 : progressions indépendantes entre deux étudiants.
    public function test_deux_etudiants_ont_des_progressions_independantes(): void
    {
        Sanctum::actingAs($this->etudiantA);
        $this->postJson("/api/etudiant/chapitres/{$this->chap1->idChapitre}/terminer")->assertStatus(200);
        $this->jouerDefi($this->defi1);

        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($this->etudiantB);

        $this->getJson("/api/etudiant/chapitres/{$this->chap2->idChapitre}")->assertStatus(403);
        $this->postJson("/api/etudiant/defis/{$this->defi1->idDefi}/start")->assertStatus(403);

        $this->assertSame(ProgressionChapitre::STATUT_TERMINEE, $this->progressionChapitre($this->etudiantA, $this->chap1)?->statutProgressionChapitre);
        $this->assertSame(ProgressionChapitre::STATUT_VERROUILLEE, $this->progressionChapitre($this->etudiantB, $this->chap2)?->statutProgressionChapitre);
        $this->assertNull(ProgressionEtudiant::where('idUtilisateur', $this->etudiantB->idUtilisateur)
            ->where('idSalle', $this->salle1->idSalle)
            ->where('statutProgressionEtudiant', ProgressionEtudiant::STATUT_TERMINEE)
            ->first());
    }

    // 8 : la progression survit à la déconnexion/reconnexion (jetons réels).
    public function test_progression_conservee_apres_deconnexion_reconnexion(): void
    {
        $token1 = $this->etudiantA->createToken('session-1')->plainTextToken;
        $this->withToken($token1)
            ->postJson("/api/etudiant/chapitres/{$this->chap1->idChapitre}/terminer")
            ->assertStatus(200);

        // Déconnexion : jeton révoqué.
        $this->app['auth']->forgetGuards();
        $this->etudiantA->tokens()->delete();

        // Reconnexion : nouveau jeton, la progression de leçon/salle est toujours là.
        $token2 = $this->etudiantA->createToken('session-2')->plainTextToken;
        $this->withToken($token2)
            ->getJson("/api/etudiant/chapitres/{$this->chap1->idChapitre}/escape-game")
            ->assertStatus(200);
        $this->withToken($token2)
            ->postJson("/api/etudiant/chapitres/{$this->chap1->idChapitre}/terminer")
            ->assertStatus(200);
        $this->assertNotNull($this->progressionChapitre($this->etudiantA, $this->chap1));
    }

    // 9 : la validation de la dernière salle ouvre l'examen final.
    public function test_dernier_chapitre_debloque_examen_final_apres_validation_salle(): void
    {
        Sanctum::actingAs($this->etudiantA);

        // Aucune salle validée → examen refusé.
        $this->getJson("/api/etudiant/exams/{$this->examen->idExamen}")->assertStatus(403);

        // Chapitre 1 → salle 1 → chapitre 2.
        $this->postJson("/api/etudiant/chapitres/{$this->chap1->idChapitre}/terminer")->assertStatus(200);
        $this->jouerDefi($this->defi1);
        $this->postJson("/api/etudiant/chapitres/{$this->chap2->idChapitre}/terminer")->assertStatus(200);

        // La salle du dernier chapitre n'est pas encore validée → toujours refusé.
        $this->getJson("/api/etudiant/exams/{$this->examen->idExamen}")->assertStatus(403);

        // Validation de la dernière salle → examen débloqué.
        $this->jouerDefi($this->defi2);
        $this->getJson("/api/etudiant/exams/{$this->examen->idExamen}")->assertStatus(200);
    }

    // 10 : tentatives et résultats enregistrés côté serveur.
    public function test_les_tentatives_et_resultats_sont_enregistres(): void
    {
        Sanctum::actingAs($this->etudiantA);
        $this->postJson("/api/etudiant/chapitres/{$this->chap1->idChapitre}/terminer")->assertStatus(200);

        $echouee = $this->jouerDefi($this->defi1, correct: false);
        $reussie = $this->jouerDefi($this->defi1);

        $this->assertDatabaseHas('tentative', ['idTentative' => $echouee->idTentative, 'statutTentative' => Tentative::STATUT_ECHOUEE]);
        $this->assertDatabaseHas('tentative', ['idTentative' => $reussie->idTentative, 'statutTentative' => Tentative::STATUT_REUSSIE]);
        $this->assertSame(2, Tentative::where('idUtilisateur', $this->etudiantA->idUtilisateur)->count());
        $this->assertSame(2, \App\Models\ReponseEtudiant::whereIn('idTentative', [$echouee->idTentative, $reussie->idTentative])->count());
    }

    // 11 : requêtes répétées → aucun déblocage ni enregistrement en double.
    public function test_requetes_repetees_ne_provoquent_pas_de_double_deblocage(): void
    {
        Sanctum::actingAs($this->etudiantA);
        $this->postJson("/api/etudiant/chapitres/{$this->chap1->idChapitre}/terminer")->assertStatus(200);
        $this->jouerDefi($this->defi1);

        $progSalle1 = ProgressionEtudiant::where('idUtilisateur', $this->etudiantA->idUtilisateur)
            ->where('idSalle', $this->salle1->idSalle)->firstOrFail();
        $prog2 = $this->progressionChapitre($this->etudiantA, $this->chap2);
        $dateDeblocage = $prog2?->dateDeblocage?->toDateTimeString();

        for ($i = 0; $i < 3; $i++) {
            $this->getJson("/api/etudiant/cours/{$this->cours->idCours}/parcours")->assertStatus(200);
        }
        $this->postJson("/api/etudiant/chapitres/{$this->chap1->idChapitre}/terminer")->assertStatus(200);
        $this->postJson("/api/etudiant/chapitres/{$this->chap1->idChapitre}/terminer")->assertStatus(200);

        // Une seule ligne par chapitre (3 chapitres publiés), aucune duplication.
        $this->assertSame(3, ProgressionChapitre::where('idUtilisateur', $this->etudiantA->idUtilisateur)->count());
        $this->assertSame(1, ProgressionEtudiant::where('idUtilisateur', $this->etudiantA->idUtilisateur)
            ->where('idSalle', $this->salle1->idSalle)->count());
        $this->assertSame(1, \App\Models\TransactionXP::where('idUtilisateur', $this->etudiantA->idUtilisateur)
            ->where('cleIdempotence', 'progression:' . $progSalle1->idProgression . ':salle-terminee')
            ->count());
        $this->assertSame($dateDeblocage, $prog2?->fresh()?->dateDeblocage?->toDateTimeString());
    }

    // 12 + règle 11 : un étudiant non autorisé n'accède ni au cours ni aux ressources.
    public function test_un_utilisateur_non_autorise_ne_peut_pas_consulter_les_ressources(): void
    {
        $ressource = Ressource::create([
            'idChapitre' => $this->chap1->idChapitre,
            'titreRessource' => 'PDF du chapitre 1',
            'typeRessource' => Ressource::TYPE_PDF,
            'cheminFichier' => 'ressources/chapitre1.pdf',
        ]);

        Sanctum::actingAs($this->etudiantSansGroupe);
        $this->getJson("/api/etudiant/chapitres/{$this->chap1->idChapitre}")->assertStatus(403);
        $this->getJson("/api/etudiant/ressources/{$ressource->idRessource}/progression-pdf")->assertStatus(403);
        $this->getJson("/api/etudiant/progress/rooms/{$this->salle1->idSalle}")->assertStatus(403);
    }

    // Règle 11 : une ressource d'un chapitre verrouillé est refusée même si le cours est autorisé.
    public function test_ressource_d_un_chapitre_verrouille_est_refusee(): void
    {
        $ressourceChap1 = Ressource::create([
            'idChapitre' => $this->chap1->idChapitre,
            'titreRessource' => 'PDF chapitre 1',
            'typeRessource' => Ressource::TYPE_PDF,
            'cheminFichier' => 'ressources/chapitre1.pdf',
        ]);
        $ressourceChap2 = Ressource::create([
            'idChapitre' => $this->chap2->idChapitre,
            'titreRessource' => 'PDF chapitre 2 verrouillé',
            'typeRessource' => Ressource::TYPE_PDF,
            'cheminFichier' => 'ressources/chapitre2.pdf',
        ]);

        Sanctum::actingAs($this->etudiantA);

        $this->getJson("/api/etudiant/ressources/{$ressourceChap1->idRessource}/progression-pdf")->assertStatus(200);
        $this->getJson("/api/etudiant/ressources/{$ressourceChap2->idRessource}/progression-pdf")->assertStatus(403);
    }

    // Conditions de validation configurables par l'admin (score minimum + activité indispensable).
    public function test_conditions_de_validation_de_la_salle_sont_appliquees(): void
    {
        $service = app(RoomValidationService::class);

        // Score minimum : 8/10 requis, une tentative réussie à 5/10 ne suffit pas.
        $this->salle1->update(['scoreMinimumSalle' => 8, 'nbActivitesObligatoires' => 1]);
        Tentative::create([
            'idUtilisateur' => $this->etudiantA->idUtilisateur,
            'idDefi' => $this->defi1->idDefi,
            'dateDebutTentative' => now(),
            'scoreTentative' => 5,
            'statutTentative' => Tentative::STATUT_REUSSIE,
        ]);
        $this->assertFalse($service->evaluerConditionsSalle($this->etudiantA, $this->salle1->fresh())['validee']);

        // Meilleure tentative à 9/10 sur le même défi → score de salle suffisant.
        Tentative::create([
            'idUtilisateur' => $this->etudiantA->idUtilisateur,
            'idDefi' => $this->defi1->idDefi,
            'dateDebutTentative' => now(),
            'scoreTentative' => 9,
            'statutTentative' => Tentative::STATUT_REUSSIE,
        ]);
        $this->assertTrue($service->evaluerConditionsSalle($this->etudiantA, $this->salle1->fresh())['validee']);

        // Activité indispensable non réussie → salle non validée malgré le quota atteint.
        $defiSupp = $this->creerDefi($this->salle1, 'Défi indispensable', 1, Defi::TYPE_ENIGME);
        $this->salle1->update([
            'scoreMinimumSalle' => null,
            'nbActivitesObligatoires' => 1,
            'activitesIndispensablesJson' => [$defiSupp->idDefi],
        ]);
        $eval = $service->evaluerConditionsSalle($this->etudiantA, $this->salle1->fresh());
        $this->assertFalse($eval['validee']);
        $this->assertContains($defiSupp->idDefi, $eval['indispensablesManquants']);
    }

    // Interface admin : configuration des règles de validation d'une salle.
    public function test_admin_configure_les_regles_de_validation_de_la_salle(): void
    {
        Sanctum::actingAs($this->admin);

        $this->putJson("/api/admin/salles-jeu/{$this->salle1->idSalle}", [
            'scoreMinimumSalle' => 8,
            'nbActivitesObligatoires' => 1,
            'activitesIndispensablesJson' => [$this->defi1->idDefi],
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.scoreMinimumSalle', 8)
            ->assertJsonPath('data.nbActivitesObligatoires', 1);

        $this->assertDatabaseHas('salle_jeu', [
            'idSalle' => $this->salle1->idSalle,
            'scoreMinimumSalle' => 8,
            'nbActivitesObligatoires' => 1,
        ]);
    }

    // Configuration admin : impossible de réaffecter une salle déjà utilisée.
    public function test_admin_ne_peut_pas_reaffecter_une_salle_avec_progressions(): void
    {
        Sanctum::actingAs($this->etudiantA);
        $this->postJson("/api/etudiant/chapitres/{$this->chap1->idChapitre}/terminer")->assertStatus(200);
        $this->jouerDefi($this->defi1);

        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($this->admin);
        $this->putJson("/api/admin/salles-jeu/{$this->salle1->idSalle}", [
            'idChapitre' => $this->chap3->idChapitre,
            'typeSalle' => SalleJeu::TYPE_NIVEAU,
        ])->assertStatus(422);
    }

    // Interface admin : consultation des résultats par salle.
    public function test_admin_consulte_les_resultats_des_etudiants_par_salle(): void
    {
        Sanctum::actingAs($this->etudiantA);
        $this->postJson("/api/etudiant/chapitres/{$this->chap1->idChapitre}/terminer")->assertStatus(200);
        $this->jouerDefi($this->defi1);

        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($this->admin);

        $this->getJson("/api/admin/salles-jeu/{$this->salle1->idSalle}/progressions")
            ->assertStatus(200)
            ->assertJsonPath('data.resume.validees', 1)
            ->assertJsonPath('data.etudiants.0.idUtilisateur', $this->etudiantA->idUtilisateur);
    }
}
