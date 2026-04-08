# SEOpress Migrator (Rank Math / Yoast + Redirection) — Plan & Spec

> **Goal**  
> Build a WordPress plugin that migrates **metadata, global SEO settings, CPT-level settings, XML sitemap settings, and redirects** from:
> - **Rank Math** (most sites, including Rank Math Redirections), and
> - **Yoast + Redirection** (some sites)
>
> …to **SEOPress**.  
> **Schema is out of scope** (explicitly skipped).

---

## 1) Scope

**In-scope**
- Per-post & per-term SEO metadata:
  - title, meta description, canonical URL
  - robots flags (index, follow, imageindex, archive, snippet)
  - social meta (Open Graph/Twitter: title, description, image) when present
- Global settings:
  - sitewide title/meta templates (translate vendor variables → SEOPress variables)
  - defaults per post type/taxonomy (index/noindex, archive behavior)
  - social profiles (if available)
- **CPT**-level SEO settings (enable/disable in sitemap, index defaults, archive defaults)
- **XML sitemaps**:
  - enable/disable sitemap module
  - include/exclude post types & taxonomies
  - include/exclude specific post IDs/term IDs (where vendors support it)
- **Redirects**:
  - Rank Math Redirections → SEOPress redirects (status code, from, to, regex, match options)
  - Redirection plugin → SEOPress redirects (status code, from, to, regex, match options)

**Out-of-scope**
- Any **schema** migration (skip)
- 404 logs/history
- Analytics pixels and third-party verifications
- Robots.txt / .htaccess edits (unless later requested)

---

## 2) Assumptions & Requirements

- **SEOPress PRO** available wherever redirects must be stored as SEOPress redirects (CPT).
- WP-CLI access on each environment (preferred for bulk runs).
- Ability to temporarily keep Rank Math/Yoast active during migration (to read data), then disable after verification.
- Adequate backups exist (DB + uploads) before running.
- Mixed environment: majority Rank Math; minority Yoast + Redirection.

---

## 3) High-Level Architecture

```
seopress-migrator/
├─ seopress-migrator.php         (plugin bootstrap)
├─ src/
│  ├─ Admin/
│  │  ├─ Wizard.php              (UI: discovery → dry run → migrate → verify → finalize)
│  │  └─ ReportTable.php         (HTML/CSV report view)
│  ├─ CLI/
│  │  └─ Commands.php            (wp seopress-migrate ...)
│  ├─ Detect/
│  │  └─ Sources.php             (detect Rank Math, Yoast, Redirection, SEOPress/PRO)
│  ├─ Backup/
│  │  └─ Snapshot.php            (JSON snapshot of affected options + meta)
│  ├─ Map/
│  │  ├─ MetaMapper.php          (post/term/user meta key translations + transformers)
│  │  ├─ OptionsMapper.php       (global settings translator incl. templates)
│  │  └─ RedirectsMapper.php     (Rank Math / Redirection → SEOPress redirects)
│  ├─ Runner/
│  │  ├─ Queue.php               (Action Scheduler job queue)
│  │  └─ Tasks.php               (batched processors for meta/options/redirects)
│  ├─ Util/
│  │  ├─ OptionsIO.php           (safe get_option/set_option with namespacing)
│  │  ├─ MetaIO.php              (batched get/update post/term meta)
│  │  ├─ Logger.php              (JSONL + HTML summary)
│  │  └─ Verify.php              (post-run smoke checks)
│  └─ Vendor/
│     └─ TemplateVars.php        (variable translator: Rank Math/Yoast → SEOPress)
├─ assets/
│  └─ admin.css
├─ config/
│  ├─ mapping.meta.json          (override per-site/per-network)
│  ├─ mapping.options.json
│  └─ mapping.templates.json
└─ readme.md
```

**Key choices**
- **Admin Wizard** for guided runs on single sites.
- **WP-CLI** for scale (`wp seopress-migrate ...`) with dry run and detailed logs.
- **Action Scheduler** for batching (avoid timeouts): chunks of ~200 posts/terms per task.
- **Idempotent**: migration sets “done” markers per record; safe to rerun.
- **Reversible**: JSON snapshot (before/after) to `/wp-content/uploads/seopress-migrator/backups/…`.
- **Report**: CSV + HTML summary (counts, examples, warnings, collisions).

