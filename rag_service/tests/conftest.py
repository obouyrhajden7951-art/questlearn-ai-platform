from dataclasses import dataclass, field

import pytest
from pydantic import SecretStr

from app.api.dependencies import Runtime
from app.core.config import Settings
from app.services.indexing import IndexingService
from app.services.rag_pipeline import RAGPipeline
from app.services.retrieval import RetrievalService


class MemoryRepository:
    def __init__(self):
        self.records: dict[str, dict] = {}
        self.last_where = None
        self.query_result = {"ids": [[]], "documents": [[]], "metadatas": [[]], "distances": [[]]}
        self.query_count = 0

    def count(self):
        return len(self.records)

    def query(self, embedding, where, limit):
        self.last_where = where
        self.query_count += 1
        return self.query_result

    def get_document(self, document_id):
        rows = [(key, value) for key, value in self.records.items() if value["metadata"].get("document_id") == document_id]
        return {"ids": [key for key, _ in rows], "metadatas": [value["metadata"] for _, value in rows]}

    def get_course_documents(self, course_id, limit, offset):
        records = [row["metadata"] for row in self.records.values() if row["metadata"].get("course_id") == course_id]
        document_ids = list(dict.fromkeys(row["document_id"] for row in records))[offset:offset + limit]
        return {
            "course_id": course_id,
            "documents": [{"document_id": document_id, "course_id": course_id} for document_id in document_ids],
            "offset": offset,
            "next_offset": offset + len(document_ids) if len(document_ids) == limit else None,
            "has_more": len(document_ids) == limit,
        }

    def upsert(self, ids, texts, embeddings, metadatas):
        for chunk_id, text, vector, metadata in zip(ids, texts, embeddings, metadatas):
            self.records[chunk_id] = {"text": text, "embedding": vector, "metadata": metadata}

    def delete_ids(self, ids):
        for chunk_id in ids:
            self.records.pop(chunk_id, None)

    def delete_document(self, document_id):
        ids = self.get_document(document_id)["ids"]
        self.delete_ids(ids)
        return len(ids)


class FakeOllama:
    llm_model = "llama3.2:3b"
    embed_model = "bge-m3"

    def __init__(self):
        self.embedded = []
        self.generated_messages = []
        self.answer = "Réponse pédagogique fondée sur la source."

    async def embed(self, texts):
        self.embedded.append(list(texts))
        return [[1.0, 0.0, 0.0] for _ in texts]

    async def generate(self, messages):
        self.generated_messages = messages
        return self.answer

    async def check_models(self):
        return {"llm": True, "embeddings": True}


@dataclass
class TestContext:
    settings: Settings = field(default_factory=lambda: Settings(
        rag_api_token=SecretStr("test-service-secret"),
        chunk_size=100,
        chunk_overlap=10,
        max_sources=5,
        max_context_chars=9000,
        max_document_chars=10000,
        max_question_chars=4000,
    ))
    repository: MemoryRepository = field(default_factory=MemoryRepository)
    ollama: FakeOllama = field(default_factory=FakeOllama)

    def runtime(self) -> Runtime:
        retrieval = RetrievalService(self.repository, self.settings)
        return Runtime(
            repository=self.repository,
            ollama=self.ollama,
            retrieval=retrieval,
            indexing=IndexingService(self.repository, self.ollama, self.settings),
            pipeline=RAGPipeline(self.ollama, retrieval, self.settings),
        )


@pytest.fixture
def context():
    return TestContext()

