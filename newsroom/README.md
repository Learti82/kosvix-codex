# KOSVIX local newsroom

This service runs locally and uses Ollama, so there is no per-request AI bill. It implements a real
Phase 2 core: RSS discovery, idempotent ingestion, similarity clustering, article extraction,
cross-source verification with deterministic safety ceilings, categorization, Albanian drafting,
WordPress REST publishing, an audit log, failure isolation, and a dead-letter queue.

## Requirements

- Python 3.11 or newer
- Ollama installed locally
- A WordPress Editor account with an Application Password
- RSS feeds you are legally allowed to poll

## Install

```powershell
cd newsroom
python -m venv .venv
.\.venv\Scripts\Activate.ps1
python -m pip install -e ".[dev]"
Copy-Item .env.example .env
ollama pull qwen2.5:7b
```

Edit `.env`. Keep `AUTO_PUBLISH=false` during setup and testing.

## Connect WordPress

In WordPress, create a dedicated user with the **Editor** role. Open **Users → Profile →
Application Passwords**, name it `KOSVIX Newsroom`, create it, and place the generated value in
`WORDPRESS_APP_PASSWORD`. Do not use the account's normal password and do not commit `.env`.

Test both connections:

```powershell
kosvix-newsroom health
```

## Add sources

Sources are never hard-coded. Add each approved RSS feed with an editorial reliability score:

```powershell
kosvix-newsroom source-add "Emri i institucionit" "https://example.org/feed/" --reliability 90
kosvix-newsroom status
```

Confirm the site's terms, robots policy, copyright position, and feed license before adding it.
Prefer primary public institutions and original sources. A high reliability score does not remove
the two-source rule.

## Run

```powershell
kosvix-newsroom discover
kosvix-newsroom process --limit 3
kosvix-newsroom run-once
kosvix-newsroom scheduler
```

By default, finished stories are sent to WordPress as drafts. Auto-publishing only occurs when all
of these are true:

- `AUTO_PUBLISH=true` was explicitly set;
- confidence meets `MIN_AUTO_PUBLISH_CONFIDENCE`;
- at least two independent sources were extracted;
- no conflict or uncertainty was detected;
- no sensitive-term guardrail fired; and
- risk is `low` and human review is not required.

## Run with Docker

Start WordPress first and complete its browser installer:

```powershell
docker compose up -d database wordpress
docker compose --profile automation up -d ollama
docker compose exec ollama ollama pull qwen2.5:7b
```

Create the WordPress Application Password, set `WORDPRESS_USER` and
`WORDPRESS_APP_PASSWORD` in the repository `.env`, then start the scheduler:

```powershell
docker compose --profile automation up -d newsroom
```

## Operational limits

The MVP clustering algorithm uses normalized title similarity, not embeddings. Image licensing and
social-platform connectors remain manual until a legally approved source policy exists. The update
agent data shape is already supported by the theme timeline, but automatic story revision matching
belongs to the next phase. These are intentional boundaries, not simulated UI features.
