<?php

namespace App\Services\Rag;

use App\Models\Ressource;
use App\Services\RessourceStorage;
use Smalot\PdfParser\Parser;
use Throwable;

class RagResourceTextExtractor
{
    public function __construct(private readonly RessourceStorage $storage) {}

    /** @return array{text: string|null, reason: string|null, mime_type: string|null} */
    public function extract(Ressource $resource): array
    {
        $path = str_replace('\\', '/', trim((string) $resource->cheminFichier));
        $storagePrefix = trim((string) config('pedagogie.ressources.storage_path', 'ressources_pedagogiques'), '/');

        if ($path === '' || $storagePrefix === '' || ! str_starts_with($path, $storagePrefix.'/')
            || preg_match('~(^|/)\.{1,2}(/|$)~', $path) === 1
            || str_starts_with($path, '/') || preg_match('/^[A-Za-z]:/', $path)) {
            return $this->ignored('chemin de stockage invalide ou hors du répertoire des ressources.');
        }

        $disk = $this->storage->disk();
        try {
            if (! $disk->exists($path)) {
                return $this->ignored('fichier de ressource introuvable ou inaccessible.');
            }

            $size = $disk->size($path);
            $maxBytes = max(1, (int) config('pedagogie.ressources.max_file_size_kb', 20480)) * 1024;
            if ($size > $maxBytes) {
                return $this->ignored('fichier trop volumineux pour l’extraction.');
            }

            $mimeType = $disk->mimeType($path);
            $contents = $disk->get($path);
        } catch (Throwable) {
            return $this->ignored('fichier de ressource illisible.');
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if ($extension === 'txt') {
            if (! mb_check_encoding($contents, 'UTF-8') || str_contains($contents, "\0")) {
                return $this->ignored('le fichier TXT n’est pas un texte UTF-8 valide.');
            }

            return $this->result($this->cleanText($contents), $mimeType);
        }

        if ($extension !== 'pdf') {
            return $this->ignored("format .{$extension} non pris en charge (formats disponibles : PDF et TXT).", $mimeType);
        }

        if (! str_starts_with($contents, '%PDF-')) {
            return $this->ignored('le fichier déclaré PDF ne possède pas une signature PDF valide.', $mimeType);
        }

        try {
            $text = (new Parser())->parseContent($contents)->getText();
        } catch (Throwable) {
            return $this->ignored('le PDF est illisible, invalide ou protégé.', $mimeType);
        }

        return $this->result($this->cleanText($text), $mimeType);
    }

    /** @return array{text: string|null, reason: string|null, mime_type: string|null} */
    private function result(string $text, ?string $mimeType): array
    {
        if ($text === '') {
            return $this->ignored('aucun texte exploitable n’a été extrait du fichier.', $mimeType);
        }

        return ['text' => $text, 'reason' => null, 'mime_type' => $mimeType];
    }

    /** @return array{text: null, reason: string, mime_type: string|null} */
    private function ignored(string $reason, ?string $mimeType = null): array
    {
        return ['text' => null, 'reason' => $reason, 'mime_type' => $mimeType];
    }

    private function cleanText(string $text): string
    {
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', ' ', $text) ?? '';
        $text = preg_replace('/[\p{Z}\s\x{0085}]+/u', ' ', trim($text));

        return trim($text ?? '');
    }
}
