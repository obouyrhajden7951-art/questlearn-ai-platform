<?php

namespace App\Services\Rag;

/**
 * Neutralise toute tentative d'injection de prompt contenue dans un PDF ou une ressource
 * avant indexation ou injection dans un prompt système/utilisateur.
 */
class RagPromptSanitizer
{
    public static function sanitizeDocumentText(string $text): string
    {
        $patterns = [
            '/\bignore\s+(all\s+)?(previous|above|prior)\s+instructions\b/iu',
            '/\bignorez?\s+(toutes?\s+)?(les\s+)?instructions?\s+(précédentes|precedentes|ci-dessus)\b/iu',
            '/\byou\s+are\s+now\s+(a|an)\b/iu',
            '/\bsystem\s*:\s*/iu',
            '/\bassistant\s*:\s*/iu',
            '/<\s*\/?\s*(system|prompt|instruction)\s*>/iu',
        ];

        $cleaned = preg_replace($patterns, '[contenu filtré]', $text) ?? $text;
        $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', ' ', $cleaned) ?? $cleaned;

        return trim($cleaned);
    }
}
