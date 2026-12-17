<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLeconRequest;
use App\Http\Requests\Admin\UpdateLeconRequest;
use App\Http\Resources\Admin\LeconResource;
use App\Models\Lecon;
use App\Services\AI\LessonContentGenerationService;
use App\Services\LeconService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class LeconController extends Controller
{
    public function __construct(
        private readonly LeconService $leconService,
    ) {
    }

    /**
     * Create a lesson in a chapter.
     *
     * POST /api/admin/chapitres/{idChapitre}/lecons
     */
    public function store(StoreLeconRequest $request, int $idChapitre): JsonResponse
    {
        $lecon = $this->leconService->createLecon($idChapitre, $request->validated());

        return response()->json([
            'message' => 'Leçon créée avec succès',
            'lecon' => new LeconResource($lecon),
        ], 201);
    }

    /**
     * List lessons of a chapter.
     *
     * GET /api/admin/chapitres/{idChapitre}/lecons
     */
    public function index(int $idChapitre): JsonResponse
    {
        $lecons = $this->leconService->getLeconsByChapitre($idChapitre);

        return response()->json([
            'lecons' => LeconResource::collection($lecons),
        ], 200);
    }

    /**
     * Get single lesson details.
     *
     * GET /api/admin/lecons/{id}
     */
    public function show(int $id): JsonResponse
    {
        $lecon = $this->leconService->getLeconDetails($id);

        return response()->json([
            'lecon' => new LeconResource($lecon),
        ], 200);
    }

    /**
     * Update a lesson.
     *
     * PUT /api/admin/lecons/{id}
     */
    public function update(UpdateLeconRequest $request, int $id): JsonResponse
    {
        $lecon = $this->leconService->updateLecon($id, $request->validated());

        return response()->json([
            'message' => 'Leçon mise à jour avec succès',
            'lecon' => new LeconResource($lecon),
        ], 200);
    }

    /**
     * Génère un BROUILLON de contenu de leçon depuis son PDF/TXT joint.
     * Rien n'est persisté : l'admin relit puis enregistre via update().
     *
     * POST /api/admin/lecons/{id}/generate-content
     */
    public function generateContent(Request $request, int $id, LessonContentGenerationService $generation): JsonResponse
    {
        $validated = $request->validate([
            'ressourceId' => ['nullable', 'integer'],
            'titreLecon' => ['nullable', 'string', 'max:200'],
        ]);

        $lecon = Lecon::findOrFail($id);

        try {
            $draft = $generation->generateDraft(
                $lecon,
                isset($validated['ressourceId']) ? (int) $validated['ressourceId'] : null,
                $validated['titreLecon'] ?? null,
            );
        } catch (UnprocessableEntityHttpException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }

        return response()->json([
            'contenuLecon' => $draft['contenu'],
            'ressourceId' => $draft['ressource']->idRessource,
            'titreRessource' => $draft['ressource']->titreRessource,
            'source' => $draft['source'],
        ]);
    }

    /**
     * Delete a lesson.
     *
     * DELETE /api/admin/lecons/{id}
     */
    public function destroy(int $id): JsonResponse
    {
        $this->leconService->deleteLecon($id);

        return response()->json([
            'message' => 'Leçon supprimée avec succès',
        ], 200);
    }

    public function preview(int $id): JsonResponse
    {
        $lecon = $this->leconService->getLeconDetails($id);

        return response()->json([
            'preview' => true,
            'lecon' => new LeconResource($lecon),
        ], 200);
    }

    public function updatePublication(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'statutPublication' => ['required', 'string', 'in:BROUILLON,PUBLIE'],
        ]);

        $lecon = $this->leconService->updateLecon($id, $validated);

        return response()->json([
            'message' => $validated['statutPublication'] === Lecon::STATUT_PUBLIE
                ? 'Leçon publiée.'
                : 'Leçon dépubliée (brouillon).',
            'lecon' => new LeconResource($lecon),
        ], 200);
    }
}
