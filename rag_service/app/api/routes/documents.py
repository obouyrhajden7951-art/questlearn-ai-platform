from fastapi import APIRouter, Depends, HTTPException, Query

from app.api.dependencies import RuntimeDep
from app.core.security import require_service_token
from app.schemas.documents import (
    DocumentDeleteResponse,
    DocumentListResponse,
    DocumentUpsertRequest,
    DocumentUpsertResponse,
)
from app.services.ollama_client import OllamaError

router = APIRouter(dependencies=[Depends(require_service_token)])


@router.get("/documents", response_model=DocumentListResponse)
def list_documents(
    runtime: RuntimeDep,
    course_id: int = Query(gt=0),
    limit: int = Query(default=500, ge=1, le=1000),
    offset: int = Query(default=0, ge=0),
) -> DocumentListResponse:
    try:
        result = runtime.repository.get_course_documents(course_id, limit, offset)
        return DocumentListResponse.model_validate(result)
    except Exception as exc:
        raise HTTPException(status_code=503, detail="Document listing failed") from exc


@router.put("/documents/{document_id}", response_model=DocumentUpsertResponse)
async def upsert_document(document_id: str, payload: DocumentUpsertRequest, runtime: RuntimeDep) -> DocumentUpsertResponse:
    if len(payload.text) > runtime.indexing.settings.max_document_chars:
        raise HTTPException(status_code=413, detail="Document is too large")
    try:
        result = await runtime.indexing.upsert_document(document_id, payload)
        return DocumentUpsertResponse.model_validate(result)
    except ValueError as exc:
        raise HTTPException(status_code=422, detail=str(exc)) from exc
    except OllamaError as exc:
        raise HTTPException(status_code=503, detail={"message": str(exc), "retryable": True}) from exc
    except Exception as exc:
        raise HTTPException(status_code=503, detail={"message": "Document indexing failed", "retryable": True}) from exc


@router.delete("/documents/{document_id}", response_model=DocumentDeleteResponse)
def delete_document(document_id: str, runtime: RuntimeDep) -> DocumentDeleteResponse:
    try:
        count = runtime.indexing.delete_document(document_id)
        return DocumentDeleteResponse(document_id=document_id, status="deleted", chunks_deleted=count)
    except ValueError as exc:
        raise HTTPException(status_code=422, detail=str(exc)) from exc
    except Exception as exc:
        raise HTTPException(status_code=503, detail="Document deletion failed") from exc

