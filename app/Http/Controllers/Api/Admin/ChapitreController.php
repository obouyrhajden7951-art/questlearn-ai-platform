<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreChapitreRequest;
use App\Http\Requests\Admin\UpdateChapitreRequest;
use App\Http\Resources\Admin\ChapitreResource;
use App\Models\Chapitre;
use App\Models\Lecon;
use App\Services\AI\ChapterLessonGenerationService;
use App\Services\AI\CloudflareAIException;
use App\Services\ChapitreService;
use App\Services\LeconService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class ChapitreController extends Controller
{
    public function __construct(
        private readonly ChapitreService $chapitreService,
    ) {
    }

    /**
     * Create a chapter in a course.
     *
     * POST /api/admin/cours/{idCours}/chapitres
     */
    public function store(StoreChapitreRequest $request, int $idCours): JsonResponse
    {
        $chapitre = $this->chapitreService->createChapitre($idCours, $request->validated());

        return response()->json([
            'message' => 'Chapitre créé avec succès',
            'chapitre' => new ChapitreResource($chapitre),
        ], 201);
    }

    /**
     * List chapters of a course.
     *
     * GET /api/admin/cours/{idCours}/chapitres
     */
    public function index(int $idCours): JsonResponse
    {
        $chapitres = $this->chapitreService->getChapitresByCours($idCours);

        return response()->json([
            'chapitres' => ChapitreResource::collection($chapitres),
        ], 200);
    }

    /**
     * Get single chapter details.
     *
     * GET /api/admin/chapitres/{id}
     */
    public function show(int $id): JsonResponse
    {
        $chapitre = $this->chapitreService->getChapitreDetails($id);

        return response()->json([
            'chapitre' => new ChapitreResource($chapitre),
        ], 200);
    }

    /**
     * Update a chapter.
     *
     * PUT /api/admin/chapitres/{id}
     */
    public function update(UpdateChapitreRequest $request, int $id): JsonResponse
    {
        $chapitre = $this->chapitreService->updateChapitre($id, $request->validated());

        return response()->json([
            'message' => 'Chapitre mis à jour avec succès',
            'chapitre' => new ChapitreResource($chapitre),
        ], 200);
    }

    /**
     * Génère (IA Cloudflare) une leçon paginée pour un chapitre.
     * Sans save : brouillon seulement (rien n'est persisté). Avec save :
     * la leçon générée — ou le brouillon relu fourni (titreLecon + pagesLecon,
     * sans nouvel appel IA) — est enregistrée dans le chapitre.
     *
     * POST /api/admin/chapitres/{idChapitre}/generate-lesson
     */
    public function generateLesson(Request $request, int $idChapitre, ChapterLessonGenerationService $generation, LeconService $lecons): JsonResponse
    {
        $chapitre = Chapitre::findOrFail($idChapitre);

        $validated = $request->validate([
            'save' => ['nullable', 'boolean'],
            'titreLecon' => ['nullable', 'string', 'max:200'],
            'contenuLecon' => ['nullable', 'string'],
            'pagesLecon' => ['nullable', 'array'],
            'pagesLecon.*.titre' => ['nullable', 'string', 'max:200'],
        ]);

        $save = (bool) ($validated['save'] ?? false);
        $providedPages = $validated['pagesLecon'] ?? null;

        if ($save && is_array($providedPages) && $providedPages !== []) {
            $titre = trim((string) ($validated['titreLecon'] ?? ''));
            if ($titre === '') {
                return response()->json(['message' => 'Le titre de la leçon est requis pour enregistrer un brouillon relu.'], 422);
            }
            $contenu = ! empty($validated['contenuLecon']) ? (string) $validated['contenuLecon'] : ChapterLessonGenerationService::flattenPages($providedPages);
            $lecon = $this->persistGeneratedLesson($lecons, $idChapitre, $titre, $contenu, $providedPages);

            return response()->json([
                'saved' => true,
                'pagesCount' => count($providedPages),
                'titreLecon' => $titre,
                'contenuLecon' => $contenu,
                'pagesLecon' => $providedPages,
                'lecon' => $lecon->idLecon,
            ], 201);
        }

        try {
            $draft = $generation->generateForChapter($chapitre, $validated['titreLecon'] ?? null);
        } catch (CloudflareAIException $e) {
            return $this->cloudflareGenerationError($e, 'Créez la leçon manuellement en attendant.');
        } catch (UnprocessableEntityHttpException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }

        $payload = [
            'titreLecon' => $draft['titreLecon'],
            'contenuLecon' => $draft['contenuTexte'],
            'pagesLecon' => $draft['pages'],
            'pagesCount' => count($draft['pages']),
            'sources' => $draft['sources'],
            'source' => 'cloudflare',
        ];

        if (! $save) {
            return response()->json($payload + ['saved' => false]);
        }

        $lecon = $this->persistGeneratedLesson($lecons, $idChapitre, $draft['titreLecon'], $draft['contenuTexte'], $draft['pages']);

        return response()->json($payload + ['saved' => true, 'lecon' => $lecon->idLecon], 201);
    }

    /**
     * Génère (IA Cloudflare) UNE leçon par page du PDF joint au chapitre.
     * Sans save : brouillons seulement (rien n'est persisté). Avec save :
     * les leçons générées — ou les brouillons relus fournis (lessons[]),
     * sans nouvel appel IA — sont enregistrées dans le chapitre.
     *
     * POST /api/admin/chapitres/{idChapitre}/generate-lessons-from-pdf
     */
    public function generateLessonsFromPdf(Request $request, int $idChapitre, ChapterLessonGenerationService $generation, LeconService $lecons): JsonResponse
    {
        $chapitre = Chapitre::findOrFail($idChapitre);

        $validated = $request->validate([
            'save' => ['nullable', 'boolean'],
            'lessons' => ['nullable', 'array'],
            'lessons.*.titreLecon' => ['required_with:lessons', 'string', 'max:200'],
            'lessons.*.contenuLecon' => ['nullable', 'string'],
            'lessons.*.pagesLecon' => ['nullable', 'array'],
            'lessons.*.pagesLecon.*.titre' => ['nullable', 'string', 'max:200'],
            'lessons.*.pdfPage' => ['nullable', 'integer'],
            'lessons.*.titreRessource' => ['nullable', 'string', 'max:200'],
        ]);

        $save = (bool) ($validated['save'] ?? false);
        $providedLessons = $validated['lessons'] ?? null;

        if ($save && is_array($providedLessons) && $providedLessons !== []) {
            $ids = [];
            foreach ($providedLessons as $lessonData) {
                $titre = trim((string) ($lessonData['titreLecon'] ?? ''));
                $pages = is_array($lessonData['pagesLecon'] ?? null) ? $lessonData['pagesLecon'] : [];
                $contenu = ! empty($lessonData['contenuLecon']) ? (string) $lessonData['contenuLecon'] : ChapterLessonGenerationService::flattenPages($pages);
                $ids[] = $this->persistGeneratedLesson($lecons, $idChapitre, $titre, $contenu, $pages)->idLecon;
            }

            return response()->json([
                'saved' => true,
                'lessonsCount' => count($ids),
                'leconIds' => $ids,
            ], 201);
        }

        try {
            $draft = $generation->generateLessonsFromChapterPdf($chapitre);
        } catch (CloudflareAIException $e) {
            return $this->cloudflareGenerationError($e, 'Ajoutez les leçons manuellement en attendant.');
        } catch (UnprocessableEntityHttpException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }

        $payload = [
            'lessons' => array_map(static fn (array $lesson): array => [
                'titreLecon' => $lesson['titreLecon'],
                'contenuLecon' => $lesson['contenuTexte'],
                'pagesLecon' => $lesson['pages'],
                'titreRessource' => $lesson['titreRessource'],
                'pdfPage' => $lesson['pdfPage'],
            ], $draft['lessons']),
            'lessonsCount' => count($draft['lessons']),
            'totalPages' => $draft['totalPages'],
            'errors' => $draft['errors'],
            'source' => 'cloudflare',
        ];

        if (! $save) {
            return response()->json($payload + ['saved' => false]);
        }

        $ids = [];
        foreach ($draft['lessons'] as $lesson) {
            $ids[] = $this->persistGeneratedLesson($lecons, $idChapitre, $lesson['titreLecon'], $lesson['contenuTexte'], $lesson['pages'])->idLecon;
        }

        return response()->json($payload + ['saved' => true, 'leconIds' => $ids], 201);
    }

    /** Réponse d'erreur Cloudflare par catégorie : message actionnable, jamais la cause technique brute. */
    private function cloudflareGenerationError(CloudflareAIException $e, string $manualAdvice): JsonResponse
    {
        if ($e->category === CloudflareAIException::CATEGORY_CONFIG_MISSING) {
            return response()->json(['message' => "La génération IA n'est pas configurée sur ce serveur (Cloudflare Workers AI). {$manualAdvice}"], 503);
        }

        if (in_array($e->category, [
            CloudflareAIException::CATEGORY_AUTH,
            CloudflareAIException::CATEGORY_ACCOUNT_OR_MODEL_NOT_FOUND,
        ], true)) {
            return response()->json(['message' => "La génération IA est refusée par Cloudflare (compte, token ou modèle). Vérifiez CF_ACCOUNT_ID, CF_API_TOKEN et CLOUDFLARE_AI_MODEL. {$manualAdvice}"], 503);
        }

        if ($e->category === CloudflareAIException::CATEGORY_RATE_LIMIT) {
            return response()->json(['message' => "La génération IA est temporairement limitée par Cloudflare. Réessayez dans un instant. {$manualAdvice}"], 503);
        }

        return response()->json(['message' => 'La génération IA a échoué (fournisseur momentanément indisponible). Réessayez dans un instant ou '.mb_strtolower(mb_substr($manualAdvice, 0, 1)).mb_substr($manualAdvice, 1)], 502);
    }

    private function persistGeneratedLesson(LeconService $lecons, int $idChapitre, string $titre, string $contenu, array $pages): Lecon
    {
        $ordre = (int) (Lecon::where('idChapitre', $idChapitre)->max('ordreLecon') ?? 0) + 1;
        $lecon = $lecons->createLecon($idChapitre, [
            'titreLecon' => $titre,
            'contenuLecon' => $contenu,
            'ordreLecon' => $ordre,
        ]);
        $lecon->pagesLecon = $pages;
        $lecon->save();

        return $lecon;
    }

    /**
     * Delete a chapter.
     *
     * DELETE /api/admin/chapitres/{id}
     */
    public function destroy(int $id): JsonResponse
    {
        $this->chapitreService->deleteChapitre($id);

        return response()->json([
            'message' => 'Chapitre supprimé avec succès',
        ], 200);
    }

    public function updatePublication(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'statutPublication' => ['required', 'string', 'in:BROUILLON,PUBLIE'],
        ]);

        $chapitre = $this->chapitreService->updateChapitre($id, $validated);

        return response()->json([
            'message' => $validated['statutPublication'] === Chapitre::STATUT_PUBLIE
                ? 'Chapitre publié.'
                : 'Chapitre dépublié (brouillon).',
            'chapitre' => new ChapitreResource($chapitre),
        ], 200);
    }
}
