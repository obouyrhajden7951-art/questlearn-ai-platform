import asyncio

import httpx

from app.main import create_app
from app.services.ollama_client import OllamaError

AUTH = {"Authorization": "Bearer test-service-secret"}


async def request(app, method, path, **kwargs):
    async with app.router.lifespan_context(app):
        transport = httpx.ASGITransport(app=app)
        async with httpx.AsyncClient(transport=transport, base_url="http://test") as client:
            return await client.request(method, path, **kwargs)


def make_app(context):
    return create_app(context.settings, context.runtime())


def payload(**overrides):
    base = {
        "request_id": "search-1",
        "query": "les variables en programmation",
        "allowed_course_ids": [12],
        "allowed_group_ids": [31],
    }
    base.update(overrides)
    return base


def meta(**overrides):
    base = {
        "document_id": "lesson:7",
        "chunk_id": "lesson:7:chunk:0:abc123",
        "course_id": 12,
        "group_ids": [31],
        "chapter_id": 5,
        "lesson_id": 7,
        "resource_id": 9,
        "title": "Les variables",
        "document_type": "LECON",
    }
    base.update(overrides)
    return base


def set_results(context, rows):
    """rows: list of (text, metadata, distance)."""
    context.repository.query_result = {
        "ids": [[row[1].get("chunk_id", f"chunk:{i}") for i, row in enumerate(rows)]],
        "documents": [[row[0] for row in rows]],
        "metadatas": [[row[1] for row in rows]],
        "distances": [[row[2] for row in rows]],
    }


def search(context, body, headers=None):
    app = make_app(context)
    return asyncio.run(request(app, "POST", "/v1/search", json=body, headers=AUTH if headers is None else headers))


def test_normal_search_returns_sources_with_metadata(context):
    set_results(context, [("Une variable stocke une valeur.", meta(transcription_id=4), 0.2)])

    response = search(context, payload())

    assert response.status_code == 200
    body = response.json()
    assert body["request_id"] == "search-1"
    assert body["embedding_model"] == "bge-m3"
    assert len(body["sources"]) == 1
    source = body["sources"][0]
    assert source["document_id"] == "lesson:7"
    assert source["course_id"] == 12
    assert source["chapter_id"] == 5
    assert source["lesson_id"] == 7
    assert source["resource_id"] == 9
    assert source["transcription_id"] == 4
    assert source["title"] == "Les variables"
    assert source["document_type"] == "LECON"
    assert source["score"] == 0.8
    assert context.ollama.embedded == [["les variables en programmation"]]
    assert context.ollama.generated_messages == []


def test_search_without_result_returns_empty_sources(context):
    set_results(context, [])

    response = search(context, payload())

    assert response.status_code == 200
    assert response.json()["sources"] == []


def test_search_returns_multiple_relevant_passages_in_order(context):
    set_results(context, [
        ("Premier passage.", meta(chunk_id="c1", document_id="lesson:1"), 0.1),
        ("Deuxième passage.", meta(chunk_id="c2", document_id="lesson:2"), 0.3),
        ("Troisième passage.", meta(chunk_id="c3", document_id="lesson:3"), 0.45),
    ])

    response = search(context, payload())

    assert response.status_code == 200
    excerpts = [s["excerpt"] for s in response.json()["sources"]]
    assert excerpts == ["Premier passage.", "Deuxième passage.", "Troisième passage."]


def test_search_limits_number_of_results(context):
    rows = [(f"Passage {i}.", meta(chunk_id=f"c{i}"), 0.2) for i in range(4)]
    set_results(context, rows)

    response = search(context, payload(max_sources=2))

    assert response.status_code == 200
    assert len(response.json()["sources"]) == 2


def test_search_preserves_various_document_types(context):
    set_results(context, [
        ("Leçon.", meta(chunk_id="c1", document_type="LECON"), 0.2),
        ("Transcription.", meta(chunk_id="c2", document_type="TRANSCRIPTION", transcription_id=3), 0.25),
        ("Ressource.", meta(chunk_id="c3", document_type="RESSOURCE"), 0.3),
        ("Cours.", meta(chunk_id="c4", document_type="COURS", chapter_id=None, lesson_id=None), 0.35),
    ])

    response = search(context, payload())

    assert response.status_code == 200
    types = [s["document_type"] for s in response.json()["sources"]]
    assert types == ["LECON", "TRANSCRIPTION", "RESSOURCE", "COURS"]


def test_search_with_missing_metadata_returns_defaults(context):
    set_results(context, [("Texte minimal.", {"course_id": 12, "group_ids": [31]}, 0.2)])

    response = search(context, payload())

    assert response.status_code == 200
    source = response.json()["sources"][0]
    assert source["title"] == "Document QuestLearn"
    assert source["document_type"] == "DOCUMENT"
    assert source["chapter_id"] is None
    assert source["lesson_id"] is None
    assert source["resource_id"] is None
    assert source["transcription_id"] is None


def test_search_below_similarity_threshold_returns_nothing(context):
    set_results(context, [("Trop éloigné.", meta(), 0.95)])

    response = search(context, payload())

    assert response.status_code == 200
    assert response.json()["sources"] == []


def test_search_deduplicates_identical_chunks(context):
    set_results(context, [
        ("Même passage.", meta(chunk_id="dup"), 0.2),
        ("Même passage.", meta(chunk_id="dup"), 0.21),
    ])

    response = search(context, payload())

    assert response.status_code == 200
    assert len(response.json()["sources"]) == 1


def test_search_ollama_error_returns_retryable_503(context):
    async def boom(texts):
        raise OllamaError("Ollama request failed (/api/embed): ConnectError")

    context.ollama.embed = boom
    set_results(context, [("Texte.", meta(), 0.2)])

    response = search(context, payload())

    assert response.status_code == 503
    assert response.json()["detail"]["retryable"] is True


