import httpx
import pytest

from app.core.config import get_settings


@pytest.mark.integration
def test_live_chroma_server_heartbeat():
    settings = get_settings()
    scheme = "https" if settings.chroma_ssl else "http"
    try:
        response = httpx.get(
            f"{scheme}://{settings.chroma_host}:{settings.chroma_port}/api/v2/heartbeat",
            timeout=2,
        )
    except httpx.HTTPError as exc:
        pytest.skip(f"ChromaDB integration unavailable: {exc.__class__.__name__}")
    assert response.status_code == 200

