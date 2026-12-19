<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ressource;
use App\Services\Supabase\SupabaseStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Administration du bucket Supabase Storage des PDF de cours.
 * La clé secrète reste côté serveur : le navigateur ne voit que les métadonnées.
 */
class SupabaseStorageController extends Controller
{
    public function __construct(private readonly SupabaseStorageService $storage) {}

    /** Liste les objets du bucket (préfixe optionnel, ex. « chapitre-8 »). */
    public function index(Request $request): JsonResponse
    {
        if (! $this->storage->isConfigured()) {
            return response()->json([
                'message' => 'Supabase n\'est pas configuré côté serveur (SUPABASE_URL / SUPABASE_SECRET_KEY manquants).',
            ], 503);
        }

        $validated = $request->validate([
            'prefix' => ['nullable', 'string', 'max:200'],
        ]);

        try {
            $objects = $this->storage->listObjects((string) ($validated['prefix'] ?? ''));
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }

        return response()->json([
            'bucket' => $this->storage->bucket(),
            'objects' => $objects,
        ]);
    }

    /** Copie le fichier local d'une ressource dans le bucket Supabase. */
    public function copy(Request $request): JsonResponse
    {
        if (! $this->storage->isConfigured()) {
            return response()->json([
                'message' => 'Supabase n\'est pas configuré côté serveur (SUPABASE_URL / SUPABASE_SECRET_KEY manquants).',
            ], 503);
        }

        $validated = $request->validate([
            'ressourceId' => ['required', 'integer'],
        ]);

        $resource = Ressource::findOrFail((int) $validated['ressourceId']);

        try {
            $key = $this->storage->copyResourceToStorage($resource);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }

        return response()->json([
            'message' => 'Document copié dans Supabase Storage.',
            'bucket' => $this->storage->bucket(),
            'ressourceId' => $resource->idRessource,
            'key' => $key,
        ], 201);
    }
}
