-- KOSVIX scale-up schema (PostgreSQL 16+).
-- WordPress remains the public CMS; this database owns automation, evidence, and audit state.
CREATE EXTENSION IF NOT EXISTS pgcrypto;

CREATE TABLE roles (
    id smallserial PRIMARY KEY,
    name text NOT NULL UNIQUE CHECK (name IN ('super_admin','editor','moderator','ai_operator','viewer')),
    permissions jsonb NOT NULL DEFAULT '{}'::jsonb
);

CREATE TABLE users (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    email text NOT NULL UNIQUE,
    display_name text NOT NULL,
    wordpress_user_id bigint UNIQUE,
    active boolean NOT NULL DEFAULT true,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE user_roles (
    user_id uuid NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    role_id smallint NOT NULL REFERENCES roles(id) ON DELETE RESTRICT,
    PRIMARY KEY (user_id, role_id)
);

CREATE TABLE sources (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    name text NOT NULL UNIQUE,
    base_url text NOT NULL UNIQUE,
    source_type text NOT NULL CHECK (source_type IN ('news','government','municipality','police','court','ministry','organization','public_api','rss')),
    reliability numeric(5,2) NOT NULL DEFAULT 50 CHECK (reliability BETWEEN 0 AND 100),
    language text NOT NULL DEFAULT 'sq',
    active boolean NOT NULL DEFAULT true,
    terms_reviewed_at timestamptz,
    terms_reviewed_by uuid REFERENCES users(id),
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE source_feeds (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    source_id uuid NOT NULL REFERENCES sources(id) ON DELETE CASCADE,
    url text NOT NULL UNIQUE,
    method text NOT NULL CHECK (method IN ('rss','html','api','youtube')),
    config jsonb NOT NULL DEFAULT '{}'::jsonb,
    active boolean NOT NULL DEFAULT true,
    crawl_interval_seconds integer NOT NULL DEFAULT 900 CHECK (crawl_interval_seconds >= 60),
    last_success_at timestamptz,
    last_error_at timestamptz,
    last_error text,
    next_crawl_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX source_feeds_due_idx ON source_feeds (next_crawl_at) WHERE active;

CREATE TABLE source_articles (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    source_id uuid NOT NULL REFERENCES sources(id) ON DELETE RESTRICT,
    feed_id uuid REFERENCES source_feeds(id) ON DELETE SET NULL,
    external_id text NOT NULL,
    url text NOT NULL,
    canonical_url text,
    title text NOT NULL,
    summary text,
    extracted_text text,
    content_hash text,
    published_at timestamptz,
    discovered_at timestamptz NOT NULL DEFAULT now(),
    fetched_at timestamptz,
    http_status smallint,
    extraction_status text NOT NULL DEFAULT 'pending',
    raw_object_key text,
    UNIQUE (source_id, external_id),
    UNIQUE (content_hash)
);
CREATE INDEX source_articles_discovered_idx ON source_articles (discovered_at DESC);
CREATE INDEX source_articles_pending_idx ON source_articles (discovered_at) WHERE extraction_status = 'pending';

CREATE TABLE stories (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    cluster_key text NOT NULL UNIQUE,
    working_title text NOT NULL,
    status text NOT NULL CHECK (status IN ('discovered','researching','verifying','writing','review','ready','published','updating','rejected','failed','archived')),
    confidence numeric(5,2) CHECK (confidence BETWEEN 0 AND 100),
    risk text CHECK (risk IN ('low','medium','high','critical')),
    review_required boolean NOT NULL DEFAULT true,
    first_seen_at timestamptz NOT NULL DEFAULT now(),
    last_development_at timestamptz NOT NULL DEFAULT now(),
    published_at timestamptz,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX stories_queue_idx ON stories (status, updated_at);
CREATE INDEX stories_live_idx ON stories (last_development_at DESC) WHERE status IN ('published','updating');

CREATE TABLE story_sources (
    story_id uuid NOT NULL REFERENCES stories(id) ON DELETE CASCADE,
    source_article_id uuid NOT NULL REFERENCES source_articles(id) ON DELETE RESTRICT,
    relation text NOT NULL DEFAULT 'reports' CHECK (relation IN ('original','reports','statement','context','contradicts','update')),
    support_score numeric(5,2) CHECK (support_score BETWEEN 0 AND 100),
    added_at timestamptz NOT NULL DEFAULT now(),
    PRIMARY KEY (story_id, source_article_id)
);

CREATE TABLE categories (
    id smallserial PRIMARY KEY,
    parent_id smallint REFERENCES categories(id) ON DELETE SET NULL,
    name text NOT NULL,
    slug text NOT NULL UNIQUE,
    wordpress_term_id bigint UNIQUE
);

CREATE TABLE locations (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    parent_id uuid REFERENCES locations(id) ON DELETE SET NULL,
    name text NOT NULL,
    slug text NOT NULL UNIQUE,
    location_type text NOT NULL CHECK (location_type IN ('country','municipality','city','village','place')),
    latitude numeric(9,6),
    longitude numeric(9,6),
    wordpress_term_id bigint UNIQUE
);

CREATE TABLE entities (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    entity_type text NOT NULL CHECK (entity_type IN ('person','organization','institution','event')),
    canonical_name text NOT NULL,
    normalized_name text NOT NULL,
    aliases text[] NOT NULL DEFAULT '{}',
    UNIQUE (entity_type, normalized_name)
);
CREATE INDEX entities_aliases_gin ON entities USING gin (aliases);

CREATE TABLE tags (
    id bigserial PRIMARY KEY,
    name text NOT NULL,
    slug text NOT NULL UNIQUE,
    wordpress_term_id bigint UNIQUE
);

CREATE TABLE articles (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    story_id uuid NOT NULL REFERENCES stories(id) ON DELETE RESTRICT,
    wordpress_post_id bigint UNIQUE,
    language text NOT NULL DEFAULT 'sq',
    title text NOT NULL,
    slug text NOT NULL,
    subtitle text,
    summary text NOT NULL,
    content_html text NOT NULL,
    category_id smallint REFERENCES categories(id),
    status text NOT NULL CHECK (status IN ('draft','pending','published','rejected','retracted')),
    seo_title text,
    seo_description text,
    canonical_url text,
    confidence numeric(5,2) NOT NULL CHECK (confidence BETWEEN 0 AND 100),
    risk text NOT NULL CHECK (risk IN ('low','medium','high','critical')),
    ai_generated boolean NOT NULL DEFAULT true,
    author_user_id uuid REFERENCES users(id),
    published_at timestamptz,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    UNIQUE (language, slug)
);
CREATE INDEX articles_story_idx ON articles (story_id, language);
CREATE INDEX articles_published_idx ON articles (published_at DESC) WHERE status = 'published';

CREATE TABLE article_revisions (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    article_id uuid NOT NULL REFERENCES articles(id) ON DELETE CASCADE,
    revision_number integer NOT NULL,
    title text NOT NULL,
    subtitle text,
    summary text NOT NULL,
    content_html text NOT NULL,
    change_summary text NOT NULL,
    evidence_hash text NOT NULL,
    created_by_user_id uuid REFERENCES users(id),
    created_by_agent_run_id uuid,
    created_at timestamptz NOT NULL DEFAULT now(),
    UNIQUE (article_id, revision_number)
);

CREATE TABLE article_sources (
    article_id uuid NOT NULL REFERENCES articles(id) ON DELETE CASCADE,
    source_article_id uuid NOT NULL REFERENCES source_articles(id) ON DELETE RESTRICT,
    citation_order smallint NOT NULL,
    claim_summary text,
    PRIMARY KEY (article_id, source_article_id),
    UNIQUE (article_id, citation_order)
);

CREATE TABLE article_tags (
    article_id uuid NOT NULL REFERENCES articles(id) ON DELETE CASCADE,
    tag_id bigint NOT NULL REFERENCES tags(id) ON DELETE CASCADE,
    PRIMARY KEY (article_id, tag_id)
);

CREATE TABLE article_entities (
    article_id uuid NOT NULL REFERENCES articles(id) ON DELETE CASCADE,
    entity_id uuid NOT NULL REFERENCES entities(id) ON DELETE RESTRICT,
    relevance numeric(5,2) NOT NULL DEFAULT 50 CHECK (relevance BETWEEN 0 AND 100),
    PRIMARY KEY (article_id, entity_id)
);

CREATE TABLE article_locations (
    article_id uuid NOT NULL REFERENCES articles(id) ON DELETE CASCADE,
    location_id uuid NOT NULL REFERENCES locations(id) ON DELETE RESTRICT,
    is_primary boolean NOT NULL DEFAULT false,
    PRIMARY KEY (article_id, location_id)
);

CREATE TABLE media (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    article_id uuid REFERENCES articles(id) ON DELETE SET NULL,
    source_url text,
    object_key text,
    mime_type text NOT NULL,
    width integer,
    height integer,
    alt_text text NOT NULL,
    caption text,
    credit text NOT NULL,
    license_code text NOT NULL,
    license_url text,
    ai_generated boolean NOT NULL DEFAULT false,
    editorial_label text,
    created_at timestamptz NOT NULL DEFAULT now(),
    CHECK (source_url IS NOT NULL OR object_key IS NOT NULL),
    CHECK (NOT ai_generated OR editorial_label IS NOT NULL)
);

CREATE TABLE agent_jobs (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    story_id uuid REFERENCES stories(id) ON DELETE CASCADE,
    agent text NOT NULL,
    status text NOT NULL CHECK (status IN ('queued','leased','running','succeeded','retry','dead')),
    idempotency_key text NOT NULL UNIQUE,
    priority smallint NOT NULL DEFAULT 0,
    payload jsonb NOT NULL,
    attempts smallint NOT NULL DEFAULT 0,
    max_attempts smallint NOT NULL DEFAULT 3,
    available_at timestamptz NOT NULL DEFAULT now(),
    lease_owner text,
    lease_expires_at timestamptz,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX agent_jobs_claim_idx ON agent_jobs (priority DESC, available_at, created_at)
    WHERE status IN ('queued','retry');

CREATE TABLE agent_runs (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    job_id uuid NOT NULL REFERENCES agent_jobs(id) ON DELETE RESTRICT,
    story_id uuid REFERENCES stories(id) ON DELETE SET NULL,
    agent text NOT NULL,
    provider text NOT NULL,
    model text NOT NULL,
    model_digest text,
    prompt_version text NOT NULL,
    input_hash text NOT NULL,
    output_hash text,
    input_tokens integer NOT NULL DEFAULT 0,
    output_tokens integer NOT NULL DEFAULT 0,
    cost_eur numeric(12,6) NOT NULL DEFAULT 0,
    execution_ms integer NOT NULL DEFAULT 0,
    status text NOT NULL CHECK (status IN ('running','succeeded','failed','cancelled')),
    started_at timestamptz NOT NULL DEFAULT now(),
    finished_at timestamptz,
    UNIQUE (job_id, input_hash, prompt_version)
);
ALTER TABLE article_revisions
    ADD CONSTRAINT article_revisions_agent_run_fk
    FOREIGN KEY (created_by_agent_run_id) REFERENCES agent_runs(id) ON DELETE SET NULL;

CREATE TABLE agent_errors (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    run_id uuid NOT NULL REFERENCES agent_runs(id) ON DELETE CASCADE,
    error_class text NOT NULL,
    safe_message text NOT NULL,
    stack_object_key text,
    retryable boolean NOT NULL,
    created_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE reviews (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    story_id uuid NOT NULL REFERENCES stories(id) ON DELETE CASCADE,
    article_id uuid REFERENCES articles(id) ON DELETE CASCADE,
    assigned_to uuid REFERENCES users(id),
    reason_codes text[] NOT NULL,
    ai_reasoning_summary text NOT NULL,
    conflicts jsonb NOT NULL DEFAULT '[]'::jsonb,
    status text NOT NULL CHECK (status IN ('open','approved','rejected','changes_requested','more_research')),
    decision_note text,
    decided_by uuid REFERENCES users(id),
    created_at timestamptz NOT NULL DEFAULT now(),
    decided_at timestamptz
);
CREATE INDEX reviews_open_idx ON reviews (created_at) WHERE status = 'open';

CREATE TABLE notifications (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id uuid REFERENCES users(id) ON DELETE CASCADE,
    channel text NOT NULL CHECK (channel IN ('web_push','email','telegram','mobile_push','admin')),
    topic text NOT NULL,
    payload jsonb NOT NULL,
    status text NOT NULL DEFAULT 'queued',
    scheduled_at timestamptz NOT NULL DEFAULT now(),
    sent_at timestamptz,
    error text
);

CREATE TABLE analytics_events (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    article_id uuid REFERENCES articles(id) ON DELETE SET NULL,
    event_type text NOT NULL CHECK (event_type IN ('view','read_25','read_50','read_75','read_complete','share','search')),
    session_hash text,
    properties jsonb NOT NULL DEFAULT '{}'::jsonb,
    occurred_at timestamptz NOT NULL DEFAULT now()
) PARTITION BY RANGE (occurred_at);

CREATE TABLE audit_log (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    actor_user_id uuid REFERENCES users(id) ON DELETE SET NULL,
    actor_agent_run_id uuid REFERENCES agent_runs(id) ON DELETE SET NULL,
    action text NOT NULL,
    object_type text NOT NULL,
    object_id text NOT NULL,
    before_hash text,
    after_hash text,
    metadata jsonb NOT NULL DEFAULT '{}'::jsonb,
    created_at timestamptz NOT NULL DEFAULT now(),
    CHECK ((actor_user_id IS NOT NULL)::int + (actor_agent_run_id IS NOT NULL)::int = 1)
);
CREATE INDEX audit_object_idx ON audit_log (object_type, object_id, created_at DESC);

-- Application connections should use separate least-privilege database roles.
-- Enable RLS after integrating the authentication layer; do not deploy placeholder policies.
ALTER TABLE users ENABLE ROW LEVEL SECURITY;
ALTER TABLE reviews ENABLE ROW LEVEL SECURITY;
ALTER TABLE audit_log ENABLE ROW LEVEL SECURITY;