---

## 4) Data Flow Overview

1) **Detect**
   - Check active/inactive plugins & known DB tables: Rank Math, Yoast, Redirection, SEOPress(+PRO).
2) **Backup**
   - Dump current SEOPress options + a sample of post/term meta that will be overwritten.
   - Save as JSON with timestamp and site hash.
3) **Dry Run** (no writes)
   - Count how many keys would be copied per type.
   - Build a diff sample (10 posts, 10 terms): old → new.
   - List redirects to import and conflicts (duplicate sources).
4) **Migrate**
   - **Meta**: per-post, per-term, per-user where applicable (titles, descriptions, canonicals, robots, social).
   - **Options/Settings**: translate vendor options and templates → SEOPress equivalents.
   - **Sitemaps**: enable module; mirror include/exclude and per-CPT/tax settings where possible.
   - **Redirects**: import Rank Math + Redirection → SEOPress redirects CPT.
5) **Verify**
   - Check sampled pages render titles/descriptions/canonicals from SEOPress.
   - Confirm redirect counts and spot-test random rules (incl. regex).
6) **Finalize**
   - Optionally auto-deactivate Rank Math/Yoast/Redirection (to prevent duplicates).
   - Emit report, store logs, mark migration complete.

---

## 5) Mappings (Strategy)

### 5.1 Meta (posts/terms)

- **Rank Math → SEOPress**
  - `rank_math_title` → `_seopress_titles_title`
  - `rank_math_description` → `_seopress_titles_desc`
  - `rank_math_canonical` → `_seopress_robots_canonical`
  - `rank_math_robots` (comma list like `noindex,nofollow,...`) → multiple `_seopress_robots_*` flags
  - Social: `rank_math_facebook_*`, `rank_math_twitter_*` → corresponding SEOPress social meta

- **Yoast → SEOPress**
  - `_yoast_wpseo_title` → `_seopress_titles_title`
  - `_yoast_wpseo_metadesc` → `_seopress_titles_desc`
  - `_yoast_wpseo_canonical` → `_seopress_robots_canonical`
  - `_yoast_wpseo_meta-robots-noindex` (0/1) → `_seopress_robots_index` (invert)
  - Social: `_yoast_wpseo_opengraph-…`, `_yoast_wpseo_twitter-…` → SEOPress social meta

**Notes**
- Some vendors leave **empty strings** to “inherit defaults.” We won’t overwrite SEOPress values with empties unless `--force`.
- Robots in SEOPress typically store **“yes”** for enabled. We’ll normalize Rank Math/Yoast booleans accordingly.
- **CPT coverage**: process **all** public post types found via `get_post_types(['public'=>true])` to catch CPT meta.

### 5.2 Options (global settings)

Vendors store global settings in option arrays. Instead of hardcoding names, the plugin will:

- Read vendor options using known **prefix scans** (e.g., `rank-math-options-*`, `wpseo*`) and **feature flags**.
- Map relevant fields via **`config/mapping.options.json`**, which you can override per site/network.
- Translate **template variables** via `Vendor/TemplateVars.php` using `config/mapping.templates.json`:
  - Example:
    - Yoast `%%title%%` → SEOPress `${post_title}` (placeholder names differ across vendors; mapping lives in JSON)
    - Rank Math `%title%` → `${post_title}`
  - We’ll support a conservative subset (post title, site name, separator, term/title, page number). Unknown tokens are left literal and flagged in the report.

**Defaults we’ll port where available**
- Title/Meta templates (homepage, posts, pages, CPTs, taxonomies)
- Global robots defaults (index/noindex) for post types/taxonomies
- Social profiles (Organization/Person URLs) if present
- Breadcrumb separators (if exposed)  
*(Breadcrumb display code is not migrated; only simple settings.)*

### 5.3 XML Sitemap settings

- Enable SEOPress XML module if disabled.
- Mirror **include/exclude**:
  - Post types and taxonomies on/off
  - Specific post/term exclusions (when vendor exposes lists)
- Respect **noindex** overrides that imply exclusion (optional, configurable).

### 5.4 Redirects

