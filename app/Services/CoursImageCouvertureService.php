<?php

namespace App\Services;

use App\Models\Cours;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Images de couverture des cours, stockées sur le disque privé
 * existant (RessourceStorage). Le chemin stocké n'est jamais exposé
 * aux clients : seul l'endpoint authentifié sert le fichier, après
 * vérification des permissions par l'appelant.
 */
class CoursImageCouvertureService
{
    public function __construct(
        private readonly RessourceStorage $storage,
    ) {}

    private function assertColumnAvailable(): void
    {
        if (! Schema::hasTable('cours') || ! Schema::hasColumn('cours', 'cheminImageCouverture')) {
            throw new HttpException(503, 'La migration des images de couverture des cours n’a pas encore été appliquée.');
        }
    }

    /**
     * Ajoute ou remplace la couverture. Le nouveau fichier est stocké
     * sous un nom généré par le serveur (hash), l'ancien n'est supprimé
     * qu'après mise à jour réussie de la base.
     */
    public function remplacer(Cours $cours, UploadedFile $file): Cours
    {
        $this->assertColumnAvailable();

        $allowedMimes = array_values(array_unique(array_values(
            config('pedagogie.images_couverture.mimes', ['image/jpeg', 'image/png', 'image/webp'])
        )));
        $mime = $file->getMimeType();
        if (! in_array($mime, $allowedMimes, true)) {
            throw new UnprocessableEntityHttpException('Format d’image non autorisé pour la couverture (JPEG, PNG ou WebP uniquement).');
        }

        $storagePath = config('pedagogie.images_couverture.storage_path', 'images_couverture');
        $newPath = $this->storage->store($file, $storagePath);

        if (! is_string($newPath) || $newPath === '') {
            throw new RuntimeException('L’image de couverture n’a pas pu être enregistrée.');
        }

        $oldPath = $cours->cheminImageCouverture;

        try {
            $cours->update(['cheminImageCouverture' => $newPath]);
        } catch (\Throwable $exception) {
            $this->storage->delete($newPath);

            throw $exception;
        }

        if (is_string($oldPath) && $oldPath !== '' && $oldPath !== $newPath) {
            $this->storage->delete($oldPath);
        }

        return $cours->fresh();
    }

    /**
     * Supprime la couverture (idempotent) : la colonne est remise à
     * null puis le fichier physique est retiré du disque privé.
     */
    public function supprimer(Cours $cours): Cours
    {
        $this->assertColumnAvailable();

        $oldPath = $cours->cheminImageCouverture;

        if (is_string($oldPath) && $oldPath !== '') {
            $cours->update(['cheminImageCouverture' => null]);
            $this->storage->delete($oldPath);
        }

        return $cours->fresh();
    }

    /**
     * Sert le fichier de couverture en inline, sans jamais exposer
     * le chemin physique : nom de téléchargement générique construit
     * côté serveur, type MIME issu du stockage réel.
     */
    public function fichier(Cours $cours): BinaryFileResponse
    {
        $this->assertColumnAvailable();

        if (! $cours->hasImageCouverture()) {
            abort(404, 'Ce cours ne possède pas d’image de couverture.');
        }

        $disk = $this->storage->disk();
        $path = (string) $cours->cheminImageCouverture;

        if (! $disk->exists($path)) {
            abort(404, 'Le fichier de couverture est introuvable.');
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (! in_array($extension, config('pedagogie.images_couverture.extensions', ['jpg', 'jpeg', 'png', 'webp']), true)) {
            abort(404, 'Le fichier de couverture est introuvable.');
        }

        $mime = $disk->mimeType($path) ?: 'application/octet-stream';
        $downloadName = 'couverture-cours-'.$cours->idCours.'.'.$extension;

        return response()->file($disk->path($path), [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.$downloadName.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
