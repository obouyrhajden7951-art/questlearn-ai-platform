<?php

namespace App\Services\Rag;

use App\Exceptions\RagServiceException;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\Parcours;
use App\Models\Ressource;
use App\Models\Transcription;
use Throwable;

class RagCourseIndexingService
{
    public function __construct(
        private RagServiceClient $ragClient,
        private RagResourceTextExtractor $resourceTextExtractor,
    ) {}

    /**
     * Synchronize exactly one course with FastAPI. All remote deletions are
     * limited to IDs returned by FastAPI for this same course.
     *
     * @return array{indexed: int, unchanged: int, ignored: int, deleted: int, errors: list<string>}
     */
    public function syncCourse(int $courseId): array
    {
        $course = Cours::with(['chapitres.lecons.ressources.transcription', 'chapitres.ressourcesDirectes.transcription'])->find($courseId);
        if (! $course) {
            throw new RagServiceException("Cours {$courseId} introuvable ; aucun appel de suppression n’a été effectué.");
        }

        return $this->syncLoadedCourse($course);
    }

    /**
     * @return array{indexed: int, unchanged: int, ignored: int, deleted: int, errors: list<string>}
     */
    private function syncLoadedCourse(Cours $course): array
    {
        $result = [
            'indexed' => 0,
            'unchanged' => 0,
            'ignored' => 0,
            'deleted' => 0,
            'indexed_by_type' => [],
            'unchanged_by_type' => [],
            'ignored_by_type' => [],
            'deleted_by_type' => [],
            'ignored_items' => [],
            'errors' => [],
        ];

        try {
            $existing = $this->ragClient->listDocumentsForCourse((int) $course->idCours);
        } catch (Throwable $exception) {
            $result['errors'][] = "Cours {$course->idCours} : impossible de lire l’index existant — {$exception->getMessage()}";
            return $result;
        }

        if (! $course->isPublie()) {
            $result['ignored']++;
            $this->deleteStaleDocuments($course, $existing, [], $result);
            return $result;
        }

        $groupIds = $this->getEligibleGroupIds($course);
        if (count($groupIds) > 500) {
            $result['errors'][] = "Cours {$course->idCours} : plus de 500 groupes actifs, limite FastAPI dépassée.";
            return $result;
        }

        if ($groupIds === []) {
            $this->ignore($result, 'COURS', "Cours {$course->idCours} : aucun groupe étudiant actif et cohérent.");
            $this->deleteStaleDocuments($course, $existing, [], $result);
            return $result;
        }

        $documents = $this->buildDocuments($course, $groupIds, $result);
        if ($documents === []) {
            $result['errors'][] = "Cours {$course->idCours} : aucun contenu pédagogique exploitable à indexer.";
        }

        $desiredIds = [];
        foreach ($documents as $document) {
            $desiredIds[$document['document_id']] = true;
            try {
                $outcome = $this->ragClient->upsertDocument($document['document_id'], $document['payload']);
                $documentType = $document['payload']['metadata']['document_type'];
                if ($outcome['status'] === 'unchanged') {
                    $result['unchanged']++;
                    $this->incrementTypeCount($result['unchanged_by_type'], $documentType);
                } else {
                    $result['indexed']++;
                    $this->incrementTypeCount($result['indexed_by_type'], $documentType);
                }
            } catch (Throwable $exception) {
                $result['errors'][] = "Cours {$course->idCours}, document {$document['document_id']} : {$exception->getMessage()}";
            }
        }

        $this->deleteStaleDocuments($course, $existing, $desiredIds, $result);

        return $result;
    }

    /** @return list<int> */
    private function getEligibleGroupIds(Cours $course): array
    {
        return $course->groupes()
            ->where('statutGroupe', Groupe::STATUT_ACTIF)
            ->whereHas('parcours', function ($query) use ($course): void {
                $query->where('statutParcours', '!=', Parcours::STATUT_BROUILLON)
                    ->where('idCours', $course->idCours);
            })
            ->orderBy('idGroupe')
            ->pluck('idGroupe')
            ->map(static fn ($id): int => (int) $id)
            ->all();
    }