def test_search_chroma_error_returns_generic_503(context):
    def boom(*args, **kwargs):
        raise RuntimeError("chroma connection refused")

    context.repository.query = boom
    set_results(context, [("Texte.", meta(), 0.2)])

    response = search(context, payload())

    assert response.status_code == 503
    assert "chroma connection refused" not in response.text


def test_search_empty_query_is_rejected(context):
    response = search(context, payload(query="   "))

    assert response.status_code == 422


def test_search_too_long_query_is_rejected(context):
    response = search(context, payload(query="x" * 4001))

    assert response.status_code == 422


def test_search_requires_a_non_empty_request_id(context):
    missing_id = payload()
    del missing_id["request_id"]
    assert search(context, missing_id).status_code == 422
    assert search(context, payload(request_id="   ")).status_code == 422


def test_search_invalid_course_id_is_rejected_without_querying_chroma(context):
    response = search(context, payload(allowed_course_ids=[0]))

    assert response.status_code == 422
    assert context.repository.query_count == 0


def test_search_isolates_courses(context):
    set_results(context, [
        ("Cours autorisé.", meta(chunk_id="ok", course_id=12), 0.2),
        ("Autre cours interdit.", meta(chunk_id="ko", course_id=99), 0.1),
    ])

    response = search(context, payload())

    assert response.status_code == 200
    sources = response.json()["sources"]
    assert [s["course_id"] for s in sources] == [12]


def test_search_isolates_groups_and_fails_closed_without_group_ids(context):
    meta_without_groups = meta(chunk_id="nogroup")
    del meta_without_groups["group_ids"]
    set_results(context, [
        ("Groupe autorisé.", meta(chunk_id="ok", group_ids=[31]), 0.3),
        ("Autre groupe interdit.", meta(chunk_id="ko", group_ids=[77]), 0.1),
        ("Sans groupe interdit.", meta_without_groups, 0.15),
    ])

    response = search(context, payload())

    assert response.status_code == 200
    sources = response.json()["sources"]
    assert [s["excerpt"] for s in sources] == ["Groupe autorisé."]


def test_search_requires_authentication(context):
    set_results(context, [("Texte.", meta(), 0.2)])

    assert search(context, payload(), headers={}).status_code == 401
    assert search(context, payload(), headers={"Authorization": "Bearer wrong"}).status_code == 401
    assert context.repository.query_count == 0


def test_search_rejects_manipulated_extra_fields(context):
    # Champ supplémentaire interdit (extra=forbid) : un course_id imposé par
    # l'appelant ne peut pas contourner allowed_course_ids.
    response = search(context, payload(course_id=99))
    assert response.status_code == 422

    assert context.ollama.embedded == []
    assert context.repository.query_count == 0


def test_search_rejects_empty_course_or_group_scope_with_403(context):
    for scope in ({"allowed_course_ids": []}, {"allowed_group_ids": []}):
        response = search(context, payload(**scope))
        assert response.status_code == 403

    assert context.ollama.embedded == []
    assert context.ollama.generated_messages == []
    assert context.repository.query_count == 0


def test_search_enforces_max_context_chars(context):
    set_results(context, [
        ("Premier extrait. " * 100, meta(chunk_id="c1"), 0.1),
        ("Deuxième extrait. " * 100, meta(chunk_id="c2"), 0.2),
    ])

    response = search(context, payload(max_context_chars=500))

    assert response.status_code == 200
    sources = response.json()["sources"]
    assert sum(len(source["excerpt"]) for source in sources) <= 500
    assert context.ollama.generated_messages == []


def test_search_transmits_chapter_filter_to_chroma(context):
    set_results(context, [("Passage du chapitre.", meta(chapter_id=5), 0.2)])

    response = search(context, payload(chapter_id=5))

    assert response.status_code == 200
    assert context.repository.last_where["$and"][2] == {"chapter_id": 5}
    assert context.repository.last_where["$and"][0] == {"course_id": {"$in": [12]}}


def test_search_chapter_filter_rejects_other_chapter_and_missing_chapter(context):
    meta_without_chapter = meta(chunk_id="nochapter")
    del meta_without_chapter["chapter_id"]
    set_results(context, [
        ("Bon chapitre.", meta(chunk_id="ok", chapter_id=5), 0.3),
        ("Autre chapitre interdit.", meta(chunk_id="ko", chapter_id=9), 0.1),
        ("Sans chapitre interdit quand filtre actif.", meta_without_chapter, 0.2),
    ])

    response = search(context, payload(chapter_id=5))

    assert response.status_code == 200
    sources = response.json()["sources"]
    assert [s["excerpt"] for s in sources] == ["Bon chapitre."]


def test_search_without_chapter_filter_keeps_chapterless_passages(context):
    meta_without_chapter = meta(chunk_id="nochapter")
    del meta_without_chapter["chapter_id"]
    set_results(context, [("Sans chapitre autorisé sans filtre.", meta_without_chapter, 0.2)])

    response = search(context, payload())

    assert response.status_code == 200
    assert len(response.json()["sources"]) == 1
    assert response.json()["sources"][0]["chapter_id"] is None


def test_search_response_never_leaks_private_paths_or_secrets(context):
    secret_meta = meta(cheminFichier="/var/lib/questlearn/private.pdf", api_token="should-not-pass")
    set_results(context, [("Passage propre.", secret_meta, 0.2)])

    response = search(context, payload())

    assert response.status_code == 200
    assert "/var/lib" not in response.text
    assert "secret.pdf" not in response.text
    assert "should-not-pass" not in response.text
    assert "test-service-secret" not in response.text
    assert "cheminFichier" not in response.json()["sources"][0]
