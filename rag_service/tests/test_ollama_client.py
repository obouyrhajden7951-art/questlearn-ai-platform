import asyncio

import httpx
import pytest

from app.services.ollama_client import OllamaClient, OllamaError, OllamaModelMissing


def client():
    return OllamaClient("http://127.0.0.1:11434", "llama3.2:3b", "bge-m3")


def test_ollama_health_lists_model_presence(monkeypatch):
    async def fake_list_models():
        return {"llama3.2:3b", "bge-m3:latest"}

    ollama = client()
    monkeypatch.setattr(ollama, "list_models", fake_list_models)
    assert asyncio.run(ollama.check_models()) == {"llm": True, "embeddings": True}


def test_ollama_reports_missing_models(monkeypatch):
    async def fake_list_models():
        return {"llama3.2:3b"}

    ollama = client()
    monkeypatch.setattr(ollama, "list_models", fake_list_models)
    assert asyncio.run(ollama.check_models()) == {"llm": True, "embeddings": False}


def test_embedding_endpoint_uses_embedding_model(monkeypatch):
    ollama = client()
    captured = {}

    async def fake_request(method, path, **kwargs):
        captured.update(method=method, path=path, json=kwargs["json"])
        return httpx.Response(200, json={"embeddings": [[0.2, 0.4]]})

    monkeypatch.setattr(ollama, "_request", fake_request)
    assert asyncio.run(ollama.embed(["cours"])) == [[0.2, 0.4]]
    assert captured["json"]["model"] == "bge-m3"
    assert captured["json"]["keep_alive"] == "30m"
    assert captured["path"] == "/api/embed"


def test_generation_endpoint_uses_llm_model(monkeypatch):
    ollama = client()
    captured = {}

    async def fake_request(method, path, **kwargs):
        captured.update(path=path, json=kwargs["json"])
        return httpx.Response(200, json={"message": {"content": "Bonjour."}})

    monkeypatch.setattr(ollama, "_request", fake_request)
    assert asyncio.run(ollama.generate([{"role": "user", "content": "Bonjour"}])) == "Bonjour."
    assert captured["json"]["model"] == "llama3.2:3b"
    assert captured["json"]["keep_alive"] == "30m"
    assert captured["json"]["options"] == {"num_predict": 384, "temperature": 0.2, "num_ctx": 4096}
    assert captured["path"] == "/api/chat"


def test_ollama_requests_are_serialized(monkeypatch):
    ollama = client()
    active = 0
    max_active = 0

    class TrackingClient:
        async def __aenter__(self):
            return self

        async def __aexit__(self, *args):
            return None

        async def request(self, *args, **kwargs):
            nonlocal active, max_active
            active += 1
            max_active = max(max_active, active)
            await asyncio.sleep(0)
            active -= 1
            return httpx.Response(
                200,
                json={"models": []},
                request=httpx.Request("GET", "http://ollama.test/api/tags"),
            )

    monkeypatch.setattr(httpx, "AsyncClient", lambda **kwargs: TrackingClient())

    async def exercise():
        await asyncio.gather(ollama.list_models(), ollama.list_models())

    asyncio.run(exercise())
    assert max_active == 1


def test_ollama_connection_errors_are_wrapped(monkeypatch):
    class OfflineClient:
        async def __aenter__(self):
            return self

        async def __aexit__(self, *args):
            return None

        async def request(self, *args, **kwargs):
            raise httpx.ConnectError("offline")

    monkeypatch.setattr(httpx, "AsyncClient", lambda **kwargs: OfflineClient())
    with pytest.raises(OllamaError, match="Ollama request failed"):
        asyncio.run(client().list_models())


def test_missing_model_has_an_install_command(monkeypatch):
    class MissingModelClient:
        async def __aenter__(self):
            return self

        async def __aexit__(self, *args):
            return None

        async def request(self, *args, **kwargs):
            return httpx.Response(404, json={"error": "model not found"})

    monkeypatch.setattr(httpx, "AsyncClient", lambda **kwargs: MissingModelClient())
    with pytest.raises(OllamaModelMissing, match="ollama pull bge-m3"):
        asyncio.run(client().embed(["texte"]))

