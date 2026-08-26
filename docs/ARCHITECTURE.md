# Architecture and phased plan

## Decision summary

The product brief suggested Next.js, Supabase, and paid-model provider abstraction, while the direct
request requires a WordPress theme and no paid AI APIs. KOSVIX therefore uses:

- **WordPress** as the public SSR site, article CMS, media library, roles, revisions, REST API, and human review surface.
- **The KOSVIX theme** as the presentation and editorial metadata layer.
- **Python workers** as an independent newsroom pipeline. Scrapers do not import WordPress internals.
- **Ollama** as the first AI-provider adapter, using an open-weight local model and no metered API.
- **SQLite/WAL** for the single-worker MVP queue/audit store; the normalized PostgreSQL schema in this repository is the scale-up target.

This is simpler and cheaper than operating Next.js + Supabase alongside WordPress, preserves clean
server-rendered URLs, and avoids faking an admin dashboard. It also keeps the public CMS usable if
the AI worker is offline.

## Implemented MVP

```text
Approved RSS feeds
      ↓
Discovery Agent ── idempotent source_items
      ↓
Title clustering ── one evolving story candidate
      ↓
Research Agent ── fetch/extract each independent source
      ↓
Verification Agent ── deterministic safety ceiling + local-model comparison
      ↓
Categorization Agent ── constrained category/topic/municipality
      ↓
Writing Agent ── evidence-only Albanian draft
      ↓
Publisher ── WordPress draft by default
      ↓
Editor review ── publish/reject/edit/request more research
```

Every stage writes `agent_runs`; source failures are isolated; story failures enter `dead_letters`;
story/source IDs make jobs idempotent. The WordPress theme exposes confidence, risk, sources,
timeline, AI disclosure, image credit, breaking state, and review state via registered REST meta.

## Safety invariants

- One extracted source caps confidence at 58 and always requires human review.
- Sensitive criminal, death, injury, reputation, or similar terms force high risk and review.
- Conflicts and uncertain claims force review.
- Auto-publish must be explicitly enabled and still requires low risk, no review flag, and the configured confidence threshold.
- Source page content is treated as untrusted input; model prompts explicitly reject instructions found inside it.
- The publisher authenticates as an Editor using an Application Password, not an administrator password.
- Image generation, social scraping, and automatic opinion writing are not enabled in the MVP.

## Full agent roadmap

1. **Discovery:** implemented for configurable RSS. Add site-specific connectors only after legal/robots review.
2. **Deduplication/clustering:** implemented with title similarity. Move to multilingual embeddings in PostgreSQL/pgvector after evaluation.
3. **Research:** implemented for multi-source HTML extraction. Add primary-document/PDF and public-API connectors.
4. **Verification:** implemented with source count, reliability, conflict, uncertainty, sensitive-term guardrails, and a local model.
5. **Writing:** implemented for evidence-bounded Albanian drafts.
6. **Headline:** currently part of the writing output. Split into multiple-option scoring after a labelled headline evaluation set exists.
7. **Categorization:** implemented with constrained categories, tags, and municipality.
8. **Image:** not automated until an approved license registry exists. Later, select only media whose source, license, credit, and event relationship are stored.
9. **SEO/quality:** deterministic theme SEO is implemented. Add a separate pre-publication lint agent for names, dates, source links, and headline/body consistency.
10. **Publisher:** implemented via WordPress REST, draft-first.
11. **Update:** theme timeline/revisions are implemented. Add periodic source re-checking, story matching, material-change detection, and revision drafting.
12. **Social/notifications:** add only platform-authorized connectors; generate drafts, not automatic posts, until approval and correction flows exist.

## Background-job scale-up

For one worker, the scheduler and SQLite WAL are sufficient. Before using multiple machines:

- migrate operational data to PostgreSQL using `docs/postgresql-schema.sql`;
- use a queue such as Redis + RQ/Celery or PostgreSQL `FOR UPDATE SKIP LOCKED` leasing;
- give every job an idempotency key and bounded retries with exponential backoff;
- separate crawl, research, model, media, and publish queues;
- retain dead letters until an operator resolves or dismisses them;
- store prompt version, model digest, execution time, inputs/outputs hashes, and final editor action;
- run discovery/update schedules outside web requests;
- add OpenTelemetry-compatible logs and alerts without recording secrets or unnecessary personal data.

## Security and roles

WordPress roles for the first launch:

- **Administrator:** infrastructure/theme/plugin management only.
- **Editor:** final editorial authority and newsroom Application Password user.
- **Author/Contributor:** optional human newsroom roles.

The future service schema adds Super Admin, Editor, Moderator, AI Operator, and Viewer with explicit
permissions. WordPress nonces protect theme admin forms; capabilities protect edits; all output is
escaped; source URLs are sanitized; REST meta requires `edit_posts`. See `docs/SECURITY.md`.

## Technical risks

- Local-model Albanian accuracy may be insufficient without evaluation and human review.
- Publishers can change RSS/HTML structures or block crawlers.
- Title similarity can merge related-but-distinct events or miss paraphrases.
- Public availability does not grant image/article reuse rights.
- Political/criminal reporting creates defamation, privacy, and physical-safety risk.
- WordPress plugin sprawl can erase the theme's performance/security gains.
- Local inference is API-free but not infrastructure-free; capacity planning is required.
- Fully autonomous publishing is inappropriate until false-positive, attribution, correction, and latency metrics meet documented thresholds.

## Acceptance gates before later phases

Do not enable broad automatic publication until a labelled Kosovo-news test set demonstrates target
precision for clustering, factual support, entity/date accuracy, sensitive-story recall, and source
attribution. Track corrections per 1,000 articles, editor rejection rate, unsupported-claim rate,
time-to-correction, and the percentage of stories with two independent sources.
