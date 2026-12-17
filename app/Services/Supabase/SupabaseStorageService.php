<?php

namespace App\Services\Supabase;

use App\Models\Ressource;
use App\Services\RessourceStorage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Accès serveur au bucket Supabase Storage des PDF de cours.
 * La clé secrète (services.supabase.secret_key) ne quitte jamais le serveur :
 * le navigateur ne reçoit que des listes de métadonnées via l'API admin.
 */
class SupabaseStorageService
{
    public function __construct(private readonly RessourceStorage $storage) {}

    public function isConfigured(): bool
    {
        return trim((string) config('services.supabase.url')) !== ''
            && trim((string) config('services.supabase.secret_key')) !== '';
    }

    public function bucket(): string
    {
        $bucket = trim((string) config('services.supabase.bucket', 'cours-pdf'));

        return $bucket !== '' ? $bucket : 'cours-pdf';
    }

    /** Crée le bucket (privé) s'il n'existe pas encore. */
    public function ensureBucket(): void
    {
        $response = $this->client()->timeout(30)->post($this->storageUrl('/bucket'), [
            'name' => $this->bucket(),
            'public' => false,
        ]);

        if ($response->successful() || str_contains($response->body(), 'already exists')) {
            return;
        }

        throw new RuntimeException('Supabase Storage : création du bucket refusée (HTTP '.$response->status().').');
    }

    /**
     * @return list<array{key: string, name: string, size: int|null}>
     */
    public function listObjects(string $prefix = ''): array
    {
        $prefix = trim($prefix, '/');

        $response = $this->client()->timeout(30)->post($this->storageUrl('/object/list/'.$this->bucket()), [
            'prefix' => $prefix,
            'limit' => 100,
            'offset' => 0,
            'sortBy' => ['column' => 'name', 'order' => 'asc'],
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('Supabase Storage : liste des objets refusée (HTTP '.$response->status().').');
        }

        $objects = [];
        foreach ((array) $response->json() as $item) {
            if (! is_array($item) || empty($item['id']) || ! is_string($item['name'] ?? null)) {
                continue; // Entrées « dossier » (id null) ignorées.
            }
            $objects[] = [
                'key' => $prefix !== '' ? $prefix.'/'.$item['name'] : $item['name'],
                'name' => $item['name'],
                'size' => isset($item['metadata']['size']) ? (int) $item['metadata']['size'] : null,
            ];
        }

        return $objects;
    }

    /** Dépose (ou remplace) un objet dans le bucket. */
    public function uploadObject(string $key, string $contents, string $contentType = 'application/pdf'): void
    {
        $response = $this->client()
            ->timeout(60)
            ->withHeaders(['Content-Type' => $contentType, 'x-upsert' => 'true'])
            ->withBody($contents, $contentType)
            ->put($this->storageUrl('/object/'.$this->bucket().'/'.($key)) );

        if (! $response->successful()) {
            throw new RuntimeException('Supabase Storage : envoi de l\'objet refusé (HTTP '.$response->status().').');
        }
    }

    public function deleteObject(string $key): void
    {
        $response = $this->client()->timeout(30)->delete($this->storageUrl('/object/'.$this->bucket().'/'.ltrim($key, '/')));

        if (! $response->successful()) {
            throw new RuntimeException('Supabase Storage : suppression de l\'objet refusée (HTTP '.$response->status().').');
        }
    }

    /** Clé Storage stable d'une ressource : préfixe par chapitre ou leçon. */
    public function objectKeyForResource(Ressource $resource): string
    {
        $prefix = $resource->idChapitre !== null
            ? 'chapitre-'.$resource->idChapitre
            : ($resource->idLecon !== null ? 'lecon-'.$resource->idLecon : 'divers');
        $slug = Str::slug(Str::beforeLast((string) $resource->titreRessource, '.')) ?: 'document';
        $extension = strtolower(pathinfo((string) $resource->cheminFichier, PATHINFO_EXTENSION)) ?: (strtolower((string) $resource->typeRessource) === 'pdf' ? 'pdf' : 'bin');

        return $prefix.'/ressource-'.$resource->idRessource.'-'.$slug.'.'.$extension;
    }

    /** Copie le fichier local d'une ressource dans le bucket Supabase. */
    public function copyResourceToStorage(Ressource $resource): string
    {
        $path = str_replace('\\', '/', trim((string) $resource->cheminFichier));
        $disk = $this->storage->disk();

        if ($path === '' || ! $disk->exists($path)) {
            throw new RuntimeException('Fichier local introuvable pour cette ressource : copie Supabase impossible.');
        }

        $contents = (string) $disk->get($path);
        $contentType = (string) ($disk->mimeType($path) ?: 'application/pdf');
        $key = $this->objectKeyForResource($resource);

        $this->ensureBucket();
        $this->uploadObject($key, $contents, $contentType);

        return $key;
    }

    private function client(): \Illuminate\Http\Client\PendingRequest
    {
        $secret = (string) config('services.supabase.secret_key');

        return Http::withHeaders([
            'apikey' => $secret,
            'Authorization' => 'Bearer '.$secret,
        ]);
    }

    private function storageUrl(string $path): string
    {
        return rtrim((string) config('services.supabase.url'), '/').'/storage/v1'.$path;
    }
}
