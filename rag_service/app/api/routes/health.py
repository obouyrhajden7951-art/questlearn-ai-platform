from fastapi import APIRouter, Depends, HTTPException, status

from app.api.dependencies import RuntimeDep
from app.core.security import require_service_token
from app.services.ollama_client import OllamaError

router = APIRouter(dependencies=[Depends(require_service_token)])


@router.get("/health")
async def health(runtime: RuntimeDep) -> dict:
    ollama_reachable = False
    model_status = {"llm": False, "embeddings": False}
    ollama_error = None
    chroma_reachable = False
    document_count = None
    try:
        model_status = await runtime.ollama.check_models()
        ollama_reachable = True
    except OllamaError as exc:
        ollama_error = str(exc)
    # Génération externalisée (xAI) : le LLM local n'est plus requis, seuls
    # les embeddings Ollama le sont. Sans clé xAI configurée, non prêt.
    settings = runtime.retrieval.settings
    llm_name = runtime.ollama.llm_model
    llm_available = model_status["llm"]
    llm_install_command = (
        f"ollama pull {runtime.ollama.llm_model}"
        if ollama_reachable and not model_status["llm"] else None
    )
    if settings.llm_provider == "xai":
        llm_name = settings.xai_model
        llm_available = bool(settings.xai_api_key.get_secret_value())
        llm_install_command = None
        model_status = {"llm": llm_available, "embeddings": model_status["embeddings"]}
    try:
        document_count = runtime.repository.count()
        chroma_reachable = True
    except Exception:
        chroma_reachable = False
    ready = ollama_reachable and all(model_status.values()) and chroma_reachable
    result = {
        "status": "ok" if ready else "degraded",
        "fastapi": "ok",
        "ollama": {
            "available": ollama_reachable,
            "llm_model": {
                "name": llm_name,
                "available": llm_available,
                "install_command": llm_install_command,
            },
            "embedding_model": {
                "name": runtime.ollama.embed_model,
                "available": model_status["embeddings"],
                "install_command": (
                    f"ollama pull {runtime.ollama.embed_model}"
                    if ollama_reachable and not model_status["embeddings"] else None
                ),
            },
            "error": ollama_error,
        },
        "chromadb": {"available": chroma_reachable, "indexed_chunks": document_count},
    }
    if not ready:
        raise HTTPException(status_code=status.HTTP_503_SERVICE_UNAVAILABLE, detail=result)
    return result

