import httpx

from app.repositories.chroma_repository import ChromaRepository


class QueueClient:
    def __init__(self, responses, calls):
        self.responses = responses
        self.calls = calls

    def __enter__(self):
        return self

    def __exit__(self, *args):
        return None

    def request(self, method, url, json=None):
        self.calls.append((method, url, json))
        original = self.responses.pop(0)
        response = httpx.Response(
            original.status_code,
            json=original.json(),
            request=httpx.Request(method, url),
        )
        response.raise_for_status()
        return response


def test_collection_is_opened_or_created_without_reset(monkeypatch):
    calls = []
    responses = [
        httpx.Response(404, json={"error": "NotFound"}),
        httpx.Response(200, json={"id": "collection-uuid"}),
    ]
    monkeypatch.setattr(httpx, "Client", lambda **kwargs: QueueClient(responses, calls))
    repo = ChromaRepository("127.0.0.1", 8000, False, "questlearn_course_documents")
    assert repo.collection_id == "collection-uuid"
    assert calls[0][0] == "GET"
    assert calls[1][0] == "POST"
    assert calls[1][2]["configuration"]["hnsw"]["space"] == "cosine"
    assert all("reset" not in call[1].lower() for call in calls)


def test_count_and_delete_use_scoped_chroma_routes(monkeypatch):
    calls = []
    responses = [
        httpx.Response(200, json={"id": "collection-uuid"}),
        httpx.Response(200, json=4),
        httpx.Response(200, json={"ids": ["lesson:204:chunk:0:abc"]}),
    ]
    monkeypatch.setattr(httpx, "Client", lambda **kwargs: QueueClient(responses, calls))
    repo = ChromaRepository("127.0.0.1", 8000, False, "questlearn_course_documents")
    assert repo.count() == 4
    repo.delete_ids(["lesson:204:chunk:0:abc"])
    assert calls[1][0] == "GET" and calls[1][1].endswith("/collections/collection-uuid/count")
    assert calls[2][0] == "POST" and calls[2][1].endswith("/collections/collection-uuid/delete")
    assert calls[2][2] == {"ids": ["lesson:204:chunk:0:abc"]}


def test_document_listing_is_filtered_and_paginated_by_course(monkeypatch):
    calls = []
    responses = [
        httpx.Response(200, json={"id": "collection-uuid"}),
        httpx.Response(200, json={
            "ids": ["lesson:204:chunk:0", "lesson:204:chunk:1"],
            "metadatas": [
                {"document_id": "lesson:204", "course_id": 12},
                {"document_id": "lesson:204", "course_id": 12},
            ],
        }),
    ]
    monkeypatch.setattr(httpx, "Client", lambda **kwargs: QueueClient(responses, calls))
    repo = ChromaRepository("127.0.0.1", 8000, False, "questlearn_course_documents")
    page = repo.get_course_documents(12, limit=2, offset=0)
    assert page["documents"] == [{"document_id": "lesson:204", "course_id": 12}]
    assert page["next_offset"] == 2
    assert calls[1][2]["where"] == {"course_id": 12}
    assert calls[1][2]["limit"] == 2
