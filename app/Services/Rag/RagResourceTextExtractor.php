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
        $pages = $this->extractPages($resource);
        if ($pages['reason'] !== null) {
            return ['text' => null, 'reason' => $pages['reason'], 'mime_type' => $pages['mime_type']];
        }

        $text = trim(implode(' ', $pages['pages']));

        return $text === '' ? $this->ignored('aucun texte exploitable n’a été extrait du fichier.', $pages['mime_type']) : $this->result($text, $pages['mime_type']);
    }

    /**
     * Texte page par page (PDF : une entrée par page, TXT : une seule entrée).
     * Sert à générer une leçon par page du PDF d'un chapitre.
     *
     * @return array{pages: list<string>, reason: string|null, mime_type: string|null}
     */
    public function extractPages(Ressource $resource): array
    {
        $path = str_replace('\\', '/', trim((string) $resource->cheminFichier));
        $storagePrefix = trim((string) config('pedagogie.ressources.storage_path', 'ressources_pedagogiques'), '/');

        if ($path === '' || $storagePrefix === '' || ! str_starts_with($path, $storagePrefix.'/')
            || preg_match('~(^|/)\.{1,2}(/|$)~', $path) === 1
            || str_starts_with($path, '/') || preg_match('/^[A-Za-z]:/', $path)) {
            return $this->ignoredPages('chemin de stockage invalide ou hors du répertoire des ressources.');
        }

        $disk = $this->storage->disk();
        try {
            if (! $disk->exists($path)) {
                return $this->ignoredPages('fichier de ressource introuvable ou inaccessible.');
            }

            $size = $disk->size($path);
            $maxBytes = max(1, (int) config('pedagogie.ressources.max_file_size_kb', 20480)) * 1024;
            if ($size > $maxBytes) {
                return $this->ignoredPages('fichier trop volumineux pour l’extraction.');
            }

            $mimeType = $disk->mimeType($path);
            $contents = $disk->get($path);
        } catch (Throwable) {
            return $this->ignoredPages('fichier de ressource illisible.');
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if ($extension === 'txt') {
            if (! mb_check_encoding($contents, 'UTF-8') || str_contains($contents, "\0")) {
                return $this->ignoredPages('le fichier TXT n’est pas un texte UTF-8 valide.');
            }

            $text = $this->cleanText($contents);

            return ['pages' => $text === '' ? [] : [$text], 'reason' => null, 'mime_type' => $mimeType];
        }

        if ($extension !== 'pdf') {
            return $this->ignoredPages("format .{$extension} non pris en charge (formats disponibles : PDF et TXT).", $mimeType);
        }

        if (! str_starts_with($contents, '%PDF-')) {
            return $this->ignoredPages('le fichier déclaré PDF ne possède pas une signature PDF valide.', $mimeType);
        }

        try {
            $pdf = (new Parser())->parseContent($contents);
            $pages = [];
            foreach ($pdf->getPages() as $page) {
                $pages[] = $this->cleanText($page->getText());
            }
        } catch (Throwable) {
            return $this->ignoredPages('le PDF est illisible, invalide ou protégé.', $mimeType);
        }

        return ['pages' => $pages, 'reason' => null, 'mime_type' => $mimeType];
    }

    /** @return array{text: string|null, reason: string|null, mime_type: string|null} */
    private function result(string $text, ?string $mimeType): array
    {
        if ($text === '') {
            return $this->ignored('aucun texte exploitable n’a été extrait du fichier.', $mimeType);
        }

        return ['text' => $text, 'reason' => null, 'mime_type' => $mimeType];
    }

    /** @return array{pages: list<string>, reason: string, mime_type: string|null} */
    private function ignoredPages(string $reason, ?string $mimeType = null): array
    {
        return ['pages' => [], 'reason' => $reason, 'mime_type' => $mimeType];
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
