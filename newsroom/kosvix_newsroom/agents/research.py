"""Fetch and extract readable source documents without copying site chrome."""

from __future__ import annotations

import re

import httpx
from bs4 import BeautifulSoup

from ..models import SourceDocument


class ResearchAgent:
    def __init__(self, user_agent: str):
        self.user_agent = user_agent

    def fetch(self, item: dict) -> SourceDocument:
        response = httpx.get(
            item["url"],
            headers={"User-Agent": self.user_agent},
            follow_redirects=True,
            timeout=30,
        )
        response.raise_for_status()
        content_type = response.headers.get("content-type", "")
        if "html" not in content_type:
            raise ValueError(f"Unsupported source content type: {content_type}")

        soup = BeautifulSoup(response.text, "html.parser")
        for element in soup.select("script,style,noscript,nav,footer,header,aside,form"):
            element.decompose()
        root = soup.select_one("article") or soup.select_one("main") or soup.body
        if root is None:
            raise ValueError("No readable body found")
        paragraphs = [re.sub(r"\s+", " ", node.get_text(" ", strip=True)) for node in root.select("p")]
        text = "\n".join(p for p in paragraphs if len(p) >= 40)
        if len(text) < 160:
            raise ValueError("Source did not contain enough article text")
        return SourceDocument(
            source_name=item["source_name"],
            url=item["url"],
            title=item["title"],
            text=text[:18_000],
            published_at=item.get("published_at"),
            reliability=float(item.get("reliability", 50)),
        )
