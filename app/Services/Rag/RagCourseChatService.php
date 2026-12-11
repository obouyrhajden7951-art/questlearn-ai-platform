<?php

namespace App\Services\Rag;

use App\Exceptions\CourseNotAccessibleException;
use App\Exceptions\RagServiceException;
use App\Models\Chapitre;
use App\Models\ConversationIA;
use App\Models\Cours;
use App\Models\Lecon;
use App\Models\Ressource;
use App\Models\Transcription;
use App\Models\Utilisateur;
use App\Services\EtudiantCoursService;
use App\Services\EtudiantGroupeAccesService;
use Illuminate\Support\Str;

class RagCourseChatService
{
    private const NO_CONTEXT_ANSWER = 'Je ne trouve pas d’information suffisante dans les cours et ressources auxquels tu as accès pour répondre avec fiabilité.';

    public function __construct(
        private readonly RagServiceClient $ragClient,
        private readonly EtudiantCoursService $courseAccess,
        private readonly EtudiantGroupeAccesService $groupAccess,
    ) {}

    /**
     * @param list<array{role: string, content: string}> $history
     * @return array{answer: string, sources: list<array{document_id: string, title: string, document_type: string, excerpt: string, chapter_id: int|null, lesson_id: int|null}>}
     */
    /**
     * Résout et vérifie le périmètre autorisé (groupe cohérent, chapitre du cours, cours publié).
     *
     * @return array{chapter: Chapitre|null, course: Cours, allowedCourseIds: list<int>, allowedGroupIds: list<int>}
     */
    private function resolveScope(Utilisateur $student, ConversationIA $conversation): array
    {
        $group = $this->groupAccess->getGroupeActifCoherent($student);
        if (! $group) {
            throw new CourseNotAccessibleException();
        }

        $chapter = null;
        if ($conversation->idChapitre !== null) {
            $chapter = Chapitre::find((int) $conversation->idChapitre);
            if (! $chapter) {
                throw new CourseNotAccessibleException();
            }
            if ((int) $chapter->idCours !== (int) $group->idCours) {
                throw new CourseNotAccessibleException();
            }
        }

        /** @var Cours $course */
        $course = $this->courseAccess->verifyCourseAccess((int) $group->idCours, $student);

        return [
            'chapter' => $chapter,
            'course' => $course,
            'allowedCourseIds' => [(int) $course->idCours],
            'allowedGroupIds' => [(int) $group->idGroupe],
        ];
    }

    /** Vérification d'accès sans appel au service RAG (pour pré-contrôle avant streaming). */
    public function assertCanAnswer(Utilisateur $student, ConversationIA $conversation): void
    {
        $this->resolveScope($student, $conversation);
    }

    /**
     * Valide et normalise les sources renvoyées par FastAPI (doit toutes être autorisées).
     *
     * @return list<array{document_id: string, title: string, document_type: string, excerpt: string, chapter_id: int|null, lesson_id: int|null}>
     */
    private function validateSources(array $rawSources, array $allowedCourseIds, array $allowedGroupIds): array
    {
        $sources = [];
        foreach ($rawSources as $source) {
            if (! $this->sourceIsAuthorized($source, $allowedCourseIds, $allowedGroupIds)) {
                // Do not return or store a model answer that may have used an unverified source.
                throw new RagServiceException('FastAPI a retourné une source qui ne peut pas être autorisée.');
            }

            $sources[] = [
                'document_id' => $source['document_id'],
                'title' => mb_substr($source['title'], 0, 300),
                'document_type' => $source['document_type'],
                'excerpt' => mb_substr($source['excerpt'], 0, 2000),
                'chapter_id' => $source['chapter_id'] ?? null,
                'lesson_id' => $source['lesson_id'] ?? null,
            ];
        }

        return $sources;
    }

    public function answer(Utilisateur $student, ConversationIA $conversation, string $question, array $history): array
    {
        ['chapter' => $chapter, 'allowedCourseIds' => $allowedCourseIds, 'allowedGroupIds' => $allowedGroupIds]
            = $this->resolveScope($student, $conversation);

        $response = $this->ragClient->chat([
            'request_id' => (string) Str::uuid(),
            'allowed_course_ids' => $allowedCourseIds,
            'allowed_group_ids' => $allowedGroupIds,
            'chapter_id' => $chapter ? (int) $chapter->idChapitre : null,
            'question' => mb_substr($question, 0, 2000),
            'history' => array_slice($history, -10),
            'max_sources' => 5,
            'max_context_chars' => 12000,
        ]);

        $sources = $this->validateSources($response['sources'], $allowedCourseIds, $allowedGroupIds);

        return [
            'answer' => $sources === [] ? self::NO_CONTEXT_ANSWER : $response['answer'],
            'sources' => $sources,
        ];
    }

