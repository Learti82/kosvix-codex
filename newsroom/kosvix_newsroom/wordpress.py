"""WordPress REST publisher using built-in Application Password authentication."""

from __future__ import annotations

import re
import unicodedata

import httpx

from .models import ArticleDraft


def slugify(value: str) -> str:
    normalized = unicodedata.normalize("NFKD", value).encode("ascii", "ignore").decode()
    return re.sub(r"[^a-z0-9]+", "-", normalized.casefold()).strip("-")


class WordPressClient:
    def __init__(self, url: str, username: str, app_password: str):
        self.api_url = f"{url.rstrip('/')}/wp-json/wp/v2"
        self.auth = (username, app_password)

    def healthcheck(self) -> dict:
        response = httpx.get(f"{self.api_url}/users/me", auth=self.auth, timeout=20)
        response.raise_for_status()
        return response.json()

    def _term_id(self, route: str, name: str) -> int | None:
        slug = slugify(name)
        response = httpx.get(
            f"{self.api_url}/{route}", params={"slug": slug, "per_page": 1}, auth=self.auth, timeout=20
        )
        response.raise_for_status()
        terms = response.json()
        return int(terms[0]["id"]) if terms else None

    def publish(self, draft: ArticleDraft, publish: bool) -> dict:
        category_id = self._term_id("categories", draft.category)
        payload = {
            "title": draft.title,
            "excerpt": draft.summary,
            "content": draft.content_html,
            "status": "publish" if publish else "draft",
            "categories": [category_id] if category_id else [],
            "meta": {
                "_kosvix_subtitle": draft.subtitle,
                "_kosvix_confidence": draft.confidence,
                "_kosvix_risk": draft.risk,
                "_kosvix_ai_generated": True,
                "_kosvix_editorial_status": "ai_generated",
                "_kosvix_review_required": draft.requires_human_review,
                "_kosvix_sources": draft.sources,
            },
        }
        response = httpx.post(
            f"{self.api_url}/posts", json=payload, auth=self.auth, timeout=45
        )
        response.raise_for_status()
        return response.json()
