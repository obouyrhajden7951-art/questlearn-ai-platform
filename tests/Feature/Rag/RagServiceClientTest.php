<?php

namespace Tests\Feature\Rag;

use App\Exceptions\RagServiceException;
use App\Services\Rag\RagServiceClient;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RagServiceClientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.rag.base_url' => 'http://rag.internal:8010',
            'services.rag.token' => 'test-rag-secret',
            'services.rag.timeout' => 3,
        ]);
    }

    public function test_list_documents_is_scoped_and_uses_the_server_token(): void
    {
        Http::fake([
            '*' => Http::response([
                'course_id' => 12,
                'documents' => [['document_id' => 'lesson:44', 'course_id' => 12]],
                'offset' => 0,
                'next_offset' => null,
                'has_more' => false,
            ]),
        ]);

        $documents = app(RagServiceClient::class)->listDocumentsForCourse(12);

        $this->assertSame(['lesson:44'], array_keys($documents));
        Http::assertSent(fn (ClientRequest $request): bool => $request->method() === 'GET'
            && str_contains($request->url(), '/v1/documents?')
            && str_contains($request->url(), 'course_id=12')
            && $request->hasHeader('Authorization', 'Bearer test-rag-secret'));
    }

    public function test_upsert_checks_response_contract_and_does_not_expose_secret(): void
    {
        Http::fake(['*' => Http::response(['error' => 'private body'], 401)]);

        try {
            app(RagServiceClient::class)->upsertDocument('lesson:44', ['text' => 'secret lesson content']);
            $this->fail('Expected a server authentication error.');
        } catch (RagServiceException $exception) {
            $this->assertStringContainsString('authentification refusée', $exception->getMessage());
            $this->assertStringNotContainsString('test-rag-secret', $exception->getMessage());
            $this->assertStringNotContainsString('secret lesson content', $exception->getMessage());
        }
    }

    public function test_invalid_json_response_is_reported_explicitly(): void
    {
        Http::fake(['*' => Http::response('not-json', 200, ['Content-Type' => 'application/json'])]);

        $this->expectException(RagServiceException::class);
        $this->expectExceptionMessage('JSON invalide');
        app(RagServiceClient::class)->listDocumentsForCourse(12);
    }

    public function test_missing_service_configuration_fails_closed(): void
    {
        config(['services.rag.token' => '']);
        Http::fake();

        $this->expectException(RagServiceException::class);
        $this->expectExceptionMessage('n’est pas configuré');
        app(RagServiceClient::class)->deleteDocument('lesson:44');
    }

    public function test_chat_uses_server_token_and_validates_response_contract(): void
    {
        Http::fake(function (ClientRequest $request) {
            $payload = $request->data();
            return Http::response([
                'answer' => 'Réponse fondée sur le cours.',
                'sources' => [],
                'model' => 'llama3.2:3b',
                'embedding_model' => 'bge-m3',
                'request_id' => $payload['request_id'],
            ]);
        });

        $payload = [
            'request_id' => 'req-test',
            'allowed_course_ids' => [12],
            'allowed_group_ids' => [31],
            'chapter_id' => 73,
            'question' => 'Explique le chapitre.',
            'history' => [['role' => 'user', 'content' => 'Question précédente']],
            'max_sources' => 5,
            'max_context_chars' => 12000,
        ];
        $result = app(RagServiceClient::class)->chat($payload);

        $this->assertSame('Réponse fondée sur le cours.', $result['answer']);
        $this->assertSame([], $result['sources']);
        Http::assertSent(fn (ClientRequest $request): bool => $request->method() === 'POST'
            && str_ends_with($request->url(), '/v1/chat')
            && $request->hasHeader('Authorization', 'Bearer test-rag-secret')
            && $request->data() === $payload);
    }

    public function test_chat_rejects_a_response_with_a_mismatched_request_id(): void
    {
        Http::fake(['*/v1/chat' => Http::response([
            'answer' => 'Réponse', 'sources' => [], 'model' => 'llama3.2:3b',
            'embedding_model' => 'bge-m3', 'request_id' => 'another-request',
        ])]);

        $this->expectException(RagServiceException::class);
        $this->expectExceptionMessage('réponse de chat invalide');
        app(RagServiceClient::class)->chat(['request_id' => 'req-test']);
    }

    public function test_chat_wraps_connection_timeout_without_exposing_transport_details(): void
    {
        Http::fake(function () {
            throw new \Illuminate\Http\Client\ConnectionException('timeout at http://rag.internal/private');
        });

        try {
            app(RagServiceClient::class)->chat(['request_id' => 'req-timeout']);
            $this->fail('Expected a service-unavailable exception.');
        } catch (RagServiceException $exception) {
            $this->assertStringContainsString('indisponible', $exception->getMessage());
            $this->assertStringNotContainsString('private', $exception->getMessage());
        }
    }
}

