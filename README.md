# KOSVIX

KOSVIX is a WordPress-native Kosovo news platform with a free, self-hosted AI newsroom. The
public site is a production-oriented Albanian news theme; the companion Python service discovers
RSS items, clusters related reports, researches multiple sources, verifies claims, writes drafts
with a local Ollama model, and submits them to WordPress for editorial review.

The attached KOSVIX logo is bundled in the theme and used automatically until a custom logo is
selected in WordPress.

## What is included

- `wordpress-theme/kosvix/` — installable responsive WordPress theme.
- `newsroom/` — working local-first multi-agent pipeline using Ollama, with no paid AI API.
- `docker-compose.yml` — optional local WordPress, MariaDB, Ollama, and newsroom stack.
- `docs/WORDPRESS-SETUP.md` — complete production setup checklist, pages, menus, plugins, and settings.
- `docs/ARCHITECTURE.md` — decisions, MVP boundaries, job flow, risks, and roadmap.
- `docs/postgresql-schema.sql` — normalized future newsroom schema for scaling beyond the MVP SQLite queue.
- `docs/SECURITY.md` — launch and operations security checklist.

## Quick start

Build the uploadable theme ZIP on Windows:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\build-theme.ps1
```

Upload `release/kosvix-theme.zip` under **WordPress → Appearance → Themes → Add New → Upload Theme**.
Then follow [the complete WordPress setup guide](docs/WORDPRESS-SETUP.md).

For local WordPress development:

```powershell
docker compose up -d database wordpress
```

Open `http://localhost:8080`, finish the WordPress installer, and activate **KOSVIX News**.

## No paid AI APIs

The newsroom uses [Ollama](https://ollama.com/) and an open-weight model on your own machine or
server. There is no OpenAI, Anthropic, Gemini, or other metered API integration in the runtime.
Self-hosting still has normal hardware, electricity, bandwidth, and hosting costs. Local models
also require editorial supervision: the system deliberately sends one-source, conflicting,
sensitive, or low-confidence stories to human review.

See [newsroom/README.md](newsroom/README.md) for setup and commands.

## Editorial rule

> If confirmed, report it. If uncertain, attribute it. If conflicting, explain it. If unverified,
> do not auto-publish. If there is no reliable source, do not publish.
