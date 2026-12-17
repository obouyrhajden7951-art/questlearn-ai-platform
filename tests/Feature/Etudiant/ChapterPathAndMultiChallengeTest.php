<?php

namespace Tests\Feature\Etudiant;

use App\Models\AppartenanceGroupe;
use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Defi;
use App\Models\EtapeParcours;
use App\Models\EvaluationChapitre;
use App\Models\Groupe;
use App\Models\Indice;
use App\Models\Lecon;
use App\Models\OptionReponse;
use App\Models\Parcours;
use App\Models\QuestionDefi;
use App\Models\SalleJeu;
use App\Models\TransactionEtoile;
use App\Models\Utilisateur;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ChapterPathAndMultiChallengeTest extends TestCase
{
    private Utilisateur $admin;
    private Utilisateur $student;
    private Cours $cours;
    private Chapitre $chap1;
    private Chapitre $chap2;
    private Lecon $lecon1;
    private SalleJeu $salle1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Prof',
            'prenomUtilisateur' => 'Admin',
            'email' => 'admin.path@questlearn.test',
            'motDePasse' => 'Password123!',
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
            'statutCompte' => Utilisateur::STATUT_VALIDE,
        ]);

        $this->student = Utilisateur::create([
            'nomUtilisateur' => 'Idrissi',
            'prenomUtilisateur' => 'Youssef',
            'email' => 'youssef.path@questlearn.test',
            'motDePasse' => 'Password123!',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
            'statutCompte' => Utilisateur::STATUT_VALIDE,
        ]);

        TransactionEtoile::create([
            'idUtilisateur' => $this->student->idUtilisateur,
            'typeTransaction' => TransactionEtoile::TYPE_GAIN,
            'nombre' => 5,
            'motif' => 'Capital initial test',
        ]);

        $this->cours = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Architecture Web & Sécurité',
            'descriptionCours' => 'Cours complet test parcours',
            'statutCours' => Cours::STATUT_PUBLIE,
        ]);

        $this->chap1 = Chapitre::create([
            'idCours' => $this->cours->idCours,
            'titreChapitre' => 'Chapitre 1 : Fondamentaux HTTP',
            'ordreChapitre' => 1,
            'statutPublication' => Chapitre::STATUT_PUBLIE,
        ]);

        $this->chap2 = Chapitre::create([
            'idCours' => $this->cours->idCours,
            'titreChapitre' => 'Chapitre 2 : Auth & Sessions',
            'ordreChapitre' => 2,
            'statutPublication' => Chapitre::STATUT_PUBLIE,
        ]);

        $this->lecon1 = Lecon::create([
            'idChapitre' => $this->chap1->idChapitre,
            'titreLecon' => 'Verbes et statuts HTTP',
            'contenuLecon' => 'Contenu sur GET, POST, 200, 403.',
            'ordreLecon' => 1,
            'statutPublication' => Lecon::STATUT_PUBLIE,
        ]);

        EvaluationChapitre::create([
            'idChapitre' => $this->chap1->idChapitre,
            'titreEvaluation' => 'Contrôle Chapitre 1',
            'scoreMinimum' => 5.0,
            'dureeEstimeeMinutes' => 10,
            'estPubliee' => true,
            'questionsJson' => [
                [
                    'id' => 'q1',
                    'enonce' => 'Quel code signifie Accès refusé ?',
                    'type' => 'QCM',
                    'bareme' => 2,
                    'options' => [
                        ['id' => 'a', 'texte' => '403', 'estCorrecte' => true],
                        ['id' => 'b', 'texte' => '200', 'estCorrecte' => false],
                    ],
                ],
            ],
        ]);

        $this->salle1 = SalleJeu::create([
            'idChapitre' => $this->chap1->idChapitre,
            'nomSalle' => 'Crypte HTTP',
            'ordreSalleJeu' => 1,
            'typeSalle' => SalleJeu::TYPE_NIVEAU,
        ]);

        $salle2 = SalleJeu::create([
            'idChapitre' => $this->chap2->idChapitre,
            'nomSalle' => 'Bastion Auth',
            'ordreSalleJeu' => 2,
            'typeSalle' => SalleJeu::TYPE_NIVEAU,
        ]);

        $parcours = Parcours::create([
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Parcours Principal',
            'statutParcours' => Parcours::STATUT_ACTIF,
        ]);

        EtapeParcours::create(['idParcours' => $parcours->idParcours, 'idSalle' => $this->salle1->idSalle, 'ordreEtapeParcours' => 1]);
        EtapeParcours::create(['idParcours' => $parcours->idParcours, 'idSalle' => $salle2->idSalle, 'ordreEtapeParcours' => 2]);

        $groupe = Groupe::create([
            'idCours' => $this->cours->idCours,
            'idParcours' => $parcours->idParcours,
            'nomGroupe' => 'Cohorte Alpha',
            'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);

        AppartenanceGroupe::create([
            'idUtilisateur' => $this->student->idUtilisateur,
            'idGroupe' => $groupe->idGroupe,
            'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);
    }

    public function test_chapter_progression_blocks_chapter_2_and_escape_game_until_prerequisites_met_then_unlocks_sequentially(): void
    {
        Sanctum::actingAs($this->student);

        // 1. Chapitre 2 verrouillé côté serveur tant que Chapitre 1 n'est pas terminé
        $this->getJson("/api/etudiant/chapitres/{$this->chap2->idChapitre}")
            ->assertStatus(403);

        // 2. Escape Game Chapitre 1 verrouillé avant leçon et évaluation
        $this->getJson("/api/etudiant/chapitres/{$this->chap1->idChapitre}/escape-game")
            ->assertStatus(403);

        // 3. Créer un défi QCM validé dans Salle 1
        $defi = Defi::create([
            'idSalle' => $this->salle1->idSalle,
            'idUtilisateurValidateur' => $this->admin->idUtilisateur,
            'titreDefi' => 'Défi Codes HTTP',
            'consigne' => 'Réponds correctement',
            'typeDefi' => Defi::TYPE_QCM,
            'contenuConfiguration' => [],
            'scoreMinimum' => 5.0,
            'statutValidation' => Defi::STATUT_VALIDE,
            'dateValidation' => now(),
        ]);

        $q = QuestionDefi::create([
            'idDefi' => $defi->idDefi,
            'enonceQuestionDefi' => 'HTTP est sans état ?',
            'typeQuestionDefi' => QuestionDefi::TYPE_QCM,
            'baremeQuestionDefi' => 10,
            'ordreQuestionDefi' => 1,
        ]);
        $optTrue = OptionReponse::create(['idQuestion' => $q->idQuestion, 'texteOptionReponse' => 'Oui', 'estCorrecteOptionReponse' => true]);
        OptionReponse::create(['idQuestion' => $q->idQuestion, 'texteOptionReponse' => 'Non', 'estCorrecteOptionReponse' => false]);

        Indice::create(['idDefi' => $defi->idDefi, 'contenuIndice' => 'Indice 1 HTTP', 'ordreIndice' => 1]);

        // 4. Terminer la leçon 1
        $this->postJson("/api/etudiant/lecons/{$this->lecon1->idLecon}/progression", [
            'statutLecon' => 'TERMINEE',
            'pourcentage' => 100,
        ])->assertStatus(200);

        // Escape Game toujours bloqué avant évaluation
        $this->getJson("/api/etudiant/chapitres/{$this->chap1->idChapitre}/escape-game")
            ->assertStatus(403);

        // 5. Réussir l'évaluation du Chapitre 1
        $this->postJson("/api/etudiant/chapitres/{$this->chap1->idChapitre}/evaluation/soumettre", [
            'reponses' => [
                ['questionId' => 'q1', 'optionId' => 'a'],
            ],
        ])->assertStatus(200)
            ->assertJsonPath('data.resultat.estReussi', true)
            ->assertJsonPath('data.progressionChapitre.escapeGameDebloque', true);

        // 6. Accéder à l'Escape Game Chapitre 1
        $this->getJson("/api/etudiant/chapitres/{$this->chap1->idChapitre}/escape-game")
            ->assertStatus(200)
            ->assertJsonPath('data.salle.idSalle', $this->salle1->idSalle);

        // 7. Démarrer + utiliser indice + répondre juste + soumettre (et vérifier blocage double soumission)
        $start = $this->postJson("/api/etudiant/defis/{$defi->idDefi}/start")->assertStatus(200);
        $tentativeId = $start->json('data.idTentative');

        $this->postJson("/api/etudiant/tentatives/{$tentativeId}/reponses", [
            'idQuestion' => $q->idQuestion,
            'idOption' => $optTrue->idOption,
        ])->assertStatus(201);

        $this->postJson("/api/etudiant/tentatives/{$tentativeId}/submit")
            ->assertStatus(200)
            ->assertJsonPath('data.statutTentative', 'REUSSIE');

        // Anti-double soumission (tentative déjà clôturée -> 422)
        $this->postJson("/api/etudiant/tentatives/{$tentativeId}/submit")
            ->assertStatus(422);

        // 8. Le Chapitre 2 est désormais débloqué côté serveur !
        $this->getJson("/api/etudiant/chapitres/{$this->chap2->idChapitre}")
            ->assertStatus(200)
            ->assertJsonPath('chapitre.idChapitre', $this->chap2->idChapitre);
    }

    public function test_all_escape_game_challenge_types_are_corrected_strictly_on_server(): void
    {
        Sanctum::actingAs($this->student);

        // Débloquer salle 1 proprement via leçon + éval
        $this->postJson("/api/etudiant/lecons/{$this->lecon1->idLecon}/progression", ['statutLecon' => 'TERMINEE', 'pourcentage' => 100]);
        $this->postJson("/api/etudiant/chapitres/{$this->chap1->idChapitre}/evaluation/soumettre", [
            'reponses' => [['questionId' => 'q1', 'optionId' => 'a']],
        ])->assertStatus(200);

        // Préparer les 3 types de défis dans la salle avant de jouer (sinon la salle se termine après le 1er)
        $defiOuvert = Defi::create([
            'idSalle' => $this->salle1->idSalle,
            'idUtilisateurValidateur' => $this->admin->idUtilisateur,
            'titreDefi' => 'Synthèse REST',
            'consigne' => 'Explique REST',
            'typeDefi' => Defi::TYPE_OUVERT,
            'contenuConfiguration' => [],
            'scoreMinimum' => 5.0,
            'statutValidation' => Defi::STATUT_VALIDE,
            'dateValidation' => now(),
        ]);
        $qOuvert = QuestionDefi::create([
            'idDefi' => $defiOuvert->idDefi,
            'enonceQuestionDefi' => 'Quels sont deux principes REST ?',
            'typeQuestionDefi' => QuestionDefi::TYPE_TEXTE,
            'baremeQuestionDefi' => 10,
            'ordreQuestionDefi' => 1,
            'criteresCorrection' => [
                'motsCles' => ['stateless', 'ressource'],
                'longueurMinimale' => 15,
                'ratioMinimum' => 0.5,
            ],
        ]);

        $defiAssoc = Defi::create([
            'idSalle' => $this->salle1->idSalle,
            'idUtilisateurValidateur' => $this->admin->idUtilisateur,
            'titreDefi' => 'Paires HTTP',
            'consigne' => 'Associe chaque code',
            'typeDefi' => Defi::TYPE_ASSOCIATION,
            'contenuConfiguration' => [
                'paires' => [
                    ['gauche' => '200', 'droite' => 'OK'],
                    ['gauche' => '404', 'droite' => 'Not Found'],
                ],
            ],
            'scoreMinimum' => 5.0,
            'statutValidation' => Defi::STATUT_VALIDE,
            'dateValidation' => now(),
        ]);
        $qAssoc = QuestionDefi::create([
            'idDefi' => $defiAssoc->idDefi,
            'enonceQuestionDefi' => 'Relier code et sens',
            'typeQuestionDefi' => QuestionDefi::TYPE_ASSOCIATION,
            'baremeQuestionDefi' => 10,
            'ordreQuestionDefi' => 1,
            'criteresCorrection' => [
                'paires' => [
                    ['gauche' => '200', 'droite' => 'OK'],
                    ['gauche' => '404', 'droite' => 'Not Found'],
                ],
            ],
        ]);

        $defiCode = Defi::create([
            'idSalle' => $this->salle1->idSalle,
            'idUtilisateurValidateur' => $this->admin->idUtilisateur,
            'titreDefi' => 'Fix Auth Middleware',
            'consigne' => 'Corriger la vérification',
            'typeDefi' => Defi::TYPE_DEBUG,
            'contenuConfiguration' => ['codeInitial' => 'if ($user->active = false) return false;'],
            'scoreMinimum' => 5.0,
            'statutValidation' => Defi::STATUT_VALIDE,
            'dateValidation' => now(),
        ]);
        $qCode = QuestionDefi::create([
            'idDefi' => $defiCode->idDefi,
            'enonceQuestionDefi' => 'Corriger l’opérateur d’égalité',
            'typeQuestionDefi' => QuestionDefi::TYPE_DEBUG,
            'baremeQuestionDefi' => 10,
            'ordreQuestionDefi' => 1,
            'langageCode' => 'php',
            'codeInitial' => 'if ($user->active = false) return false;',
            'casTests' => [
                ['contient' => '=== false', 'neContientPas' => 'active = false'],
            ],
        ]);

        // A. Question ouverte avec critères explicites : tentative 1 avec texte hors-sujet -> échoue
        $tBad = $this->postJson("/api/etudiant/defis/{$defiOuvert->idDefi}/start")->assertStatus(200)->json('data.idTentative');
        $this->postJson("/api/etudiant/tentatives/{$tBad}/reponses", [
            'idQuestion' => $qOuvert->idQuestion,
            'contenuReponseEtudiant' => 'Ceci est une phrase quelconque sans aucun terme.',
        ])->assertStatus(201);
        $this->postJson("/api/etudiant/tentatives/{$tBad}/submit")
            ->assertStatus(200)
            ->assertJsonPath('data.statutTentative', 'ECHOUEE');

        // Tentative 2 avec critères satisfaits -> réussit
        $tGood = $this->postJson("/api/etudiant/defis/{$defiOuvert->idDefi}/start")->assertStatus(200)->json('data.idTentative');
        $this->postJson("/api/etudiant/tentatives/{$tGood}/reponses", [
            'idQuestion' => $qOuvert->idQuestion,
            'contenuReponseEtudiant' => 'Une API REST est stateless et manipule chaque ressource par URI.',
        ])->assertStatus(201);
        $this->postJson("/api/etudiant/tentatives/{$tGood}/submit")
            ->assertStatus(200)
            ->assertJsonPath('data.statutTentative', 'REUSSIE');

        // B. Jeu d'association
        $tAssoc = $this->postJson("/api/etudiant/defis/{$defiAssoc->idDefi}/start")->assertStatus(200)->json('data.idTentative');
        $this->postJson("/api/etudiant/tentatives/{$tAssoc}/reponses", [
            'idQuestion' => $qAssoc->idQuestion,
            'contenuReponseEtudiant' => json_encode(['paires' => [
                ['gauche' => '200', 'droite' => 'OK'],
                ['gauche' => '404', 'droite' => 'Not Found'],
            ]]),
        ])->assertStatus(201);
        $this->postJson("/api/etudiant/tentatives/{$tAssoc}/submit")
            ->assertStatus(200)
            ->assertJsonPath('data.statutTentative', 'REUSSIE');

        // C. Debug Code challenge
        $tCode = $this->postJson("/api/etudiant/defis/{$defiCode->idDefi}/start")->assertStatus(200)->json('data.idTentative');
        $this->postJson("/api/etudiant/tentatives/{$tCode}/reponses", [
            'idQuestion' => $qCode->idQuestion,
            'contenuReponseEtudiant' => 'if ($user->active === false) return false;',
        ])->assertStatus(201);
        $this->postJson("/api/etudiant/tentatives/{$tCode}/submit")
            ->assertStatus(200)
            ->assertJsonPath('data.statutTentative', 'REUSSIE');
    }
}
