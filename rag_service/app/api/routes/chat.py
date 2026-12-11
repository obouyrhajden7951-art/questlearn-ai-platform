from typing import Annotated

from fastapi import APIRouter, Depends, HTTPException

from app.api.dependencies import RuntimeDep
from app.core.security import require_service_token
from app.schemas.chat import ChatRequest, ChatResponse
from app.services.ollama_client import OllamaError

router = APIRouter(dependencies=[Depends(require_service_token)])


@router.post("/chat", response_model=ChatResponse)
async def chat(payload: ChatRequest, runtime: RuntimeDep) -> ChatResponse:
    if not payload.allowed_course_ids:
        raise HTTPException(status_code=403, detail="At least one authorized course is required")
    try:
        result = await runtime.pipeline.answer(payload)
        # Defense in depth: do not return a source outside Laravel's authorization scope.
        authorized_courses = set(payload.allowed_course_ids)
        authorized_groups = set(payload.allowed_group_ids)
        result["sources"] = [
            source for source in result["sources"]
            if source["course_id"] in authorized_courses
            and authorized_groups.intersection(source.get("group_ids", []))
        ]
        return ChatResponse.model_validate(result)
    except ValueError as exc:
        raise HTTPException(status_code=422, detail=str(exc)) from exc
    except OllamaError as exc:
        raise HTTPException(status_code=503, detail={"message": str(exc), "retryable": True}) from exc
    except Exception as exc:
        raise HTTPException(status_code=503, detail={"message": "RAG service temporarily unavailable", "retryable": True}) from exc

