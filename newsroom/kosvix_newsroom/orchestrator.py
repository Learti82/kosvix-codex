"""Audited orchestration for discovery → clustering → research → verification → draft."""

from __future__ import annotations

import hashlib
import json
import re
import time
import unicodedata
from datetime import UTC, datetime

from .agents import (
    CategorizationAgent,
    DiscoveryAgent,
    ResearchAgent,
    VerificationAgent,
    WritingAgent,
)
from .config import Settings
from .db import Database
from .providers import OllamaProvider
from .wordpress import WordPressClient

STOPWORDS = {"dhe", "në", "te", "të", "e", "i", "për", "nga", "me", "një", "se", "që", "sot"}


def title_tokens(title: str) -> set[str]:
    normalized = unicodedata.normalize("NFKD", title.casefold()).encode("ascii", "ignore").decode()
    return {token for token in re.findall(r"[a-z0-9]+", normalized) if len(token) > 2 and token not in STOPWORDS}


def title_similarity(left: str, right: str) -> float:
    a, b = title_tokens(left), title_tokens(right)
    return len(a & b) / len(a | b) if a and b else 0.0


class Orchestrator:
    def __init__(self, settings: Settings):
        self.settings = settings
        self.db = Database(settings.database_path)
        self.provider = OllamaProvider(settings.ollama_url, settings.ollama_model)
        self.discovery = DiscoveryAgent(self.db, settings.http_user_agent)
        self.research = ResearchAgent(settings.http_user_agent)
        self.verification = VerificationAgent(self.provider)
        self.categorization = CategorizationAgent(self.provider)
        self.writing = WritingAgent(self.provider)

    def discover(self) -> dict[str, int]:
        started = time.monotonic()
        result = self.discovery.run()
        self.db.log_run(
            "discovery", "success", duration_ms=int((time.monotonic() - started) * 1000), details=result
        )
        return result

    def _claim_cluster(self) -> tuple[int, list[dict]] | None:
        with self.db.connect() as connection:
            candidates = connection.execute(
                "SELECT si.*, s.name source_name, s.reliability FROM source_items si "
                "JOIN sources s ON s.id=si.source_id WHERE si.status='new' "
                "ORDER BY si.discovered_at LIMIT 80"
            ).fetchall()
            if not candidates:
                return None
            lead = dict(candidates[0])
            cluster = [dict(row) for row in candidates if title_similarity(lead["title"], row["title"]) >= 0.32]
            if lead not in cluster:
                cluster.insert(0, lead)
            signature = " ".join(sorted(title_tokens(lead["title"])))[:500]
            cluster_key = hashlib.sha256(signature.encode()).hexdigest()
            now = datetime.now(UTC).isoformat()
            connection.execute(
                "INSERT OR IGNORE INTO stories(cluster_key,title,created_at,updated_at) VALUES(?,?,?,?)",
                (cluster_key, lead["title"], now, now),
            )
            story_id = int(connection.execute(
                "SELECT id FROM stories WHERE cluster_key=?", (cluster_key,)
            ).fetchone()["id"])
            for item in cluster:
                connection.execute(
                    "INSERT OR IGNORE INTO story_items(story_id,source_item_id) VALUES(?,?)",
                    (story_id, item["id"]),
                )
                connection.execute("UPDATE source_items SET status='processing' WHERE id=?", (item["id"],))
            return story_id, cluster

    def process_next(self) -> dict | None:
        claimed = self._claim_cluster()
        if not claimed:
            return None
        story_id, items = claimed
        started = time.monotonic()
        try:
            documents = []
            for item in items:
                try:
                    documents.append(self.research.fetch(item))
                except Exception as exc:  # noqa: BLE001 - one bad source must not discard good sources
                    self.db.log_run("research", "failed", story_id=story_id, error=str(exc))
            if not documents:
                raise ValueError("No source document could be extracted")
            self.db.log_run("research", "success", story_id=story_id, details={"documents": len(documents)})

            verification = self.verification.verify(documents)
            self.db.log_run(
                "verification", "success", story_id=story_id, model=self.provider.model,
                details={"confidence": verification.confidence, "risk": verification.risk},
            )
            taxonomy = self.categorization.categorize(documents, verification)
            self.db.log_run("categorization", "success", story_id=story_id, model=self.provider.model, details=taxonomy)
            draft = self.writing.write(documents, verification, taxonomy)
            draft_data = {
                "title": draft.title,
                "subtitle": draft.subtitle,
                "summary": draft.summary,
                "content_html": draft.content_html,
                "category": draft.category,
                "tags": draft.tags,
                "municipality": draft.municipality,
                "sources": draft.sources,
                "confidence": draft.confidence,
                "risk": draft.risk,
                "requires_human_review": draft.requires_human_review,
            }
            self.db.log_run("writing", "success", story_id=story_id, model=self.provider.model)

            wp_id = None
            status = "ready"
            if self.settings.wordpress_ready:
                should_publish = bool(
                    self.settings.auto_publish
                    and not draft.requires_human_review
                    and draft.risk == "low"
                    and draft.confidence >= self.settings.min_auto_publish_confidence
                )
                wp_result = WordPressClient(
                    self.settings.wordpress_url,
                    self.settings.wordpress_user,
                    self.settings.wordpress_app_password,
                ).publish(draft, should_publish)
                wp_id = int(wp_result["id"])
                status = "published" if should_publish else "review"
                self.db.log_run("publisher", "success", story_id=story_id, details={"post_id": wp_id, "status": status})

            with self.db.connect() as connection:
                connection.execute(
                    "UPDATE stories SET title=?,status=?,confidence=?,risk=?,review_required=?,"
                    "wordpress_post_id=?,draft_json=?,reasoning=?,updated_at=? WHERE id=?",
                    (
                        draft.title, status, draft.confidence, draft.risk,
                        int(draft.requires_human_review), wp_id,
                        json.dumps(draft_data, ensure_ascii=False), verification.reasoning,
                        datetime.now(UTC).isoformat(), story_id,
                    ),
                )
                connection.executemany(
                    "UPDATE source_items SET status='clustered' WHERE id=?",
                    [(item["id"],) for item in items],
                )
            return {"story_id": story_id, "status": status, "wordpress_post_id": wp_id, **draft_data}
        except Exception as exc:
            with self.db.connect() as connection:
                connection.executemany(
                    "UPDATE source_items SET status='failed' WHERE id=?",
                    [(item["id"],) for item in items],
                )
                connection.execute(
                    "UPDATE stories SET status='failed',updated_at=? WHERE id=?",
                    (datetime.now(UTC).isoformat(), story_id),
                )
                connection.execute(
                    "INSERT INTO dead_letters(item_type,item_id,error,created_at) VALUES('story',?,?,?)",
                    (story_id, str(exc)[:2000], datetime.now(UTC).isoformat()),
                )
            self.db.log_run(
                "orchestrator", "failed", story_id=story_id,
                duration_ms=int((time.monotonic() - started) * 1000), error=str(exc),
            )
            raise

    def status(self) -> dict:
        with self.db.connect() as connection:
            return {
                "sources": connection.execute("SELECT COUNT(*) n FROM sources WHERE active=1").fetchone()["n"],
                "new_items": connection.execute("SELECT COUNT(*) n FROM source_items WHERE status='new'").fetchone()["n"],
                "stories_for_review": connection.execute("SELECT COUNT(*) n FROM stories WHERE status='review'").fetchone()["n"],
                "failed_stories": connection.execute("SELECT COUNT(*) n FROM stories WHERE status='failed'").fetchone()["n"],
            }
