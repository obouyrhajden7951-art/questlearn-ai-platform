from typing import Annotated

from fastapi import APIRouter, Depends, HTTPException

from app.api.dependencies import RuntimeDep
from app.core.security import require_service_token
from app.schemas.search import SearchRequest, SearchResponse
from app.services.ollama_client import OllamaError

router = APIRouter(dependencies=[Depends(require_service_token)])


@router.post("/search", response_model=SearchResponse)
async def search(payload: SearchRequest, runtime: RuntimeDep) -> SearchResponse:
    # Empty scopes are rejected before embeddings or a Chroma query are attempted.
    if not payload.allowed_course_ids or not payload.allowed_group_ids:
        raise HTTPException(status_code=403, detail="At least one authorized course and group are required")

    settings = runtime.retrieval.settings
    if len(payload.query) > settings.max_question_chars:
        raise HTTPException(
            status_code=422,
            detail=f"Query exceeds MAX_QUESTION_CHARS ({settings.max_question_chars})",
        )

    try:
        query_vector = (await runtime.ollama.embed([payload.query]))[0]
    except OllamaError as exc:
        raise HTTPException(status_code=503, detail={"message": str(exc), "retryable": True}) from exc
    except Exception as exc:
        raise HTTPException(status_code=503, detail={"message": "Search temporarily unavailable", "retryable": True}) from exc

    max_sources = min(payload.max_sources or settings.max_sources, settings.max_sources)
    max_context_chars = min(payload.max_context_chars or settings.max_context_chars, settings.max_context_chars)

    try:
        sources = runtime.retrieval.search(
            query_vector,
            payload.allowed_course_ids,
            payload.allowed_group_ids,
            payload.chapter_id,
            max_sources,
            max_context_chars,
        )
    except Exception as exc:
        raise HTTPException(status_code=503, detail={"message": "Search temporarily unavailable", "retryable": True}) from exc

    return SearchResponse(
        sources=sources,
        embedding_model=runtime.ollama.embed_model,
        request_id=payload.request_id,
    )
