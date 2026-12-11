from contextlib import asynccontextmanager

from fastapi import FastAPI

from app.api.dependencies import Runtime
from app.api.routes import chat, documents, health, search
from app.core.config import Settings, get_settings
from app.repositories.chroma_repository import ChromaRepository
from app.services.indexing import IndexingService
from app.services.ollama_client import OllamaClient
from app.services.rag_pipeline import RAGPipeline
from app.services.retrieval import RetrievalService
from app.services.xai_client import XAIClient


def create_app(settings: Settings | None = None, runtime: Runtime | None = None) -> FastAPI:
    app_settings = settings or get_settings()

    @asynccontextmanager
    async def lifespan(app: FastAPI):
        if runtime is not None:
            app.state.runtime = runtime
        else:
            repository = ChromaRepository(
                app_settings.chroma_host,
                app_settings.chroma_port,
                app_settings.chroma_ssl,
                app_settings.chroma_collection,
            )
            ollama_client = OllamaClient(
                app_settings.ollama_base_url,
                app_settings.ollama_llm_model,
                app_settings.ollama_embed_model,
                app_settings.ollama_timeout_seconds,
                app_settings.ollama_keep_alive,
                temperature=app_settings.llm_temperature,
                num_ctx=app_settings.llm_num_ctx,
                num_predict=app_settings.llm_num_predict,
            )
            retrieval = RetrievalService(repository, app_settings)
            llm_client = XAIClient(app_settings) if app_settings.llm_provider == "xai" else ollama_client
            app.state.runtime = Runtime(
                repository=repository,
                ollama=ollama_client,
                retrieval=retrieval,
                indexing=IndexingService(repository, ollama_client, app_settings),
                pipeline=RAGPipeline(ollama_client, retrieval, app_settings, llm_client=llm_client),
            )
        yield

    app = FastAPI(
        title="QuestLearn AI RAG Service",
        version="0.1.0",
        lifespan=lifespan,
        docs_url=None,
        redoc_url=None,
        openapi_url=None,
    )
    app.dependency_overrides[get_settings] = lambda: app_settings
    app.include_router(health.router, prefix="/v1")
    app.include_router(chat.router, prefix="/v1")
    app.include_router(documents.router, prefix="/v1")
    app.include_router(search.router, prefix="/v1")
    return app


app = create_app()

