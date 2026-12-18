<?php

namespace App\Services\Rag;

use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\Parcours;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Point d'entrée unique de lecture RAG côté Laravel pour les générations IA.
 *
 * retrieve(chapterId, query, k) retourne les extraits les plus pertinents du
 * périmètre autorisé (cours publié + groupes actifs du parcours), via le
 * service FastAPI/Chroma existant. Best-effort par conception : en cas
 * d'échec (FastAPI arrêté, index vide), les appelants retombent sur leur
 * contexte local (description de chapitre, leçons) sans casser la génération.
 */
class RagRetrievalService
{
    public function __construct(
        private readonly RagServiceClient $client,
    ) {
    }

    /**
     * @param  list<int>|null  $groupIds  Périmètre de groupes imposé par l'appelant
     *                                   (obligatoire pour un étudiant, null = tous les groupes du cours).
     * @return array{sources: list<array<string, mixed>>, error: string|null}
     */
    public function retrieve(int $chapterId, string $query, int $k = 5, ?array $groupIds = null): array
    {
        $chapter = Chapitre::with('cours')->find($chapterId);
        if (! $chapter || ! $chapter->cours) {
            return ['sources' => [], 'error' => 'Chapitre introuvable pour la recherche RAG.'];
        }

        return $this->searchForCourse((int) $chapter->cours->idCours, $query, $k, $chapterId, $groupIds);
    }

    /**
     * @param  list<int>|null  $groupIds
     * @return array{sources: list<array<string, mixed>>, error: string|null}
     */
    public function retrieveForCourse(int $courseId, string $query, int $k = 5, ?int $chapterId = null, ?array $groupIds = null): array
    {
        return $this->searchForCourse($courseId, $query, $k, $chapterId, $groupIds);
    }

    /**
     * @param  list<int>|null  $groupIds
     * @return array{sources: list<array<string, mixed>>, error: string|null}
     */
    private function searchForCourse(int $courseId, string $query, int $k, ?int $chapterId, ?array $groupIds = null): array
    {
        try {
            $course = Cours::find($courseId);
            if (! $course || ! $course->isPublie()) {
                return ['sources' => [], 'error' => 'Cours non publié : recherche RAG ignorée.'];
            }

            $groupIds = $groupIds !== null
                ? array_values(array_unique(array_map('intval', $groupIds)))
                : $this->eligibleGroupIds($courseId);
            if ($groupIds === []) {
                return ['sources' => [], 'error' => 'Aucun groupe actif pour ce cours : recherche RAG ignorée.'];
            }

            $result = $this->client->search(
                $query,
                [$courseId],
                $groupIds,
                $chapterId,
                max(1, min(10, $k)),
            );

            return ['sources' => $result['sources'], 'error' => null];
        } catch (Throwable $exception) {
            Log::warning('Recherche RAG (retrieve) échouée, génération poursuivie avec le contexte local.', [
                'course_id' => $courseId,
                'chapter_id' => $chapterId,
                'message' => $exception->getMessage(),
            ]);

            return ['sources' => [], 'error' => $exception->getMessage()];
        }
    }

    /** @return list<int> */
    private function eligibleGroupIds(int $courseId): array
    {
        return Groupe::where('statutGroupe', Groupe::STATUT_ACTIF)
            ->where(function ($query) use ($courseId): void {
                $query->where('idCours', $courseId)
                    ->orWhereHas('coursAssocies', function ($assoc) use ($courseId): void {
                        $assoc->where('cours.idCours', $courseId);
                    });
            })
            ->orderBy('idGroupe')
            ->pluck('idGroupe')
            ->map(static fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * Formate les sources pour injection dans un prompt, avec citations.
     *
     * @param  list<array<string, mixed>>  $sources
     */
    public function formatForPrompt(array $sources): string
    {
        $parts = [];
        foreach ($sources as $source) {
            $title = trim((string) ($source['title'] ?? 'Document du cours'));
            $excerpt = trim((string) ($source['excerpt'] ?? ''));
            if ($excerpt === '') {
                continue;
            }
            $parts[] = "[Source : {$title}]\n{$excerpt}";
        }

        $text = implode("\n\n", $parts);

        return mb_strlen($text) > 6000 ? mb_substr($text, 0, 6000).' […]' : $text;
    }
}
