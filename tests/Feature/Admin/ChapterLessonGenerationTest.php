<?php

namespace Tests\Feature\Admin;

use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\Lecon;
use App\Models\Parcours;
use App\Models\Ressource;
use App\Models\Utilisateur;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Génération IA d'une leçon paginée par chapitre (retrieve RAG + Cloudflare
 * generateJSON), brouillon ou sauvegardée avec pagesLecon.
 */
class ChapterLessonGenerationTest extends TestCase
{
    private Utilisateur $admin;
    private Utilisateur $etudiant;
    private Cours $cours;
    private Chapitre $chapitre;
    private Chapitre $chapitreVide;
    private Groupe $groupe;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.agent_ai.account_id' => 'acct-test',
            'services.agent_ai.api_token' => 'tok-test',
            'services.agent_ai.model' => '@cf/test-model',
            'services.agent_ai.base_url' => 'https://api.cloudflare.com/client/v4',
            'services.rag.base_url' => 'http://127.0.0.1:8010',
            'services.rag.token' => 'tok-test',
            'services.rag.timeout' => 5,
        ]);

        Http::fake(function (Request $request) {
            if (str_contains($request->url(), '8010/v1/search')) {
                $data = $request->data();
                $sources = ((int) ($data['chapter_id'] ?? 0)) === $this->chapitreVide->idChapitre
                    ? []
                    : [[
                        'document_id' => 'resource:1',
                        'course_id' => $this->cours->idCours,
                        'group_ids' => [$this->groupe->idGroupe],
                        'title' => 'Fiche Volcans',
                        'document_type' => 'RESSOURCE',
                        'chunk_id' => 'chunk-1',
                        'excerpt' => 'La croute est la couche superficielle de la Terre.',
                        'score' => 0.91,
                        'chapter_id' => $this->chapitre->idChapitre,
                    ]];

                return Http::response([
                    'request_id' => $data['request_id'] ?? 'req-test',
                    'embedding_model' => 'test-embedding',
                    'sources' => $sources,
                ], 200);
            }

            $body = json_encode($request->data(), JSON_UNESCAPED_UNICODE);

            // Génération « une leçon par page » : schéma différent (titrePage/sections).
            if (str_contains((string) $body, 'leçon par page')) {
                preg_match('/page (\d+) du document/', (string) $body, $matches);
                $page = $matches[1] ?? '1';
                $pageContent = json_encode([
                    'titreLecon' => "Leçon page {$page}",
                    'titrePage' => "Titre de la page {$page}",
                    'contenu' => "Contenu de la leçon généré depuis la page {$page} du PDF du chapitre, fidèle au document fourni.",
                    'pointsCles' => ["Point clé page {$page}"],
                    'resume' => "Résumé de la page {$page}.",
                ]);

                return Http::response([
                    'choices' => [['message' => ['content' => $pageContent], 'finish_reason' => 'stop']],
                    'model' => '@cf/test-model',
                ], 200);
            }

            $content = json_encode([
                'titreLecon' => 'La structure de la Terre',
                'pages' => [
                    ['titre' => 'Introduction', 'sections' => [['titre' => 'Vue d’ensemble', 'contenu' => 'La Terre compte trois couches principales : la croute, le manteau et le noyau, du point de vue géologique général.']], 'exemples' => ['La croute sous les océans est plus mince.'], 'pointsCles' => ['Trois couches principales.'], 'resume' => 'La planète est organisée en trois enveloppes.'],
                    ['titre' => 'Le manteau', 'sections' => [['titre' => 'Épaisseur', 'contenu' => 'Le manteau s’étend sur environ 2 900 kilomètres sous la croute, jusqu’au noyau.']], 'exemples' => [], 'pointsCles' => ['2 900 km d’épaisseur.'], 'resume' => 'Le manteau forme l’essentiel du volume terrestre.'],
                    ['titre' => 'Le noyau', 'sections' => [['titre' => 'Composition', 'contenu' => 'Le noyau est composé de fer et de nickel, liquide à l’extérieur et solide au centre.']], 'exemples' => ['Le champ magnétique vient du noyau.'], 'pointsCles' => ['Fer et nickel.'], 'resume' => 'Le noyau métallique est au centre.'],
                ],
            ]);

            return Http::response([
                'choices' => [['message' => ['content' => $content], 'finish_reason' => 'stop']],
                'model' => '@cf/test-model',
            ], 200);
        });

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin',
            'prenomUtilisateur' => 'Leçons',
            'email' => 'admin.lecons@questlearn.ai',
            'motDePasse' => 'AdminSecret123',
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);
        $this->etudiant = Utilisateur::create([
            'nomUtilisateur' => 'Etudiant',
            'prenomUtilisateur' => 'Leçons',
            'email' => 'etudiant.lecons@questlearn.ai',
            'motDePasse' => 'StudentSecret123',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        $this->cours = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Cours Volcans Leçons',
            'descriptionCours' => 'Structure de la Terre',
            'statutCours' => Cours::STATUT_PUBLIE,
        ]);
        $parcours = Parcours::create([
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Parcours Leçons',
            'statutParcours' => Parcours::STATUT_ACTIF,
        ]);
        $this->groupe = Groupe::create([
            'idCours' => $this->cours->idCours,
            'idParcours' => $parcours->idParcours,
            'nomGroupe' => 'Groupe Leçons',
            'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);

        $this->chapitre = Chapitre::create([
            'idCours' => $this->cours->idCours,
            'titreChapitre' => 'La structure de la Terre',
            'descriptionChapitre' => 'Résumé : trois couches, croute, manteau, noyau.',
            'ordreChapitre' => 1,
        ]);
        $this->chapitreVide = Chapitre::create([
            'idCours' => $this->cours->idCours,
            'titreChapitre' => 'Chapitre vide',
            'descriptionChapitre' => null,
            'ordreChapitre' => 2,
        ]);
    }

    public function test_admin_generates_lesson_draft_without_persisting_by_default(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/chapitres/{$this->chapitre->idChapitre}/generate-lesson", []);

        $response->assertStatus(200)
            ->assertJsonPath('saved', false)
            ->assertJsonPath('pagesCount', 3)
            ->assertJsonPath('pagesLecon.0.titre', 'Introduction')
            ->assertJsonCount(1, 'sources');

        $this->assertDatabaseMissing('lecon', ['titreLecon' => 'La structure de la Terre']);
    }

    public function test_admin_can_save_generated_lesson_with_pages(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/chapitres/{$this->chapitre->idChapitre}/generate-lesson", ['save' => true]);

        $response->assertStatus(201)
            ->assertJsonPath('saved', true)
            ->assertJsonPath('pagesCount', 3);

        $lecon = Lecon::where('idChapitre', $this->chapitre->idChapitre)->first();
        $this->assertNotNull($lecon);
        $this->assertSame('La structure de la Terre', $lecon->titreLecon);
        $this->assertStringContainsString('2 900 kilomètres', (string) $lecon->contenuLecon);
        $pages = $lecon->pagesLecon;
        $this->assertIsArray($pages);
        $this->assertSame('Le manteau', $pages[1]['titre']);
    }

    public function test_generation_without_any_content_returns_422(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/chapitres/{$this->chapitreVide->idChapitre}/generate-lesson", [])
            ->assertStatus(422);
    }

    public function test_admin_can_save_a_previously_generated_draft_without_regenerating(): void
    {
        $pages = [[
            'titre' => 'Page brouillon relu',
            'sections' => [['titre' => 'S1', 'contenu' => 'Contenu relu et approuvé par l’admin avant sauvegarde définitive.']],
            'exemples' => [],
            'pointsCles' => ['Point clé relu'],
            'resume' => 'Résumé relu.',
        ]];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/chapitres/{$this->chapitre->idChapitre}/generate-lesson", [
                'save' => true,
                'titreLecon' => 'Leçon relue admin',
                'pagesLecon' => $pages,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('saved', true)
            ->assertJsonPath('pagesCount', 1);

        $lecon = Lecon::where('titreLecon', 'Leçon relue admin')->first();
        $this->assertNotNull($lecon);
        $this->assertSame('Page brouillon relu', $lecon->pagesLecon[0]['titre']);
        Http::assertNothingSent();
    }

    public function test_student_cannot_generate_lesson(): void
    {
        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/admin/chapitres/{$this->chapitre->idChapitre}/generate-lesson", [])
            ->assertStatus(403);
    }

    public function test_admin_generates_one_lesson_per_pdf_page_without_persisting(): void
    {
        Storage::fake('local');
        $this->attachChapterPdf($this->chapitre, 'chapitre-terre.pdf', [
            'MARQUEUR_PAGE_UN sur les volcans et la croute terrestre.',
            'MARQUEUR_PAGE_DEUX sur le manteau et le noyau terrestre.',
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/chapitres/{$this->chapitre->idChapitre}/generate-lessons-from-pdf", []);

        $response->assertStatus(200)
            ->assertJsonPath('saved', false)
            ->assertJsonPath('lessonsCount', 2)
            ->assertJsonPath('totalPages', 2)
            ->assertJsonPath('lessons.0.pdfPage', 1)
            ->assertJsonPath('lessons.0.titreRessource', 'chapitre-terre.pdf')
            ->assertJsonPath('lessons.0.titreLecon', 'Leçon page 1')
            ->assertJsonPath('lessons.1.pdfPage', 2)
            ->assertJsonPath('lessons.1.titreLecon', 'Leçon page 2');

        // Brouillons uniquement : aucune leçon persistée.
        $this->assertDatabaseMissing('lecon', ['titreLecon' => 'Leçon page 1']);
        $this->assertDatabaseMissing('lecon', ['titreLecon' => 'Leçon page 2']);

        // Le texte de chaque page du PDF stocké alimente son appel IA.
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'api.cloudflare.com')
            && str_contains((string) $request['messages'][1]['content'], 'MARQUEUR_PAGE_UN'));
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'api.cloudflare.com')
            && str_contains((string) $request['messages'][1]['content'], 'MARQUEUR_PAGE_DEUX'));
    }

    public function test_admin_can_save_pdf_page_lessons(): void
    {
        Storage::fake('local');
        $this->attachChapterPdf($this->chapitre, 'chapitre-terre.pdf', [
            'Première page sur la croute terrestre et les volcans.',
            'Deuxième page sur le manteau et le noyau.',
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/chapitres/{$this->chapitre->idChapitre}/generate-lessons-from-pdf", ['save' => true]);

        $response->assertStatus(201)
            ->assertJsonPath('saved', true)
            ->assertJsonPath('lessonsCount', 2);

        $lecons = Lecon::where('idChapitre', $this->chapitre->idChapitre)->orderBy('ordreLecon')->get();
        $this->assertCount(2, $lecons);
        $this->assertSame('Leçon page 1', $lecons[0]->titreLecon);
        $this->assertSame(1, (int) $lecons[0]->ordreLecon);
        $this->assertSame('Leçon page 2', $lecons[1]->titreLecon);
        $this->assertSame(2, (int) $lecons[1]->ordreLecon);
        $this->assertCount(1, (array) $lecons[0]->pagesLecon);
        $this->assertSame('Titre de la page 1', $lecons[0]->pagesLecon[0]['titre']);
    }

    public function test_pdf_page_generation_without_pdf_returns_422(): void
    {
        Storage::fake('local');

        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/chapitres/{$this->chapitreVide->idChapitre}/generate-lessons-from-pdf", [])
            ->assertStatus(422)
            ->assertJsonPath('message', fn ($message): bool => str_contains((string) $message, 'aucun PDF'));

        Http::assertNothingSent();
    }

    public function test_admin_can_save_reviewed_pdf_page_drafts_without_regenerating(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/chapitres/{$this->chapitreVide->idChapitre}/generate-lessons-from-pdf", [
                'save' => true,
                'lessons' => [[
                    'titreLecon' => 'Leçon relue page 1',
                    'contenuLecon' => 'Contenu relu par l’admin avant sauvegarde définitive.',
                    'pagesLecon' => [['titre' => 'Page relue', 'sections' => [['titre' => 'S1', 'contenu' => 'Contenu relu de la première page du PDF.']]]],
                    'pdfPage' => 1,
                ]],
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('saved', true)
            ->assertJsonPath('lessonsCount', 1);

        $this->assertDatabaseHas('lecon', ['titreLecon' => 'Leçon relue page 1', 'idChapitre' => $this->chapitreVide->idChapitre]);
        Http::assertNothingSent();
    }

    public function test_chapter_pdf_is_priority_source_for_single_lesson_draft(): void
    {
        Storage::fake('local');
        $this->attachChapterPdf($this->chapitre, 'chapitre-terre.pdf', [
            'MARQUEUR_PDF_PRIORITAIRE sur la structure interne de la Terre.',
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/chapitres/{$this->chapitre->idChapitre}/generate-lesson", []);

        $response->assertStatus(200)
            ->assertJsonPath('sources.0.title', 'chapitre-terre.pdf');

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'api.cloudflare.com')
            && str_contains((string) $request['messages'][1]['content'], 'source prioritaire')
            && str_contains((string) $request['messages'][1]['content'], 'MARQUEUR_PDF_PRIORITAIRE'));
    }

    /** Dépose un PDF (une page par texte) sur le disque fake + ligne ressource du chapitre. */
    private function attachChapterPdf(Chapitre $chapter, string $filename, array $pageTexts): Ressource
    {
        $path = 'ressources_pedagogiques/'.$filename;
        Storage::disk('local')->put($path, $this->makePdfPages($pageTexts));

        return Ressource::create([
            'idChapitre' => $chapter->idChapitre,
            'titreRessource' => $filename,
            'typeRessource' => Ressource::TYPE_PDF,
            'cheminFichier' => $path,
        ]);
    }

    /** Construit un PDF minimal d'autant de pages que de textes fournis. */
    private function makePdfPages(array $pageTexts): string
    {
        $objects = [];
        $pageIds = [];
        foreach (array_keys($pageTexts) as $index) {
            $pageIds[] = 4 + $index * 2;
        }
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kidRefs = array_map(static fn (int $id): string => "{$id} 0 R", $pageIds);
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kidRefs).'] /Count '.count($pageTexts).' >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';

        foreach ($pageTexts as $index => $text) {
            $pageId = 4 + $index * 2;
            $contentId = $pageId + 1;
            $stream = 'BT /F1 12 Tf 72 720 Td ('.$text.') Tj ET';
            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 3 0 R >> >> /Contents {$contentId} 0 R >>";
            $objects[$contentId] = '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream";
        }

        ksort($objects);
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $id => $object) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$object}\nendobj\n";
        }
        $xrefOffset = strlen($pdf);
        $size = max(array_keys($objects)) + 1;
        $pdf .= "xref\n0 {$size}\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf."trailer\n<< /Size {$size} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";
    }
}
