import asyncio
from types import SimpleNamespace

import httpx
import pytest
from pydantic import SecretStr

from app.core.config import Settings
from app.main import create_app
from app.services.ollama_client import OllamaError
from app.services.rag_pipeline import RAGPipeline
from app.services.retrieval import RetrievalService
from app.services.xai_client import XAIClient

FAKE_KEY = "test-xai-key"


def settings_with_key(key=FAKE_KEY, **overrides):
    return Settings(
        rag_api_token=SecretStr("test-service-secret"),
        llm_provider="xai",
        xai_api_key=SecretStr(key),
        xai_model="grok-4.3",
        **overrides,
    )


def ok_payload(content="Réponse Grok simulée"):
    return {"choices": [{"message": {"content": content}}]}


async def request(app, method, path, **kwargs):
    async with app.router.lifespan_context(app):
        transport = httpx.ASGITransport(app=app)
        async with httpx.AsyncClient(transport=transport, base_url="http://test") as client:
            return await client.request(method, path, **kwargs)


def test_generate_parses_content_and_sends_expected_request():
    captured = {}

    def handler(request):
        captured["url"] = str(request.url)
        captured["authorization"] = request.headers.get("authorization")
        import json

        captured["body"] = json.loads(request.content)
        return httpx.Response(200, json=ok_payload("  Bonjour  "))

    client = XAIClient(settings_with_key(), transport=httpx.MockTransport(handler))
    result = asyncio.run(client.generate([{"role": "user", "content": "Bonjour"}]))

    assert result == "Bonjour"
    assert captured["url"] == "https://api.x.ai/v1/chat/completions"
    assert captured["authorization"] == f"Bearer {FAKE_KEY}"
    assert captured["body"]["model"] == "grok-4.3"
    assert captured["body"]["stream"] is False
    assert captured["body"]["messages"] == [{"role": "user", "content": "Bonjour"}]


@pytest.mark.parametrize("status", [401, 429, 500])
def test_http_errors_are_sanitized(status):
    def handler(request):
        return httpx.Response(status, json={"error": "private-body-detail"})

    client = XAIClient(settings_with_key(), transport=httpx.MockTransport(handler))

    with pytest.raises(OllamaError) as excinfo:
        asyncio.run(client.generate([{"role": "user", "content": "Test"}]))

    assert str(status) in str(excinfo.value)
    assert "private-body-detail" not in str(excinfo.value)
    assert FAKE_KEY not in str(excinfo.value)


def test_network_error_is_sanitized():
    def handler(request):
        raise httpx.ConnectError("connection refused")

    client = XAIClient(settings_with_key(), transport=httpx.MockTransport(handler))

    with pytest.raises(OllamaError):
        asyncio.run(client.generate([{"role": "user", "content": "Test"}]))


def test_invalid_json_response_is_rejected():
    def handler(request):
        return httpx.Response(200, text="not-json", headers={"Content-Type": "application/json"})

    client = XAIClient(settings_with_key(), transport=httpx.MockTransport(handler))

    with pytest.raises(OllamaError, match="invalid"):
        asyncio.run(client.generate([{"role": "user", "content": "Test"}]))


def test_response_without_choices_is_rejected():
    def handler(request):
        return httpx.Response(200, json={"unexpected": True})

    client = XAIClient(settings_with_key(), transport=httpx.MockTransport(handler))

    with pytest.raises(OllamaError, match="invalid"):
        asyncio.run(client.generate([{"role": "user", "content": "Test"}]))


def test_missing_key_fails_before_any_http_call():
    calls = []

    def handler(request):
        calls.append(request)
        return httpx.Response(200, json=ok_payload())

    client = XAIClient(settings_with_key(key=""), transport=httpx.MockTransport(handler))

    with pytest.raises(OllamaError, match="not configured"):
        asyncio.run(client.generate([{"role": "user", "content": "Test"}]))

    assert calls == []
    assert client.is_configured() is False


class FakeLLM:
    llm_model = "grok-4.3"

    def __init__(self):
        self.generated_messages = []

    async def generate(self, messages):
        self.generated_messages = messages
        return "Réponse xAI simulée."


def test_pipeline_uses_xai_client_for_generation_but_ollama_for_embeddings(context):
    context.repository.query_result = {
        "ids": [["lesson:7:chunk:0:abc"]],
        "documents": [["Une variable stocke une valeur."]],
        "metadatas": [[{
            "document_id": "lesson:7",
            "chunk_id": "lesson:7:chunk:0:abc",
            "course_id": 12,
            "group_ids": [31],
            "chapter_id": 5,
            "lesson_id": 7,
            "title": "Les variables",
            "document_type": "LECON",
        }]],
        "distances": [[0.2]],
    }
    fake_llm = FakeLLM()
    retrieval = RetrievalService(context.repository, context.settings)
    pipeline = RAGPipeline(context.ollama, retrieval, context.settings, llm_client=fake_llm)
    request = SimpleNamespace(
        question="Qu'est-ce qu'une variable ?",
        allowed_course_ids=[12],
        allowed_group_ids=[31],
        chapter_id=None,
        history=[],
        max_sources=None,
        max_context_chars=None,
        request_id="req-xai-pipeline",
    )

    result = asyncio.run(pipeline.answer(request))

    assert result["answer"] == "Réponse xAI simulée."
    assert result["model"] == "grok-4.3"
    assert result["embedding_model"] == "bge-m3"
    # L'embedding de la question est passé par le client Ollama local existant.
    assert context.ollama.embedded == [["Qu'est-ce qu'une variable ?"]]
    assert fake_llm.generated_messages[0]["role"] == "system"


def test_health_with_xai_provider_does_not_require_local_llm(context):
    async def only_embeddings():
        return {"llm": False, "embeddings": True}

    context.ollama.check_models = only_embeddings
    xai_settings = Settings(
        rag_api_token=SecretStr("test-service-secret"),
        llm_provider="xai",
        xai_api_key=SecretStr(FAKE_KEY),
        xai_model="grok-4.3",
    )
    context.settings = xai_settings
    app = create_app(xai_settings, context.runtime())

    response = asyncio.run(request(
        app, "GET", "/v1/health",
        headers={"Authorization": "Bearer test-service-secret"},
    ))

    assert response.status_code == 200
    body = response.json()
    assert body["ollama"]["llm_model"]["name"] == "grok-4.3"
    assert body["ollama"]["llm_model"]["available"] is True
    assert body["ollama"]["embedding_model"]["available"] is True
