<?php

namespace App\Services\AI;

use App\Models\Chapitre;
use App\Models\Ressource;
use App\Services\Rag\RagResourceTextExtractor;
use App\Services\Rag\RagRetrievalService;
use Illuminate\Support\Collection;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Génération IA de leçons pour un chapitre, via Cloudflare generateJSON.
 *
 * Deux modes :
 * - generateForChapter() : UNE leçon paginée (4-6 pages), ancrée sur le
 *   texte du PDF du chapitre en priorité, puis le contexte local du
 *   chapitre (résumé, objectifs, leçons) et les extraits RAG du cours.
 * - generateLessonsFromChapterPdf() : UNE leçon par page du PDF du
 *   chapitre (chaque page du document devient une leçon du chapitre).
 *
 * Ne persiste rien : l'enregistrement est décidé par l'appelant
 * (endpoint save=true → LeconService avec pagesLecon).
 */
class ChapterLessonGenerationService
{
    /** Borne le nombre d'appels IA d'une génération « une leçon par page ». */
    public const MAX_PDF_PAGES = 120;

    private const MAX_PDF_CHARS = 12000;

    private const MAX_PAGE_CHARS = 4000;

    public function __construct(
        private readonly CloudflareAIClient $cloudflare,
        private readonly RagRetrievalService $retrieval,
        private readonly RagResourceTextExtractor $extractor,
    ) {
    }

