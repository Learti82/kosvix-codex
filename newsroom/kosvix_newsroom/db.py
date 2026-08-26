"""SQLite queue and audit store. WAL mode supports a scheduler and CLI concurrently."""

from __future__ import annotations

import json
import sqlite3
from collections.abc import Iterator
from contextlib import contextmanager
from datetime import UTC, datetime
from pathlib import Path

SCHEMA = """
PRAGMA journal_mode=WAL;
PRAGMA foreign_keys=ON;
CREATE TABLE IF NOT EXISTS sources (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL UNIQUE,
    feed_url TEXT NOT NULL UNIQUE,
    source_type TEXT NOT NULL DEFAULT 'rss',
    language TEXT NOT NULL DEFAULT 'sq',
    reliability REAL NOT NULL DEFAULT 60 CHECK(reliability BETWEEN 0 AND 100),
    active INTEGER NOT NULL DEFAULT 1 CHECK(active IN (0, 1)),
    last_crawled_at TEXT,
    last_error TEXT
);
CREATE TABLE IF NOT EXISTS source_items (
    id INTEGER PRIMARY KEY,
    source_id INTEGER NOT NULL REFERENCES sources(id) ON DELETE CASCADE,
    external_id TEXT NOT NULL,
    title TEXT NOT NULL,
    url TEXT NOT NULL,
    summary TEXT,
    published_at TEXT,
    discovered_at TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'new' CHECK(status IN ('new','processing','clustered','failed')),
    UNIQUE(source_id, external_id)
);
CREATE INDEX IF NOT EXISTS idx_source_items_status ON source_items(status, discovered_at);
CREATE TABLE IF NOT EXISTS stories (
    id INTEGER PRIMARY KEY,
    cluster_key TEXT NOT NULL UNIQUE,
    title TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'researching',
    confidence REAL,
    risk TEXT,
    review_required INTEGER NOT NULL DEFAULT 1,
    wordpress_post_id INTEGER,
    draft_json TEXT,
    reasoning TEXT,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS story_items (
    story_id INTEGER NOT NULL REFERENCES stories(id) ON DELETE CASCADE,
    source_item_id INTEGER NOT NULL REFERENCES source_items(id) ON DELETE CASCADE,
    PRIMARY KEY(story_id, source_item_id)
);
CREATE TABLE IF NOT EXISTS agent_runs (
    id INTEGER PRIMARY KEY,
    story_id INTEGER REFERENCES stories(id) ON DELETE SET NULL,
    agent TEXT NOT NULL,
    model TEXT,
    status TEXT NOT NULL,
    input_units INTEGER NOT NULL DEFAULT 0,
    output_units INTEGER NOT NULL DEFAULT 0,
    duration_ms INTEGER NOT NULL DEFAULT 0,
    error TEXT,
    details_json TEXT,
    created_at TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_agent_runs_story ON agent_runs(story_id, created_at);
CREATE TABLE IF NOT EXISTS dead_letters (
    id INTEGER PRIMARY KEY,
    item_type TEXT NOT NULL,
    item_id INTEGER NOT NULL,
    error TEXT NOT NULL,
    attempts INTEGER NOT NULL DEFAULT 1,
    next_retry_at TEXT,
    created_at TEXT NOT NULL
);
"""


class Database:
    def __init__(self, path: Path):
        self.path = path
        self.path.parent.mkdir(parents=True, exist_ok=True)
        with self.connect() as connection:
            connection.executescript(SCHEMA)

    @contextmanager
    def connect(self) -> Iterator[sqlite3.Connection]:
        connection = sqlite3.connect(self.path, timeout=30)
        connection.row_factory = sqlite3.Row
        try:
            yield connection
            connection.commit()
        finally:
            connection.close()

    def add_source(self, name: str, feed_url: str, reliability: float = 60) -> int:
        with self.connect() as connection:
            cursor = connection.execute(
                "INSERT INTO sources(name, feed_url, reliability) VALUES(?,?,?) "
                "ON CONFLICT(feed_url) DO UPDATE SET name=excluded.name, reliability=excluded.reliability",
                (name, feed_url, max(0, min(100, reliability))),
            )
            return int(cursor.lastrowid or connection.execute(
                "SELECT id FROM sources WHERE feed_url=?", (feed_url,)
            ).fetchone()["id"])

    def log_run(
        self,
        agent: str,
        status: str,
        *,
        story_id: int | None = None,
        model: str | None = None,
        duration_ms: int = 0,
        error: str | None = None,
        details: dict | None = None,
    ) -> None:
        with self.connect() as connection:
            connection.execute(
                "INSERT INTO agent_runs(story_id,agent,model,status,duration_ms,error,details_json,created_at) "
                "VALUES(?,?,?,?,?,?,?,?)",
                (
                    story_id,
                    agent,
                    model,
                    status,
                    duration_ms,
                    error,
                    json.dumps(details or {}, ensure_ascii=False),
                    datetime.now(UTC).isoformat(),
                ),
            )