- **Rank Math**:
  - Preferred path: consume Rank Math’s **JSON export** format programmatically (no UI), then create SEOPress redirects.
  - Fallback: read table (commonly `{$wpdb->prefix}rank_math_redirections`) and map columns (source(s), destination, status, regex, match type).
- **Redirection plugin**:
  - Read `{$wpdb->prefix}redirection_items` (+ optional `redirection_groups` for tags).
  - Map: `from`, `to`, code (301/302/307/410/451), regex flag, match types.
- Deduplicate: if a **from** URL already exists in SEOPress redirects, log a warning and:
  - default behavior: **skip** (don’t clobber existing); or
  - `--prefer=vendor|seopress` to choose winner.

---

## 6) Safety, Idempotency, Rollback

- **Snapshots** (JSON) for:
  - SEOPress options (before)
  - Sample of per-post/term meta (before)
  - After-migration sample (to diff)
- **Markers**:
  - Post/term: `_spm_migrated` meta to prevent rework
  - Options: `spm_migrated_options_version`
  - Redirects: store vendor ID/hash in redirect post meta to avoid duplicates
- **Rollback**:
  - `wp seopress-migrate rollback` restores **only what we changed** (SEOPress options + specific meta keys + redirects created by us).
  - Leaves vendor data intact.

---

## 7) Performance & Scale

- Use **Action Scheduler** to queue batches:
  - Posts: 50 IDs per task (avoid 502 errors on large sites)
  - Terms: 50 per task
  - Redirects: 75 per task
- Avoid `WP_Query` heavy loads; select IDs only, `no_found_rows`, `fields => ids`.
- **WP-CLI** runner chunks the full set into scheduler jobs, then blocks until queue drains (with a timeout + progress output).
- Optional `--post_types=post,page,custom_cpt` and `--taxonomies=category,tag,procedure` filters.

---

## 8) Admin Wizard (UX)

1) **Detect & Summary**  
   Show which sources are found: Rank Math, Yoast, Redirection, SEOPress/PRO.
2) **Choose What to Migrate**  
   Checkboxes: Meta, Settings, XML Sitemap, Redirects.  
   Options: “Overwrite existing SEOPress fields only when empty” vs “Force overwrite”.
3) **Dry Run**  
   Counts, sample diffs, collisions, unknown template tokens.
4) **Run**  
   Enqueue jobs, show progress (posts, terms, options, redirects).
5) **Verify & Finalize**  
   Pass/fail checks; optional toggle to deactivate vendor plugins.

---

## 9) WP-CLI

```
# Discovery
wp seopress-migrate detect

# Dry run (all)
wp seopress-migrate run --what=meta,settings,xml,redirects --dry-run

# Real run, prefer existing SEOPress values (only fill blanks)
wp seopress-migrate run --what=meta,settings,xml,redirects --overwrite=fill-blanks

# Real run, force overwrite
wp seopress-migrate run --what=meta,settings,xml,redirects --overwrite=force

# Only redirects
wp seopress-migrate run --what=redirects

# Limit to certain CPTs
wp seopress-migrate run --what=meta --post_types=post,page,look-your-best

# Rollback last migration
wp seopress-migrate rollback
```

Flags:
- `--prefer=vendor|seopress` (redirect conflicts)
- `--batch-size=50` (default; recommended < 100 to avoid 502 errors)
- `--network` (run across multisite, site-by-site)

---

## 10) Edge Cases & Rules

- **Empty vendor values**: treat as “inherit defaults,” don’t overwrite SEOPress unless `--overwrite=force`.
- **Robots flags**: normalize mixed representations (`noindex` vs boolean flags). If both vendor and SEOPress disagree and `--overwrite=fill-blanks`, keep SEOPress.
- **Canonicals**: only copy fully qualified URLs; discard malformed values (log warning).
- **Social images**: verify attachments/URLs exist; don’t set broken images.
- **Sitemap excludes**: if vendor excludes an item that SEOPress would include via template, prefer vendor exclude (configurable).
- **Multisite**: run per-blog; options are blog-scoped.

---

## 11) Verification Checklist (automated + manual)

