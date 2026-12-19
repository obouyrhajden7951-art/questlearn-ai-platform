<?php

namespace App\Services\AI;

use RuntimeException;
use Smalot\PdfParser\Parser;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Throwable;

/**
 * Génération assistée (optionnelle) de chapitres pour un cours, à partir
 * d'un document PDF : le PDF est découpé par tranches de 10 pages et
 * l'IA Cloudflare génère, pour chaque tranche, un titre de chapitre et
 * un résumé fidèle au texte (stocké dans descriptionChapitre).
 *
 * Modèle « Cours → Chapitres » : aucun brouillon n'est persisté ici ;
 * l'admin relit les propositions puis crée les chapitres via les endpoints
 * classiques. Les leçons restent possibles mais ne sont plus nécessaires.
 */
class CourseChapterGenerationService
{
    public const PAGES_PER_CHAPTER = 10;

    public const MAX_PAGES = 120;

    private const MAX_EXCERPT_CHARS = 8000;

    public function __construct(
        private readonly CloudflareAIClient $cloudflare,
    ) {
    }

    /**
     * @return array{totalPages: int, chapters: list<array{titreChapitre: string, descriptionChapitre: string, pages: string}>, errors: list<string>, source: string}
     *
     * @throws CloudflareAIException              configuration/auth fournisseur (interruption immédiate)
     * @throws UnprocessableEntityHttpException   PDF trop volumineux (422)
     * @throws RuntimeException                   PDF illisible ou aucune tranche générée (502)
     */
    public function generateDraftsFromPdfContents(string $contents, ?string $contexteCours = null): array
    {
        if (! str_starts_with($contents, '%PDF-')) {
            throw new RuntimeException('Le fichier envoyé n’est pas un PDF valide.');
        }

        try {
            $pages = (new Parser())->parseContent($contents)->getPages();
        } catch (Throwable) {
            throw new RuntimeException('Le PDF est illisible ou protégé : impossible d’en extraire le texte.');
        }

        $pageTexts = [];
        foreach ($pages as $page) {
            $pageTexts[] = trim(preg_replace('/\s+/u', ' ', $page->getText()) ?? '');
        }

        $totalPages = count($pageTexts);
        if ($totalPages === 0) {
            throw new RuntimeException('Le PDF ne contient aucune page lisible.');
        }
        if ($totalPages > self::MAX_PAGES) {
            throw new UnprocessableEntityHttpException(
                "Ce PDF fait {$totalPages} pages : la génération accepte au maximum ".self::MAX_PAGES
                .' pages par envoi. Divisez le document en plusieurs fichiers.'
            );
        }

        $chapters = [];
        $errors = [];

        foreach (array_chunk(range(1, $totalPages), self::PAGES_PER_CHAPTER) as $chunkPages) {
            $range = $chunkPages[0].'-'.end($chunkPages);
            $text = trim(implode("\n", array_map(static fn (int $page): string => $pageTexts[$page - 1], $chunkPages)));

            if ($text === '') {
                $errors[] = "Pages {$range} : aucun texte extractible, tranche ignorée.";

                continue;
            }

            $excerpt = mb_strlen($text) > self::MAX_EXCERPT_CHARS
                ? mb_substr($text, 0, self::MAX_EXCERPT_CHARS).' […]'
                : $text;

            try {
                $decoded = $this->cloudflare->generateJSON(
                    "Pages {$range} du document."
                    .($contexteCours !== null && trim($contexteCours) !== '' ? " Cours : {$contexteCours}." : '')
                    ."\nExtrait :\n{$excerpt}",
                    [
                        'type' => 'object',
                        'required' => ['titreChapitre', 'resume'],
                        'properties' => [
                            'titreChapitre' => ['type' => 'string', 'minLength' => 3, 'maxLength' => 200],
                            'resume' => ['type' => 'string', 'minLength' => 20, 'maxLength' => 4000],
                        ],
                    ],
                    [
                        'system' => "Tu es un enseignant qui structure un cours en chapitres à partir d'un document. "
                            ."Tu réponds UNIQUEMENT avec un objet JSON valide au format {\"titreChapitre\":\"...\",\"resume\":\"...\"}. "
                            ."Le titre est court et descriptif (80 caractères maximum). "
                            ."Le résumé fait 150 à 260 mots, en français clair, en texte plein sans Markdown, "
                            ."fidèle au document, et couvre les notions principales de cet extrait.",
                        'temperature' => 0.4,
                        'max_completion_tokens' => 1200,
                    ],
                );

                $chapters[] = [
                    'titreChapitre' => mb_substr(trim((string) $decoded['titreChapitre']), 0, 200),
                    'descriptionChapitre' => mb_substr(trim((string) $decoded['resume']), 0, 4000),
                    'pages' => $range,
                ];
            } catch (RuntimeException $exception) {
                $errors[] = "Pages {$range} : réponse IA inexploitable pour cette tranche.";
            } catch (CloudflareAIException $exception) {
                // Configuration/auth : inutile de continuer, toutes les tranches échoueront.
                if (in_array($exception->category, [
                    CloudflareAIException::CATEGORY_CONFIG_MISSING,
                    CloudflareAIException::CATEGORY_AUTH,
                ], true)) {
                    throw $exception;
                }

                $errors[] = "Pages {$range} : génération échouée ({$exception->getMessage()}).";
            }
        }

        if ($chapters === []) {
            throw new RuntimeException(
                'Aucun chapitre n’a pu être généré depuis ce PDF. Vérifiez que le document contient du texte extractible, ou rédigez les chapitres manuellement.'
            );
        }

        return [
            'totalPages' => $totalPages,
            'chapters' => $chapters,
            'errors' => $errors,
            'source' => 'cloudflare:'.$this->cloudflare->getModelName(),
        ];
    }
}
