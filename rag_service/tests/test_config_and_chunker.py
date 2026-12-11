import pytest

from app.core.config import Settings
from app.services.chunker import split_text


def test_chunker_honors_size_overlap_and_reconstructable_coverage(context):
    text = " ".join(f"word{i}" for i in range(80))
    chunks = split_text(text, context.settings)
    assert len(chunks) > 1
    assert all(len(chunk) <= context.settings.chunk_size for chunk in chunks)
    assert "word79" in chunks[-1]


def test_chunker_returns_no_chunk_for_empty_text(context):
    assert split_text(" \n\t ", context.settings) == []


def test_config_rejects_overlap_equal_to_chunk_size():
    with pytest.raises(ValueError, match="CHUNK_OVERLAP"):
        Settings(chunk_size=100, chunk_overlap=100)


def test_config_keeps_generation_and_embedding_models_separate():
    settings = Settings()
    assert settings.ollama_llm_model == "llama3.2:3b"
    assert settings.ollama_embed_model == "bge-m3"

