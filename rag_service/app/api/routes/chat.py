import json
from typing import Annotated

from fastapi import APIRouter, Depends, HTTPException
from fastapi.responses import StreamingResponse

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


@router.post("/chat/stream")
async def chat_stream(payload: ChatRequest, runtime: RuntimeDep) -> StreamingResponse:
    """SSE : événements sources → token* → done (+ error si interruption en cours de flux).
    Même authentification Bearer service que /chat ; le token ne transite jamais côté navigateur
    (Laravel relaie le flux). Les erreurs de validation AVANT le premier événement
    restent des réponses HTTP classiques ; les erreurs pendant la génération
    sont émises comme événement {"type": "error"} (les en-têtes sont déjà partis).
    """
    if not payload.allowed_course_ids:
        raise HTTPException(status_code=403, detail="At least one authorized course is required")

    authorized_courses = set(payload.allowed_course_ids)
    authorized_groups = set(payload.allowed_group_ids)

    async def event_stream():
        try:
            async for event in runtime.pipeline.answer_stream(payload):
                if event.get("type") == "sources":
                    event = {
                        "type": "sources",
                        "sources": [
                            s for s in event["sources"]
                            if s["course_id"] in authorized_courses
                            and authorized_groups.intersection(s.get("group_ids", []))
                        ],
                    }
                yield f"data: {json.dumps(event, ensure_ascii=False)}\n\n"
        except OllamaError as exc:
            yield f"data: {json.dumps({'type': 'error', 'message': str(exc), 'retryable': True}, ensure_ascii=False)}\n\n"
        except ValueError as exc:
            yield f"data: {json.dumps({'type': 'error', 'message': str(exc), 'retryable': False}, ensure_ascii=False)}\n\n"
        except Exception:
            yield f"data: {json.dumps({'type': 'error', 'message': 'RAG service temporarily unavailable', 'retryable': True}, ensure_ascii=False)}\n\n"

    return StreamingResponse(
        event_stream(),
        media_type="text/event-stream",
        headers={"Cache-Control": "no-cache", "X-Accel-Buffering": "no"},
    )

