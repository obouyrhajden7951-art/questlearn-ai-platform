<?php

namespace App\Services\Rag;

use App\Exceptions\RagServiceException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class RagServiceClient
{
    private string $baseUrl;
    private string $token;
    private int $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.rag.base_url'), '/');
        $this->token = (string) config('services.rag.token');
        $this->timeout = max(1, (int) config('services.rag.timeout', 30));
    }

    /**
     * Return the currently indexed document IDs for one course only.
     * The endpoint returns no document text.
     *
     * @return array<string, array{document_id: string, course_id: int}>
     */
    public function listDocumentsForCourse(int $courseId): array
    {
        if ($courseId < 1) {
            throw new RagServiceException('L’identifiant du cours doit être positif.');
        }

        $documents = [];
        $offset = 0;

        do {
            $page = $this->send(
                fn (PendingRequest $request): Response => $request->get('/v1/documents', [
                    'course_id' => $courseId,
                    'limit' => 500,
                    'offset' => $offset,
                ]),
                'list documents',
            );
            $data = $this->decodeSuccessfulResponse($page, 'list documents');

            if (($data['course_id'] ?? null) !== $courseId || ! is_array($data['documents'] ?? null)) {
                throw new RagServiceException('FastAPI a retourné une liste de documents invalide.');
            }

            foreach ($data['documents'] as $document) {
                if (! is_array($document)
                    || ! is_string($document['document_id'] ?? null)
                    || ($document['course_id'] ?? null) !== $courseId) {
                    throw new RagServiceException('FastAPI a retourné des métadonnées de document invalides.');
                }

                $documents[$document['document_id']] = [
                    'document_id' => $document['document_id'],
                    'course_id' => $courseId,
                ];
            }

            $hasMore = $data['has_more'] ?? false;
            $nextOffset = $data['next_offset'] ?? null;
            if (! is_bool($hasMore) || ($hasMore && (! is_int($nextOffset) || $nextOffset <= $offset))) {
                throw new RagServiceException('FastAPI a retourné une pagination invalide.');
            }

            if ($hasMore) {
                $offset = $nextOffset;
            }
        } while ($hasMore);

        return $documents;
    }

    /** @param array<string, mixed> $payload
     *  @return array{document_id: string, content_hash: string, chunks_written: int, status: string}
     */
    public function upsertDocument(string $documentId, array $payload): array
    {
        $path = '/v1/documents/'.rawurlencode($documentId);
        $data = $this->decodeSuccessfulResponse(
            $this->send(fn (PendingRequest $request): Response => $request->put($path, $payload), 'upsert document'),
            'upsert document',
        );

        if (($data['document_id'] ?? null) !== $documentId
            || ! is_string($data['content_hash'] ?? null)
            || ! is_int($data['chunks_written'] ?? null)
            || ! in_array($data['status'] ?? null, ['indexed', 'unchanged'], true)) {
            throw new RagServiceException('FastAPI a retourné un résultat d’indexation invalide.');
        }

        return $data;
    }

    public function deleteDocument(string $documentId): int
    {
        $path = '/v1/documents/'.rawurlencode($documentId);
        $data = $this->decodeSuccessfulResponse(
            $this->send(fn (PendingRequest $request): Response => $request->delete($path), 'delete document'),
            'delete document',
        );

        if (($data['document_id'] ?? null) !== $documentId
            || ($data['status'] ?? null) !== 'deleted'
            || ! is_int($data['chunks_deleted'] ?? null)) {
            throw new RagServiceException('FastAPI a retourné un résultat de suppression invalide.');
        }

        return $data['chunks_deleted'];
    }

    /** @param array<string, mixed> $payload
     *  @return array{answer: string, sources: list<array<string, mixed>>, model: string, embedding_model: string, request_id: string}
     */
    public function chat(array $payload): array
    {
        $requestId = $payload['request_id'] ?? null;
        if (! is_string($requestId) || $requestId === '') {
            throw new RagServiceException('La requête RAG ne possède pas d’identifiant valide.');
        }

        $data = $this->decodeSuccessfulResponse(
            $this->send(fn (PendingRequest $request): Response => $request->post('/v1/chat', $payload), 'chat'),
            'chat',
        );
        if (($data['request_id'] ?? null) !== $requestId
            || ! is_string($data['answer'] ?? null)
            || trim($data['answer']) === ''
            || mb_strlen($data['answer']) > 20000
            || ! is_string($data['model'] ?? null)
            || ! is_string($data['embedding_model'] ?? null)
            || ! is_array($data['sources'] ?? null)
            || ! array_is_list($data['sources'])
            || count($data['sources']) > 10) {
            throw new RagServiceException('FastAPI a retourné une réponse de chat invalide.');
        }

        $this->assertValidSources($data['sources'], 'chat');

        return [
            'answer' => $data['answer'],
            'sources' => $data['sources'],
            'model' => $data['model'],
            'embedding_model' => $data['embedding_model'],
            'request_id' => $data['request_id'],
        ];
    }

    /**
     * Chat en streaming SSE via POST /v1/chat/stream.
     * $onEvent(string $type, array $data) est appelé pour chaque événement
     * (« sources », « token ») au fil de la génération ; un événement « error »
     * du service distant lève une RagServiceException (aucune persistance côté appelant).
     *
     * @param  callable(string, array): void  $onEvent
     * @return array{answer: string, sources: array, metrics: array}
     */
    public function chatStream(array $payload, callable $onEvent): array
    {
        if ($this->baseUrl === '' || $this->token === '') {
            throw new RagServiceException('Le service RAG n’est pas configuré (RAG_SERVICE_URL/RAG_API_TOKEN).');
        }

        try {
            $response = Http::baseUrl($this->baseUrl)
                ->withToken($this->token)
                ->acceptJson()
                ->asJson()
                ->withOptions(['stream' => true])
                ->timeout($this->timeout)
                ->connectTimeout(min($this->timeout, 5))
                ->post('/v1/chat/stream', $payload);
        } catch (ConnectionException $exception) {
            throw new RagServiceException("FastAPI est indisponible ou le délai a expiré pendant l’opération : chat/stream.", previous: $exception);
        }

        if (! $response->successful()) {
            $status = $response->status();
            throw new RagServiceException("Échec FastAPI pour chat/stream : réponse HTTP en erreur (HTTP {$status}).");
        }

        $answer = '';
        $sources = [];
        $metrics = [];
        $buffer = '';
        $body = $response->getBody();

        $handleBlock = function (string $block) use (&$answer, &$sources, &$metrics, $onEvent): void {
            foreach (explode("\n", $block) as $line) {
                if (! str_starts_with($line, 'data:')) {
                    continue;
                }
                $decoded = json_decode(trim(substr($line, 5)), true);
                if (! is_array($decoded) || ! isset($decoded['type'])) {
                    continue;
                }
                if ($decoded['type'] === 'error') {
                    throw new RagServiceException((string) ($decoded['message'] ?? 'Erreur du service RAG pendant la génération.'));
                }
                if ($decoded['type'] === 'sources') {
                    $sources = $decoded['sources'] ?? [];
                }
                if ($decoded['type'] === 'token') {
                    $answer .= (string) ($decoded['content'] ?? '');
                }
                if ($decoded['type'] === 'done') {
                    $metrics = $decoded;
                }
                $onEvent((string) $decoded['type'], $decoded);
            }
        };

        while (! $body->eof()) {
            $buffer .= $body->read(4096);
            while (($pos = strpos($buffer, "\n\n")) !== false) {
                $handleBlock(substr($buffer, 0, $pos));
                $buffer = (string) substr($buffer, $pos + 2);
            }
        }
        if (trim($buffer) !== '') {
            $handleBlock($buffer);
        }

        return [
            'answer' => trim($answer),
            'sources' => $sources,
            'metrics' => $metrics,
        ];
    }

    /**
     * Recherche documentaire seule (sans génération) via POST /v1/search.
     * Les périmètres doivent être calculés et vérifiés par l'appelant côté
     * Laravel ; ils sont transmis tels quels au service RAG.
     *
     * @param  list<int>  $allowedCourseIds
     * @param  list<int>  $allowedGroupIds
     * @return array{sources: list<array<string, mixed>>, embedding_model: string, request_id: string}
     */
    public function search(string $query, array $allowedCourseIds, array $allowedGroupIds, ?int $chapterId = null, ?int $maxSources = null, ?string $requestId = null): array
    {
        if (trim($query) === '') {
            throw new RagServiceException('La requête de recherche RAG est vide.');
        }

        foreach (['cours' => $allowedCourseIds, 'groupes' => $allowedGroupIds] as $label => $ids) {
            if ($ids === [] || array_filter($ids, fn (mixed $id): bool => ! is_int($id) || $id < 1) !== []) {
                throw new RagServiceException("Le périmètre de recherche RAG ({$label}) est invalide.");
            }
        }

        if ($chapterId !== null && $chapterId < 1) {
            throw new RagServiceException('Le filtre de chapitre de la recherche RAG est invalide.');
        }

        if ($maxSources !== null && ($maxSources < 1 || $maxSources > 10)) {
            throw new RagServiceException('Le nombre maximal de sources de la recherche RAG est invalide.');
        }

        $requestId = ($requestId !== null && $requestId !== '') ? $requestId : (string) Str::uuid();

        $payload = [
            'request_id' => $requestId,
            'query' => $query,
            'allowed_course_ids' => array_values($allowedCourseIds),
            'allowed_group_ids' => array_values($allowedGroupIds),
        ];
        if ($chapterId !== null) {
            $payload['chapter_id'] = $chapterId;
        }
        if ($maxSources !== null) {
            $payload['max_sources'] = $maxSources;
        }

        $data = $this->decodeSuccessfulResponse(
            $this->send(fn (PendingRequest $request): Response => $request->post('/v1/search', $payload), 'search'),
            'search',
        );

        if (($data['request_id'] ?? null) !== $requestId
            || ! is_string($data['embedding_model'] ?? null)
            || ! is_array($data['sources'] ?? null)
            || ! array_is_list($data['sources'])
            || count($data['sources']) > 10) {
            throw new RagServiceException('FastAPI a retourné une réponse de recherche invalide.');
        }

        $this->assertValidSources($data['sources'], 'recherche');

        return [
            'sources' => $data['sources'],
            'embedding_model' => $data['embedding_model'],
            'request_id' => $data['request_id'],
        ];
    }

    /**
     * Valide la forme de sources retournées par FastAPI (chat et recherche).
     *
     * @param  array<int, mixed>  $sources
     */
    private function assertValidSources(array $sources, string $operation): void
    {
        foreach ($sources as $source) {
            if (! is_array($source)
                || ! is_string($source['document_id'] ?? null)
                || ! is_int($source['course_id'] ?? null)
                || ! is_array($source['group_ids'] ?? null)
                || ! array_is_list($source['group_ids'])
                || count($source['group_ids']) > 500
                || ! is_string($source['title'] ?? null)
                || ! is_string($source['document_type'] ?? null)
                || ! is_string($source['chunk_id'] ?? null)
                || ! is_string($source['excerpt'] ?? null)
                || ! is_numeric($source['score'] ?? null)
                || ! is_finite((float) ($source['score'] ?? NAN))
                || (isset($source['chapter_id']) && ! is_int($source['chapter_id']))
                || (isset($source['lesson_id']) && ! is_int($source['lesson_id']))
                || (isset($source['resource_id']) && ! is_int($source['resource_id']))
                || (isset($source['transcription_id']) && ! is_int($source['transcription_id']))) {
                throw new RagServiceException("FastAPI a retourné une source de {$operation} invalide.");
            }

            foreach ($source['group_ids'] as $groupId) {
                if (! is_int($groupId) || $groupId < 1) {
                    throw new RagServiceException('FastAPI a retourné une autorisation de source invalide.');
                }
            }
        }
    }

    private function send(callable $request, string $operation): Response
    {
        if ($this->baseUrl === '' || $this->token === '') {
            throw new RagServiceException('Le service RAG n’est pas configuré (RAG_SERVICE_URL/RAG_API_TOKEN).');
        }

        try {
            return $request(
                Http::baseUrl($this->baseUrl)
                    ->withToken($this->token)
                    ->acceptJson()
                    ->asJson()
                    ->timeout($this->timeout)
                    ->connectTimeout(min($this->timeout, 5)),
            );
        } catch (ConnectionException $exception) {
            throw new RagServiceException("FastAPI est indisponible ou le délai a expiré pendant l’opération : {$operation}.", previous: $exception);
        }
    }

    /** @return array<string, mixed> */
    private function decodeSuccessfulResponse(Response $response, string $operation): array
    {
        if (! $response->successful()) {
            $status = $response->status();
            $reason = match ($status) {
                401, 403 => 'authentification refusée',
                413 => 'document trop volumineux',
                422 => 'document ou paramètres refusés',
                503 => 'service RAG ou dépendance indisponible',
                default => 'réponse HTTP en erreur',
            };

            throw new RagServiceException("Échec FastAPI pour {$operation} : {$reason} (HTTP {$status}).");
        }

        $data = $response->json();
        if (! is_array($data)) {
            throw new RagServiceException("FastAPI a retourné un JSON invalide pour {$operation}.");
        }

        return $data;
    }
}

