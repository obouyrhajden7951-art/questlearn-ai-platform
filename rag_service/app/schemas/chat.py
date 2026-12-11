from typing import Annotated, Literal

from pydantic import BaseModel, ConfigDict, Field, StringConstraints, field_validator

NonEmptyText = Annotated[str, StringConstraints(strip_whitespace=True, min_length=1)]


class ChatMessage(BaseModel):
    model_config = ConfigDict(extra="forbid")

    role: Literal["user", "assistant"]
    content: Annotated[NonEmptyText, Field(max_length=2000)]


class ChatRequest(BaseModel):
    model_config = ConfigDict(extra="forbid")

    request_id: Annotated[str, Field(min_length=1, max_length=100)]
    student_id: int | None = Field(default=None, ge=1)
    allowed_course_ids: list[Annotated[int, Field(ge=1)]] = Field(min_length=1, max_length=100)
    allowed_group_ids: list[Annotated[int, Field(ge=1)]] = Field(min_length=1, max_length=500)
    chapter_id: int | None = Field(default=None, ge=1)
    question: Annotated[NonEmptyText, Field(max_length=4000)]
    history: list[ChatMessage] = Field(default_factory=list, max_length=30)
    max_sources: int | None = Field(default=None, ge=1, le=10)
    max_context_chars: int | None = Field(default=None, ge=500, le=30000)

    @field_validator("allowed_course_ids")
    @classmethod
    def unique_course_ids(cls, course_ids: list[int]) -> list[int]:
        return list(dict.fromkeys(course_ids))

    @field_validator("allowed_group_ids")
    @classmethod
    def unique_group_ids(cls, group_ids: list[int]) -> list[int]:
        return list(dict.fromkeys(group_ids))


class ChatSource(BaseModel):
    document_id: str
    course_id: int
    group_ids: list[int] = Field(default_factory=list)
    chapter_id: int | None = None
    lesson_id: int | None = None
    title: str
    document_type: str
    chunk_id: str
    excerpt: str
    score: float = Field(description="Retrieval similarity score; not a probability of truth")


class ChatResponse(BaseModel):
    answer: str
    sources: list[ChatSource]
    model: str
    embedding_model: str
    request_id: str

