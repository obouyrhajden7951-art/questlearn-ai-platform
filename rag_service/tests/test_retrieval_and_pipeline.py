import asyncio

import pytest

from app.schemas.chat import ChatRequest
from app.services.rag_pipeline import NO_CONTEXT_ANSWER, PROCESSOR_RAM_CORRECTION


def test_search_filters_by_authorized_course_and_group_ids(context):
    context.repository.query_result = {
        "ids": [["chunk-a"]],
        "documents": [["lesson content"]],
        "metadatas": [[{
            "document_id": "lesson:204", "chunk_id": "chunk-a", "course_id": 12,
            "group_ids": [31],
            "chapter_id": 73, "lesson_id": 204, "title": "Boucles", "document_type": "LECON",
        }]],
        "distances": [[0.1]],
    }
    sources = context.runtime().retrieval.search([1.0], [12, 13], [31, 34], None, 5, 9000)
    assert sources[0]["course_id"] == 12
    assert sources[0]["group_ids"] == [31]
    assert context.repository.last_where == {
        "$and": [
            {"course_id": {"$in": [12, 13]}},
            {"$or": [{"group_ids": {"$contains": 31}}, {"group_ids": {"$contains": 34}}]},
        ]
    }


def test_chapter_context_adds_chapter_filter(context):
    context.runtime().retrieval.search([1.0], [12], [31], 73, 5, 9000)
    assert context.repository.last_where == {
        "$and": [
            {"course_id": {"$in": [12]}},
            {"$or": [{"group_ids": {"$contains": 31}}]},
            {"chapter_id": 73},
        ]
    }


def test_empty_authorization_scope_never_queries_chroma(context):
    assert context.runtime().retrieval.search([1.0], [], [31], None, 5, 9000) == []
    assert context.runtime().retrieval.search([1.0], [12], [], None, 5, 9000) == []
    assert context.repository.query_count == 0


def test_pipeline_generates_answer_and_returns_sources(context):
    context.repository.query_result = {
        "ids": [["chunk-a"]],
        "documents": [["Une boucle répète des instructions tant que sa condition est vraie."]],
        "metadatas": [[{
            "document_id": "lesson:204", "chunk_id": "chunk-a", "course_id": 12,
            "group_ids": [31],
            "chapter_id": 73, "lesson_id": 204, "title": "Les boucles", "document_type": "LECON",
        }]],
        "distances": [[0.1]],
    }
    request = ChatRequest(request_id="req-1", allowed_course_ids=[12], allowed_group_ids=[31], chapter_id=73, question="Qu'est-ce qu'une boucle ?")
    result = asyncio.run(context.runtime().pipeline.answer(request))
    assert result["answer"] == context.ollama.answer
    assert result["sources"][0]["title"] == "Les boucles"
    assert result["sources"][0]["group_ids"] == [31]
    assert result["sources"][0]["score"] == 0.9
    assert context.ollama.generated_messages[0]["role"] == "system"


def test_no_relevant_source_returns_honest_message_without_generation(context):
    context.repository.query_result = {"ids": [[]], "documents": [[]], "metadatas": [[]], "distances": [[]]}
    request = ChatRequest(request_id="req-2", allowed_course_ids=[12], allowed_group_ids=[31], question="Question hors sujet")
    result = asyncio.run(context.runtime().pipeline.answer(request))
    assert "ne trouve pas" in result["answer"]
    assert result["sources"] == []
    assert context.ollama.generated_messages == []


def test_out_of_topic_question_returns_no_context_without_generation(context):
    context.repository.query_result = {"ids": [[]], "documents": [[]], "metadatas": [[]], "distances": [[]]}
    request = ChatRequest(
        request_id="req-world-cup",
        allowed_course_ids=[12],
        allowed_group_ids=[31],
        question="Qui a gagné la Coupe du monde de football ?",
    )

    result = asyncio.run(context.runtime().pipeline.answer(request))

    assert result["answer"] == NO_CONTEXT_ANSWER
    assert result["sources"] == []
    assert context.ollama.generated_messages == []


def _processor_source():
    excerpt = (
        "Le processeur interprète et exécute les instructions et coordonne les opérations. "
        "La RAM conserve temporairement les programmes et données utilisés."
    )
    return {
        "ids": [["cpu-chunk"]],
        "documents": [[excerpt]],
        "metadatas": [[{
            "document_id": "lesson:204", "chunk_id": "cpu-chunk", "course_id": 12,
            "group_ids": [31], "chapter_id": 73, "lesson_id": 204,
            "title": "Le processeur et la RAM", "document_type": "LECON",
        }]],
        "distances": [[0.1]],
    }


