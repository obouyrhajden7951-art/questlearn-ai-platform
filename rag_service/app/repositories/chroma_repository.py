from typing import Any

import httpx


class ChromaRequestError(RuntimeError):
    def __init__(self, status_code: int | None, detail: str) -> None:
        super().__init__(detail)
        self.status_code = status_code


class ChromaRepository:
    def __init__(self, host: str, port: int, ssl: bool, collection_name: str) -> None:
        scheme = "https" if ssl else "http"
        self.base_url = f"{scheme}://{host}:{port}/api/v2/tenants/default_tenant/databases/default_database"
        self.collection_name = collection_name
        self._collection_id: str | None = None

    def _request(self, method: str, path: str, *, json: dict | None = None) -> Any:
        try:
            with httpx.Client(timeout=15) as client:
                response = client.request(method, f"{self.base_url}{path}", json=json)
                response.raise_for_status()
                return response.json() if response.content else None
        except httpx.HTTPStatusError as exc:
            raise ChromaRequestError(exc.response.status_code, f"ChromaDB returned HTTP {exc.response.status_code}") from exc
        except httpx.HTTPError as exc:
            raise ChromaRequestError(None, f"ChromaDB request failed ({method} {path}): {exc.__class__.__name__}") from exc

    def _ensure_collection(self) -> str:
        try:
            current = self._request("GET", f"/collections/{self.collection_name}")
            return str(current["id"])
        except ChromaRequestError as exc:
            if exc.status_code != 404:
                raise
        try:
            created = self._request(
                "POST",
                "/collections",
                json={
                    "name": self.collection_name,
                    "metadata": {"questlearn_managed": True},
                    "configuration": {"hnsw": {"space": "cosine"}},
                },
            )
        except ChromaRequestError as exc:
            # Another worker may have created the collection after our initial lookup.
            if exc.status_code != 409:
                raise
            created = self._request("GET", f"/collections/{self.collection_name}")
        return str(created["id"])

    @property
    def collection_path(self) -> str:
        if self._collection_id is None:
            self._collection_id = self._ensure_collection()
        return f"/collections/{self._collection_id}"

    @property
    def collection_id(self) -> str:
        # Defer network I/O so FastAPI can start and /v1/health can report Chroma outages.
        _ = self.collection_path
        assert self._collection_id is not None
        return self._collection_id

    def count(self) -> int:
        return int(self._request("GET", f"{self.collection_path}/count"))

    def query(self, embedding: list[float], where: dict[str, Any], limit: int) -> dict[str, Any]:
        return self._request(
            "POST",
            f"{self.collection_path}/query",
            json={
                "query_embeddings": [embedding],
                "where": where,
                "n_results": limit,
                "include": ["documents", "metadatas", "distances"],
            },
        )

    def get_document(self, document_id: str) -> dict[str, Any]:
        return self._request(
            "POST",
            f"{self.collection_path}/get",
            json={"where": {"document_id": document_id}, "include": ["metadatas"]},
        )

    def get_course_documents(self, course_id: int, limit: int, offset: int) -> dict[str, Any]:
        page = self._request(
            "POST",
            f"{self.collection_path}/get",
            json={
                "where": {"course_id": course_id},
                "limit": limit,
                "offset": offset,
                "include": ["metadatas"],
            },
        )
        ids = page.get("ids", [])
        metadatas = page.get("metadatas", [])
        documents: dict[str, dict[str, Any]] = {}
        for metadata in metadatas:
            if not isinstance(metadata, dict):
                continue
            document_id = metadata.get("document_id")
            metadata_course_id = metadata.get("course_id")
            if isinstance(document_id, str) and metadata_course_id == course_id:
                documents[document_id] = {"document_id": document_id, "course_id": metadata_course_id}
        count = len(ids)
        has_more = count == limit
        return {
            "course_id": course_id,
            "documents": list(documents.values()),
            "offset": offset,
            "next_offset": offset + count if has_more else None,
            "has_more": has_more,
        }

    def upsert(self, ids: list[str], texts: list[str], embeddings: list[list[float]], metadatas: list[dict[str, Any]]) -> None:
        self._request(
            "POST",
            f"{self.collection_path}/upsert",
            json={"ids": ids, "documents": texts, "embeddings": embeddings, "metadatas": metadatas},
        )

    def delete_ids(self, ids: list[str]) -> None:
        if ids:
            self._request("POST", f"{self.collection_path}/delete", json={"ids": ids})

    def delete_document(self, document_id: str) -> int:
        current = self.get_document(document_id)
        ids = current.get("ids", [])
        self.delete_ids(ids)
        return len(ids)

