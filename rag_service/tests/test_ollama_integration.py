import asyncio
import ctypes
import os
import sys
import time

import pytest

from app.core.config import get_settings
from app.services.ollama_client import OllamaClient, OllamaError

MIN_GENERATION_MEMORY_MB = 3072
MIN_EMBEDDING_MEMORY_MB = 1536
MEMORY_RECOVERY_TIMEOUT_SECONDS = 60
_RECOVERY_REQUIRED = False


class _MemoryStatus(ctypes.Structure):
    _fields_ = [
        ("dwLength", ctypes.c_ulong),
        ("dwMemoryLoad", ctypes.c_ulong),
        ("ullTotalPhys", ctypes.c_ulonglong),
        ("ullAvailPhys", ctypes.c_ulonglong),
        ("ullTotalPageFile", ctypes.c_ulonglong),
        ("ullAvailPageFile", ctypes.c_ulonglong),
        ("ullTotalVirtual", ctypes.c_ulonglong),
        ("ullAvailVirtual", ctypes.c_ulonglong),
        ("ullAvailExtendedVirtual", ctypes.c_ulonglong),
    ]


def _available_physical_memory_mb() -> int | None:
    if os.name == "nt":
        status = _MemoryStatus()
        status.dwLength = ctypes.sizeof(status)
        if not ctypes.windll.kernel32.GlobalMemoryStatusEx(ctypes.byref(status)):
            return None
        return int(status.ullAvailPhys / (1024 * 1024))
    if sys.platform.startswith("linux"):
        try:
            with open("/proc/meminfo", encoding="ascii") as meminfo:
                for line in meminfo:
                    if line.startswith("MemAvailable:"):
                        return int(line.split()[1]) // 1024
        except (OSError, ValueError, IndexError):
            return None
    try:
        return int(os.sysconf("SC_AVPHYS_PAGES") * os.sysconf("SC_PAGE_SIZE") / (1024 * 1024))
    except (AttributeError, OSError, ValueError):
        return None


def _wait_for_safe_memory(operation: str, minimum_mb: int) -> int:
    global _RECOVERY_REQUIRED
    available = _available_physical_memory_mb()
    if available is None:
        pytest.skip(f"Cannot measure physical memory; skipping live Ollama {operation} for safety")
    print(f"[RAG memory] before {operation}: available={available} MiB; required={minimum_mb} MiB", flush=True)
    if _RECOVERY_REQUIRED:
        print("[RAG memory] a previous model call was below the safety floor; waiting for recovery", flush=True)
    deadline = time.monotonic() + MEMORY_RECOVERY_TIMEOUT_SECONDS
    while available < minimum_mb and time.monotonic() < deadline:
        _RECOVERY_REQUIRED = True
        time.sleep(2)
        available = _available_physical_memory_mb()
        if available is None:
            pytest.skip(f"Physical memory measurement became unavailable; skipping live Ollama {operation}")
        print(f"[RAG memory] waiting for recovery before {operation}: available={available} MiB", flush=True)
    if available < minimum_mb:
        pytest.skip(f"Only {available} MiB available after waiting; skipping live Ollama {operation}")
    _RECOVERY_REQUIRED = False
    return available


def _log_memory_after(operation: str) -> int | None:
    global _RECOVERY_REQUIRED
    available = _available_physical_memory_mb()
    print(f"[RAG memory] after {operation}: available={available if available is not None else 'unknown'} MiB", flush=True)
    if available is None or available < 500:
        _RECOVERY_REQUIRED = True
        print("[RAG memory] below 500 MiB or unavailable; next live model call must wait for recovery", flush=True)
    return available


def test_memory_guard_allows_only_a_sufficient_starting_margin(monkeypatch):
    monkeypatch.setattr(sys.modules[__name__], "_available_physical_memory_mb", lambda: 3200)

    assert _wait_for_safe_memory("unit-test", MIN_GENERATION_MEMORY_MB) == 3200


def test_memory_guard_skips_when_memory_does_not_recover(monkeypatch):
    monkeypatch.setattr(sys.modules[__name__], "_available_physical_memory_mb", lambda: 400)
    monkeypatch.setattr(sys.modules[__name__], "MEMORY_RECOVERY_TIMEOUT_SECONDS", 0)
    monkeypatch.setattr(sys.modules[__name__], "_RECOVERY_REQUIRED", False)

    with pytest.raises(pytest.skip.Exception, match="Only 400 MiB available"):
        _wait_for_safe_memory("unit-test", MIN_GENERATION_MEMORY_MB)


def live_client():
    settings = get_settings()
    return OllamaClient(
        settings.ollama_base_url,
        settings.ollama_llm_model,
        settings.ollama_embed_model,
        timeout=settings.ollama_timeout_seconds,
    )


@pytest.mark.integration
def test_live_ollama_llm_generation_when_available():
    ollama = live_client()

    async def exercise():
        try:
            models = await ollama.check_models()
        except OllamaError as exc:
            pytest.skip(f"Ollama integration unavailable: {exc}")
        if not models["llm"]:
            pytest.skip(f"Generation model {ollama.llm_model} is absent")
        _wait_for_safe_memory("generation", MIN_GENERATION_MEMORY_MB)
        try:
            answer = await ollama.generate([
                {"role": "system", "content": "Réponds en une courte phrase."},
                {"role": "user", "content": "Dis bonjour."},
            ])
        finally:
            _log_memory_after("generation")
        assert answer

    asyncio.run(exercise())


@pytest.mark.integration
def test_live_ollama_embeddings_when_available():
    ollama = live_client()

    async def exercise():
        try:
            models = await ollama.check_models()
        except OllamaError as exc:
            pytest.skip(f"Ollama integration unavailable: {exc}")
        if not models["embeddings"]:
            pytest.skip(f"Embedding model {ollama.embed_model} is absent")
        _wait_for_safe_memory("embedding", MIN_EMBEDDING_MEMORY_MB)
        try:
            vector = (await ollama.embed(["Un test pédagogique d'embedding."]))[0]
        finally:
            _log_memory_after("embedding")
        assert vector and all(isinstance(value, float) for value in vector)

    asyncio.run(exercise())

