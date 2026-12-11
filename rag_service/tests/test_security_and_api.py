import asyncio

import httpx

from app.main import create_app


async def request(app, method, path, **kwargs):
    async with app.router.lifespan_context(app):
        transport = httpx.ASGITransport(app=app)
        async with httpx.AsyncClient(transport=transport, base_url="http://test") as client:
            return await client.request(method, path, **kwargs)


def test_all_routes_require_service_bearer_token(context):
    app = create_app(context.settings, context.runtime())
    assert asyncio.run(request(app, "GET", "/v1/health")).status_code == 401
    assert asyncio.run(request(app, "POST", "/v1/chat", json={})).status_code == 401
    assert asyncio.run(request(app, "GET", "/v1/documents?course_id=12")).status_code == 401
    assert asyncio.run(request(app, "PUT", "/v1/documents/lesson:1", json={})).status_code == 401
    assert asyncio.run(request(app, "DELETE", "/v1/documents/lesson:1")).status_code == 401


def test_chat_rejects_missing_or_empty_course_scope(context):
    app = create_app(context.settings, context.runtime())
    headers = {"Authorization": "Bearer test-service-secret"}
    payload = {"request_id": "req-1", "allowed_course_ids": [], "allowed_group_ids": [31], "question": "Question"}
    response = asyncio.run(request(app, "POST", "/v1/chat", json=payload, headers=headers))
    assert response.status_code == 422
    assert context.repository.query_count == 0


def test_invalid_token_is_rejected(context):
    app = create_app(context.settings, context.runtime())
    response = asyncio.run(request(app, "GET", "/v1/health", headers={"Authorization": "Bearer wrong"}))
    assert response.status_code == 401


def test_interactive_api_docs_are_disabled(context):
    app = create_app(context.settings, context.runtime())
    response = asyncio.run(request(app, "GET", "/docs"))
    assert response.status_code == 404


def test_health_checks_ollama_models_and_chroma(context):
    app = create_app(context.settings, context.runtime())
    response = asyncio.run(request(
        app,
        "GET",
        "/v1/health",
        headers={"Authorization": "Bearer test-service-secret"},
    ))
    assert response.status_code == 200
    body = response.json()
    assert body["ollama"]["llm_model"]["available"] is True
    assert body["ollama"]["embedding_model"]["available"] is True
    assert body["chromadb"]["available"] is True


def test_health_reports_missing_embedding_model_with_pull_instruction(context):
    async def only_llm():
        return {"llm": True, "embeddings": False}

    context.ollama.check_models = only_llm
    app = create_app(context.settings, context.runtime())
    response = asyncio.run(request(
        app,
        "GET",
        "/v1/health",
        headers={"Authorization": "Bearer test-service-secret"},
    ))
    assert response.status_code == 503
    detail = response.json()["detail"]
    assert detail["ollama"]["embedding_model"]["install_command"] == "ollama pull bge-m3"


def test_chat_api_returns_response_contract_and_sources(context):
    context.repository.query_result = {
        "ids": [["chunk-a"]],
        "documents": [["Une boucle répète des instructions."]],
        "metadatas": [[{
            "document_id": "lesson:204", "chunk_id": "chunk-a", "course_id": 12, "group_ids": [31],
            "chapter_id": 73, "lesson_id": 204, "title": "Boucles", "document_type": "LECON",
        }]],
        "distances": [[0.1]],
    }
    app = create_app(context.settings, context.runtime())
    response = asyncio.run(request(
        app,
        "POST",
        "/v1/chat",
        headers={"Authorization": "Bearer test-service-secret"},
        json={"request_id": "req-api", "allowed_course_ids": [12], "allowed_group_ids": [31], "chapter_id": 73, "question": "Explique la boucle."},
    ))
    assert response.status_code == 200
    body = response.json()
    assert body["model"] == "llama3.2:3b"
    assert body["embedding_model"] == "bge-m3"
    assert body["sources"][0]["course_id"] == 12
    assert body["sources"][0]["group_ids"] == [31]


def test_chat_rejects_missing_group_scope_before_chroma(context):
    app = create_app(context.settings, context.runtime())
    response = asyncio.run(request(
        app,
        "POST",
        "/v1/chat",
        headers={"Authorization": "Bearer test-service-secret"},
        json={"request_id": "req-no-group", "allowed_course_ids": [12], "allowed_group_ids": [], "question": "Question"},
    ))
    assert response.status_code == 422
    assert context.repository.query_count == 0


def test_document_listing_exposes_only_document_ids_for_one_course(context):
    context.repository.records["lesson:204:chunk:0"] = {
        "text": "secret lesson body",
        "embedding": [1.0],
        "metadata": {"document_id": "lesson:204", "course_id": 12},
    }
    app = create_app(context.settings, context.runtime())
    response = asyncio.run(request(
        app,
        "GET",
        "/v1/documents?course_id=12",
        headers={"Authorization": "Bearer test-service-secret"},
    ))
    assert response.status_code == 200
    body = response.json()
    assert body["documents"] == [{"document_id": "lesson:204", "course_id": 12}]
    assert "secret lesson body" not in response.text