    /** @param array<string, mixed> $result
     *  @return list<array{document_id: string, payload: array<string, mixed>}>
     */
    private function buildDocuments(Cours $course, array $groupIds, array &$result): array
    {
        $documents = [];
        $courseTitle = $this->cleanText((string) $course->titreCours);
        $courseDescription = $this->cleanText((string) ($course->descriptionCours ?? ''));

        if ($courseDescription !== '') {
            $documents[] = $this->makeDocument(
                "course:{$course->idCours}",
                (int) $course->idCours,
                null,
                null,
                $courseTitle,
                'COURS',
                "Cours : {$courseTitle}\nDescription : {$courseDescription}",
                $groupIds,
            );
        } else {
            $this->ignore($result, 'COURS', "Cours {$course->idCours} : description vide.");
        }

        foreach ($course->chapitres as $chapter) {
            $chapterTitle = $this->cleanText((string) $chapter->titreChapitre);
            $chapterDescription = $this->cleanText((string) ($chapter->descriptionChapitre ?? ''));

            if ($chapterDescription !== '') {
                $documents[] = $this->makeDocument(
                    "chapter:{$chapter->idChapitre}",
                    (int) $course->idCours,
                    (int) $chapter->idChapitre,
                    null,
                    $chapterTitle,
                    'CHAPITRE',
                    "Cours : {$courseTitle}\nChapitre : {$chapterTitle}\nDescription : {$chapterDescription}",
                    $groupIds,
                );
            } else {
                $this->ignore($result, 'CHAPITRE', "Chapitre {$chapter->idChapitre} : description vide.");
            }

            foreach ($chapter->ressourcesDirectes as $resource) {
                $documents = array_merge($documents, $this->buildResourceDocuments(
                    $course,
                    $chapter,
                    null,
                    $resource,
                    $groupIds,
                    $result,
                ));
            }

            foreach ($chapter->lecons as $lesson) {
                $lessonTitle = $this->cleanText((string) $lesson->titreLecon);
                $lessonBody = $this->cleanText((string) ($lesson->contenuLecon ?? ''));
                if ($lessonBody === '') {
                    $this->ignore($result, 'LECON', "Leçon {$lesson->idLecon} : contenu vide.");
                    continue;
                }

                $documents[] = $this->makeDocument(
                    "lesson:{$lesson->idLecon}",
                    (int) $course->idCours,
                    (int) $chapter->idChapitre,
                    $lesson !== null ? (int) $lesson->idLecon : null,
                    $lessonTitle,
                    'LECON',
                    "Cours : {$courseTitle}\nChapitre : {$chapterTitle}\nLeçon : {$lessonTitle}\nContenu : {$lessonBody}",
                    $groupIds,
                );

                foreach ($lesson->ressources as $resource) {
                    $documents = array_merge($documents, $this->buildResourceDocuments(
                        $course,
                        $chapter,
                        $lesson,
                        $resource,
                        $groupIds,
                        $result,
                    ));
                }
            }
        }

        return $documents;
    }

    /** @param array<string, mixed> $result
     *  @return list<array{document_id: string, payload: array<string, mixed>}>
     */
    private function buildResourceDocuments(
        Cours $course,
        \App\Models\Chapitre $chapter,
        ?\App\Models\Lecon $lesson,
        Ressource $resource,
        array $groupIds,
        array &$result,
    ): array {
        $documents = [];
        $resourceId = (int) $resource->idRessource;
        $resourceTitle = $this->cleanText((string) $resource->titreRessource);
        $extraction = $this->resourceTextExtractor->extract($resource);

        if ($extraction['text'] === null) {
            $this->ignore($result, 'RESSOURCE', "Ressource {$resourceId} : {$extraction['reason']}");
        } else {
            $description = $this->cleanText((string) ($resource->descriptionRessource ?? ''));
            $text = "Cours : {$course->titreCours}\nChapitre : {$chapter->titreChapitre}".($lesson !== null ? "\nLeçon : {$lesson->titreLecon}" : '')."\nRessource : {$resourceTitle}";
            if ($description !== '') {
                $text .= "\nDescription : {$description}";
            }
            $text .= "\nContenu extrait : {$extraction['text']}";
            $documents[] = $this->makeDocument(
                "resource:{$resourceId}",
                (int) $course->idCours,
                (int) $chapter->idChapitre,
                $lesson !== null ? (int) $lesson->idLecon : null,
                $resourceTitle,
                'RESSOURCE',
                $text,
                $groupIds,
                $resourceId,
            );
        }

        $transcription = $resource->transcription;
        if (! $transcription) {
            return $documents;
        }

        $transcriptionId = (int) $transcription->idTranscription;
        if ($transcription->statutTranscription !== Transcription::STATUT_TERMINEE) {
            $this->ignore($result, 'TRANSCRIPTION', "Transcription {$transcriptionId} : statut {$transcription->statutTranscription} non indexable.");
            return $documents;
        }

        $transcriptText = (string) $transcription->texte;
        if (! mb_check_encoding($transcriptText, 'UTF-8') || $this->cleanText($transcriptText) === '') {
            $this->ignore($result, 'TRANSCRIPTION', "Transcription {$transcriptionId} : contenu vide ou invalide.");
            return $documents;
        }

        $transcriptText = $this->cleanText($transcriptText);
        $transcriptTitle = "Transcription — {$resourceTitle}";
        $documents[] = $this->makeDocument(
            "transcription:{$transcriptionId}",
            (int) $course->idCours,
            (int) $chapter->idChapitre,
            $lesson !== null ? (int) $lesson->idLecon : null,
            $transcriptTitle,
            'TRANSCRIPTION',
            "Cours : {$course->titreCours}\nChapitre : {$chapter->titreChapitre}".($lesson !== null ? "\nLeçon : {$lesson->titreLecon}" : '')."\nRessource : {$resourceTitle}\nTranscription : {$transcriptText}",
            $groupIds,
            $resourceId,
            $transcriptionId,
            $transcription->langue ?: 'und',
        );

        return $documents;
    }

