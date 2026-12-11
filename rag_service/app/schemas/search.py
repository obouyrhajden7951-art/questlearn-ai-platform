from typing import Annotated

from pydantic import BaseModel, ConfigDict, Field, StringConstraints, field_validator

NonEmptyText = Annotated[str, StringConstraints(strip_whitespace=True, min_length=1)]


class SearchRequest(BaseModel):
    model_config = ConfigDict(extra="forbid")

    request_id: Annotated[str, Field(min_length=1, max_length=100)]
    query: Annotated[NonEmptyText, Field(max_length=4000)]
    # Périmètres calculés et vérifiés côté Laravel ; jamais fournis par le modèle.
    # Empty scopes reach the route so it can return the specified HTTP 403.
    allowed_course_ids: list[Annotated[int, Field(ge=1)]] = Field(max_length=100)
    allowed_group_ids: list[Annotated[int, Field(ge=1)]] = Field(max_length=500)
    chapter_id: int | None = Field(default=None, ge=1)
    max_sources: int | None = Field(default=None, ge=1, le=10)
    max_context_chars: int | None = Field(default=None, ge=500, le=30000)

    @field_validator("allowed_course_ids")
    @classmethod
    def unique_course_ids(cls, course_ids: list[int]) -> list[int]:
        return list(dict.fromkeys(course_ids))

    @field_validator("request_id")
    @classmethod
    def non_blank_request_id(cls, request_id: str) -> str:
        if not request_id.strip():
            raise ValueError("request_id must not be blank")
        return request_id

    @field_validator("allowed_group_ids")
    @classmethod
    def unique_group_ids(cls, group_ids: list[int]) -> list[int]:
        return list(dict.fromkeys(group_ids))


class SearchResult(BaseModel):
    document_id: str
    course_id: int
    group_ids: list[int] = Field(default_factory=list)
    chapter_id: int | None = None
    lesson_id: int | None = None
    resource_id: int | None = None
    transcription_id: int | None = None
    title: str
    document_type: str
    chunk_id: str
    excerpt: str
    score: float = Field(description="Retrieval similarity score; not a probability of truth")


class SearchResponse(BaseModel):
    sources: list[SearchResult]
    embedding_model: str
    request_id: str
