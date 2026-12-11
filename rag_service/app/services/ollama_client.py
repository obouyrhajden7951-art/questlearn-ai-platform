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
        temperature: float = 0.2,
        num_ctx: int = 4096,
        num_predict: int = 384,
    ) -> None:
        self.base_url = base_url.rstrip("/")
        self.llm_model = llm_model
        self.embed_model = embed_model
        self.timeout = timeout
        self.keep_alive = keep_alive
        self.temperature = temperature
        self.num_ctx = num_ctx
        self.num_predict = num_predict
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
                "options": {
                    "num_predict": self.num_predict,
                    "temperature": self.temperature,
                    "num_ctx": self.num_ctx,
                },
            },
        )
        try:
            content = response.json()["message"]["content"]
            if not isinstance(content, str) or not content.strip():
                raise ValueError("empty response")
            return content.strip()
        except (KeyError, TypeError, ValueError) as exc:
            raise OllamaError(f"Ollama chat response was invalid: {exc.__class__.__name__}") from exc

    async def generate_stream(self, messages: list[dict[str, str]]):
        """Génère en streaming Ollama (NDJSON). Yield des événements :
        {"type": "token", "content": str} puis un dernier
        {"type": "done", "eval_count": int|None, "eval_duration_s": float|None, "done_reason": str|None}.
        Le verrou global est conservé pendant tout le flux (cohérent avec generate()) ;
        l'annulation du générateur ferme proprement le flux HTTP amont.
        """
        import json as _json

        async with self._request_lock:
            try:
                async with httpx.AsyncClient(base_url=self.base_url, timeout=self.timeout) as client:
                    async with client.stream(
                        "POST",
                        "/api/chat",
                        json={
                            "model": self.llm_model,
                            "messages": messages,
                            "stream": True,
                            "keep_alive": self.keep_alive,
                            "options": {
                                "num_predict": self.num_predict,
                                "temperature": self.temperature,
                                "num_ctx": self.num_ctx,
                            },
                        },
                    ) as response:
                        if response.status_code == 404:
                            raise OllamaModelMissing(
                                f"Ollama model '{self.llm_model}' is missing. Install it with: ollama pull {self.llm_model}"
                            )
                        response.raise_for_status()
                        async for line in response.aiter_lines():
                            if not line.strip():
                                continue
                            try:
                                chunk = _json.loads(line)
                            except ValueError as exc:
                                raise OllamaError("Ollama chat response was invalid: stream chunk") from exc
                            piece = (chunk.get("message") or {}).get("content") or ""
                            if piece:
                                yield {"type": "token", "content": piece}
                            if chunk.get("done"):
                                eval_duration_ns = chunk.get("eval_duration")
                                yield {
                                    "type": "done",
                                    "eval_count": chunk.get("eval_count"),
                                    "eval_duration_s": (eval_duration_ns / 1e9) if isinstance(eval_duration_ns, (int, float)) else None,
                                    "done_reason": chunk.get("done_reason"),
                                }
            except OllamaModelMissing:
                raise
            except OllamaError:
                raise
            except (httpx.HTTPError, ValueError) as exc:
                raise OllamaError(f"Ollama stream request failed: {exc.__class__.__name__}") from exc