    /**
     * Variante streaming : les sources sont validées AVANT tout relais à l'étudiant,
     * puis les tokens sont transmis au fil de la génération via $onEvent.
     * Divergence assumée vs answer() : le correcteur post-génération processeur/RAM
     * n'est pas appliqué (les tokens sont déjà affichés) ; le prompt système porte
     * la même consigne factuelle.
     *
     * @param  list<array{role: string, content: string}>  $history
     * @param  callable(string, array): void  $onEvent
     * @return array{answer: string, sources: array, metrics: array}
     */
    public function answerStream(Utilisateur $student, ConversationIA $conversation, string $question, array $history, callable $onEvent): array
    {
        ['chapter' => $chapter, 'allowedCourseIds' => $allowedCourseIds, 'allowedGroupIds' => $allowedGroupIds]
            = $this->resolveScope($student, $conversation);

        $validatedSources = null;

        $result = $this->ragClient->chatStream([
            'request_id' => (string) Str::uuid(),
            'allowed_course_ids' => $allowedCourseIds,
            'allowed_group_ids' => $allowedGroupIds,
            'chapter_id' => $chapter ? (int) $chapter->idChapitre : null,
            'question' => mb_substr($question, 0, 2000),
            'history' => array_slice($history, -10),
            'max_sources' => 5,
            'max_context_chars' => 12000,
        ], function (string $type, array $data) use (&$validatedSources, $allowedCourseIds, $allowedGroupIds, $onEvent) {
            if ($type === 'sources') {
                $validatedSources = $this->validateSources($data['sources'] ?? [], $allowedCourseIds, $allowedGroupIds);
                $onEvent('sources', ['sources' => $validatedSources]);

                return;
            }
            if ($type === 'token') {
                $onEvent('token', $data);
            }
        });

        $sources = $validatedSources ?? $this->validateSources($result['sources'], $allowedCourseIds, $allowedGroupIds);
        $answer = $result['answer'] !== '' ? $result['answer'] : self::NO_CONTEXT_ANSWER;

        return [
            'answer' => $answer,
            'sources' => $sources,
            'metrics' => $result['metrics'],
        ];
    }

    /** @param array<string, mixed> $source
     *  @param list<int> $courseIds
     *  @param list<int> $groupIds
     */
    private function sourceIsAuthorized(array $source, array $courseIds, array $groupIds): bool
    {
        if (! in_array($source['course_id'], $courseIds, true)
            || ! array_intersect($source['group_ids'], $groupIds)
            || trim($source['title']) === ''
            || trim($source['excerpt']) === '') {
            return false;
        }

        if (! preg_match('/^(course|chapter|lesson|resource|transcription):([1-9][0-9]*)$/', $source['document_id'], $matches)) {
            return false;
        }

        $prefix = $matches[1];
        $documentId = (int) $matches[2];
        $chapterId = $source['chapter_id'] ?? null;
        $lessonId = $source['lesson_id'] ?? null;
        $expectedType = match ($prefix) {
            'course' => 'COURS',
            'chapter' => 'CHAPITRE',
            'lesson' => 'LECON',
            'resource' => 'RESSOURCE',
            'transcription' => 'TRANSCRIPTION',
        };
        if ($source['document_type'] !== $expectedType) {
            return false;
        }

        return match ($prefix) {
            'course' => $documentId === $source['course_id'] && $chapterId === null && $lessonId === null,
            'chapter' => $documentId === $chapterId && $lessonId === null
                && Chapitre::query()->where('idChapitre', $documentId)->where('idCours', $source['course_id'])->exists(),
            'lesson' => $documentId === $lessonId && $chapterId !== null
                && Lecon::query()->where('idLecon', $documentId)->where('idChapitre', $chapterId)
                    ->whereHas('chapitre', fn ($query) => $query->where('idCours', $source['course_id']))->exists(),
            'resource' => $chapterId !== null && $lessonId !== null
                && Ressource::query()->where('idRessource', $documentId)->where('idLecon', $lessonId)
                    ->whereHas('lecon', fn ($query) => $query->where('idLecon', $lessonId)->where('idChapitre', $chapterId)
                        ->whereHas('chapitre', fn ($chapterQuery) => $chapterQuery->where('idCours', $source['course_id'])))->exists(),
            'transcription' => $chapterId !== null && $lessonId !== null
                && Transcription::query()->where('idTranscription', $documentId)
                    ->whereHas('ressource', fn ($resourceQuery) => $resourceQuery
                        ->whereHas('lecon', fn ($lessonQuery) => $lessonQuery->where('idLecon', $lessonId)->where('idChapitre', $chapterId)
                            ->whereHas('chapitre', fn ($chapterQuery) => $chapterQuery->where('idCours', $source['course_id']))))->exists(),
        };
    }
}
