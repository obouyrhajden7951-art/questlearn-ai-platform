<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cours;
use App\Services\AI\CloudflareAIException;
use App\Services\AI\CourseChapterGenerationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Génération IA (Cloudflare) de chapitres + résumés depuis un PDF téléversé.
 * Retourne des BROUILLONS : aucun chapitre n'est créé ici (l'admin crée ensuite
 * les chapitres retenus via POST /admin/cours/{id}/chapitres).
 */
class CourseChapterGenerationController extends Controller
{
    public function __construct(
        private readonly CourseChapterGenerationService $generationService,
    ) {
    }

    /**
     * POST /api/admin/cours/{idCours}/generate-chapters-from-pdf  (multipart: fichier PDF)
     */
    public function generate(Request $request, int $idCours): JsonResponse
    {
        $cours = Cours::findOrFail($idCours);

        $request->validate([
            'fichier' => ['required', 'file', 'mimes:pdf', 'max:20480'],
        ], [
            'fichier.required' => 'Le fichier PDF est obligatoire pour générer les chapitres.',
            'fichier.mimes' => 'Seul un fichier PDF est accepté pour la génération de chapitres.',
            'fichier.max' => 'Le PDF dépasse la taille maximale de 20 Mo autorisée.',
        ]);

        $contents = (string) $request->file('fichier')->getContent();

        try {
            $result = $this->generationService->generateDraftsFromPdfContents($contents, (string) $cours->titreCours);
        } catch (CloudflareAIException $exception) {
            $notConfigured = in_array($exception->category, [
                CloudflareAIException::CATEGORY_CONFIG_MISSING,
                CloudflareAIException::CATEGORY_AUTH,
            ], true);

            return response()->json([
                'message' => $notConfigured
                    ? 'La génération IA Cloudflare n’est pas configurée sur ce serveur (CLOUDFLARE_ACCOUNT_ID / CLOUDFLARE_API_TOKEN manquants ou refusés). Créez les chapitres manuellement.'
                    : 'La génération IA Cloudflare a échoué : '.$exception->getMessage(),
            ], $notConfigured ? 503 : 502);
        } catch (UnprocessableEntityHttpException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 502);
        }

        return response()->json([
            'message' => 'Chapitres générés avec succès (brouillons à relire avant création).',
            'coursId' => (int) $cours->idCours,
            'totalPages' => $result['totalPages'],
            'chapters' => $result['chapters'],
            'errors' => $result['errors'],
            'source' => $result['source'],
        ]);
    }
}
