<?php

namespace Tests\Feature\Etudiant;

use App\Models\AppartenanceGroupe;
use App\Models\Cours;
use App\Models\Defi;
use App\Models\EtapeParcours;
use App\Models\Groupe;
use App\Models\OptionReponse;
use App\Models\Parcours;
use App\Models\ProgressionChapitre;
use App\Models\ProgressionEtudiant;
use App\Models\QuestionDefi;
use App\Models\SalleJeu;
use App\Models\Tentative;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\CreatesPhase4Fixtures;
use Tests\TestCase;

/**
 * Tentatives pour les types générés par l'IA : ENIGME (QCM), question OUVERTE
 * (TEXTE corrigée par IA selon critères) et LIAISON (paires).
 */
class TentativeTypesTest extends TestCase
{
    use RefreshDatabase;
    use CreatesPhase4Fixtures;

    protected Utilisateur $admin;
    protected Utilisateur $etudiant;
    protected Utilisateur $autreEtudiant;
    protected Defi $defiEnigme;
    protected Defi $defiOuverte;
    protected QuestionDefi $questionOuverte;
    protected Defi $defiLiaison;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.agent_ai.account_id' => 'acct-test',
            'services.agent_ai.api_token' => 'tok-test',
            'services.agent_ai.model' => '@cf/test-model',
            'services.agent_ai.base_url' => 'https://api.cloudflare.com/client/v4',
            'services.agent_ai.timeout' => 10,
        ]);

        $this->admin = $this->phase4User(['role' => 'ADMIN']);
        $this->etudiant = $this->phase4User(['role' => 'ETUDIANT']);
        $this->autreEtudiant = $this->phase4User(['role' => 'ETUDIANT']);

        $cours = $this->phase4Course(['idUtilisateurCreateur' => $this->admin->idUtilisateur, 'statutCours' => 'PUBLIE']);
        $parcours = Parcours::create([
            'idCours' => $cours->idCours,
            'nomParcours' => 'Parcours Types',
            'statutParcours' => 'ACTIF',
        ]);
        $groupe = Groupe::create([
            'idCours' => $cours->idCours,
            'idParcours' => $parcours->idParcours,
            'nomGroupe' => 'Groupe Types',
            'statutGroupe' => 'ACTIF',
        ]);

        $salles = [];
        $chapitres = [];
        foreach ([1, 2, 3] as $ordre) {
            $chapitre = $this->phase4Chapter(['idCours' => $cours->idCours, 'ordreChapitre' => $ordre]);
            $chapitres[] = $chapitre;
            $salle = SalleJeu::create([
                'idChapitre' => $chapitre->idChapitre,
                'nomSalle' => "Salle {$ordre}",
                'ordreSalleJeu' => $ordre,
                'typeSalle' => 'NIVEAU',
            ]);
            EtapeParcours::create(['idParcours' => $parcours->idParcours, 'idSalle' => $salle->idSalle, 'ordreEtapeParcours' => $ordre]);
            $salles[] = $salle;
        }

        foreach ([$this->etudiant, $this->autreEtudiant] as $user) {
            AppartenanceGroupe::create([
                'idUtilisateur' => $user->idUtilisateur,
                'idGroupe' => $groupe->idGroupe,
                'dateDebutAppartenanceGroupe' => now(),
                'statutAppartenanceGroupe' => 'ACTIF',
            ]);
            foreach ($salles as $salle) {
                ProgressionEtudiant::create([
                    'idUtilisateur' => $user->idUtilisateur,
                    'idSalle' => $salle->idSalle,
                    'statutProgressionEtudiant' => 'DEBLOQUEE',
                    'dateDeblocage' => now(),
                    'sourceDeblocage' => ProgressionEtudiant::SOURCE_AUTOMATIQUE,
                ]);
            }
            // Tous les chapitres sont ouverts pour ce test de types de défis
            // (le parcours obligatoire est couvert par ChapitreSalleProgressionsObligatoiresTest).
            foreach ($chapitres as $chapitre) {
                ProgressionChapitre::create([
                    'idUtilisateur' => $user->idUtilisateur,
                    'idChapitre' => $chapitre->idChapitre,
                    'statutProgressionChapitre' => ProgressionChapitre::STATUT_DEBLOQUEE,
                    'dateDeblocage' => now(),
                    'sourceDeblocage' => 'AUTOMATIQUE',
                ]);
            }
        }

        // Défi ÉNIGME (questions QCM) — salle 1
        $this->defiEnigme = Defi::create([
            'idSalle' => $salles[0]->idSalle,
            'titreDefi' => 'Énigme des couches',
            'consigne' => 'Je suis au centre, brûlant : qui suis-je ?',
            'typeDefi' => 'ENIGME',
            'scoreMinimum' => 5,
            'contenuConfiguration' => [],
            'statutValidation' => 'VALIDE',
            'idUtilisateurValidateur' => $this->admin->idUtilisateur,
            'dateValidation' => now(),
        ]);
        $qEnigme = QuestionDefi::create([
            'idDefi' => $this->defiEnigme->idDefi,
            'enonceQuestionDefi' => 'Quelle couche est au centre de la Terre ?',
            'typeQuestionDefi' => 'QCM',
            'baremeQuestionDefi' => 10,
            'ordreQuestionDefi' => 1,
        ]);
        OptionReponse::create(['idQuestion' => $qEnigme->idQuestion, 'texteOptionReponse' => 'Le noyau', 'estCorrecteOptionReponse' => true]);
        OptionReponse::create(['idQuestion' => $qEnigme->idQuestion, 'texteOptionReponse' => 'La croute', 'estCorrecteOptionReponse' => false]);
        $this->defiEnigme->setRelation('questions', $qEnigme->questions ?? collect());

        // Défi OUVERTE (TEXTE + critères) — salle 2
        $this->defiOuverte = Defi::create([
            'idSalle' => $salles[1]->idSalle,
            'titreDefi' => 'Question ouverte',
            'consigne' => 'Explique la structure interne de la Terre.',
            'typeDefi' => 'AUTRE',
            'scoreMinimum' => 5,
            'contenuConfiguration' => ['format' => 'OUVERTE'],
            'statutValidation' => 'VALIDE',
            'idUtilisateurValidateur' => $this->admin->idUtilisateur,
            'dateValidation' => now(),
        ]);
        $this->questionOuverte = QuestionDefi::create([
            'idDefi' => $this->defiOuverte->idDefi,
            'enonceQuestionDefi' => 'Décris les trois couches de la Terre et leurs rôles.',
            'typeQuestionDefi' => 'TEXTE',
            'baremeQuestionDefi' => 10,
            'ordreQuestionDefi' => 1,
        ]);
        $this->defiOuverte->update(['contenuConfiguration' => [
            'format' => 'OUVERTE',
            'reponseAttendue' => [(string) $this->questionOuverte->idQuestion => 'Cite croute, manteau (2 900 km) et noyau fer-nickel.'],
        ]]);

        // Défi LIAISON (paires) — salle 3
        $this->defiLiaison = Defi::create([
            'idSalle' => $salles[2]->idSalle,
            'titreDefi' => 'Relie les couches',
            'consigne' => 'Relie chaque couche à sa caractéristique.',
            'typeDefi' => 'ASSOCIATION',
            'scoreMinimum' => 5,
            'contenuConfiguration' => ['paires' => [
                ['gauche' => 'Croute', 'droite' => 'Surface'],
                ['gauche' => 'Manteau', 'droite' => '2 900 km'],
            ]],
            'statutValidation' => 'VALIDE',
            'idUtilisateurValidateur' => $this->admin->idUtilisateur,
            'dateValidation' => now(),
        ]);
        QuestionDefi::create([
            'idDefi' => $this->defiLiaison->idDefi,
            'enonceQuestionDefi' => 'Relie chaque couche à sa caractéristique.',
            'typeQuestionDefi' => 'ASSOCIATION',
            'baremeQuestionDefi' => 10,
            'ordreQuestionDefi' => 1,
        ]);
    }

    private function fakeCorrectionIA(bool $estCorrecte): void
    {
        Http::fake([
            'api.cloudflare.com/*' => Http::response([
                'choices' => [['message' => ['content' => json_encode([
                    'estCorrecte' => $estCorrecte,
                    'justification' => 'Critères vérifiés.',
                ])], 'finish_reason' => 'stop']],
            ], 200),
        ]);
    }

    private function demarrerEtRepondre(Utilisateur $user, Defi $defi, array $reponse): Tentative
    {
        $start = $this->actingAs($user, 'sanctum')->postJson("/api/etudiant/defis/{$defi->idDefi}/start", []);
        $start->assertStatus(200);
        $idTentative = $start->json('data.idTentative') ?? $start->json('data.tentative.idTentative') ?? $start->json('idTentative');
        $this->assertNotNull($idTentative, 'idTentative introuvable dans la réponse start: '.$start->getContent());

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/etudiant/tentatives/{$idTentative}/reponses", $reponse)
            ->assertStatus(201);

        $submit = $this->actingAs($user, 'sanctum')->postJson("/api/etudiant/tentatives/{$idTentative}/submit", []);
        $submit->assertStatus(200);

        return Tentative::findOrFail($idTentative);
    }

    public function test_enigme_defi_accepts_qcm_answers(): void
    {
        $question = $this->defiEnigme->questions()->first();
        $bonne = $question->options()->where('estCorrecteOptionReponse', true)->first();

        $tentative = $this->demarrerEtRepondre($this->etudiant, $this->defiEnigme, [
            'idQuestion' => $question->idQuestion,
            'idOption' => $bonne->idOption,
            'contenuReponseEtudiant' => null,
        ]);

        $this->assertSame(Tentative::STATUT_REUSSIE, $tentative->fresh()->statutTentative);
    }

    public function test_open_question_is_corrected_by_ai_against_criteria(): void
    {
        $this->fakeCorrectionIA(true);

        $tentative = $this->demarrerEtRepondre($this->etudiant, $this->defiOuverte, [
            'idQuestion' => $this->questionOuverte->idQuestion,
            'idOption' => null,
            'contenuReponseEtudiant' => 'La Terre a trois couches : la croute, le manteau de 2 900 km et le noyau de fer-nickel.',
        ]);

        $tentative->refresh();
        $this->assertSame(Tentative::STATUT_REUSSIE, $tentative->statutTentative);
        $this->assertSame(10.0, (float) $tentative->scoreTentative);
        Http::assertSent(fn ($request): bool => str_contains($request->url(), '/ai/v1/chat/completions'));
    }

    public function test_open_question_rejected_by_ai_scores_zero(): void
    {
        $this->fakeCorrectionIA(false);

        $tentative = $this->demarrerEtRepondre($this->autreEtudiant, $this->defiOuverte, [
            'idQuestion' => $this->questionOuverte->idQuestion,
            'idOption' => null,
            'contenuReponseEtudiant' => 'La Terre est plate.',
        ]);

        $this->assertSame(Tentative::STATUT_ECHOUEE, $tentative->fresh()->statutTentative);
    }

    public function test_liaison_defi_scores_complete_mapping_only(): void
    {
        $question = QuestionDefi::where('idDefi', $this->defiLiaison->idDefi)->first();

        $ok = $this->demarrerEtRepondre($this->etudiant, $this->defiLiaison, [
            'idQuestion' => $question->idQuestion,
            'idOption' => null,
            'contenuReponseEtudiant' => json_encode(['Croute' => 'Surface', 'Manteau' => '2 900 km']),
        ]);
        $this->assertSame(Tentative::STATUT_REUSSIE, $ok->fresh()->statutTentative);

        $ko = $this->demarrerEtRepondre($this->autreEtudiant, $this->defiLiaison, [
            'idQuestion' => $question->idQuestion,
            'idOption' => null,
            'contenuReponseEtudiant' => json_encode(['Croute' => '2 900 km', 'Manteau' => 'Surface']),
        ]);
        $this->assertSame(Tentative::STATUT_ECHOUEE, $ko->fresh()->statutTentative);
    }
}