def test_processor_answer_with_correct_ram_distinction_is_preserved(context):
    context.repository.query_result = _processor_source()
    context.ollama.answer = (
        "Le processeur interprète et exécute les instructions et coordonne le traitement. "
        "La RAM conserve temporairement les programmes et les données utilisés."
    )
    request = ChatRequest(
        request_id="req-cpu-correct",
        allowed_course_ids=[12],
        allowed_group_ids=[31],
        question="Quel est le rôle du processeur ?",
    )

    result = asyncio.run(context.runtime().pipeline.answer(request))

    assert result["answer"] == context.ollama.answer


def test_processor_ram_misattribution_is_replaced_with_supported_correction(context):
    context.repository.query_result = _processor_source()
    context.ollama.answer = (
        "Le processeur interprète et exécute les instructions, mais il conserve "
        "les programmes et données dans la mémoire vive."
    )
    request = ChatRequest(
        request_id="req-cpu-wrong",
        allowed_course_ids=[12],
        allowed_group_ids=[31],
        question="Quel est le rôle du processeur ?",
    )

    result = asyncio.run(context.runtime().pipeline.answer(request))

    assert result["answer"] == PROCESSOR_RAM_CORRECTION


def test_processor_ram_misattribution_without_support_falls_back_to_no_context(context):
    context.repository.query_result = _processor_source()
    context.repository.query_result["documents"] = [[
        "Le processeur exécute les instructions et coordonne les opérations."
    ]]
    context.ollama.answer = "Le processeur conserve les données dans la RAM."
    request = ChatRequest(
        request_id="req-cpu-insufficient",
        allowed_course_ids=[12],
        allowed_group_ids=[31],
        question="Quel est le rôle du processeur et de la RAM ?",
    )

    result = asyncio.run(context.runtime().pipeline.answer(request))

    assert result["answer"] == NO_CONTEXT_ANSWER


def test_insufficient_context_is_not_sent_to_generation(context):
    context.repository.query_result = {
        "ids": [["weak-chunk"]],
        "documents": [["Un texte sans lien avec la question."]],
        "metadatas": [[{
            "document_id": "lesson:204", "chunk_id": "weak-chunk", "course_id": 12,
            "group_ids": [31], "title": "Texte faible", "document_type": "LECON",
        }]],
        "distances": [[0.8]],
    }
    request = ChatRequest(
        request_id="req-insufficient",
        allowed_course_ids=[12],
        allowed_group_ids=[31],
        question="Quel est le rôle du processeur ?",
    )

    result = asyncio.run(context.runtime().pipeline.answer(request))

    assert result["answer"] == NO_CONTEXT_ANSWER
    assert result["sources"] == []
    assert context.ollama.generated_messages == []


def test_out_of_scope_chroma_row_is_discarded(context):
    context.repository.query_result = {
        "ids": [["foreign"]],
        "documents": [["private content"]],
        "metadatas": [[{"document_id": "lesson:999", "chunk_id": "foreign", "course_id": 99, "title": "Secret", "document_type": "LECON"}]],
        "distances": [[0.05]],
    }
    sources = context.runtime().retrieval.search([1.0], [12], [31], None, 5, 9000)
    assert sources == []


def test_context_limit_includes_source_headers(context):
    excerpt = "Long pedagogical text. " * 60
    context.repository.query_result = {
        "ids": [["chunk-a"]],
        "documents": [[excerpt]],
        "metadatas": [[{
            "document_id": "lesson:204", "chunk_id": "chunk-a", "course_id": 12,
            "group_ids": [31],
            "chapter_id": 73, "lesson_id": 204, "title": "Boucles", "document_type": "LECON",
        }]],
        "distances": [[0.1]],
    }
    request = ChatRequest(
        request_id="req-context",
        allowed_course_ids=[12],
        allowed_group_ids=[31],
        question="Explique.",
        max_context_chars=500,
    )
    result = asyncio.run(context.runtime().pipeline.answer(request))
    header_length = len("[Extrait 1 — Boucles | LECON | cours 12 | chapitre 73 | leçon 204]\n")
    assert len(result["sources"][0]["excerpt"]) + header_length <= 500


def test_chroma_result_for_another_group_is_discarded(context):
    context.repository.query_result = {
        "ids": [["other-group"]],
        "documents": [["contenu privé"]],
        "metadatas": [[{
            "document_id": "resource:88", "chunk_id": "other-group", "course_id": 12,
            "group_ids": [99], "title": "Ressource privée", "document_type": "RESSOURCE",
        }]],
        "distances": [[0.05]],
    }
    sources = context.runtime().retrieval.search([1.0], [12], [31], None, 5, 9000)
    assert sources == []

