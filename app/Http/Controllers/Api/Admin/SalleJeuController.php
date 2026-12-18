<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSalleRequest;
use App\Http\Requests\Admin\UpdateSalleRequest;
use App\Http\Resources\Admin\DefiResource;
use App\Http\Resources\Admin\SalleJeuResource;
use App\Models\SalleJeu;
use App\Services\AI\CloudflareAIException;
use App\Services\AI\SalleDefiGenerationService;
use App\Services\SalleJeuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class SalleJeuController extends Controller
{
    public function __construct(
        protected SalleJeuService $salleService,
        protected SalleDefiGenerationService $defiGenerationService
    ) {}

    /**
     * Génère plusieurs défis (QCM/ÉNIGME) pour cette salle via l'IA Cloudflare,
     * persistés en brouillons A_VALIDER à valider par l'admin.
     *
     * POST /api/admin/salles-jeu/{id}/generate-defis  {types?, nombreDefis?, difficulte?}
     */
    public function generateDefis(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'types' => ['nullable', 'array'],
            'types.*' => ['string', 'in:QCM,ENIGME,VRAI_FAUX,OUVERTE,VIDEO_INTERACTIVE,LIAISON'],
            'nombreDefis' => ['nullable', 'integer', 'between:1,3'],
            'difficulte' => ['nullable', 'string', 'in:FACILE,MOYENNE,DIFFICILE'],
            'videoUrl' => ['nullable', 'string', 'url', 'max:500'],
        ], [
            'types.*.in' => 'Types générables : QCM, ENIGME, VRAI_FAUX, OUVERTE, VIDEO_INTERACTIVE, LIAISON.',
            'nombreDefis.between' => 'Vous pouvez générer de 1 à 3 défis à la fois.',
            'difficulte.in' => 'La difficulté doit être FACILE, MOYENNE ou DIFFICILE.',
            'videoUrl.url' => 'L’URL vidéo doit être une adresse valide.',
        ]);

        $salle = SalleJeu::findOrFail($id);

        try {
            $result = $this->defiGenerationService->generateForSalle(
                $salle,
                $validated['types'] ?? ['QCM', 'ENIGME'],
                (int) ($validated['nombreDefis'] ?? 2),
                $validated['difficulte'] ?? null,
                $validated['videoUrl'] ?? null,
            );
        } catch (CloudflareAIException $exception) {
            $notConfigured = in_array($exception->category, [
                CloudflareAIException::CATEGORY_CONFIG_MISSING,
                CloudflareAIException::CATEGORY_AUTH,
            ], true);

            return response()->json([
                'message' => $notConfigured
                    ? 'La génération IA Cloudflare n’est pas configurée sur ce serveur (CLOUDFLARE_ACCOUNT_ID / CLOUDFLARE_API_TOKEN manquants ou refusés). Créez les défis manuellement.'
                    : 'La génération IA Cloudflare a échoué : '.$exception->getMessage(),
            ], $notConfigured ? 503 : 502);
        } catch (UnprocessableEntityHttpException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 502);
        }

        return response()->json([
            'message' => 'Défis générés avec succès (brouillons en attente de validation).',
            'salleId' => (int) $salle->idSalle,
            'defis' => DefiResource::collection(collect($result['defis'])),
            'errors' => $result['errors'],
            'sources' => $result['sources'] ?? [],
            'source' => $result['source'],
        ]);
    }

    /**
     * Liste des salles de jeu.
     */
    public function index(Request $request): JsonResponse
    {
        $salles = $this->salleService->getSalles($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Liste des salles de jeu récupérée avec succès.',
            'data' => SalleJeuResource::collection($salles)->response()->getData(true),
        ]);
    }

    /**
     * Créer une salle de jeu.
     */
    public function store(StoreSalleRequest $request): JsonResponse
    {
        $salle = $this->salleService->createSalle(
            $request->validated(),
            $request->file('image3d'),
            $request->file('scene3d')
        );

        return response()->json([
            'success' => true,
            'message' => 'Salle de jeu créée avec succès.',
            'data' => new SalleJeuResource($salle),
        ], 201);
    }

    /**
     * Détails d'une salle de jeu.
     */
    public function show(int $id): JsonResponse
    {
        $salle = $this->salleService->getSalleDetails($id);

        return response()->json([
            'success' => true,
            'message' => 'Détails de la salle de jeu récupérés avec succès.',
            'data' => new SalleJeuResource($salle),
        ]);
    }

    /**
     * Modifier une salle de jeu.
     */
    public function update(UpdateSalleRequest $request, int $id): JsonResponse
    {
        $salle = $this->salleService->updateSalle(
            $id,
            $request->validated(),
            $request->file('image3d'),
            $request->file('scene3d')
        );

        return response()->json([
            'success' => true,
            'message' => 'Salle de jeu mise à jour avec succès.',
            'data' => new SalleJeuResource($salle),
        ]);
    }

    /**
     * Résultats et historique des étudiants pour une salle (validées, échouées, en cours).
     */
    public function progressions(int $id): JsonResponse
    {
        $data = $this->salleService->getResultatsEtudiants($id);

        return response()->json([
            'success' => true,
            'message' => 'Résultats des étudiants pour cette salle récupérés avec succès.',
            'data' => $data,
        ]);
    }

    /**
     * Supprimer une salle de jeu.
     */
    public function destroy(int $id): JsonResponse
    {
        $this->salleService->deleteSalle($id);

        return response()->json([
            'success' => true,
            'message' => 'Salle de jeu supprimée avec succès.',
        ]);
    }
}
