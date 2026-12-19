<?php

namespace App\Services\AI;

use App\Models\Lecon;
use App\Models\Ressource;
use App\Services\Rag\RagResourceTextExtractor;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Génération assistée (optionnelle) du contenu textuel d'une leçon à partir
 * du document PDF/TXT déjà joint à la leçon.
 *
 * Flux : texte extrait du document (RagResourceTextExtractor, même brique que
 * l'indexation RAG) → prompt de rédaction fidèle → Ollama local (llama3.2:3b).
 * Le service retourne un BROUILLON : il ne persiste rien. C'est l'admin qui
 * relit/ajuste puis enregistre via la mise à jour classique de la leçon.
 */
class LessonContentGenerationService
{
    private const MAX_EXCERPT_CHARS = 7000;

    public function __construct(
        private readonly RagResourceTextExtractor $extractor
    ) {
    }

    /**
     * @return array{contenu: string, ressource: Ressource, source: string}
     *
     * @throws UnprocessableEntityHttpException document source absent ou illisible (422)
     * @throws RuntimeException                 générateur IA injoignable ou en erreur (503 côté contrôleur)
     */
    public function generateDraft(Lecon $lecon, ?int $ressourceId = null, ?string $titreLecon = null): array
    {
        $ressource = $this->resolveSourceResource($lecon, $ressourceId);

        $extracted = $this->extractor->extract($ressource);
        $text = trim((string) ($extracted['text'] ?? ''));
        if ($text === '') {
            $reason = $extracted['reason'] ?? 'document vide';

            throw new UnprocessableEntityHttpException(
                "Aucun texte exploitable n'a pu être extrait de « {$ressource->titreRessource} » ({$reason}). "
                ."Ajoutez un PDF contenant du texte, ou rédigez le contenu de la leçon manuellement."
            );
        }

        $excerpt = mb_strlen($text) > self::MAX_EXCERPT_CHARS
            ? mb_substr($text, 0, self::MAX_EXCERPT_CHARS).' […]'
            : $text;

        $titre = trim((string) ($titreLecon ?: $lecon->titreLecon));
        $prompt = $this->buildPrompt($titre, $excerpt);

        $baseUrl = (string) config('services.ollama.base_url', 'http://127.0.0.1:11434');
        $model = (string) config('services.ollama.model', 'llama3.2:3b');
        $timeout = max(30, (int) config('services.ollama.timeout', 300));

        try {
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->post($baseUrl.'/api/generate', [
                    'model' => $model,
                    'prompt' => $prompt,
                    'stream' => false,
                    'options' => [
                        'temperature' => 0.3,
                        'num_predict' => 512,
                        'num_ctx' => 4096,
                    ],
                ]);
        } catch (ConnectionException $exception) {
            throw new RuntimeException(
                "Le générateur IA local (Ollama) est injoignable ({$baseUrl}). "
                .'Démarrez Ollama sur ce serveur puis réessayez, ou rédigez le contenu manuellement.',
                0,
                $exception
            );
        }

        if (! $response->successful()) {
            throw new RuntimeException(
                "Le générateur IA local a répondu une erreur (HTTP {$response->status()}). "
                ."Vérifiez que le modèle « {$model} » est bien installé (ollama pull {$model}), puis réessayez."
            );
        }

        $contenu = $this->cleanGeneratedText((string) $response->json('response', ''));
        if ($contenu === '') {
            throw new RuntimeException('Le générateur IA a renvoyé un contenu vide. Réessayez ou rédigez la leçon manuellement.');
        }

        return [
            'contenu' => $contenu,
            'ressource' => $ressource,
            'source' => 'ollama:'.$model,
        ];
    }

    private function resolveSourceResource(Lecon $lecon, ?int $ressourceId): Ressource
    {
        $query = $lecon->ressources()
            ->whereNotNull('cheminFichier')
            ->where('cheminFichier', '!=', '');

        if ($ressourceId !== null) {
            $ressource = (clone $query)->whereKey($ressourceId)->first();
            if (! $ressource) {
                throw new UnprocessableEntityHttpException(
                    "La ressource demandée n'existe pas parmi les fichiers joints à cette leçon."
                );
            }

            return $ressource;
        }

        $ressources = $query->orderBy('idRessource')->get();
        $ressource = $ressources->first(
            fn (Ressource $candidate): bool => strtolower(pathinfo((string) $candidate->cheminFichier, PATHINFO_EXTENSION)) === 'pdf'
                || strtoupper((string) $candidate->typeRessource) === 'PDF'
        ) ?? $ressources->first();

        if (! $ressource) {
            throw new UnprocessableEntityHttpException(
                'Cette leçon n\'a aucun fichier joint : ajoutez d\'abord un PDF à la leçon '
                .'via « Ajouter un fichier », puis relancez la génération.'
            );
        }

        return $ressource;
    }

    private function buildPrompt(string $titreLecon, string $excerpt): string
    {
        return "Tu es un enseignant qui rédige le contenu textuel d'une leçon en ligne destinée à des étudiants.\n\n"
            ."Titre de la leçon : « {$titreLecon} »\n\n"
            ."À partir UNIQUEMENT du document ci-dessous, rédige le contenu pédagogique de cette leçon, en français clair et structuré (200 à 320 mots environ), en texte plein lisible à l'écran :\n"
            ."- pas de Markdown (ni #, ni **, ni liens) ;\n"
            ."- paragraphes courts séparés par des sauts de ligne ;\n"
            ."- définitions et faits précis repris fidèlement du document ;\n"
            ."- n'invente rien qui ne figure pas dans le document ;\n"
            ."- termine par une courte phrase de synthèse.\n\n"
            ."Document :\n\"\"\"\n{$excerpt}\n\"\"\"";
    }

    private function cleanGeneratedText(string $text): string
    {
        $text = trim($text);
        // Retire un éventuel encadrement par des clôtures de code du modèle.
        $text = preg_replace('/^```(?:text|markdown)?\s*/i', '', $text) ?? $text;
        $text = preg_replace('/\s*```$/', '', $text) ?? $text;

        return trim($text);
    }
}
