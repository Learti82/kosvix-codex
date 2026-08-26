"""Typed data passed between newsroom agents."""

from __future__ import annotations

from dataclasses import dataclass, field


@dataclass(slots=True)
class SourceDocument:
    source_name: str
    url: str
    title: str
    text: str
    published_at: str | None = None
    reliability: float = 50.0


@dataclass(slots=True)
class VerificationResult:
    confidence: float
    risk: str
    confirmed_facts: list[str] = field(default_factory=list)
    uncertain_claims: list[str] = field(default_factory=list)
    conflicts: list[str] = field(default_factory=list)
    requires_human_review: bool = True
    reasoning: str = ""


@dataclass(slots=True)
class ArticleDraft:
    title: str
    subtitle: str
    summary: str
    content_html: str
    category: str
    tags: list[str]
    municipality: str | None
    sources: list[dict[str, str]]
    confidence: float
    risk: str
    requires_human_review: bool
