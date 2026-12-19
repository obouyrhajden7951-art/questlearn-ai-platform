<?php

namespace Tests\Feature\Etudiant;

use App\Models\AppartenanceGroupe;
use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Defi;
use App\Models\EtapeParcours;
use App\Models\Groupe;
use App\Models\Lecon;
use App\Models\Parcours;
use App\Models\ProgressionEtudiant;
use App\Models\SalleJeu;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\Support\CreatesPhase4Fixtures;
use Tests\TestCase;

/**
 * Chaîne complète V1 (E2E, fournisseurs simulés) :
 * upload PDF par chapitre → indexation RAG → leçon générée sauvegardée →
 * positionnement généré + obligatoire → fin de chapitre → salle verrouillée
 * puis débloquée → défis générés/résolus → progression mise à jour.
 */
class ParcoursSalleCompletE2ETest extends TestCase
{
    use RefreshDatabase;
    use CreatesPhase4Fixtures;

    protected Utilisateur $admin;
    protected Utilisateur $etudiant;
    protected Cours $cours;
    protected Chapitre $chapitre1;
    protected Chapitre $chapitre2;
    protected Chapitre $chapitreVide;
    protected Groupe $groupe;
    protected SalleJeu $salle1;
    protected SalleJeu $salle2;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.agent_ai.account_id' => 'acct-test',
            'services.agent_ai.api_token' => 'tok-test',
            'services.agent_ai.model' => '@cf/test-model',
            'services.agent_ai.base_url' => 'https://api.cloudflare.com/client/v4',
            'services.agent_ai.timeout' => 10,
            'services.rag.base_url' => 'http://127.0.0.1:8010',
            'services.rag.token' => 'tok-test',
            'services.rag.timeout' => 5,
            'services.rag.auto_index' => true,
        ]);

        Http::fake(function (Request $request) {
            $url = $request->url();

            if (str_contains($url, '/v1/search')) {
                $data = $request->data();
                $sources = ((int) ($data['chapter_id'] ?? 0)) === $this->chapitreVide->idChapitre
                    ? []
                    : [[
                        'document_id' => 'resource:1',
                        'course_id' => $this->cours->idCours,
                        'group_ids' => [$this->groupe->idGroupe],
                        'title' => 'Fiche Volcans PDF',
                        'document_type' => 'RESSOURCE',
                        'chunk_id' => 'chunk-1',
                        'excerpt' => 'La croute est la couche superficielle de la Terre, le manteau fait 2 900 km.',
                        'score' => 0.91,
                        'chapter_id' => $data['chapter_id'] ?? null,
                    ]];

                return Http::response([
                    'request_id' => $data['request_id'] ?? 'req-test',
                    'embedding_model' => 'test-embedding',
                    'sources' => $sources,
                ], 200);
            }

            if (str_contains($url, '/v1/documents/')) {
                $documentId = urldecode(basename((string) parse_url($url, PHP_URL_PATH)));

                return Http::response([
                    'document_id' => $documentId,
                    'content_hash' => 'sha256:deadbeef',
                    'chunks_written' => 1,
                    'status' => 'indexed',
                ], 200);
            }

            $body = (string) json_encode($request->data(), JSON_UNESCAPED_UNICODE);

            if (str_contains($body, 'rédige une leçon structurée')) {
                $content = json_encode([
                    'titreLecon' => 'Les trois couches de la Terre',
                    'pages' => [
                        ['titre' => 'Introduction', 'sections' => [['titre' => 'Vue d’ensemble', 'contenu' => 'La Terre compte trois couches principales : la croute, le manteau et le noyau.']], 'exemples' => ['La croute océanique est mince.'], 'pointsCles' => ['Trois couches.'], 'resume' => 'Trois enveloppes.'],
                        ['titre' => 'Le manteau', 'sections' => [['titre' => 'Épaisseur', 'contenu' => 'Le manteau mesure environ 2 900 kilomètres d’épaisseur.']], 'exemples' => [], 'pointsCles' => ['2 900 km.'], 'resume' => 'Le manteau est épais.'],
                        ['titre' => 'Le noyau', 'sections' => [['titre' => 'Composition', 'contenu' => 'Le noyau est en fer et en nickel.']], 'exemples' => [], 'pointsCles' => ['Fer-nickel.'], 'resume' => 'Le noyau est métallique.'],
                    ],
                ]);
            } elseif (str_contains($body, 'tests de positionnement')) {
                $content = json_encode([[
                    'enonceQuestionTest' => 'Combien de couches compte la Terre ?',
                    'options' => [
                        ['texteOptionTest' => 'Trois', 'estCorrecteOptionTest' => true],
                        ['texteOptionTest' => 'Cinq', 'estCorrecteOptionTest' => false],
                    ],
                ]]);
            } elseif (str_contains($body, 'défis de jeu pédagogiques')) {
                $content = json_encode([[
                    'titreDefi' => 'Défi des couches',
                    'consigne' => 'Réponds à la question sur la croute.',
                    'typeDefi' => 'QCM',
                    'questions' => [[
                        'enonceQuestionDefi' => 'Quelle couche est superficielle ?',
                        'typeQuestionDefi' => 'QCM',
                        'options' => [
                            ['texteOptionReponse' => 'La croute', 'estCorrecteOptionReponse' => true],
                            ['texteOptionReponse' => 'Le noyau', 'estCorrecteOptionReponse' => false],
                        ],
                    ]],
                ]]);
            } else {
                $content = '{}';
            }

            return Http::response([
                'choices' => [['message' => ['content' => $content], 'finish_reason' => 'stop']],
                'model' => '@cf/test-model',
            ], 200);
        });

        $this->admin = $this->phase4User(['role' => 'ADMIN']);
        $this->etudiant = $this->phase4User(['role' => 'ETUDIANT']);

        $this->cours = $this->phase4Course(['idUtilisateurCreateur' => $this->admin->idUtilisateur, 'statutCours' => 'PUBLIE']);
        $this->chapitre1 = $this->phase4Chapter(['idCours' => $this->cours->idCours, 'ordreChapitre' => 1, 'descriptionChapitre' => 'Résumé du chapitre : les trois couches de la Terre.']);
        $this->chapitre2 = $this->phase4Chapter(['idCours' => $this->cours->idCours, 'ordreChapitre' => 2, 'descriptionChapitre' => 'Résumé du chapitre : les éruptions volcaniques.']);
        $this->chapitreVide = $this->phase4Chapter(['idCours' => $this->cours->idCours, 'ordreChapitre' => 3, 'descriptionChapitre' => null]);

        $parcours = Parcours::create([
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Parcours E2E complet',
            'statutParcours' => 'ACTIF',
        ]);
        $this->groupe = Groupe::create([
            'idCours' => $this->cours->idCours,
            'idParcours' => $parcours->idParcours,
            'nomGroupe' => 'Groupe E2E',
            'statutGroupe' => 'ACTIF',
        ]);
        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idGroupe' => $this->groupe->idGroupe,
            'dateDebutAppartenanceGroupe' => now(),
            'statutAppartenanceGroupe' => 'ACTIF',
        ]);

        $this->salle1 = SalleJeu::create(['idChapitre' => $this->chapitre1->idChapitre, 'nomSalle' => 'Salle 1', 'ordreSalleJeu' => 1, 'typeSalle' => 'NIVEAU']);
        $this->salle2 = SalleJeu::create(['idChapitre' => $this->chapitre2->idChapitre, 'nomSalle' => 'Salle 2', 'ordreSalleJeu' => 2, 'typeSalle' => 'NIVEAU']);
        EtapeParcours::create(['idParcours' => $parcours->idParcours, 'idSalle' => $this->salle1->idSalle, 'ordreEtapeParcours' => 1]);
        EtapeParcours::create(['idParcours' => $parcours->idParcours, 'idSalle' => $this->salle2->idSalle, 'ordreEtapeParcours' => 2]);
    }

    private function makePdf(string $text): string
    {
        $stream = 'BT /F1 12 Tf 72 720 Td ('.$text.') Tj ET';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n{$object}\nendobj\n";
        }
        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 6\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf."trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";
    }

    public function test_complete_chain_pdf_to_unlocked_salle(): void
    {
        // 1) Upload PDF par chapitre → indexation RAG immédiate
        $file = UploadedFile::fake()->createWithContent('volcans.pdf', $this->makePdf('La croute est superficielle, le manteau fait 2900 km.'), 'application/pdf');
        $upload = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/chapitres/{$this->chapitre1->idChapitre}/ressources", [
                'titreRessource' => 'Fiche Volcans PDF',
                'typeRessource' => 'PDF',
                'fichier' => $file,
            ]);
        $upload->assertStatus(201);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT' && str_contains($request->url(), '/v1/documents/'));

        // 2) Leçon générée et sauvegardée avec pages
        $gen = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/chapitres/{$this->chapitre1->idChapitre}/generate-lesson", ['save' => true]);
        $gen->assertStatus(201)->assertJsonPath('saved', true)->assertJsonPath('pagesCount', 3);
        $this->assertDatabaseHas('lecon', ['idChapitre' => $this->chapitre1->idChapitre, 'titreLecon' => 'Les trois couches de la Terre']);

        // Chapitre sans contenu exploitable → 422
        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/chapitres/{$this->chapitreVide->idChapitre}/generate-lesson", [])
            ->assertStatus(422);

        // 3) Test de positionnement généré (RAG) + publié, obligatoire pour l'étudiant
        $generated = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/admin/positioning-tests/generate-questions', [
                'theme' => 'Structure de la Terre',
                'idChapitre' => $this->chapitre1->idChapitre,
                'nombreQuestions' => 1,
            ]);
        $generated->assertStatus(200)->assertJsonCount(1, 'questions')->assertJsonCount(1, 'sources');

        $testResp = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/positioning-tests', [
            'idGroupe' => $this->groupe->idGroupe,
            'idCours' => $this->cours->idCours,
            'titreTestPositionnement' => 'Positionnement E2E',
            'dureeMinutes' => 10,
            'statutTestPositionnement' => 'PUBLIE',
        ]);
        $testResp->assertStatus(201);
        $idTest = $testResp->json('data.idTest');

        $q = $generated->json('questions.0');
        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/positioning-tests/{$idTest}/questions", [
                'enonceQuestionTest' => $q['enonceQuestionTest'],
                'typeQuestionTest' => 'QCM',
                'baremeQuestionTest' => 10,
                'options' => $q['options'],
            ])
            ->assertStatus(201);

        $status = $this->actingAs($this->etudiant, 'sanctum')->getJson('/api/etudiant/positioning-test');
        $status->assertStatus(200)->assertJsonPath('deja_passe', false);

        $testPublique = $status->json('data');
        $questionPublique = $testPublique['questions'][0];
        $bonneOption = collect($questionPublique['options'])->firstWhere('texteOptionTest', 'Trois');
        $submitPos = $this->actingAs($this->etudiant, 'sanctum')->postJson("/api/etudiant/positioning-test/{$idTest}/submit", [
            'reponses' => [[
                'idQuestionTest' => $questionPublique['idQuestionTest'],
                'idOptionTest' => $bonneOption['idOptionTest'],
                'contenuReponseTest' => null,
            ]],
        ]);
        $submitPos->assertStatus(201)
            ->assertJsonPath('data.niveauEstime', 'AVANCE')
            ->assertJsonPath('data.pointsFaibles', []);

        // 4) Défis générés pour les deux salles, validés ; salle 2 verrouillée d'abord
        $defiSalle2 = null;
        foreach ([$this->salle1, $this->salle2] as $salle) {
            $genDefis = $this->actingAs($this->admin, 'sanctum')
                ->postJson("/api/admin/salles-jeu/{$salle->idSalle}/generate-defis", [
                    'types' => ['QCM'],
                    'nombreDefis' => 1,
                    'difficulte' => 'MOYENNE',
                ]);
            $genDefis->assertStatus(200);
            $defiCree = Defi::where('idSalle', $salle->idSalle)->latest('idDefi')->first();
            $this->assertNotNull($defiCree);
            $this->actingAs($this->admin, 'sanctum')
                ->postJson("/api/admin/defis/{$defiCree->idDefi}/valider", ['statut' => 'VALIDE'])
                ->assertStatus(200);
            if ($salle->idSalle === $this->salle2->idSalle) {
                $defiSalle2 = $defiCree;
            }
        }

        // Apprentissage du chapitre 1 terminé : sa salle est débloquée.
        $leconGeneree = Lecon::where('idChapitre', $this->chapitre1->idChapitre)->firstOrFail();
        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/etudiant/lecons/{$leconGeneree->idLecon}/progression", [
                'statutLecon' => 'TERMINEE',
                'pourcentage' => 100,
            ])
            ->assertStatus(200);

        // Salle 2 verrouillée : démarrage refusé
        $blocked = $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/etudiant/defis/{$defiSalle2->idDefi}/start", []);
        $blocked->assertStatus(403);

        // 5) Résoudre la salle 1 → TERMINEE + salle 2 DEBLOQUEE
        $defiSalle1 = Defi::where('idSalle', $this->salle1->idSalle)->first();
        $start = $this->actingAs($this->etudiant, 'sanctum')->postJson("/api/etudiant/defis/{$defiSalle1->idDefi}/start", []);
        $start->assertStatus(200);
        $idTentative = $start->json('data.idTentative');
        $question = $defiSalle1->questions()->first();
        $bonne = $question->options()->where('estCorrecteOptionReponse', true)->first();
        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/etudiant/tentatives/{$idTentative}/reponses", [
                'idQuestion' => $question->idQuestion,
                'idOption' => $bonne->idOption,
                'contenuReponseEtudiant' => null,
            ])
            ->assertStatus(201);
        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/etudiant/tentatives/{$idTentative}/submit", [])
            ->assertStatus(200);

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

        // La salle 2 est maintenant jouable
        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/etudiant/defis/{$defiSalle2->idDefi}/start", [])
            ->assertStatus(200);
    }
}
