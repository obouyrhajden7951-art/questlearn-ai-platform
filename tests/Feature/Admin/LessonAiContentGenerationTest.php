<?php

namespace Tests\Feature\Admin;

use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Lecon;
use App\Models\Ressource;
use App\Models\Utilisateur;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Génération IA optionnelle du contenu d'une leçon admin depuis son PDF joint
 * (Ollama local simulé via Http::fake — aucun appel réel).
 */
class LessonAiContentGenerationTest extends TestCase
{
    private Utilisateur $admin;
    private Utilisateur $etudiant;
    private Lecon $lecon;
    private Ressource $pdf;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.ollama.base_url' => 'http://127.0.0.1:11434',
            'services.ollama.model' => 'llama3.2:3b',
            'services.ollama.timeout' => 30,
        ]);

        Storage::fake('local');

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin',
            'prenomUtilisateur' => 'IA',
            'email' => 'admin.ia@questlearn.ai',
            'motDePasse' => 'AdminSecret123',
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);

        $this->etudiant = Utilisateur::create([
            'nomUtilisateur' => 'Etudiant',
            'prenomUtilisateur' => 'Test',
            'email' => 'etudiant.ia@questlearn.ai',
            'motDePasse' => 'StudentSecret123',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        $cours = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Cours Sciences de la Terre',
            'statutCours' => Cours::STATUT_PUBLIE,
        ]);

        $chapitre = Chapitre::create([
            'idCours' => $cours->idCours,
            'titreChapitre' => 'La structure de la Terre',
            'ordreChapitre' => 1,
        ]);

        $this->lecon = Lecon::create([
            'idChapitre' => $chapitre->idChapitre,
            'titreLecon' => 'Les trois couches de la Terre',
            'contenuLecon' => 'Ancien contenu manuel.',
            'ordreLecon' => 1,
        ]);

        $pdfBytes = $this->makePdf('La Terre compte trois couches principales : la croute, le manteau et le noyau.');
        Storage::disk('local')->put('ressources_pedagogiques/structure-terre.pdf', $pdfBytes);

        $this->pdf = Ressource::create([
            'idLecon' => $this->lecon->idLecon,
            'titreRessource' => 'La structure de la Terre (PDF)',
            'typeRessource' => 'PDF',
            'cheminFichier' => 'ressources_pedagogiques/structure-terre.pdf',
        ]);
    }

    private function fakeOllamaOk(string $generated): void
    {
        Http::fake([
            '127.0.0.1:11434/api/generate' => Http::response(['response' => $generated], 200),
        ]);
    }

    public function test_admin_generates_draft_from_pdf_without_persisting(): void
    {
        $generated = "La Terre compte trois couches principales : la croute, le manteau (2 900 km) et le noyau.\n\nEn résumé, ces trois couches forment la structure interne de la planète.";
        $this->fakeOllamaOk($generated);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/lecons/{$this->lecon->idLecon}/generate-content", [
                'ressourceId' => $this->pdf->idRessource,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('contenuLecon', $generated)
            ->assertJsonPath('ressourceId', $this->pdf->idRessource)
            ->assertJsonPath('titreRessource', 'La structure de la Terre (PDF)')
            ->assertJsonPath('source', 'ollama:llama3.2:3b');

        // Brouillon uniquement : le contenu enregistré n'a pas changé.
        $this->assertSame('Ancien contenu manuel.', $this->lecon->fresh()->contenuLecon);

        Http::assertSent(function (Request $request): bool {
            $prompt = (string) ($request['prompt'] ?? '');

            return str_contains($request->url(), '/api/generate')
                && ($request['model'] ?? null) === 'llama3.2:3b'
                && str_contains($prompt, 'Les trois couches de la Terre')
                && str_contains($prompt, 'trois couches principales');
        });
    }

    public function test_generation_defaults_to_the_pdf_of_the_lesson(): void
    {
        Storage::disk('local')->put('ressources_pedagogiques/notes.txt', 'MARQUEUR_TXT_UNIQE');
        Ressource::create([
            'idLecon' => $this->lecon->idLecon,
            'titreRessource' => 'Notes TXT',
            'typeRessource' => 'AUTRE',
            'cheminFichier' => 'ressources_pedagogiques/notes.txt',
        ]);

        $this->fakeOllamaOk('Contenu généré depuis le PDF par défaut.');

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/lecons/{$this->lecon->idLecon}/generate-content", []);

        $response->assertStatus(200)
            ->assertJsonPath('titreRessource', 'La structure de la Terre (PDF)');

        Http::assertSent(fn (Request $request): bool => ! str_contains((string) ($request['prompt'] ?? ''), 'MARQUEUR_TXT_UNIQE'));
    }

    public function test_generation_without_any_file_returns_422(): void
    {
        $leconVide = Lecon::create([
            'idChapitre' => $this->lecon->idChapitre,
            'titreLecon' => 'Leçon sans document',
            'ordreLecon' => 2,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/lecons/{$leconVide->idLecon}/generate-content", []);

        $response->assertStatus(422)
            ->assertJsonPath('message', fn ($message): bool => str_contains((string) $message, 'aucun fichier joint'));
        Http::assertNothingSent();
    }

    public function test_generation_with_resource_from_another_lesson_returns_422(): void
    {
        $autreLecon = Lecon::create([
            'idChapitre' => $this->lecon->idChapitre,
            'titreLecon' => 'Autre leçon',
            'ordreLecon' => 3,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/lecons/{$autreLecon->idLecon}/generate-content", [
                'ressourceId' => $this->pdf->idRessource,
            ]);

        $response->assertStatus(422);
    }

    public function test_generation_returns_503_when_ollama_fails(): void
    {
        Http::fake([
            '127.0.0.1:11434/api/generate' => Http::response(['error' => 'model not found'], 500),
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/lecons/{$this->lecon->idLecon}/generate-content", []);

        $response->assertStatus(503)
            ->assertJsonPath('message', fn ($message): bool => str_contains((string) $message, 'Ollama') || str_contains((string) $message, 'générateur IA'));
        $this->assertSame('Ancien contenu manuel.', $this->lecon->fresh()->contenuLecon);
    }

    public function test_student_cannot_generate_lesson_content(): void
    {
        $this->fakeOllamaOk('Ne doit jamais être généré.');

        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/admin/lecons/{$this->lecon->idLecon}/generate-content", []);

        $response->assertStatus(403);
        Http::assertNothingSent();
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
}