    /** @return array{document_id: string, payload: array<string, mixed>} */
    private function makeDocument(
        string $documentId,
        int $courseId,
        ?int $chapterId,
        ?int $lessonId,
        string $title,
        string $documentType,
        string $text,
        array $groupIds,
        ?int $resourceId = null,
        ?int $transcriptionId = null,
        string $language = 'und',
    ): array {
        $normalizedText = $this->normalizeWhitespace($text);

        return [
            'document_id' => $documentId,
            'payload' => [
                'content_hash' => 'sha256:'.hash('sha256', $normalizedText),
                'text' => $normalizedText,
                'metadata' => [
                    'course_id' => $courseId,
                    'group_ids' => $groupIds,
                    'chapter_id' => $chapterId,
                    'lesson_id' => $lessonId,
                    'resource_id' => $resourceId,
                    'transcription_id' => $transcriptionId,
                    'title' => $title,
                    'document_type' => $documentType,
                    // The audited MySQL tables have no language column; keep language explicit as unknown.
                    'language' => $language,
                ],
            ],
        ];
    }

    private function cleanText(string $text): string
    {
        $text = preg_replace('~<(script|style)\b[^>]*>.*?</\1>~isu', ' ', $text) ?? $text;
        $text = preg_replace('~<\s*br\s*/?>|</\s*(p|div|li|h[1-6]|tr|section|blockquote)\s*>~iu', "\n", $text) ?? $text;
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return $this->normalizeWhitespace($text);
    }

    private function normalizeWhitespace(string $text): string
    {
        $normalized = preg_replace('/[\p{Z}\s\x{0085}]+/u', ' ', trim($text));

        return trim($normalized ?? $text);
    }

    /**
     * @param array<string, array{document_id: string, course_id: int}> $existing
     * @param array<string, bool> $desiredIds
     * @param array{indexed: int, unchanged: int, ignored: int, deleted: int, errors: list<string>} $result
     */
    private function deleteStaleDocuments(Cours $course, array $existing, array $desiredIds, array &$result): void
    {
        foreach ($existing as $documentId => $document) {
            if (isset($desiredIds[$documentId])) {
                continue;
            }

            // FastAPI scopes this listing by course_id; this is checked again before deletion.
            if (($document['course_id'] ?? null) !== (int) $course->idCours
                || ! preg_match('/^(course|chapter|lesson|resource|transcription):[1-9][0-9]*$/', $documentId)) {
                $result['errors'][] = "Cours {$course->idCours} : identifiant distant refusé, suppression ignorée.";
                continue;
            }

            try {
                $this->ragClient->deleteDocument($documentId);
                $result['deleted']++;
                $prefix = explode(':', $documentId, 2)[0];
                $type = match ($prefix) {
                    'course' => 'COURS',
                    'chapter' => 'CHAPITRE',
                    'lesson' => 'LECON',
                    'resource' => 'RESSOURCE',
                    'transcription' => 'TRANSCRIPTION',
                };
                $this->incrementTypeCount($result['deleted_by_type'], $type);
            } catch (Throwable $exception) {
                $result['errors'][] = "Cours {$course->idCours}, suppression {$documentId} : {$exception->getMessage()}";
            }
        }
    }

    /** @param array<string, mixed> $result */
    private function ignore(array &$result, string $documentType, string $reason): void
    {
        $result['ignored']++;
        $this->incrementTypeCount($result['ignored_by_type'], $documentType);
        $result['ignored_items'][] = $reason;
    }

    /** @param array<string, int> $counts */
    private function incrementTypeCount(array &$counts, string $documentType): void
    {
        $counts[$documentType] = ($counts[$documentType] ?? 0) + 1;
    }
}