    /**
     * @return array{titreLecon: string, contenuTexte: string, pages: list<array<string, mixed>>, sources: list<array<string, mixed>>}
     *
     * @throws CloudflareAIException              configuration/auth fournisseur
     * @throws UnprocessableEntityHttpException   aucun contenu exploitable (422)
     * @throws RuntimeException                   réponse IA inexploitable (502)
     */
    public function generateForChapter(Chapitre $chapter, ?string $titreLecon = null): array
    {
        $chapter->loadMissing(['cours', 'objectifsPedagogiques', 'lecons']);

        $localContext = [
            'cours' => ($chapter->cours?->titreCours ?? '').' — '.($chapter->cours?->descriptionCours ?? ''),
            'chapitre' => trim($chapter->titreChapitre.' — '.($chapter->descriptionChapitre ?? '')),
            'objectifs' => $chapter->objectifsPedagogiques->map(fn ($objectif) => $objectif->libelle)->values()->all(),
            'leconsExistantes' => $chapter->lecons->map(fn ($lecon) => [
                'titre' => $lecon->titreLecon,
                'contenu' => mb_substr((string) ($lecon->contenuLecon ?? ''), 0, 2000),
            ])->values()->all(),
        ];

        // Contenu propre au chapitre requis (la seule description du cours ne suffit pas).
        $hasLocalMaterial = trim((string) $chapter->descriptionChapitre) !== ''
            || $localContext['objectifs'] !== []
            || $localContext['leconsExistantes'] !== [];

        $query = $titreLecon ?: $chapter->titreChapitre;
        $retrieved = $this->retrieval->retrieve((int) $chapter->idChapitre, $query, 5);
        $sources = $retrieved['sources'];
        $ragText = $sources !== [] ? $this->retrieval->formatForPrompt($sources) : null;

        // PDF joint directement au chapitre : source prioritaire (extraction
        // directe du fichier stocké, sans dépendre de l'index RAG).
        [$pdfText, $pdfSources] = $this->chapterPdfText($chapter);

        if (! $hasLocalMaterial && $ragText === null && $pdfText === null) {
            throw new UnprocessableEntityHttpException(
                'Aucun contenu exploitable pour générer la leçon de ce chapitre : ajoutez un PDF au chapitre, un résumé/objectifs, indexez ses documents (PDF), ou rédigez la leçon manuellement.'
            );
        }

        $schema = [
            'type' => 'object',
            'required' => ['titreLecon', 'pages'],
            'properties' => [
                'titreLecon' => ['type' => 'string', 'minLength' => 3, 'maxLength' => 200],
                'pages' => [
                    'type' => 'array',
                    'minItems' => 3,
                    'maxItems' => 8,
                    'items' => [
                        'type' => 'object',
                        'required' => ['titre', 'sections'],
                        'properties' => [
                            'titre' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 200],
                            'sections' => [
                                'type' => 'array',
                                'minItems' => 1,
                                'maxItems' => 6,
                                'items' => [
                                    'type' => 'object',
                                    'required' => ['titre', 'contenu'],
                                    'properties' => [
                                        'titre' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 200],
                                        'contenu' => ['type' => 'string', 'minLength' => 20, 'maxLength' => 4000],
                                    ],
                                ],
                            ],
                            'exemples' => ['type' => 'array', 'maxItems' => 5, 'items' => ['type' => 'string']],
                            'pointsCles' => ['type' => 'array', 'maxItems' => 6, 'items' => ['type' => 'string']],
                            'resume' => ['type' => 'string', 'maxLength' => 1500],
                        ],
                    ],
                ],
            ],
        ];

        $prompt = "Génère une leçon complète et paginée pour le chapitre « {$chapter->titreChapitre} » du cours « {$chapter->cours?->titreCours} »."
            ."\nContexte local : ".json_encode($localContext, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($pdfText !== null) {
            $prompt .= "\n\nTexte du PDF du chapitre (source prioritaire) :\n{$pdfText}";
        }
        if ($ragText !== null) {
            $prompt .= "\n\nExtraits des documents du cours (source prioritaire) :\n{$ragText}";
        }
        $prompt .= "\n\nLa leçon comporte 4 à 6 pages progressives. Chaque page a un titre, 1 à 3 sections avec titre et contenu, des exemples concrets, des points clés, et un court résumé de page.";

        $decoded = $this->cloudflare->generateJSON($prompt, $schema, [
            'system' => "Tu es un enseignant qui rédige une leçon structurée en pages pour des étudiants. "
                ."Tu réponds UNIQUEMENT avec un objet JSON valide {\"titreLecon\":\"...\",\"pages\":[...]}, sans Markdown ni texte autour. "
                ."Contenus en français clair, texte plein sans Markdown, fidèles aux sources fournies, sans rien inventer.",
            'temperature' => 0.4,
            'max_completion_tokens' => 4096,
        ]);

        $pages = $this->normalizePages(is_array($decoded['pages'] ?? null) ? $decoded['pages'] : []);
        if ($pages === []) {
            throw new RuntimeException('La génération IA a renvoyé une leçon inexploitable. Réessayez ou rédigez la leçon manuellement.');
        }

        $titre = trim((string) ($titreLecon ?: ($decoded['titreLecon'] ?? $chapter->titreChapitre)));

        $ragSources = array_map(static fn (array $source): array => [
            'title' => $source['title'] ?? null,
            'document_type' => $source['document_type'] ?? null,
            'excerpt' => isset($source['excerpt']) ? mb_substr((string) $source['excerpt'], 0, 300) : null,
        ], $sources);

        return [
            'titreLecon' => mb_substr($titre !== '' ? $titre : $chapter->titreChapitre, 0, 200),
            'contenuTexte' => self::flattenPages($pages),
            'pages' => $pages,
            'sources' => [...$pdfSources, ...$ragSources],
        ];
    }

    /**
     * Une leçon par page du PDF joint au chapitre (texte extrait page par
     * page du fichier stocké, un appel Cloudflare par page).
     *
     * @return array{lessons: list<array{titreLecon: string, contenuTexte: string, pages: list<array<string, mixed>>, titreRessource: string, pdfPage: int}>, errors: list<string>, totalPages: int}
     *
     * @throws CloudflareAIException            configuration/auth fournisseur (interruption immédiate)
     * @throws UnprocessableEntityHttpException aucun PDF joint au chapitre (422)
     * @throws RuntimeException                 aucune page exploitable / aucune leçon générée (502)
     */
    public function generateLessonsFromChapterPdf(Chapitre $chapter): array
    {
        $chapter->loadMissing(['cours']);
        $resources = $this->chapterPdfResources((int) $chapter->idChapitre);

        if ($resources->isEmpty()) {
            throw new UnprocessableEntityHttpException(
                'Ce chapitre n\'a aucun PDF joint : ajoutez d\'abord un PDF au chapitre via « Document du chapitre », puis relancez la génération des leçons.'
            );
        }

        $lessons = [];
        $errors = [];
        $totalPages = 0;
        $generatedPages = 0;

        foreach ($resources as $resource) {
            if ($generatedPages >= self::MAX_PDF_PAGES) {
                $errors[] = 'Limite de '.self::MAX_PDF_PAGES.' pages atteinte : les pages suivantes n\'ont pas été générées. Divisez le document en plusieurs PDF/chapitres.';

                break;
            }

            $extracted = $this->extractor->extractPages($resource);
            $pages = $extracted['pages'];
            $totalPages += count($pages);

            $usableText = trim(implode(' ', $pages));
            if ($extracted['reason'] !== null || $usableText === '') {
                $errors[] = "« {$resource->titreRessource} » : ".($extracted['reason'] ?? 'aucun texte extractible (PDF scanné ou vide ?), document ignoré.');

                continue;
            }

            foreach ($pages as $index => $pageText) {
                $pageNumber = $index + 1;
                if (trim($pageText) === '') {
                    continue;
                }
                if ($generatedPages >= self::MAX_PDF_PAGES) {
                    $errors[] = 'Limite de '.self::MAX_PDF_PAGES.' pages atteinte : les pages suivantes n\'ont pas été générées. Divisez le document en plusieurs PDF/chapitres.';

                    break 2;
                }
                $generatedPages++;

                $excerpt = mb_strlen($pageText) > self::MAX_PAGE_CHARS
                    ? mb_substr($pageText, 0, self::MAX_PAGE_CHARS).' […]'
                    : $pageText;

                try {
                    $decoded = $this->generatePageLesson(
                        "Génère une leçon par page : la leçon correspondant à la page {$pageNumber} du document « {$resource->titreRessource} »"
                        ." du chapitre « {$chapter->titreChapitre} » du cours « {$chapter->cours?->titreCours} »."
                        ."\n\nContenu de la page :\n\"\"\"\n{$excerpt}\n\"\"\"",
                    );
                } catch (CloudflareAIException $exception) {
                    if (in_array($exception->category, [
                        CloudflareAIException::CATEGORY_CONFIG_MISSING,
                        CloudflareAIException::CATEGORY_AUTH,
                    ], true)) {
                        throw $exception;
                    }
                    $errors[] = "Page {$pageNumber} de « {$resource->titreRessource} » : génération échouée.";

                    continue;
                } catch (RuntimeException) {
                    $errors[] = "Page {$pageNumber} de « {$resource->titreRessource} » : réponse IA inexploitable.";

                    continue;
                }

                $contenu = trim((string) ($decoded['contenu'] ?? ''));
                if ($contenu === '') {
                    $errors[] = "Page {$pageNumber} de « {$resource->titreRessource} » : contenu généré vide.";

                    continue;
                }

                $normalized = $this->normalizePages([[
                    'titre' => (string) ($decoded['titrePage'] ?? $decoded['titreLecon'] ?? ''),
                    'sections' => [[
                        'titre' => (string) ($decoded['titrePage'] ?? 'Contenu de la page'),
                        'contenu' => $contenu,
                    ]],
                    'exemples' => $decoded['exemples'] ?? [],
                    'pointsCles' => $decoded['pointsCles'] ?? [],
                    'resume' => $decoded['resume'] ?? '',
                ]]);
                if ($normalized === []) {
                    $errors[] = "Page {$pageNumber} de « {$resource->titreRessource} » : leçon générée inexploitable.";

                    continue;
                }

                $titre = trim((string) ($decoded['titreLecon'] ?? ''));
                $lessons[] = [
                    'titreLecon' => mb_substr($titre !== '' ? $titre : $normalized[0]['titre'], 0, 200),
                    'contenuTexte' => self::flattenPages($normalized),
                    'pages' => $normalized,
                    'titreRessource' => (string) $resource->titreRessource,
                    'pdfPage' => $pageNumber,
                ];
            }
        }

        if ($lessons === []) {
            throw new RuntimeException('Aucune leçon n\'a pu être générée depuis le PDF du chapitre. Vérifiez que le document contient du texte extractible, ou rédigez les leçons manuellement.');
        }

        return [
            'lessons' => $lessons,
            'errors' => $errors,
            'totalPages' => $totalPages,
        ];
    }

    /**
     * Appel Cloudflare d'une page en décodage tolérant (chat() + extraction
     * locale), avec un second essai resserré si le modèle 3B produit un JSON
     * inexploitable : tableau au lieu d'objet, champs manquants/mal typés,
     * réponse tronquée ou en boucle — tous observés en réel sur ce modèle,
     * alors que la validation stricte de generateJSON rejetait la page
     * entière. La normalisation (normalizePages) borne ensuite les longueurs.
     *
     * @return array{titreLecon: string, titrePage: ?string, contenu: string, pointsCles: list<string>, resume: string}
     *
     * @throws CloudflareAIException configuration/auth (interruption) ou fournisseur épuisé après essai
     * @throws RuntimeException      réponse inexploitable après les deux essais
     */
    private function generatePageLesson(string $prompt): array
    {
        $system = 'Tu es un enseignant qui rédige une leçon à partir d\'une seule page de document. '
            .'Tu réponds UNIQUEMENT avec un objet JSON valide {"titreLecon":"...","titrePage":"...","contenu":"...","pointsCles":["..."],"resume":"..."}, sans Markdown ni texte autour. '
            .'Le champ "contenu" contient le texte complet de la leçon (120 à 300 mots, paragraphes séparés par des sauts de ligne), en français clair, sans Markdown dans le texte, fidèle uniquement au contenu de la page fournie, sans rien inventer ni répéter. '
            .'"pointsCles" contient 5 éléments maximum.';

        $lastException = null;
        // Le modèle 3B est stochastique sur la conformité JSON d'une page
        // (~2/3 de réussite par appel mesurées en réel) : jusqu'à 3 essais,
        // température décroissante et rappel intégré au prompt.
        foreach ([0.3, 0.1, 0.0] as $attempt => $temperature) {
            $attemptPrompt = $prompt;
            if ($attempt > 0) {
                $attemptPrompt .= "\n\nRappel strict : réponds uniquement avec un objet JSON {\"titreLecon\":\"...\",\"titrePage\":\"...\",\"contenu\":\"...\",\"pointsCles\":[\"...\"],\"resume\":\"...\"} complet en une seule réponse — contenu de 200 mots maximum, 5 points clés maximum, aucun texte hors JSON.";
            }

            try {
                $response = $this->cloudflare->chat([
                    ['role' => 'system', 'content' => $system],
                    ['role' => 'user', 'content' => $attemptPrompt],
                ], [
                    'temperature' => $temperature,
                    'max_completion_tokens' => 2048,
                ]);
                $decoded = $this->decodePageLesson((string) ($response['content'] ?? ''));
                if ($decoded !== null) {
                    return $decoded;
                }
                $lastException = new RuntimeException('La réponse IA de la page est inexploitable (JSON invalide ou contenu manquant).');
            } catch (CloudflareAIException $exception) {
                if (in_array($exception->category, [
                    CloudflareAIException::CATEGORY_CONFIG_MISSING,
                    CloudflareAIException::CATEGORY_AUTH,
                    CloudflareAIException::CATEGORY_ACCOUNT_OR_MODEL_NOT_FOUND,
                ], true)) {
                    throw $exception;
                }
                $lastException = $exception;
            }
        }

        throw $lastException ?? new RuntimeException('La génération IA a renvoyé une leçon inexploitable.');
    }

    /**
     * Décode tolérant la réponse d'une page : accepte tableau enveloppant,
     * clôtures Markdown, champs mal typés (convertis en chaînes) ; exige
     * seulement un titre et un contenu d'au moins 20 caractères.
     *
     * @return array{titreLecon: string, titrePage: ?string, contenu: string, pointsCles: list<string>, resume: string}|null
     */
    private function decodePageLesson(string $content): ?array
    {
        $content = trim($content);
        $content = preg_replace('/^```(?:json)?\s*/i', '', $content) ?? $content;
        $content = preg_replace('/\s*```$/', '', $content) ?? $content;

        $decoded = json_decode(trim($content), true);
        if (is_array($decoded) && array_is_list($decoded)) {
            $first = $decoded[0] ?? null;
            $decoded = (is_array($first) && ! array_is_list($first)) ? $first : null;
        }

        $titre = is_array($decoded) ? ($decoded['titreLecon'] ?? null) : null;
        $contenu = is_array($decoded) ? ($decoded['contenu'] ?? null) : null;

        if (! is_scalar($titre) || ! is_scalar($contenu)) {
            // Secours : le modèle 3B tronque parfois le JSON après le champ
            // « contenu » (points clés en boucle, accolade finale absente).
            // Si titre et contenu sont complets, on les récupère par scan.
            $salvagedTitre = $this->extractJsonStringField($content, 'titreLecon');
            $salvagedContenu = $this->extractJsonStringField($content, 'contenu');
            if ($salvagedTitre === null || $salvagedContenu === null
                || trim($salvagedTitre) === '' || mb_strlen(trim($salvagedContenu)) < 20) {
                return null;
            }

            return [
                'titreLecon' => trim($salvagedTitre),
                'titrePage' => null,
                'contenu' => trim($salvagedContenu),
                'pointsCles' => [],
                'resume' => '',
            ];
        }

        $titre = trim((string) $titre);
        $contenu = trim((string) $contenu);
        if ($titre === '' || mb_strlen($contenu) < 20) {
            return null;
        }

        $points = [];
        $rawPoints = $decoded['pointsCles'] ?? [];
        if (is_string($rawPoints)) {
            $rawPoints = [$rawPoints];
        }
        if (is_array($rawPoints)) {
            foreach ($rawPoints as $point) {
                if (is_scalar($point) && trim((string) $point) !== '') {
                    $points[] = trim((string) $point);
                }
            }
        }

        $stringOrNull = static fn (mixed $value): ?string => is_scalar($value) && trim((string) $value) !== '' ? trim((string) $value) : null;

        return [
            'titreLecon' => $titre,
            'titrePage' => $stringOrNull($decoded['titrePage'] ?? null),
            'contenu' => $contenu,
            'pointsCles' => $points,
            'resume' => $stringOrNull($decoded['resume'] ?? null) ?? '',
        ];
    }

    /**
     * Extrait la valeur complète d'un champ chaîne d'un JSON tronqué, en
     * scannant les échappements. Retourne null si la chaîne n'est pas fermée.
     */
    private function extractJsonStringField(string $content, string $field): ?string
    {
        $marker = '"'.$field.'"';
        $fieldPos = strpos($content, $marker);
        if ($fieldPos === false) {
            return null;
        }

        $colonPos = strpos($content, ':', $fieldPos + strlen($marker));
        if ($colonPos === false) {
            return null;
        }

        $start = strpos($content, '"', $colonPos);
        if ($start === false) {
            return null;
        }

        $out = '';
        $length = strlen($content);
        for ($i = $start + 1; $i < $length; $i++) {
            $char = $content[$i];
            if ($char === '"') {
                return $out;
            }
            if ($char === '\\' && $i + 1 < $length) {
                $next = $content[++$i];
                $out .= match ($next) {
                    'n' => "\n",
                    't' => "\t",
                    'r' => "\r",
                    'b' => "\x08",
                    'f' => "\x0C",
                    'u' => $this->decodeUnicodeEscape($content, $i),
                    default => $next,
                };
                if ($next === 'u') {
                    $i += 4;
                }
                continue;
            }
            $out .= $char;
        }

        return null;
    }

    /** Décode un échappement \uXXXX dont le « u » vient d'être consommé. */
    private function decodeUnicodeEscape(string $content, int $uPosition): string
    {
        $hex = substr($content, $uPosition + 1, 4);
        if (strlen($hex) < 4 || ! ctype_xdigit($hex)) {
            return 'u';
        }

        return mb_chr((int) hexdec($hex)) ?: 'u';
    }

    /** Ressources PDF/TXT jointes directement au chapitre (pas aux leçons). */
    private function chapterPdfResources(int $chapterId): Collection
    {
        return Ressource::query()
            ->where('idChapitre', $chapterId)
            ->whereNotNull('cheminFichier')
            ->where('cheminFichier', '!=', '')
            ->orderBy('idRessource')
            ->get()
            ->filter(function (Ressource $resource): bool {
                $extension = strtolower(pathinfo((string) $resource->cheminFichier, PATHINFO_EXTENSION));

                return $extension === 'pdf'
                    || $extension === 'txt'
                    || strtoupper((string) $resource->typeRessource) === Ressource::TYPE_PDF;
            })
            ->values();
    }

    /**
     * Texte des PDF joints au chapitre, extrait directement des fichiers
     * stockés (indépendant de l'index RAG / du statut du cours).
     *
     * @return array{0: ?string, 1: list<array{title: string, document_type: string, excerpt: string}>}
     */
    private function chapterPdfText(Chapitre $chapter): array
    {
        $parts = [];
        $sources = [];
        $usedChars = 0;

        foreach ($this->chapterPdfResources((int) $chapter->idChapitre) as $resource) {
            if ($usedChars >= self::MAX_PDF_CHARS) {
                break;
            }

            $extracted = $this->extractor->extractPages($resource);
            $text = trim(implode("\n", $extracted['pages']));
            if ($extracted['reason'] !== null || $text === '') {
                continue;
            }

            $remaining = self::MAX_PDF_CHARS - $usedChars;
            $excerpt = mb_strlen($text) > $remaining ? mb_substr($text, 0, $remaining) : $text;
            $parts[] = "[Document : {$resource->titreRessource}]\n{$excerpt}";
            $sources[] = [
                'title' => (string) $resource->titreRessource,
                'document_type' => strtoupper((string) $resource->typeRessource),
                'excerpt' => mb_substr($text, 0, 300),
            ];
            $usedChars += mb_strlen($excerpt);
        }

        return [$parts === [] ? null : implode("\n\n", $parts), $sources];
    }

    /**
     * @param  array<int, mixed>  $rawPages
     * @return list<array{titre: string, sections: list<array{titre: string, contenu: string}>, exemples: list<string>, pointsCles: list<string>, resume: string}>
     */
    private function normalizePages(array $rawPages): array
    {
        $pages = [];
        foreach ($rawPages as $rawPage) {
            if (! is_array($rawPage)) {
                continue;
            }

            $titre = trim((string) ($rawPage['titre'] ?? ''));
            $sections = [];
            foreach ((array) ($rawPage['sections'] ?? []) as $section) {
                if (! is_array($section)) {
                    continue;
                }
                $st = trim((string) ($section['titre'] ?? ''));
                $sc = trim((string) ($section['contenu'] ?? ''));
                if ($st !== '' && $sc !== '') {
                    $sections[] = ['titre' => mb_substr($st, 0, 200), 'contenu' => mb_substr($sc, 0, 4000)];
                }
            }

            if ($titre === '' || $sections === []) {
                continue;
            }

            $strings = static fn (mixed $values): array => is_array($values)
                ? array_values(array_filter(array_map(static fn ($v): string => trim((string) $v), $values), static fn (string $v): bool => $v !== ''))
                : [];

            $pages[] = [
                'titre' => mb_substr($titre, 0, 200),
                'sections' => array_slice($sections, 0, 6),
                'exemples' => array_slice($strings($rawPage['exemples'] ?? []), 0, 5),
                'pointsCles' => array_slice($strings($rawPage['pointsCles'] ?? []), 0, 6),
                'resume' => mb_substr(trim((string) ($rawPage['resume'] ?? '')), 0, 1500),
            ];
        }

        return array_slice($pages, 0, 8);
    }

    /** Aplatit les pages en texte plein (contenuLecon : recherche + repli sans pages). */
    public static function flattenPages(array $pages): string
    {
        $parts = [];
        foreach ($pages as $page) {
            $parts[] = $page['titre'];
            foreach (($page['sections'] ?? []) as $section) {
                $parts[] = ($section['titre'] ?? '')."\n".($section['contenu'] ?? '');
            }
            if (! empty($page['exemples']) && is_array($page['exemples'])) {
                $parts[] = "Exemples :\n".implode("\n", array_map(static fn (string $e): string => '- '.$e, $page['exemples']));
            }
            if (! empty($page['pointsCles']) && is_array($page['pointsCles'])) {
                $parts[] = "Points clés :\n".implode("\n", array_map(static fn (string $p): string => '- '.$p, $page['pointsCles']));
            }
            if (! empty($page['resume'])) {
                $parts[] = "Résumé : ".$page['resume'];
            }
        }

        return implode("\n\n", $parts);
    }
}
