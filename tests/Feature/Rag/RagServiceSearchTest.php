<?php

namespace Tests\Feature\Rag;

use App\Exceptions\RagServiceException;
use App\Services\Rag\RagServiceClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Tests simulés de RagServiceClient::search() — aucun appel réel.
 */
class RagServiceSearchTest extends TestCase
{
    private const TOKEN = 'test-rag-token';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config([
            'services.rag.base_url' => 'http://rag.internal:8010',
            'services.rag.token' => self::TOKEN,
            'services.rag.timeout' => 5,
        ]);
    }

    private function client(): RagServiceClient
    {
        return new RagServiceClient;
    }

    private function validResponse(array $sources = []): array
    {
        return [
            'sources' => $sources,
            'embedding_model' => 'bge-m3',
            'request_id' => 'req-search-1',
        ];
    }

    private function source(array $overrides = []): array
    {
        return array_merge([
            'document_id' => 'lesson:7',
            'course_id' => 12,
            'group_ids' => [31],
            'chapter_id' => 5,
            'lesson_id' => 7,
            'resource_id' => 9,
            'transcription_id' => null,
            'title' => 'Les variables',
            'document_type' => 'LECON',
            'chunk_id' => 'lesson:7:chunk:0:abc',
            'excerpt' => 'Une variable stocke une valeur.',
            'score' => 0.8,
        ], $overrides);
    }

    public function test_correct_request_is_sent_with_bearer_and_scopes(): void
    {
        Http::fake(['*' => Http::response($this->validResponse([$this->source()]))]);

        $result = $this->client()->search('les variables', [12], [31, 32], 5, 3, 'req-search-1');

        $this->assertCount(1, $result['sources']);
        $this->assertSame('bge-m3', $result['embedding_model']);
        Http::assertSent(function (ClientRequest $r): bool {
            $data = $r->data();

            return $r->url() === 'http://rag.internal:8010/v1/search'
                && $r->hasHeader('Authorization', 'Bearer ' . self::TOKEN)
                && $data['query'] === 'les variables'
                && $data['allowed_course_ids'] === [12]
                && $data['allowed_group_ids'] === [31, 32]
                && $data['chapter_id'] === 5
                && $data['max_sources'] === 3
                && $data['request_id'] === 'req-search-1';
        });
    }

    public function test_valid_response_without_chapter_filter_omits_optional_fields(): void
    {
        Http::fake(['*' => Http::response($this->validResponse())]);

        $result = $this->client()->search('requête', [12], [31], null, null, 'req-search-1');

        $this->assertSame([], $result['sources']);
        Http::assertSent(fn (ClientRequest $r): bool => ! isset($r->data()['chapter_id'])
            && ! isset($r->data()['max_sources']));
    }

    public function test_connection_timeout_is_reported_without_leaking(): void
    {
        Http::fake(function (): never {
            throw new ConnectionException('cURL timeout');
        });

        try {
            $this->client()->search('requête', [12], [31]);
            $this->fail('Une exception était attendue.');
        } catch (RagServiceException $e) {
            $this->assertStringContainsString('délai', $e->getMessage());
            $this->assertStringNotContainsString(self::TOKEN, $e->getMessage());
        }
    }

    public function test_http_401_is_reported_without_leaking_body_or_token(): void
    {
        Http::fake(['*' => Http::response(['detail' => 'private-body'], 401)]);

        try {
            $this->client()->search('requête', [12], [31]);
            $this->fail('Une exception était attendue.');
        } catch (RagServiceException $e) {
            $this->assertStringContainsString('401', $e->getMessage());
            $this->assertStringNotContainsString('private-body', $e->getMessage());
            $this->assertStringNotContainsString(self::TOKEN, $e->getMessage());
        }
    }

    public function test_http_403_is_reported(): void
    {
        Http::fake(['*' => Http::response(['detail' => 'forbidden'], 403)]);

        try {
            $this->client()->search('requête', [12], [31]);
            $this->fail('Une exception était attendue.');
        } catch (RagServiceException $e) {
            $this->assertStringContainsString('403', $e->getMessage());
        }
    }

    public function test_http_500_is_reported(): void
    {
        Http::fake(['*' => Http::response(['detail' => 'boom'], 500)]);

        try {
            $this->client()->search('requête', [12], [31]);
            $this->fail('Une exception était attendue.');
        } catch (RagServiceException $e) {
            $this->assertStringContainsString('500', $e->getMessage());
            $this->assertStringNotContainsString('boom', $e->getMessage());
        }
    }

    public function test_invalid_json_response_is_rejected(): void
    {
        Http::fake(['*' => Http::response('not-json', 200, ['Content-Type' => 'application/json'])]);

        try {
            $this->client()->search('requête', [12], [31]);
            $this->fail('Une exception était attendue.');
        } catch (RagServiceException $e) {
            $this->assertStringContainsString('JSON invalide', $e->getMessage());
        }
    }

    public function test_mismatched_request_id_is_rejected(): void
    {
        Http::fake(['*' => Http::response([
            'sources' => [],
            'embedding_model' => 'bge-m3',
            'request_id' => 'autre-id',
        ])]);

        try {
            $this->client()->search('requête', [12], [31], null, null, 'req-search-1');
            $this->fail('Une exception était attendue.');
        } catch (RagServiceException $e) {
            $this->assertStringContainsString('réponse de recherche invalide', $e->getMessage());
        }
    }

    public function test_missing_token_is_rejected_before_any_http_call(): void
    {
        config(['services.rag.token' => '']);
        Http::fake();

        try {
            $this->client()->search('requête', [12], [31]);
            $this->fail('Une exception était attendue.');
        } catch (RagServiceException $e) {
            $this->assertStringContainsString('n’est pas configuré', $e->getMessage());
        }

        Http::assertNothingSent();
    }

    public function test_invalid_scope_is_rejected_before_any_http_call(): void
    {
        Http::fake();

        try {
            $this->client()->search('requête', [], [31]);
            $this->fail('Une exception était attendue.');
        } catch (RagServiceException $e) {
            $this->assertStringContainsString('périmètre', $e->getMessage());
        }

        Http::assertNothingSent();
    }
}
