# Complete KOSVIX WordPress setup

This is the exact launch checklist for the KOSVIX theme. Complete it in order. You do not need a
paid page builder or a paid AI plugin.

## 1. Hosting baseline

Use a host that supports WordPress 6.5+, PHP 8.1+, HTTPS, MariaDB/MySQL, scheduled tasks, daily
backups, and enough storage for original news images. Enable a valid TLS certificate before adding
the newsroom connection. For a serious news launch, use a staging site first and do not run the AI
worker on low-resource shared hosting; run Ollama on your own separate machine/server.

Before production, replace every example/default password in `docker-compose.yml` or your host.

## 2. Install the theme

From the repository root, build the ZIP:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\build-theme.ps1
```

In WordPress:

1. Open **Appearance → Themes → Add New → Upload Theme**.
2. Upload `release/kosvix-theme.zip`.
3. Click **Install Now**, then **Activate**.
4. Open **Settings → Permalinks** and click **Save Changes** once. This activates the news-sitemap route.

The supplied KOSVIX logo is the built-in fallback. To register it as the WordPress site logo too:

1. Open **Appearance → Customize → Site Identity** (or **Appearance → Editor → Site Identity**, depending on WordPress).
2. Upload `wordpress-theme/kosvix/assets/images/kosvix-logo.png`.
3. Do not crop it. Use approximately 300 px display width and preserve transparency.
4. Site title: `KOSVIX`.
5. Tagline suggestion: `Lajmet që verifikohen.`
6. Create a square favicon from the blue `X` mark and add it under **Site Icon**. A square icon is not bundled because the attached artwork is a wide wordmark.

## 3. Create the category structure

Open **Posts → Categories**. Create these exact names and slugs; the homepage automatically detects
the slugs in the table.

| Name | Slug | Use |
|---|---|---|
| Politikë | `politike` | Government, Assembly, elections, diplomacy |
| Ekonomi | `ekonomi` | Business, labour, energy, public finance |
| Kosovë | `kosove` | National and general Kosovo news |
| Sport | `sport` | Kosovo and international sport |
| Teknologji | `teknologji` | Technology, digital policy, startups |
| Botë | `bote` | International news |
| Opinione | `opinione` | Clearly labelled commentary, never autonomous reporting |

Create municipality coverage under **Posts → Komunat**. Start with `Prishtina`, `Prizren`, `Peja`,
`Ferizaj`, `Mitrovica`, `Gjilan`, and `Gjakova`; add the remaining municipalities as coverage grows.
Use **Posts → Temat** for topics such as `Zgjedhjet`, `Energjia`, `Arsimi`, and `Shëndetësia`.

An article should have one primary category, zero or one municipality, and focused topic/tag terms.
Do not create duplicate spellings of the same term.

## 4. Create the pages

Open **Pages → Add New** and create these pages. The slug in bold is important because the theme's
header/footer links use it.

1. **Ballina** — slug **`ballina`**. Leave the content empty; the theme supplies the news layout.
2. **Lajmet** — slug **`lajmet`**. Leave it empty; WordPress uses it as the posts index.
3. **Rreth nesh** — slug **`rreth-nesh`**. State ownership, editors, address, and mission.
4. **Kontakti** — slug **`kontakti`**. Add newsroom, correction, legal, and privacy contact routes.
5. **Politika editoriale** — slug **`politika-editoriale`**. Publish sourcing, review, corrections, conflicts, and AI rules.
6. **Korrigjimet** — slug **`korrigjimet`**. Explain correction requests and keep a visible correction log.
7. **Si përdorim AI** — slug **`si-perdorim-ai`**. Explain which stages use AI and where humans intervene.
8. **Burimet** — slug **`burimet`**. Publish the reliability, attribution, licensing, and anonymous-source policy.
9. **Privatësia** — slug **`privatesia`**. Replace a template with a policy matching your actual analytics, forms, and vendors.
10. **Kushtet e përdorimit** — slug **`kushtet`**. Have local counsel review it before launch.

Do not publish generic legal text that does not match the site's real data practices.

## 5. Configure reading and URLs

Open **Settings → Reading**:

1. Select **A static page**.
2. Homepage: **Ballina**.
3. Posts page: **Lajmet**.
4. Set “Blog pages show at most” to `12`.
5. Choose **Summary** for feed items; do not syndicate full AI-written articles by default.
6. Keep “Discourage search engines” checked on staging only. Uncheck it immediately before production launch.

Open **Settings → Permalinks**:

1. Choose **Custom Structure**.
2. Enter `/lajme/%category%/%postname%/`.
3. Save.

Result: `https://your-domain.com/lajme/politike/titulli-i-artikullit/`.

Open **Settings → General**:

- Site language: `Shqip`.
- Timezone: choose `Prishtina` if offered, otherwise `UTC+1` only if the host adjusts daylight saving correctly; `Europe/Belgrade` matches Kosovo civil time in WordPress timezone data.
- Date format: `j F Y`.
- Time format: `H:i`.
- Administration email: an actively monitored newsroom address.
- Disable public user registration unless a real member feature is launched.

Open **Settings → Discussion** and disable comments initially. News comments require moderation,
abuse handling, privacy rules, and legal capacity. Enable them only after that system exists.

## 6. Build the menus

Open **Appearance → Menus** and create three menus.

### Main Navigation (assign to “Navigimi kryesor”)

Link in this order:

1. Ballina → `/`
2. Të fundit → `/lajmet/`
3. Politikë → category Politikë
4. Ekonomi → category Ekonomi
5. Kosovë → category Kosovë
6. Sport → category Sport
7. Teknologji → category Teknologji
8. Botë → category Botë
9. Opinione → category Opinione

