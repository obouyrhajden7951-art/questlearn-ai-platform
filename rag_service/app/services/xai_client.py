from typing import Any

import httpx

from app.core.config import Settings
from app.services.ollama_client import OllamaError


class XAIClient:
    """Client de génération xAI (API compatible OpenAI Chat Completions).

    Utilisé uniquement pour la génération de texte du pipeline RAG lorsque
    LLM_PROVIDER=xai. Les embeddings restent assurés par OllamaClient.
    Les erreurs sont levées en OllamaError (type déjà géré par les routes,
    messages génériques sans clé ni corps de réponse du fournisseur).
    """

    def __init__(self, settings: Settings, transport: httpx.AsyncBaseTransport | None = None) -> None:
        self._api_key = settings.xai_api_key.get_secret_value()
        self.llm_model = settings.xai_model
        self._base_url = settings.xai_base_url.rstrip("/")
        self._timeout = settings.xai_timeout_seconds
        self._transport = transport

    def is_configured(self) -> bool:
        return bool(self._api_key)

    async def generate(self, messages: list[dict[str, str]]) -> str:
        if not self._api_key:
            raise OllamaError("xAI API key is not configured (XAI_API_KEY)")

        try:
            async with httpx.AsyncClient(
                base_url=self._base_url,
                timeout=self._timeout,
                transport=self._transport,
            ) as client:
                response = await client.post(
                    "/chat/completions",
                    headers={"Authorization": f"Bearer {self._api_key}"},
                    json={
                        "model": self.llm_model,
                        "messages": messages,
                        "stream": False,
                    },
                )
        except httpx.HTTPError as exc:
            raise OllamaError(f"xAI request failed: {exc.__class__.__name__}") from exc

        if response.status_code >= 400:
            raise OllamaError(f"xAI request failed (HTTP {response.status_code})")

        try:
            payload: dict[str, Any] = response.json()
            content = payload["choices"][0]["message"]["content"]
        except (ValueError, KeyError, IndexError, TypeError) as exc:
            raise OllamaError("xAI response was invalid") from exc

        if not isinstance(content, str) or not content.strip():
            raise OllamaError("xAI response was invalid")

        return content.strip()
