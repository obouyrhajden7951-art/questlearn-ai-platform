from dataclasses import dataclass
from typing import Annotated

from fastapi import Depends, Request

from app.repositories.chroma_repository import ChromaRepository
from app.services.indexing import IndexingService
from app.services.ollama_client import OllamaClient
from app.services.rag_pipeline import RAGPipeline
from app.services.retrieval import RetrievalService


@dataclass
class Runtime:
    repository: ChromaRepository
    ollama: OllamaClient
    retrieval: RetrievalService
    indexing: IndexingService
    pipeline: RAGPipeline


def get_runtime(request: Request) -> Runtime:
    return request.app.state.runtime


RuntimeDep = Annotated[Runtime, Depends(get_runtime)]

