import hashlib
import json
import re
from typing import Any

from app.core.config import Settings
from app.repositories.chroma_repository import ChromaRepository
from app.schemas.documents import DocumentUpsertRequest
from app.services.chunker import split_text
from app.services.ollama_client import OllamaClient

DOCUMENT_ID_PATTERN = re.compile(r"^[A-Za-z0-9][A-Za-z0-9:_-]{0,199}$")


class IndexingService:
    def __init__(self, repository: ChromaRepository, ollama: OllamaClient, settings: Settings) -> None:
        self.repository = repository
        self.ollama = ollama
        self.settings = settings

    async def upsert_document(self, document_id: str, request: DocumentUpsertRequest) -> dict[str, Any]:
        self.validate_document_id(document_id)
        if len(request.text) > self.settings.max_document_chars:
            raise ValueError(f"Document exceeds MAX_DOCUMENT_CHARS ({self.settings.max_document_chars})")
        normalized = " ".join(request.text.split())
        text_hash = "sha256:" + hashlib.sha256(normalized.encode("utf-8")).hexdigest()
        if request.content_hash and request.content_hash.removeprefix("sha256:").lower() != text_hash.removeprefix("sha256:"):
            raise ValueError("content_hash does not match normalized document text")

        chunks = split_text(normalized, self.settings)
        if not chunks:
            raise ValueError("Document has no indexable text")

        base = request.metadata.model_dump(exclude_none=True)
        metadata_hash = hashlib.sha256(json.dumps(base, sort_keys=True, ensure_ascii=False).encode("utf-8")).hexdigest()
        version_hash = "sha256:" + hashlib.sha256(f"{text_hash}:{metadata_hash}".encode("utf-8")).hexdigest()
        current = self.repository.get_document(document_id)
        old_ids = current.get("ids", [])
        old_metadatas = current.get("metadatas", [])
        if old_ids and len(old_ids) == len(chunks) and all(meta.get("content_hash") == version_hash for meta in old_metadatas):
            return {"document_id": document_id, "content_hash": text_hash, "chunks_written": len(old_ids), "status": "unchanged"}

        vectors = await self.ollama.embed(chunks)
        if len(vectors) != len(chunks):
            raise RuntimeError("Embedding count did not match chunk count")

        # Chroma 1.5 supports homogeneous scalar arrays; omit empty metadata arrays.
        if not base.get("group_ids"):
            base.pop("group_ids", None)
        ids = [f"{document_id}:chunk:{index}:{version_hash[-12:]}" for index in range(len(chunks))]
        metadatas = [
            {
                **base,
                "document_id": document_id,
                "chunk_id": ids[index],
                "chunk_index": index,
                "content_hash": version_hash,
            }
            for index in range(len(chunks))
        ]
        # Upsert first; stale chunks are removed only after the new version is stored successfully.
        self.repository.upsert(ids, chunks, vectors, metadatas)
        self.repository.delete_ids([old_id for old_id in old_ids if old_id not in set(ids)])
        return {"document_id": document_id, "content_hash": text_hash, "chunks_written": len(chunks), "status": "indexed"}

    def delete_document(self, document_id: str) -> int:
        self.validate_document_id(document_id)
        return self.repository.delete_document(document_id)

    @staticmethod
    def validate_document_id(document_id: str) -> None:
        if not DOCUMENT_ID_PATTERN.fullmatch(document_id):
            raise ValueError("document_id contains unsupported characters or exceeds 200 characters")

