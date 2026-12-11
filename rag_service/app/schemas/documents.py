from typing import Annotated

from pydantic import BaseModel, ConfigDict, Field, StringConstraints

NonEmptyText = Annotated[str, StringConstraints(strip_whitespace=True, min_length=1)]


class DocumentMetadata(BaseModel):
    model_config = ConfigDict(extra="forbid")

    course_id: int = Field(ge=1)
    group_ids: list[Annotated[int, Field(ge=1)]] = Field(default_factory=list, max_length=500)
    chapter_id: int | None = Field(default=None, ge=1)
    lesson_id: int | None = Field(default=None, ge=1)
    resource_id: int | None = Field(default=None, ge=1)
    transcription_id: int | None = Field(default=None, ge=1)
    title: Annotated[NonEmptyText, Field(max_length=300)]
    document_type: Annotated[NonEmptyText, Field(max_length=40)]
    language: str | None = Field(default=None, max_length=30)


class DocumentUpsertRequest(BaseModel):
    model_config = ConfigDict(extra="forbid")

    content_hash: str | None = Field(default=None, pattern=r"^(sha256:)?[a-fA-F0-9]{64}$")
    text: Annotated[NonEmptyText, Field(max_length=2_000_000)]
    metadata: DocumentMetadata


class DocumentUpsertResponse(BaseModel):
    document_id: str
    content_hash: str
    chunks_written: int
    status: str


class DocumentDeleteResponse(BaseModel):
    document_id: str
    status: str
    chunks_deleted: int


class IndexedDocument(BaseModel):
    document_id: str
    course_id: int


class DocumentListResponse(BaseModel):
    course_id: int
    documents: list[IndexedDocument]
    offset: int
    next_offset: int | None
    has_more: bool

