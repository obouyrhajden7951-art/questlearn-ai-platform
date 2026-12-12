import asyncio
from typing import Any

import httpx


class OllamaError(RuntimeError):
    pass


class OllamaModelMissing(OllamaError):
    pass


class OllamaClient:
    def __init__(
        self,
        base_url: str,
        llm_model: str,
        embed_model: str,
        timeout: float = 120,
        keep_alive: str | int = "30m",
    ) -> None:
        self.base_url = base_url.rstrip("/")
        self.llm_model = llm_model
        self.embed_model = embed_model
        self.timeout = timeout
        self.keep_alive = keep_alive
        # Avoid overlapping model loads on memory-constrained development machines.
        self._request_lock = asyncio.Lock()

    async def _request(self, method: str, path: str, **kwargs: Any) -> httpx.Response:
        try:
            async with self._request_lock:
                async with httpx.AsyncClient(base_url=self.base_url, timeout=self.timeout) as client:
                    response = await client.request(method, path, **kwargs)
                    if response.status_code == 404 and path in {"/api/embed", "/api/chat"}:
                        model = self.embed_model if path == "/api/embed" else self.llm_model
                        raise OllamaModelMissing(
                            f"Ollama model '{model}' is missing. Install it with: ollama pull {model}"
                        )
                    response.raise_for_status()
                    return response
        except OllamaModelMissing:
            raise
        except (httpx.HTTPError, ValueError) as exc:
            raise OllamaError(f"Ollama request failed ({path}): {exc.__class__.__name__}") from exc

    async def list_models(self) -> set[str]:
        response = await self._request("GET", "/api/tags")
        try:
            return {item["name"] for item in response.json().get("models", []) if item.get("name")}
        except (AttributeError, TypeError, ValueError) as exc:
            raise OllamaError("Ollama returned an invalid model list") from exc

    async def check_models(self) -> dict[str, bool]:
        names = await self.list_models()
        return {
            "llm": self._model_available(self.llm_model, names),
            "embeddings": self._model_available(self.embed_model, names),
        }

    @staticmethod
    def _model_available(model: str, names: set[str]) -> bool:
        return model in names or f"{model}:latest" in names

    async def embed(self, texts: list[str]) -> list[list[float]]:
        if not texts:
            return []
        response = await self._request(
            "POST",
            "/api/embed",
            json={"model": self.embed_model, "input": texts, "keep_alive": self.keep_alive},
        )
        try:
            vectors = response.json()["embeddings"]
            if len(vectors) != len(texts) or any(not vector for vector in vectors):
                raise ValueError("embedding count or vector is invalid")
            return vectors
        except (KeyError, TypeError, ValueError) as exc:
            raise OllamaError(f"Ollama embeddings response was invalid: {exc.__class__.__name__}") from exc

    async def generate(self, messages: list[dict[str, str]]) -> str:
        response = await self._request(
            "POST",
            "/api/chat",
            json={
                "model": self.llm_model,
                "messages": messages,
                "stream": False,
                "keep_alive": self.keep_alive,
                # 192 tokens: borne la latence CPU (~1-2 tok/s mesurés) tout en
                # laissant assez de place pour une réponse pédagogique concise.
                "options": {"num_predict": 192},
            },
        )
        try:
            content = response.json()["message"]["content"]
            if not isinstance(content, str) or not content.strip():
                raise ValueError("empty response")
            return content.strip()
        except (KeyError, TypeError, ValueError) as exc:
            raise OllamaError(f"Ollama chat response was invalid: {exc.__class__.__name__}") from exc

