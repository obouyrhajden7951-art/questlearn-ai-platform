from functools import lru_cache

from pydantic import Field, SecretStr, model_validator
from pydantic_settings import BaseSettings, SettingsConfigDict


class Settings(BaseSettings):
    model_config = SettingsConfigDict(env_file=".env", env_file_encoding="utf-8", extra="ignore")

    rag_api_token: SecretStr = SecretStr("")
    ollama_base_url: str = "http://127.0.0.1:11434"
    ollama_llm_model: str = "llama3.2:3b"
    ollama_embed_model: str = "bge-m3"
    chroma_host: str = "127.0.0.1"
    chroma_port: int = Field(default=8000, ge=1, le=65535)
    chroma_ssl: bool = False
    chroma_collection: str = "questlearn_course_documents"
    chunk_size: int = Field(default=700, ge=100, le=4000)
    chunk_overlap: int = Field(default=100, ge=0, le=1000)
    max_sources: int = Field(default=5, ge=1, le=10)
    max_context_chars: int = Field(default=9000, ge=500, le=30000)
    max_document_chars: int = Field(default=2_000_000, ge=1_000, le=10_000_000)
    max_question_chars: int = Field(default=4_000, ge=1, le=10000)
    max_history_messages: int = Field(default=10, ge=0, le=30)
    max_history_message_chars: int = Field(default=2_000, ge=1, le=10000)
    ollama_timeout_seconds: float = Field(default=120, gt=0, le=600)
    # Génération des réponses du chatbot : "ollama" (local, défaut historique)
    # ou "xai" (API Grok). Les embeddings restent toujours sur Ollama/bge-m3.
    llm_provider: str = "ollama"
    xai_api_key: SecretStr = SecretStr("")
    xai_model: str = "grok-4.3"
    xai_base_url: str = "https://api.x.ai/v1"
    xai_timeout_seconds: float = Field(default=60, gt=0, le=600)
    # Keep models loaded between requests: keep_alive=0 forced a reload of
    # bge-m3 + llama3.2:3b on every embed/generate call (minutes on CPU).
    ollama_keep_alive: str = "30m"
    # Paramètres de génération mesurés (étape B de l'optimisation P0/P1) :
    # température basse = réponses factuelles stables ; num_ctx explicite pour
    # éviter la troncature silencieuse du contexte par le défaut Ollama (4096 au chargement).
    llm_temperature: float = Field(default=0.2, ge=0.0, le=2.0)
    llm_num_ctx: int = Field(default=4096, ge=512, le=131072)
    llm_num_predict: int = Field(default=384, ge=1, le=8192)
    rag_min_similarity: float = Field(default=0.25, ge=-1, le=1)

    @model_validator(mode="after")
    def validate_overlap(self) -> "Settings":
        if self.chunk_overlap >= self.chunk_size:
            raise ValueError("CHUNK_OVERLAP must be smaller than CHUNK_SIZE")
        if self.llm_provider not in {"ollama", "xai"}:
            raise ValueError("LLM_PROVIDER must be 'ollama' or 'xai'")
        return self


@lru_cache
def get_settings() -> Settings:
    return Settings()

