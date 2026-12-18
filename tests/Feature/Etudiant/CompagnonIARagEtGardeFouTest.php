<?php

namespace Tests\Feature\Etudiant;

use App\Models\AppartenanceGroupe;
use App\Models\Chapitre;
use App\Models\ChoixPersonnage;
use App\Models\Cours;
use App\Models\Defi;
use App\Models\Groupe;
use App\Models\OptionReponse;
use App\Models\Parcours;
use App\Models\PersonnageIA;
use App\Models\QuestionDefi;
use App\Models\SalleJeu;
use App\Models\Tentative;
use App\Models\Utilisateur;
use App\Services\AI\AIServiceInterface;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Compagnon IA : contexte de salle, ancrage RAG local, historique récent,
 * garde-fou anti-révélation avant essai et clôture.
 */
class CompagnonIARagEtGardeFouTest extends TestCase
{
    private Utilisateur $etudiant;
    private Chapitre $chapitre;
    private SalleJeu $salle;
    private Defi $defi;
    private object $aiFake;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.rag.base_url' => 'http://rag.internal:8010',
            'services.rag.token' => 'test-rag-secret',
            'services.rag.timeout' => 3,
            'services.ai.api_key' => 'test-ai',
        ]);

        Http::fake(function (ClientRequest $request) {
            if (str_contains($request->url(), '/v1/search')) {
                $data = $request->data();

                return Http::response([
                    'request_id' => $data['request_id'] ?? 'req-test',
                    'embedding_model' => 'bge-m3',
                    'sources' => [[
                        'document_id' => 'chapter:'.($data['chapter_id'] ?? 1),
                        'course_id' => $data['allowed_course_ids'][0] ?? 1,
                        'group_ids' => $data['allowed_group_ids'] ?? [1],
                        'title' => 'Chapitre mémoire',
                        'document_type' => 'CHAPITRE',
                        'chunk_id' => 'chunk-1',
                        'excerpt' => 'La mémoire cache accélère les accès aux données fréquemment utilisées.',
                        'score' => 0.88,
                        'chapter_id' => $data['chapter_id'] ?? 1,
                    ]],
                ]);
            }

            return Http::response([]);
        });

        $admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin', 'prenomUtilisateur' => 'Prof', 'email' => 'admin.compagnon@questlearn.test',
            'motDePasse' => 'Password123!', 'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1, 'statutCompte' => Utilisateur::STATUT_VALIDE,
        ]);
        $this->etudiant = Utilisateur::create([
            'nomUtilisateur' => 'Etudiant', 'prenomUtilisateur' => 'Test', 'email' => 'etudiant.compagnon@questlearn.test',
            'motDePasse' => 'Password123!', 'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1, 'statutCompte' => Utilisateur::STATUT_VALIDE,
        ]);

        $cours = Cours::create([
            'idUtilisateurCreateur' => $admin->idUtilisateur,
            'titreCours' => 'Cours Compagnon', 'statutCours' => Cours::STATUT_PUBLIE,
        ]);
        $this->chapitre = Chapitre::create([
            'idCours' => $cours->idCours, 'titreChapitre' => 'Architecture mémoire',
            'ordreChapitre' => 1, 'statutPublication' => Chapitre::STATUT_PUBLIE,
        ]);
        $this->salle = SalleJeu::create([
            'idChapitre' => $this->chapitre->idChapitre, 'nomSalle' => 'Salle mémoire',
            'ordreSalleJeu' => 1, 'typeSalle' => SalleJeu::TYPE_NIVEAU,
        ]);

        $parcours = Parcours::create(['idCours' => $cours->idCours, 'nomParcours' => 'Parcours compagnon', 'statutParcours' => Parcours::STATUT_ACTIF]);
        \App\Models\EtapeParcours::create(['idParcours' => $parcours->idParcours, 'idSalle' => $this->salle->idSalle, 'ordreEtapeParcours' => 1]);
        $groupe = Groupe::create(['idCours' => $cours->idCours, 'idParcours' => $parcours->idParcours, 'nomGroupe' => 'Groupe compagnon', 'statutGroupe' => Groupe::STATUT_ACTIF]);
        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur, 'idGroupe' => $groupe->idGroupe,
            'dateDebutAppartenanceGroupe' => now(), 'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);

        $personnage = PersonnageIA::create([
            'nomPersonnageIA' => 'Ada', 'typePersonnage' => PersonnageIA::TYPE_FEMININ,
            'descriptionPersonnageIA' => 'Guide bienveillante.', 'imagePersonnage' => 'personnages/ada.png',
        ]);
        ChoixPersonnage::create(['idUtilisateur' => $this->etudiant->idUtilisateur, 'idPersonnage' => $personnage->idPersonnage]);
        $this->etudiant->update(['dateChoixPersonnage' => now()]);

        $this->defi = Defi::create([
            'idSalle' => $this->salle->idSalle, 'idUtilisateurValidateur' => $admin->idUtilisateur,
            'titreDefi' => 'Défi cache', 'consigne' => 'Où est stockée la mémoire cache ?',
            'typeDefi' => Defi::TYPE_QCM, 'contenuConfiguration' => [], 'scoreMinimum' => 5,
            'statutValidation' => Defi::STATUT_VALIDE, 'dateValidation' => now(),
        ]);
        $question = QuestionDefi::create([
            'idDefi' => $this->defi->idDefi, 'enonceQuestionDefi' => 'Où est la mémoire cache ?',
            'typeQuestionDefi' => QuestionDefi::TYPE_QCM, 'baremeQuestionDefi' => 10, 'ordreQuestionDefi' => 1,
            'explicationReponse' => 'La cache est proche du processeur.',
            'notionLiee' => 'Hiérarchie mémoire',
        ]);
        OptionReponse::create(['idQuestion' => $question->idQuestion, 'texteOptionReponse' => 'Près du processeur', 'estCorrecteOptionReponse' => true]);
        OptionReponse::create(['idQuestion' => $question->idQuestion, 'texteOptionReponse' => 'Sur le disque dur', 'estCorrecteOptionReponse' => false]);

        $this->aiFake = new class implements AIServiceInterface {
            public array $prompts = [];
            public array $historiques = [];
            public string $reponse = 'Près du processeur';

            public function generateResponse(string $systemPrompt, array $messages, array $options = []): string
            {
                $this->prompts[] = $systemPrompt;
                $this->historiques[] = $messages;

                return $this->reponse;
            }
        };
        $this->app->instance(AIServiceInterface::class, $this->aiFake);
    }

    private function demarrerConversation(): int
    {
        Sanctum::actingAs($this->etudiant);
        $response = $this->postJson('/api/etudiant/ai/companion-chat', ['idSalle' => $this->salle->idSalle])
            ->assertStatus(201)
            ->assertJsonPath('data.idSalle', $this->salle->idSalle)
            ->assertJsonPath('data.idChapitre', null);

        return (int) $response->json('data.idConversation');
    }

    public function test_compagnon_utilise_le_rag_et_ne_revele_pas_la_solution_avant_essai(): void
    {
        $idConversation = $this->demarrerConversation();

        $reponse = $this->postJson("/api/etudiant/ai/companion-conversations/{$idConversation}/messages", [
            'message' => 'Peux-tu me rappeler comment fonctionne la mémoire cache ?',
            'idDefi' => $this->defi->idDefi,
        ])->assertStatus(200);

        // RAG appelé et contexte de salle présent dans le prompt.
        Http::assertSent(fn (ClientRequest $request) => str_contains($request->url(), '/v1/search'));
        $prompt = $this->aiFake->prompts[0];
        $this->assertStringContainsString('MISSION ACTUELLE DU JOUEUR', $prompt);
        $this->assertStringContainsString('EXTRAITS DU COURS (RAG LOCAL)', $prompt);

        // Le modèle a tenté de donner la bonne réponse : elle est remplacée.
        $this->assertStringContainsString('Je ne te donne pas la solution', (string) $reponse->json('data.aiMessage.contenuMessageIA'));

        // Après un premier essai, la réponse pédagogique du modèle est conservée.
        Tentative::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idDefi' => $this->defi->idDefi,
            'dateDebutTentative' => now(),
            'scoreTentative' => 0,
            'statutTentative' => Tentative::STATUT_ECHOUEE,
        ]);

        $this->postJson("/api/etudiant/ai/companion-conversations/{$idConversation}/messages", [
            'message' => 'Explique-moi ma réponse.',
            'idDefi' => $this->defi->idDefi,
            'niveauIndice' => 2,
        ])->assertStatus(200)
            ->assertJsonPath('data.aiMessage.contenuMessageIA', 'Près du processeur');
    }

    public function test_historique_recent_limite_et_cloture_de_conversation(): void
    {
        $idConversation = $this->demarrerConversation();

        for ($i = 1; $i <= 12; $i++) {
            $this->postJson("/api/etudiant/ai/companion-conversations/{$idConversation}/messages", [
                'message' => "Message {$i}",
            ])->assertStatus(200);
        }

        $dernierHistorique = $this->aiFake->historiques[11];
        $this->assertLessThanOrEqual(10, count($dernierHistorique));
        $this->assertSame('user', $dernierHistorique[array_key_last($dernierHistorique)]['role']);
        $this->assertSame('Message 12', $dernierHistorique[array_key_last($dernierHistorique)]['content']);

        $this->postJson("/api/etudiant/ai/companion-conversations/{$idConversation}/close")->assertStatus(200);
        $this->postJson("/api/etudiant/ai/companion-conversations/{$idConversation}/messages", [
            'message' => 'Encore ?',
        ])->assertStatus(422);
    }
}
