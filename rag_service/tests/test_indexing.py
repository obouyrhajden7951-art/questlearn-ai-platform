import asyncio

import pytest

from app.schemas.documents import DocumentMetadata, DocumentUpsertRequest


def payload(text, title="Boucles", content_hash=None):
    return DocumentUpsertRequest(
        content_hash=content_hash,
        text=text,
        metadata=DocumentMetadata(
            course_id=12,
            chapter_id=73,
            lesson_id=204,
            title=title,
            document_type="LECON",
        ),
    )


def test_indexing_creates_chunks_with_course_metadata(context):
    result = asyncio.run(context.runtime().indexing.upsert_document("lesson:204", payload("a " * 200)))
    assert result["status"] == "indexed"
    assert result["chunks_written"] > 1
    assert all(row["metadata"]["course_id"] == 12 for row in context.repository.records.values())
    assert len(context.ollama.embedded) == 1


def test_indexing_preserves_group_scope_metadata(context):
    scoped = payload("Contenu du groupe " * 12)
    scoped.metadata.group_ids = [31, 34]
    asyncio.run(context.runtime().indexing.upsert_document("lesson:204", scoped))
    assert all(
        row["metadata"]["group_ids"] == [31, 34]
        for row in context.repository.records.values()
    )


def test_indexing_is_idempotent_for_unchanged_content(context):
    indexer = context.runtime().indexing
    body = "Contenu pédagogique important " * 10
    first = asyncio.run(indexer.upsert_document("lesson:204", payload(body)))
    second = asyncio.run(indexer.upsert_document("lesson:204", payload(body)))
    assert first["status"] == "indexed"
    assert second["status"] == "unchanged"
    assert len(context.ollama.embedded) == 1


def test_update_removes_only_stale_chunks_of_target_document(context):
    indexer = context.runtime().indexing
    asyncio.run(indexer.upsert_document("lesson:204", payload("long text " * 100)))
    asyncio.run(indexer.upsert_document("lesson:205", payload("other lesson " * 25, title="Autre leçon")))
    other_ids = set(context.repository.get_document("lesson:205")["ids"])
    asyncio.run(indexer.upsert_document("lesson:204", payload("short update")))
    assert set(context.repository.get_document("lesson:205")["ids"]) == other_ids
    assert len(context.repository.get_document("lesson:204")["ids"]) == 1


def test_metadata_change_reindexes_unchanged_text(context):
    indexer = context.runtime().indexing
    body = "Texte stable de la leçon " * 10
    asyncio.run(indexer.upsert_document("lesson:204", payload(body, title="Titre initial")))
    before = set(context.repository.get_document("lesson:204")["ids"])
    result = asyncio.run(indexer.upsert_document("lesson:204", payload(body, title="Titre modifié")))
    after = set(context.repository.get_document("lesson:204")["ids"])
    assert result["status"] == "indexed"
    assert before != after
    assert all(row["metadata"]["title"] == "Titre modifié" for row in context.repository.records.values() if row["metadata"]["document_id"] == "lesson:204")


def test_delete_is_scoped_to_one_document(context):
    indexer = context.runtime().indexing
    asyncio.run(indexer.upsert_document("lesson:204", payload("first lesson " * 15)))
    asyncio.run(indexer.upsert_document("lesson:205", payload("second lesson " * 15)))
    deleted = indexer.delete_document("lesson:204")
    assert deleted > 0
    assert context.repository.get_document("lesson:204")["ids"] == []
    assert context.repository.get_document("lesson:205")["ids"]


def test_bad_document_hash_is_rejected(context):
    with pytest.raises(ValueError, match="does not match"):
        asyncio.run(context.runtime().indexing.upsert_document("lesson:204", payload("text", content_hash="a" * 64)))


def test_document_id_is_validated(context):
    with pytest.raises(ValueError, match="unsupported"):
        context.runtime().indexing.delete_document("../collection")

