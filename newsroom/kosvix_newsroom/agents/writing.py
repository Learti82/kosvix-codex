"""Evidence-bounded Albanian article writer using a local model."""

from __future__ import annotations

import html
import json

from ..models import ArticleDraft, SourceDocument, VerificationResult
from ..providers.base import AIProvider


class WritingAgent:
    def __init__(self, provider: AIProvider):
        self.provider = provider

    def write(
        self,
        documents: list[SourceDocument],
        verification: VerificationResult,
        taxonomy: dict,
    ) -> ArticleDraft:
        evidence = {
            "confirmed_facts": verification.confirmed_facts,
            "uncertain_claims": verification.uncertain_claims,
            "conflicts": verification.conflicts,
            "sources": [
                {"name": doc.source_name, "url": doc.url, "title": doc.title} for doc in documents
            ],
        }
        result = self.provider.generate_json(
            """Ti je gazetar i kujdesshëm në gjuhën shqipe. Shkruaj vetëm nga paketa e
provave. Mos shpik citate, emra, statistika ose hollësi. Pasiguritë atribuoi qartë; konfliktet
shpjegoi. Mos kopjo formulimin e burimeve. Pa clickbait dhe pa gjuhë robotike. Kthe VETËM JSON:
title, subtitle, summary, paragraphs (array tekstesh). Titulli duhet të jetë i saktë dhe i
qartë. Çdo paragraf duhet të jetë tekst i thjeshtë, jo HTML.""",
            json.dumps(evidence, ensure_ascii=False),
        )
        paragraphs = [str(p).strip() for p in result.get("paragraphs", []) if str(p).strip()]
        if not paragraphs:
            raise ValueError("Writing agent returned no paragraphs")
        content_html = "\n".join(f"<p>{html.escape(paragraph)}</p>" for paragraph in paragraphs)
        return ArticleDraft(
            title=str(result.get("title", documents[0].title)).strip()[:180],
            subtitle=str(result.get("subtitle", "")).strip()[:260],
            summary=str(result.get("summary", "")).strip()[:320],
            content_html=content_html,
            category=taxonomy["category"],
            tags=taxonomy["tags"],
            municipality=taxonomy["municipality"],
            sources=[{"name": doc.source_name, "url": doc.url} for doc in documents],
            confidence=verification.confidence,
            risk=verification.risk,
            requires_human_review=verification.requires_human_review,
        )