- **Automated**
  - Sample 25 posts/pages: confirm title/meta/canonical output from SEOPress matches expected.
  - Redirect parity: imported count within ±2% of vendor total; sample 10 rules (including regex) respond with expected status and target.
  - XML sitemap index loads and includes intended child sitemaps; spot-check CPT and taxonomy sitemaps exist when enabled.

- **Manual (spot)**
  - 3–5 high-traffic pages: SERP-preview check (title/meta sane).
  - Random 5 redirects (regex + query-string) tested in browser.
  - Vendor plugins deactivated → no duplicate tags/redirect clashes.

---

## 12) Reporting

- **CSV** per run:
  - `type, id, action, from, to, note`
  - Types: `post_meta`, `term_meta`, `option`, `redirect`
- **HTML summary**:
  - Counts migrated/skipped by type
  - Unknown tokens in templates
  - Conflicts (redirects, meta overwrites)
  - Links to JSON snapshots

Files live in:
`/wp-content/uploads/seopress-migrator/{YYYYMMDD-HHMMSS}/`

---

## 13) Minimal Bootstrap (skeleton)

```php
<?php
/**
 * Plugin Name: SEOpress Migrator (Rank Math / Yoast + Redirection)
 * Description: Migrate metadata, settings, XML sitemap config, and redirects to SEOpress.
 * Version: 0.1.0
 */

define('SPM_DIR', __DIR__);
define('SPM_UPLOAD_DIR', wp_upload_dir()['basedir'].'/seopress-migrator');

register_activation_hook(__FILE__, function(){
  if (!file_exists(SPM_UPLOAD_DIR)) wp_mkdir_p(SPM_UPLOAD_DIR);
});

add_action('plugins_loaded', function(){
  // Admin + CLI bootstrap
  if (is_admin()) require_once SPM_DIR.'/src/Admin/Wizard.php';
  if (defined('WP_CLI') && WP_CLI) {
    require_once SPM_DIR.'/src/CLI/Commands.php';
    WP_CLI::add_command('seopress-migrate', 'SPM\CLI\Commands');
  }
});
```

---

## 14) Config Files (editable)

### `config/mapping.meta.json` (excerpt)
```json
{
  "rank_math": {
    "post": {
      "rank_math_title": "_seopress_titles_title",
      "rank_math_description": "_seopress_titles_desc",
      "rank_math_canonical": "_seopress_robots_canonical",
      "rank_math_robots": ["_seopress_robots_index","_seopress_robots_follow","_seopress_robots_archive","_seopress_robots_imageindex","_seopress_robots_snippet"]
    }
  },
  "yoast": {
    "post": {
      "_yoast_wpseo_title": "_seopress_titles_title",
      "_yoast_wpseo_metadesc": "_seopress_titles_desc",
      "_yoast_wpseo_canonical": "_seopress_robots_canonical",
      "_yoast_wpseo_meta-robots-noindex": "_seopress_robots_index"
    }
  }
}
```

### `config/mapping.templates.json` (excerpt)
```json
{
  "yoast_to_seopress": {
    "%%title%%": "${post_title}",
    "%%sitename%%": "${site_title}",
    "%%sep%%": "${separator}",
    "%%category%%": "${primary_category}"
  },
  "rankmath_to_seopress": {
    "%title%": "${post_title}",
    "%sitename%": "${site_title}"
  }
}
```

### `config/mapping.options.json` (shape)
```json
{
  "rank_math": {
    "sitemap_enabled": {"from":"rank-math-options-sitemap.enabled","to":"seopress_xml_sitemap_enabled"},
    "post_type_defaults": {"from":"rank-math-options-titles.pt", "to":"seopress_titles_pt"}
  },
  "yoast": {
    "sitemap_enabled": {"from":"wpseo_titles.enablexmlsitemap","to":"seopress_xml_sitemap_enabled"},
    "post_type_defaults": {"from":"wpseo_titles.post-types","to":"seopress_titles_pt"}
  }
}
```
> Exact option keys vary by version; the plugin resolves them via discovery with these maps as guides. Unknown/missing keys get logged and skipped.

---

## 15) Defaults & Flags

- **Overwrite policy**: default `fill-blanks`; alternative `force`.
- **Redirect conflicts**: default `prefer=seopress` (skip vendor duplicates).
- **Regex normalization**: preserve vendor regex flags when present; otherwise treat as plain.
- **Sitemap exclusion precedence**: vendor exclude wins (configurable).

