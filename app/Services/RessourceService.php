<?php

namespace App\Services;

use App\Models\Lecon;
use App\Models\Ressource;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RessourceService
{
    public function __construct(private readonly RessourceStorage $storage) {}

    /** Respect the SQL reference's RESTRICT rule for analyzed resources. */
    public static function assertCanDelete(Ressource $ressource): void
    {
        if (DB::table('analyse_ia')->where('idRessource', $ressource->idRessource)->exists()) {
            abort(409, 'Cette ressource est liée à une analyse IA et ne peut pas être supprimée.');
        }
    }

    /**
     * Create a resource attached to a lesson and store its uploaded file safely.
     */
    public function createRessource(int $idLecon, array $data, UploadedFile $file): Ressource
    {
        Lecon::findOrFail($idLecon);

        $storagePath = config('pedagogie.ressources.storage_path', 'ressources_pedagogiques');
        $storedPath = $this->storage->store($file, $storagePath);

        if (! is_string($storedPath) || $storedPath === '') {
            throw new RuntimeException('Le fichier de la ressource n’a pas pu être enregistré.');
        }

        try {
            return Ressource::create([
                'idLecon' => $idLecon,
                'titreRessource' => $data['titreRessource'],
                'typeRessource' => $data['typeRessource'],
                'cheminFichier' => $storedPath,
                'descriptionRessource' => $data['descriptionRessource'] ?? null,
            ]);
        } catch (\Throwable $exception) {
            $this->storage->delete($storedPath);

            throw $exception;
        }
    }

    /**
     * List all resources of a lesson.
     */
    public function getRessourcesByLecon(int $idLecon): Collection
    {
        Lecon::findOrFail($idLecon);

        return Ressource::where('idLecon', $idLecon)
            ->orderBy('idRessource', 'asc')
            ->get();
    }

    /**
     * Get a resource by its ID.
     */
    public function getRessource(int $idRessource): Ressource
    {
        return Ressource::with('lecon.chapitre.cours')->findOrFail($idRessource);
    }

    /**
     * Update a resource's metadata and optionally replace its file on disk.
     */
    public function updateRessource(int $idRessource, array $data, ?UploadedFile $file = null): Ressource
    {
        $ressource = Ressource::findOrFail($idRessource);
        $oldPath = $ressource->cheminFichier;
        $newPath = null;

        if ($file) {
            $storagePath = config('pedagogie.ressources.storage_path', 'ressources_pedagogiques');
            $newPath = $this->storage->store($file, $storagePath);

            if (! is_string($newPath) || $newPath === '') {
                throw new RuntimeException('Le nouveau fichier de la ressource n’a pas pu être enregistré.');
            }

            $ressource->cheminFichier = $newPath;
        }

        if (isset($data['titreRessource'])) {
            $ressource->titreRessource = $data['titreRessource'];
        }

        if (isset($data['typeRessource'])) {
            $ressource->typeRessource = $data['typeRessource'];
        }

        if (array_key_exists('descriptionRessource', $data)) {
            $ressource->descriptionRessource = $data['descriptionRessource'];
        }

        try {
            if (! $ressource->save()) {
                throw new RuntimeException('La ressource n’a pas pu être mise à jour.');
            }
        } catch (\Throwable $exception) {
            if ($newPath !== null) {
                $this->storage->delete($newPath);
            }

            throw $exception;
        }

        if ($newPath !== null && $oldPath !== $newPath) {
            $this->deleteFileIfUnused($oldPath);
        }

        return $ressource->fresh('lecon');
    }

    /**
     * Delete a resource and remove its file from storage.
     */
    public function deleteRessource(int $idRessource): void
    {
        $ressource = Ressource::findOrFail($idRessource);
        self::assertCanDelete($ressource);

        $path = $ressource->cheminFichier;
        $ressource->delete();

        $this->deleteFileIfUnused($path);
    }

    /** Remove a stored file only after no resource row references it. */
    private function deleteFileIfUnused(?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        if (! Ressource::where('cheminFichier', $path)->exists()) {
            $this->storage->delete($path);
        }
    }

    /**
     * Serve resource file securely for download or streaming.
     */
    public function downloadFile(Ressource $ressource): BinaryFileResponse
    {
        $disk = $this->storage->disk();

        if (! $disk->exists($ressource->cheminFichier)) {
            abort(404, 'Le fichier physique associé est introuvable.');
        }

        $absolutePath = $disk->path($ressource->cheminFichier);
        $extension = pathinfo($ressource->cheminFichier, PATHINFO_EXTENSION);
        $downloadName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $ressource->titreRessource);

        if ($extension && ! str_ends_with($downloadName, '.' . $extension)) {
            $downloadName .= '.' . $extension;
        }

        return response()->download($absolutePath, $downloadName);
    }
}
