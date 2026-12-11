from typing import Any

from app.core.config import Settings
from app.repositories.chroma_repository import ChromaRepository


class RetrievalService:
    def __init__(self, repository: ChromaRepository, settings: Settings) -> None:
        self.repository = repository
        self.settings = settings

    def search(
        self,
        query_embedding: list[float],
        allowed_course_ids: list[int],
        allowed_group_ids: list[int],
        chapter_id: int | None,
        max_sources: int,
        max_context_chars: int,
    ) -> list[dict[str, Any]]:
        # An empty authorization scope must never become an unfiltered Chroma query.
        if not allowed_course_ids or not allowed_group_ids:
            return []
        clauses: list[dict[str, Any]] = [
            {"course_id": {"$in": allowed_course_ids}},
            {"$or": [{"group_ids": {"$contains": group_id}} for group_id in allowed_group_ids]},
        ]
        if chapter_id is not None:
            clauses.append({"chapter_id": chapter_id})
        where = clauses[0] if len(clauses) == 1 else {"$and": clauses}
        raw = self.repository.query(query_embedding, where, limit=max(max_sources * 4, max_sources))

        documents = (raw.get("documents") or [[]])[0] or []
        metadatas = (raw.get("metadatas") or [[]])[0] or []
        distances = (raw.get("distances") or [[]])[0] or []
        results: list[dict[str, Any]] = []
        seen_chunk_ids: set[str] = set()
        used_chars = 0
        for index, (text, metadata, distance) in enumerate(zip(documents, metadatas, distances)):
            course_id = metadata.get("course_id")
            group_ids = metadata.get("group_ids")
            if (
                not isinstance(course_id, int)
                or course_id not in allowed_course_ids
                or not isinstance(group_ids, list)
                or not any(isinstance(group_id, int) and group_id in allowed_group_ids for group_id in group_ids)
            ):
                continue
            # Politique fermée : si un chapitre est demandé, tout passage dont
            # le chapitre ne correspond pas exactement (y compris absent) est
            # rejeté, en plus du filtre where envoyé à Chroma.
            if chapter_id is not None and metadata.get("chapter_id") != chapter_id:
                continue
            similarity = 1.0 - float(distance)
            if similarity < self.settings.rag_min_similarity:
                continue
            excerpt = text.strip()
            if not excerpt:
                continue
            available = max_context_chars - used_chars
            if available <= 0:
                break
            excerpt = excerpt[:available]
            chunk_id = str(metadata.get("chunk_id", f"chunk:{index}"))
            if chunk_id in seen_chunk_ids:
                continue
            seen_chunk_ids.add(chunk_id)
            results.append({
                "document_id": str(metadata.get("document_id", "")),
                "course_id": course_id,
                "group_ids": group_ids,
                "chapter_id": metadata.get("chapter_id"),
                "lesson_id": metadata.get("lesson_id"),
                "resource_id": metadata.get("resource_id"),
                "transcription_id": metadata.get("transcription_id"),
                "title": str(metadata.get("title", "Document QuestLearn")),
                "document_type": str(metadata.get("document_type", "DOCUMENT")),
                "chunk_id": chunk_id,
                "excerpt": excerpt,
                # Chroma cosine similarity is an index ranking signal, not truth confidence.
                "score": round(similarity, 4),
            })
            used_chars += len(excerpt)
            if len(results) >= max_sources:
                break
        return results

