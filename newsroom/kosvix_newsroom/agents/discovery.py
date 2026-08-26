"""RSS discovery with source-level reliability and idempotent ingestion."""

from __future__ import annotations

from datetime import UTC, datetime

import feedparser
import httpx

from ..db import Database


class DiscoveryAgent:
    def __init__(self, db: Database, user_agent: str):
        self.db = db
        self.user_agent = user_agent

    def run(self) -> dict[str, int]:
        found = inserted = failed = 0
        with self.db.connect() as connection:
            sources = connection.execute("SELECT * FROM sources WHERE active=1").fetchall()

        for source in sources:
            try:
                response = httpx.get(
                    source["feed_url"],
                    headers={"User-Agent": self.user_agent},
                    follow_redirects=True,
                    timeout=25,
                )
                response.raise_for_status()
                feed = feedparser.parse(response.content)
                if feed.bozo and not feed.entries:
                    raise ValueError(str(feed.bozo_exception))
                with self.db.connect() as connection:
                    for entry in feed.entries[:50]:
                        found += 1
                        external_id = str(entry.get("id") or entry.get("link") or entry.get("title"))
                        cursor = connection.execute(
                            "INSERT OR IGNORE INTO source_items"
                            "(source_id,external_id,title,url,summary,published_at,discovered_at) "
                            "VALUES(?,?,?,?,?,?,?)",
                            (
                                source["id"],
                                external_id,
                                str(entry.get("title", "")).strip(),
                                str(entry.get("link", "")).strip(),
                                str(entry.get("summary", "")).strip(),
                                str(entry.get("published", "")) or None,
                                datetime.now(UTC).isoformat(),
                            ),
                        )
                        inserted += cursor.rowcount
                    connection.execute(
                        "UPDATE sources SET last_crawled_at=?, last_error=NULL WHERE id=?",
                        (datetime.now(UTC).isoformat(), source["id"]),
                    )
            except Exception as exc:  # noqa: BLE001 - one source must never stop the newsroom
                failed += 1
                with self.db.connect() as connection:
                    connection.execute(
                        "UPDATE sources SET last_error=? WHERE id=?", (str(exc)[:1000], source["id"])
                    )
        return {"sources": len(sources), "found": found, "inserted": inserted, "failed": failed}