---

## 16) Risks & Mitigations

- **Version drift** (vendors change option structures)  
  → Use discovery + JSON maps; all mismatches logged; keep CLI flag to stop on unknowns.
- **Time/out memory** on large sites  
  → Action Scheduler batching + CLI; backpressure on queue.
- **Duplicate outputs** (meta tags/redirects)  
  → Verify then auto-deactivate vendor plugins as last step (optional).
- **Broken social images/canonicals**  
  → Validate URLs; skip invalids; report.

---

## 17) Acceptance Criteria

- After migration, with Rank Math/Yoast disabled:
  - Per-post title/description/canonical on N=25 sample pages match vendor values or templates as expected.
  - Redirects parity within ±2% of vendor total; sampled rules function.
  - SEOPress XML sitemap index loads; expected CPT/tax sitemaps exist.
  - No duplicate meta tags present in HTML head.

---

## 18) Runbook (per site)

1. **Backup DB** (host-level).
2. **Activate plugin**.
3. **Wizard → Detect** (confirm sources).
4. **Wizard → Dry Run** (`Meta, Settings, XML, Redirects`).
5. Review report; fix any fatal warnings.
6. **Run Migration** (`fill-blanks` first; rerun with `force` if needed).
7. **Verify** (auto + manual spot checks).
8. **Finalize** (optionally deactivate vendor plugins).
9. Archive report & snapshots.

**Fleet mode (CLI)**
```
wp seopress-migrate run --what=meta,settings,xml,redirects --overwrite=fill-blanks
wp seopress-migrate run --what=redirects --prefer=vendor
wp seopress-migrate rollback   # if needed
```

---

## 19) API & Database References (Research-Backed)

### SEOPress API & Meta Keys
- **REST Endpoints** (requires authenticated user with edit_post capability):
  - `/wp-json/seopress/v1/posts/[postId]/meta-robot-settings` (GET/PUT)
  - `/wp-json/seopress/v1/posts/[postId]/redirection-settings` (GET/PUT)
  - `/wp-json/seopress/v1/terms/[termId]` (GET/PUT)
  - `/wp-json/seopress/v1/options/dashboard-settings` (GET/PUT)
  - `/wp-json/seopress/v1/options/titles-settings` (GET/PUT)
- **Core Post Meta Keys** (from SEOPress documentation):
  - Titles/Descriptions: `_seopress_titles_title`, `_seopress_titles_desc`
  - Robots: `_seopress_robots_index`, `_seopress_robots_follow`, `_seopress_robots_archive`, `_seopress_robots_imageindex`, `_seopress_robots_snippet`
  - Canonical: `_seopress_robots_canonical`
  - Social: `_seopress_social_twitter_img`, `_seopress_social_fb_title`, `_seopress_social_fb_desc`
  - Redirects: `_seopress_redirections_enabled`, `_seopress_redirections_type`, `_seopress_redirections_value`
  - Analysis: `_seopress_analysis_target_kw` (comma-separated keywords)
- **Minimum SEOPress Version**: 3.0+ (PRO for redirects CPT)

### Rank Math Database & Export
- **CSV Export Format** (official):
  - Required columns: `id`, `source`, `destination`
  - Optional columns: `matching`, `type`, `category`, `status`, `ignore`
  - Matching types: `exact`, `contains`, `start`, `end`, `regex`
  - HTTP codes: `301`, `302`, `307`
  - Status: `active`, `inactive`
- **Database Table** (if using fallback):
  - Table: `{$wpdb->prefix}rank_math_redirections`
  - Key columns: `source`, `destination`, `status`, `regex`, `match_type`

### Yoast SEO Meta Keys
- **Post Meta** (no longer supports meta keywords from v6.3+):
  - Title: `_yoast_wpseo_title`
  - Meta Description: `_yoast_wpseo_metadesc`
  - Focus Keyword: `_yoast_wpseo_focuskw`
  - Canonical: `_yoast_wpseo_canonical`
  - Robots Index: `_yoast_wpseo_meta-robots-noindex` (0/1, inverted for SEOPress)
  - OpenGraph: `_yoast_wpseo_opengraph-title`, `_yoast_wpseo_opengraph-description`, `_yoast_wpseo_opengraph-image`
  - Twitter: `_yoast_wpseo_twitter-title`, `_yoast_wpseo_twitter-description`, `_yoast_wpseo_twitter-image`

