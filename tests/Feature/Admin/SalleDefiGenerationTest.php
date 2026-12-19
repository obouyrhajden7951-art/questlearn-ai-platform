<?php

namespace Tests\Feature\Admin;

use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Defi;
use App\Models\SalleJeu;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Génération IA Cloudflare de plusieurs défis (QCM/ÉNIGME) pour une salle de
 * chapitre, persistés en brouillons A_VALIDER. Fournisseur simulé (Http::fake).
 */
class SalleDefiGenerationTest extends TestCase
{
    private Utilisateur $admin;
    private Utilisateur $etudiant;
    private SalleJeu $salle;
    private SalleJeu $salleTestFinal;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.agent_ai.account_id' => 'acct-test',
            'services.agent_ai.api_token' => 'tok-test',
            'services.agent_ai.model' => '@cf/test-model',
            'services.agent_ai.base_url' => 'https://api.cloudflare.com/client/v4',
        ]);

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin',
            'prenomUtilisateur' => 'Salles',
            'email' => 'admin.salles@questlearn.ai',
            'motDePasse' => 'AdminSecret123',
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);

        $this->etudiant = Utilisateur::create([
            'nomUtilisateur' => 'Etudiant',
            'prenomUtilisateur' => 'Salles',
            'email' => 'etudiant.salles@questlearn.ai',
            'motDePasse' => 'StudentSecret123',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        $cours = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Cours Volcans Salles',
            'descriptionCours' => 'Cours de volcanologie',
            'statutCours' => Cours::STATUT_PUBLIE,
        ]);

        $chapitre = Chapitre::create([
            'idCours' => $cours->idCours,
            'titreChapitre' => 'La structure de la Terre',
            'descriptionChapitre' => 'La Terre compte trois couches principales : la croute, le manteau de 2 900 kilomètres et le noyau de fer et de nickel.',
            'ordreChapitre' => 1,
        ]);

        $this->salle = SalleJeu::create([
            'idChapitre' => $chapitre->idChapitre,
            'nomSalle' => 'Salle du manteau',
            'descriptionSalleJeu' => 'Salle de défi du chapitre 1',
            'ordreSalleJeu' => 1,
            'typeSalle' => SalleJeu::TYPE_NIVEAU,
        ]);

        $this->salleTestFinal = SalleJeu::create([
            'idChapitre' => null,
            'nomSalle' => 'Salle test final',
            'descriptionSalleJeu' => 'Évaluation finale',
            'ordreSalleJeu' => 99,
            'typeSalle' => SalleJeu::TYPE_TEST_FINAL,
        ]);
    }

    private function fakeCloudflare(array $defis): void
    {
        Http::fake([
            'api.cloudflare.com/*' => Http::response([
                'choices' => [['message' => ['content' => json_encode($defis)], 'finish_reason' => 'stop']],
                'model' => '@cf/test-model',
            ], 200),
        ]);
    }

    private function validDefisPayload(): array
    {
        return [
            [
                'titreDefi' => 'Les trois couches',
                'consigne' => 'Réponds aux questions sur la structure de la Terre.',
                'typeDefi' => 'QCM',
                'questions' => [
                    ['enonceQuestionDefi' => 'Combien de couches principales compte la Terre ?', 'typeQuestionDefi' => 'QCM', 'options' => [
                        ['texteOptionReponse' => 'Trois', 'estCorrecteOptionReponse' => true],
                        ['texteOptionReponse' => 'Deux', 'estCorrecteOptionReponse' => false],
                        ['texteOptionReponse' => 'Cinq', 'estCorrecteOptionReponse' => false],
                        ['texteOptionReponse' => 'Une', 'estCorrecteOptionReponse' => false],
                    ]],
                    ['enonceQuestionDefi' => 'Quelle est l’épaisseur du manteau ?', 'typeQuestionDefi' => 'QCM', 'options' => [
                        ['texteOptionReponse' => '100 km', 'estCorrecteOptionReponse' => false],
                        ['texteOptionReponse' => '2 900 km', 'estCorrecteOptionReponse' => true],
                    ]],
                ],
            ],
            [
                'titreDefi' => 'Énigme du noyau',
                'consigne' => 'Je suis au centre, brûlant, fait de fer : qui suis-je ?',
                'typeDefi' => 'ENIGME',
                'questions' => [
                    ['enonceQuestionDefi' => 'Quelle couche est au centre de la Terre ?', 'typeQuestionDefi' => 'QCM', 'options' => [
                        ['texteOptionReponse' => 'Le noyau', 'estCorrecteOptionReponse' => true],
                        ['texteOptionReponse' => 'La croute', 'estCorrecteOptionReponse' => false],
                    ]],
                ],
            ],
        ];
    }

    public function test_admin_generates_multiple_defi_drafts_for_a_salle(): void
    {
        $this->fakeCloudflare($this->validDefisPayload());

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/salles-jeu/{$this->salle->idSalle}/generate-defis", [
                'types' => ['QCM', 'ENIGME'],
                'nombreDefis' => 2,
                'difficulte' => 'MOYENNE',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('salleId', $this->salle->idSalle)
            ->assertJsonPath('source', 'cloudflare:@cf/test-model')
            ->assertJsonCount(2, 'defis')
            ->assertJsonCount(0, 'errors');

        $this->assertSame(2, Defi::where('idSalle', $this->salle->idSalle)->count());
        $this->assertSame(2, Defi::where('idSalle', $this->salle->idSalle)->where('statutValidation', Defi::STATUT_A_VALIDER)->count());
        $this->assertDatabaseHas('defi', ['titreDefi' => 'Les trois couches', 'typeDefi' => 'QCM']);
        $this->assertDatabaseHas('defi', ['titreDefi' => 'Énigme du noyau', 'typeDefi' => 'ENIGME']);
        $this->assertSame(3, \App\Models\QuestionDefi::whereIn('idDefi', Defi::pluck('idDefi'))->count());
    }

    public function test_invalid_generated_defi_is_skipped_with_error(): void
    {
        $payload = $this->validDefisPayload();
        $payload[1]['questions'][0]['options'][0]['estCorrecteOptionReponse'] = false; // plus aucune bonne réponse
        $this->fakeCloudflare($payload);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/salles-jeu/{$this->salle->idSalle}/generate-defis", ['types' => ['QCM', 'ENIGME']]);

        $response->assertStatus(200)->assertJsonCount(1, 'defis');
        $this->assertNotEmpty($response->json('errors'));
        $this->assertSame(1, Defi::where('idSalle', $this->salle->idSalle)->count());
    }

    public function test_generation_on_final_test_salle_returns_422(): void
    {
        $this->fakeCloudflare($this->validDefisPayload());

        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/salles-jeu/{$this->salleTestFinal->idSalle}/generate-defis", [])
            ->assertStatus(422);
    }

    public function test_generation_without_configuration_returns_503(): void
    {
        config(['services.agent_ai.account_id' => '']);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/salles-jeu/{$this->salle->idSalle}/generate-defis", []);

        $response->assertStatus(503)
            ->assertJsonPath('message', fn ($message): bool => str_contains((string) $message, 'pas configurée'));
        $this->assertSame(0, Defi::where('idSalle', $this->salle->idSalle)->count());
    }

    public function test_student_cannot_generate_defis(): void
    {
        $this->fakeCloudflare($this->validDefisPayload());

        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/admin/salles-jeu/{$this->salle->idSalle}/generate-defis", [])
            ->assertStatus(403);
    }
}
