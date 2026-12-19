<?php

namespace App\Services\Rag;

use App\Models\Cours;
use App\Models\Groupe;
use App\Models\Lecon;
use App\Models\Parcours;
use App\Models\Ressource;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Indexation RAG au fil de l'eau : après l'upload/mise à jour/suppression
 * d'une ressource ou la mise à jour d'une leçon, le document concerné est
 * (ré)indexé ciblé via FastAPI. Best-effort par conception : tout échec est
 * journalisé et n'interrompt jamais l'opération métier. Désactivable via
 * services.rag.auto_index (RAG_AUTO_INDEX=false). Les cours non publiés et
 * les cours sans groupe actif cohérent ne sont jamais indexés.
 */
class RagAutoIndexingService
{
    public function __construct(
        private readonly RagServiceClient $client,
        private readonly RagResourceTextExtractor $extractor,
    ) {}

    public function indexResource(Ressource $resource): void
    {
        try {
            if (! $this->enabled()) {
                return;
            }

            $resource->loadMissing(['lecon.chapitre.cours', 'chapitre.cours']);
            $chapter = $resource->lecon?->chapitre ?? $resource->chapitre;
            $course = $chapter?->cours;
            if (! $chapter || ! $course || ! $course->isPublie()) {
                return;
            }

            $groupIds = $this->eligibleGroupIds((int) $course->idCours);
            if ($groupIds === []) {
                return;
            }

            $extraction = $this->extractor->extract($resource);
            if (($extraction['text'] ?? null) === null) {
                return;
            }

            $title = trim((string) $resource->titreRessource);
            $text = "Cours : {$course->titreCours}\nChapitre : {$chapter->titreChapitre}";
            if ($resource->lecon) {
                $text .= "\nLeçon : {$resource->lecon->titreLecon}";
            }
            $text .= "\nRessource : {$title}";
            $description = trim((string) ($resource->descriptionRessource ?? ''));
            if ($description !== '') {
                $text .= "\nDescription : {$description}";
            }
            $text .= "\nContenu extrait : {$extraction['text']}";

            $this->upsert("resource:{$resource->idRessource}", $text, [
                'course_id' => (int) $course->idCours,
                'group_ids' => $groupIds,
                'chapter_id' => (int) $chapter->idChapitre,
                'lesson_id' => $resource->idLecon !== null ? (int) $resource->idLecon : null,
                'resource_id' => (int) $resource->idRessource,
                'transcription_id' => null,
                'title' => $title,
                'document_type' => 'RESSOURCE',
                'language' => 'und',
            ]);
        } catch (Throwable $exception) {
            Log::warning('Indexation RAG automatique (ressource) échouée.', [
                'resource_id' => $resource->idRessource,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    public function indexLesson(Lecon $lesson): void
    {
        try {
            if (! $this->enabled()) {
                return;
            }

            $lesson->loadMissing(['chapitre.cours']);
            $chapter = $lesson->chapitre;
            $course = $chapter?->cours;
            if (! $chapter || ! $course || ! $course->isPublie()) {
                return;
            }

            $groupIds = $this->eligibleGroupIds((int) $course->idCours);
            if ($groupIds === []) {
                return;
            }

            $body = $this->cleanText((string) ($lesson->contenuLecon ?? ''));
            if ($body === '') {
                $this->client->deleteDocument("lesson:{$lesson->idLecon}");

                return;
            }

            $title = trim((string) $lesson->titreLecon);
            $text = "Cours : {$course->titreCours}\nChapitre : {$chapter->titreChapitre}\nLeçon : {$title}\nContenu : {$body}";

            $this->upsert("lesson:{$lesson->idLecon}", $text, [
                'course_id' => (int) $course->idCours,
                'group_ids' => $groupIds,
                'chapter_id' => (int) $chapter->idChapitre,
                'lesson_id' => (int) $lesson->idLecon,
                'resource_id' => null,
                'transcription_id' => null,
                'title' => $title,
                'document_type' => 'LECON',
                'language' => 'und',
            ]);
        } catch (Throwable $exception) {
            Log::warning('Indexation RAG automatique (leçon) échouée.', [
                'lesson_id' => $lesson->idLecon,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    public function deleteResource(int $resourceId, ?int $courseId): void
    {
        try {
            if (! $this->enabled()) {
                return;
            }

            if ($courseId !== null) {
                $course = Cours::find($courseId);
                if (! $course || ! $course->isPublie()) {
                    return;
                }
            }

            $this->client->deleteDocument("resource:{$resourceId}");
        } catch (Throwable $exception) {
            Log::warning('Suppression RAG automatique (ressource) échouée.', [
                'resource_id' => $resourceId,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    private function enabled(): bool
    {
        return (bool) config('services.rag.auto_index', true);
    }

    /** @param array<string, mixed> $metadata */
    private function upsert(string $documentId, string $text, array $metadata): void
    {
        $sanitized = RagPromptSanitizer::sanitizeDocumentText($text);
        $normalized = preg_replace('/[\p{Z}\s\x{0085}]+/u', ' ', trim($sanitized)) ?? trim($sanitized);

        $this->client->upsertDocument($documentId, [
            'content_hash' => 'sha256:'.hash('sha256', $normalized),
            'text' => $normalized,
            'metadata' => $metadata,
        ]);
    }

    /** @return list<int> */
    private function eligibleGroupIds(int $courseId): array
    {
        return Groupe::where('statutGroupe', Groupe::STATUT_ACTIF)
            ->where(function ($query) use ($courseId): void {
                $query->where(function ($legacy) use ($courseId): void {
                    $legacy->where('idCours', $courseId)
                        ->whereHas('parcours', function ($parcoursQuery) use ($courseId): void {
                            $parcoursQuery->where('statutParcours', '!=', Parcours::STATUT_BROUILLON)
                                ->where('idCours', $courseId);
                        });
                })->orWhereHas('coursAssocies', function ($assoc) use ($courseId): void {
                    $assoc->where('cours.idCours', $courseId);
                });
            })
            ->orderBy('idGroupe')
            ->pluck('idGroupe')
            ->map(static fn ($id): int => (int) $id)
            ->all();
    }

    private function cleanText(string $text): string
    {
        $stripped = preg_replace('~<(script|style)\b[^>]*>.*?</\1>~isu', ' ', $text) ?? $text;
        $stripped = preg_replace('~<\s*br\s*/?>|</\s*(p|div|li|h[1-6]|tr|section|blockquote)\s*>~iu', "\n", $stripped) ?? $stripped;

        return trim(html_entity_decode(strip_tags($stripped), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}
