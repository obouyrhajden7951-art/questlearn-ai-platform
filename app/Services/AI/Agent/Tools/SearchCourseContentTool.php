<?php

namespace App\Services\AI\Agent\Tools;

use App\Exceptions\RagServiceException;
use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\Parcours;
use App\Services\AI\Agent\AgentRunContext;
use App\Services\AI\Agent\AgentToolException;
use App\Services\AI\Agent\Contracts\AgentToolInterface;
use App\Services\Rag\RagServiceClient;

/**
 * Recherche de passages pédagogiques dans le RAG (lecture seule).
 *
 * Les périmètres (cours + groupes) sont calculés côté Laravel à partir du
 * contexte administrateur et des groupes éligibles du cours ; le modèle ne
 * peut ni les choisir ni les élargir. Aucune génération n'est demandée au
 * service RAG : seuls des passages indexés sont retournés.
 */
class SearchCourseContentTool implements AgentToolInterface
{
    public function __construct(
        protected RagServiceClient $ragClient,
    ) {
    }

    public function name(): string
    {
        return 'search_course_content';
    }

    public function description(): string
    {
        return 'Rechercher des passages pertinents dans les ressources pédagogiques indexées d\'un cours (leçons, transcriptions, ressources). Retourne des extraits avec leurs références (document, chapitre, leçon, score).';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'query' => [
                    'type' => 'string',
                    'minLength' => 1,
                    'maxLength' => 2000,
                    'description' => 'Question ou mots-clés de la recherche.',
                ],
                'cours_id' => [
                    'type' => 'integer',
                    'minimum' => 1,
                    'description' => 'Identifiant du cours. Doit correspondre au cours du contexte s\'il est défini.',
                ],
                'chapitre_id' => [
                    'type' => 'integer',
                    'minimum' => 1,
                    'description' => 'Limiter la recherche à un chapitre de ce cours (optionnel).',
                ],
                'max_sources' => [
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 10,
                    'description' => 'Nombre maximal de passages retournés (défaut 5).',
                ],
            ],
            'required' => ['query'],
            'additionalProperties' => false,
        ];
    }

    public function execute(array $arguments, AgentRunContext $context): array
    {
        $context->assertAdmin();

        foreach (array_keys($arguments) as $key) {
            if (! in_array($key, ['query', 'cours_id', 'chapitre_id', 'max_sources'], true)) {
                throw new AgentToolException(
                    "Argument non autorisé pour cet outil : {$key}.",
                    AgentToolException::CATEGORY_INVALID_ARGUMENTS,
                    $this->name()
                );
            }
        }

        $query = $arguments['query'] ?? null;
        if (! is_string($query) || trim($query) === '' || mb_strlen($query) > 2000) {
            throw new AgentToolException(
                'L\'argument query est obligatoire (texte non vide, 2000 caractères maximum).',
                AgentToolException::CATEGORY_INVALID_ARGUMENTS,
                $this->name()
            );
        }

        $coursId = $this->resolveCourseId($arguments, $context);
        $cours = Cours::query()->whereKey($coursId)->first();

        if ($cours === null) {
            throw new AgentToolException(
                'Cours introuvable.',
                AgentToolException::CATEGORY_NOT_FOUND,
                $this->name()
            );
        }

        if ($cours->statutCours !== Cours::STATUT_PUBLIE) {
            throw new AgentToolException(
                'Seuls les cours publiés peuvent être recherchés dans le RAG.',
                AgentToolException::CATEGORY_FORBIDDEN,
                $this->name()
            );
        }

        $chapterId = $arguments['chapitre_id'] ?? null;
        if ($chapterId !== null && (! is_int($chapterId) || $chapterId < 1)) {
            throw new AgentToolException(
                'L\'argument chapitre_id doit être un entier positif.',
                AgentToolException::CATEGORY_INVALID_ARGUMENTS,
                $this->name()
            );
        }
        if ($chapterId !== null) {
            $chapter = Chapitre::query()->whereKey($chapterId)->first();
            if ($chapter === null || (int) $chapter->idCours !== $coursId) {
                throw new AgentToolException(
                    'Le chapitre demandé n\'appartient pas au cours ciblé.',
                    AgentToolException::CATEGORY_NOT_FOUND,
                    $this->name()
                );
            }
        }

        $maxSources = $arguments['max_sources'] ?? 5;
        if (! is_int($maxSources) || $maxSources < 1 || $maxSources > 10) {
            throw new AgentToolException(
                'L\'argument max_sources doit être un entier entre 1 et 10.',
                AgentToolException::CATEGORY_INVALID_ARGUMENTS,
                $this->name()
            );
        }

        $groupIds = $this->eligibleGroupIds($cours);
        if ($groupIds === []) {
            throw new AgentToolException(
                'Aucun groupe actif et cohérent pour ce cours : recherche impossible.',
                AgentToolException::CATEGORY_FORBIDDEN,
                $this->name()
            );
        }

        try {
            $response = $this->ragClient->search(
                trim($query),
                [$coursId],
                $groupIds,
                $chapterId,
                $maxSources
            );
        } catch (RagServiceException) {
            throw new AgentToolException(
                'La recherche documentaire est momentanément indisponible.',
                AgentToolException::CATEGORY_INTERNAL,
                $this->name()
            );
        }

        $sources = [];
        foreach ($response['sources'] as $source) {
            if (! $this->sourceIsAuthorized($source, $coursId, $groupIds, $chapterId)) {
                throw new AgentToolException(
                    'Le service RAG a retourné une source hors du périmètre autorisé.',
                    AgentToolException::CATEGORY_INTERNAL,
                    $this->name()
                );
            }

            $sources[] = [
                'document_id' => $source['document_id'],
                'title' => $source['title'],
                'document_type' => $source['document_type'],
                'chapter_id' => $source['chapter_id'] ?? null,
                'lesson_id' => $source['lesson_id'] ?? null,
                'resource_id' => $source['resource_id'] ?? null,
                'transcription_id' => $source['transcription_id'] ?? null,
                'excerpt' => mb_substr((string) $source['excerpt'], 0, 1200),
                'score' => is_numeric($source['score']) ? (float) $source['score'] : null,
            ];
        }

        return [
            'cours_id' => $coursId,
            'chapter_id' => $chapterId,
            'sources' => $sources,
        ];
    }

    /**
     * Le cours provient du contexte du run ; un cours_id fourni par le modèle
     * ne peut que le confirmer, jamais le remplacer.
     *
     * @param  array<string, mixed>  $arguments
     */
    private function resolveCourseId(array $arguments, AgentRunContext $context): int
    {
        $requested = $arguments['cours_id'] ?? null;
        if ($requested !== null && (! is_int($requested) || $requested < 1)) {
            throw new AgentToolException(
                'L\'argument cours_id doit être un entier positif.',
                AgentToolException::CATEGORY_INVALID_ARGUMENTS,
                $this->name()
            );
        }

        if ($context->coursId !== null) {
            if ($requested !== null && $requested !== $context->coursId) {
                throw new AgentToolException(
                    'Le cours demandé ne correspond pas au cours du contexte administrateur.',
                    AgentToolException::CATEGORY_FORBIDDEN,
                    $this->name()
                );
            }

            return $context->coursId;
        }

        if ($requested === null) {
            throw new AgentToolException(
                'L\'argument cours_id est obligatoire sans cours de contexte.',
                AgentToolException::CATEGORY_INVALID_ARGUMENTS,
                $this->name()
            );
        }

        return $requested;
    }

    /**
     * Groupes éligibles du cours (même règle que l'indexation RAG).
     *
     * @return list<int>
     */
    private function eligibleGroupIds(Cours $cours): array
    {
        return Groupe::query()
            ->where('idCours', $cours->idCours)
            ->where('statutGroupe', Groupe::STATUT_ACTIF)
            ->whereHas('parcours', function ($query) use ($cours): void {
                $query->where('statutParcours', '!=', Parcours::STATUT_BROUILLON)
                    ->where('idCours', $cours->idCours);
            })
            ->orderBy('idGroupe')
            ->pluck('idGroupe')
            ->map(static fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * Défense en profondeur : revalidation de chaque source reçue du RAG.
     *
     * @param  array<string, mixed>  $source
     * @param  list<int>  $groupIds
     */
    private function sourceIsAuthorized(array $source, int $coursId, array $groupIds, ?int $chapterId): bool
    {
        if (($source['course_id'] ?? null) !== $coursId) {
            return false;
        }

        $sourceGroups = $source['group_ids'] ?? null;
        if (! is_array($sourceGroups) || array_intersect($sourceGroups, $groupIds) === []) {
            return false;
        }

        if ($chapterId !== null && ($source['chapter_id'] ?? null) !== $chapterId) {
            return false;
        }

        return true;
    }
}