### Footer Sections (assign to “Navigimi në fund”)

Add Politikë, Ekonomi, Kosovë, Sport, Teknologji, and Botë.

### Legal (assign to “Lidhjet ligjore”)

Add Privatësia, Kushtet e përdorimit, Politika editoriale, and Korrigjimet. The theme contains a
safe footer fallback, but assigning these menus gives editors control.

## 7. Configure the newsroom data

The theme adds the following WordPress controls:

- **Posts → Burimet**: source name, URL, RSS URL, type, language, reliability, crawl method, active state.
- **Posts → Komunat** and **Posts → Temat**: article classification.
- **Post editor → KOSVIX — Të dhënat editoriale**: subtitle, confidence, risk, origin, image credit/license, sources, timeline, breaking flag, AI flag, and review flag.
- **Dashboard → KOSVIX Newsroom**: compact review/source links.
- Post-list columns for confidence, risk, and required review.

Source format inside an article is one per line:

```text
Policia e Kosovës | https://example.org/njoftimi
Komuna e Prishtinës | https://example.org/lajmi
```

Timeline format is one update per line:

```text
10:20 | Raporti fillestar u publikua.
11:05 | Policia dha deklaratën e parë.
```

WordPress revisions preserve earlier versions of the article. Never disable revisions on a news site.

## 8. Plugins

The theme itself has no required plugin. Install only what your host and workflow actually need;
fewer plugins reduce security and performance risk.

Recommended free choices:

- **Caching — choose exactly one:** LiteSpeed Cache only on LiteSpeed hosting; otherwise WP Super Cache. Do not run two page-cache plugins.
- **Backups:** UpdraftPlus Free, unless your host already provides tested off-site backups.
- **Security:** Wordfence Free. Enable 2FA for administrators and editors; tune the firewall before switching it to full enforcement.
- **Redirects:** Redirection, for changed article URLs and correction-related migrations.
- **Email delivery:** WP Mail SMTP only if contact/editorial mail is sent through WordPress.
- **Images:** Converter for Media (free tier) if the host does not already generate WebP/AVIF.
- **Forms:** Fluent Forms Free or Contact Form 7 for the contact/correction form; collect the minimum data needed.
- **Analytics:** Independent Analytics or a self-hosted Matomo setup if you want lower tracking exposure. Configure consent when legally required.

SEO is already handled for the foundation: titles, descriptions, canonical URLs, Open Graph, Twitter
cards, NewsArticle/Organization/Breadcrumb schema, core XML sitemaps, and `/news-sitemap.xml`. If you
install Rank Math, Yoast SEO, or All in One SEO later, the theme automatically stops outputting its
own duplicate meta/schema. Configure only one SEO plugin.

Avoid “AI writer” WordPress plugins. They commonly use paid APIs and bypass KOSVIX's source,
verification, audit, and human-review rules.

## 9. Media rules

1. Upload a featured image for every main story.
2. Use at least 1600 × 900 px where possible; WordPress generates smaller card sizes.
3. Write factual Albanian alt text describing the image, not the article headline.
4. Enter photographer/source/license in **Krediti/licenca e imazhit**.
5. Never use a source image merely because it is publicly visible. Confirm license or permission.
6. Never generate a photorealistic image representing a real event. Use illustration only when clearly labelled.
7. Strip unnecessary metadata if it could expose a vulnerable source.

## 10. Connect the free local agents

Follow `newsroom/README.md`. The connection uses WordPress's built-in Application Passwords:

1. Create a dedicated WordPress user named `kosvix-agent` with role **Editor**, not Administrator.
2. Open that user's Profile → **Application Passwords**.
3. Create `KOSVIX Newsroom` and copy the one-time password into the worker's `.env`.
4. Set `WORDPRESS_URL`, `WORDPRESS_USER`, and `WORDPRESS_APP_PASSWORD`.
5. Keep `AUTO_PUBLISH=false` until a documented editorial acceptance test is complete.
6. Run `kosvix-newsroom health`, then a single `discover` and `process --limit 1`.
7. Confirm the generated article is a **Draft**, its sources open correctly, and the audit data appears.

The local model has no API charge, but the computer/server running Ollama has real resource costs.
A 7–8B model is a practical starting point; use a machine with enough RAM and test Albanian output
carefully before allowing any automatic publication.

## 11. Final pre-launch test

- Test the homepage, one category, search, article, 404, and all legal pages on mobile and desktop.
- Confirm the breaking bar only appears for a post whose “Lajm i fundit” box is checked.
- Validate an article in Google's Rich Results Test and test `/wp-sitemap.xml` plus `/news-sitemap.xml`.
- Verify every page is HTTPS with no mixed content.
- Run a restore test from backup—not just a backup creation test.
- Confirm administrator/editor 2FA and remove unused users, themes, and plugins.
- Create a low-confidence draft and verify it is not published.
- Create a sensitive-story draft and verify human review remains required.
- Confirm correction, privacy, and legal contact inboxes are monitored.
- Put Cloudflare or the host CDN/WAF in front only after WordPress works correctly without it.
- Record who has final publication authority and who responds to urgent corrections.

## 12. Routine operations

Daily: check review queue, failed jobs, corrections, backups, and source failures. Weekly: audit new
sources, broken links, security alerts, and slow pages. Monthly: restore-test a backup, review user
access, update WordPress/plugins on staging, review local-model errors, and publish correction metrics.
