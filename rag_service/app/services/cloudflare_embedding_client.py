import httpx


class CloudflareEmbeddingError(RuntimeError):
    pass


class CloudflareEmbeddingClient:
    embed_model = "@cf/baai/bge-m3"

    def __init__(
        self,
        account_id: str,
        api_token: str,
        model: str,
        base_url: str = "https://api.cloudflare.com/client/v4",
        timeout: float = 60,
    ) -> None:
        self.account_id = account_id.strip()
        self.api_token = api_token.strip()
        self.embed_model = model.strip() or "@cf/baai/bge-m3"
        self.base_url = base_url.rstrip("/")
        self.timeout = timeout

    def is_configured(self) -> bool:
        return bool(self.account_id and self.api_token)

    async def check_models(self) -> dict[str, bool]:
        if not self.is_configured():
            return {"embeddings": False}
        try:
            await self.embed(["configuration"])
            return {"embeddings": True}
        except Exception:
            return {"embeddings": False}

    async def embed(self, texts: list[str]) -> list[list[float]]:
        if not texts:
            return []
        if not self.is_configured():
            raise CloudflareEmbeddingError(
                "Cloudflare embeddings ne sont pas configures (CF_ACCOUNT_ID/CF_API_TOKEN)."
            )

        url = f"{self.base_url}/accounts/{self.account_id}/ai/run/{self.embed_model}"
        try:
            async with httpx.AsyncClient(timeout=self.timeout) as client:
                response = await client.post(
                    url,
                    headers={
                        "Authorization": f"Bearer {self.api_token}",
                        "Accept": "application/json",
                    },
                    json={"text": texts},
                )
        except httpx.HTTPError as exc:
            raise CloudflareEmbeddingError("Le service Cloudflare embeddings est temporairement indisponible.") from exc

        if response.status_code >= 400:
            raise CloudflareEmbeddingError(
                f"Cloudflare embeddings a retourne HTTP {response.status_code}."
            )

        try:
            body = response.json()
            if body.get("success") is False:
                raise ValueError
            result = body.get("result") if isinstance(body.get("result"), dict) else body
            vectors = result.get("data")
            if not isinstance(vectors, list) or len(vectors) != len(texts):
                raise ValueError
            if any(not isinstance(vector, list) or not vector for vector in vectors):
                raise ValueError
            return vectors
        except (KeyError, TypeError, ValueError) as exc:
            raise CloudflareEmbeddingError("La reponse Cloudflare embeddings est invalide.") from exc
