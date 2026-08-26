"""Provider contract keeps agents independent from a particular local model runner."""

from __future__ import annotations

from typing import Protocol


class AIProvider(Protocol):
    model: str

    def generate_json(self, system: str, prompt: str) -> dict: ...