### Redirection Plugin Database
- **Database Tables**:
  - `{$wpdb->prefix}redirection_items` (main redirects)
  - `{$wpdb->prefix}redirection_groups` (optional grouping/tags)
  - `{$wpdb->prefix}redirection_404` (404 logs—OUT OF SCOPE)
- **redirection_items Columns**:
  - `id` (auto_increment), `url` (mediumtext), `regex` (int), `position` (int)
  - `status` (enum: 'enabled'/'disabled'), `action_type` (varchar), `action_code` (int)
  - `action_data` (mediumtext), `match_type` (varchar), `title` (varchar)
  - `group_id` (int), `last_count`, `last_access`

### Action Scheduler Configuration
- **Default Batch Size**: 25 actions per claim (can be overridden)
- **Default Time Limit**: 30 seconds per request (configurable)
- **Best Practices**:
  - Keep individual actions lightweight; break long operations into batches
  - Use WP-CLI for large-scale processing (not web queue runner)
  - Monitor logs for failures; enable logging for debugging
  - Set `define('DISABLED_CRONS', ['wp_scheduled_delete']);` to avoid conflicts
  - Filter: `action_scheduler_queue_runner_concurrent_batches` (default: 1) for concurrency
- **Recommended for Our Plugin**:
  - Use WP-CLI loopback (blocking) for migration runs to avoid web timeout
  - Implement fallback queue checking with REST API for UI progress tracking

---

## 20) Implementation Build Order

### Phase 1: Foundation (High Priority)
1. **Plugin bootstrap** with PSR-4 autoloading
2. **Source detection** module (detect vendor plugins, tables, versions)
3. **Backup/snapshot system** (JSON before/after dumps)
4. **Config JSON files** (all mappings: meta, options, templates)

### Phase 2: Data Migration (Core)
5. **MetaMapper** (Rank Math & Yoast to SEOPress meta transformation)
6. **OptionsMapper** (global settings + template variable translation)
7. **RedirectsMapper** (Rank Math CSV/table + Redirection plugin to SEOPress CPT)
8. **Validation layer** (URL normalization, empty checks, regex tests)

### Phase 3: Processing (Scale)
9. **Action Scheduler queue setup** with batch chunking (50 posts, 50 terms, 75 redirects)
10. **Batched task processors** (Tasks.php: PostMetaTask, TermMetaTask, OptionsTask, RedirectsTask)
11. **Error handling & retry logic** (failed batches re-queued with backoff)
12. **WP-CLI loopback runner** (blocking, progress output, timeout handling)

### Phase 4: UI & Reporting
13. **WP-CLI commands** (detect, run, dry-run, rollback, verify)
14. **Admin Wizard** (discovery → dry-run → migrate → verify → finalize)
15. **Logger & reporting** (JSONL + CSV + HTML summary with conflict analysis)
16. **Verification checks** (sample HTML head, redirect response codes, sitemap validation)

### Phase 5: Testing & Refinement
17. **Unit tests** (mapping transformers, validators, logger)
18. **Integration tests** (end-to-end dry-run on sample data)
19. **Live test on Rank Math site** (one medium-size site, 500+ posts)
20. **Live test on Yoast + Redirection site** (one medium-size site, 300+ posts, 200+ redirects)

---

## 21) Next Steps

1. **Confirm environment**:
   - SEOPress PRO available for redirects CPT?
   - PHP 7.4+ and WordPress 5.9+?
   - WP-CLI available on all target environments?

2. **Prepare test data**:
   - Export from 1 Rank Math site (options, 25-post sample meta)
   - Export from 1 Yoast + Redirection site (options, 25-post sample meta, 50-redirect sample)
   - Provide as separate JSON/CSV for mapping validation

3. **Ready to build**:
   - Phase 1 (bootstrap + detection + backups) can start immediately
   - Phases 2–5 proceed once Phase 1 is complete and test data is available
