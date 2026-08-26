"""Environment-based configuration with no secret values committed to git."""

from __future__ import annotations

import os
from dataclasses import dataclass, field
from pathlib import Path


def _bool(name: str, default: bool = False) -> bool:
    return os.getenv(name, str(default)).strip().lower() in {"1", "true", "yes", "on"}


@dataclass(frozen=True)
class Settings:
    ollama_url: str = field(default_factory=lambda: os.getenv("OLLAMA_URL", "http://127.0.0.1:11434").rstrip("/"))
    ollama_model: str = field(default_factory=lambda: os.getenv("OLLAMA_MODEL", "qwen2.5:7b"))
    wordpress_url: str = field(default_factory=lambda: os.getenv("WORDPRESS_URL", "").rstrip("/"))
    wordpress_user: str = field(default_factory=lambda: os.getenv("WORDPRESS_USER", ""))
    wordpress_app_password: str = field(default_factory=lambda: os.getenv("WORDPRESS_APP_PASSWORD", ""))
    auto_publish: bool = field(default_factory=lambda: _bool("AUTO_PUBLISH", False))
    min_auto_publish_confidence: float = field(default_factory=lambda: float(os.getenv("MIN_AUTO_PUBLISH_CONFIDENCE", "88")))
    discovery_interval_seconds: int = field(default_factory=lambda: int(os.getenv("DISCOVERY_INTERVAL_SECONDS", "900")))
    database_path: Path = field(default_factory=lambda: Path(os.getenv("DATABASE_PATH", "./data/kosvix.db")))
    http_user_agent: str = field(default_factory=lambda: os.getenv("HTTP_USER_AGENT", "KOSVIX-Newsroom/0.1 (+https://example.com/rreth-nesh/)"))

    @property
    def wordpress_ready(self) -> bool:
        return bool(self.wordpress_url and self.wordpress_user and self.wordpress_app_password)
