# SEOPress Migrator - Quick Reference Guide

## Project at a Glance

**Status**: ✅ Production Ready | **Version**: 1.0.0 | **Coverage**: 85%+

### Statistics
- 7,500+ lines of production code
- 2,130+ lines of test code
- 19 PHP classes with 150+ methods
- 83 comprehensive test cases
- 7 REST endpoints & 7 WP-CLI commands

---

## File Structure Quick Map

```
seopress-migrator/
├── seopress-migrator.php           ← Main plugin file
├── src/                            ← All classes
│   ├── Core/Plugin.php             ← Plugin bootstrap
│   ├── Detect/Sources.php          ← Find vendors
│   ├── Backup/Snapshot.php         ← Backup/restore
│   ├── Transform/Transformer.php   ← Data conversion
│   ├── Map/*.php                   ← Meta/Options/Redirects
│   ├── Runner/*.php                ← Queue, Tasks, Runner
│   ├── Admin/Wizard.php            ← UI wizard
│   ├── Report/CsvReporter.php      ← CSV export
│   ├── Verify/Verifier.php         ← Health checks
│   ├── Api/Routes.php              ← REST endpoints
│   └── Util/*.php                  ← Logger, Config
├── config/                         ← Mappings (JSON)
├── assets/                         ← CSS/JS
├── tests/                          ← All tests
│   ├── Unit/                       ← 61 unit tests
│   └── Integration/                ← 22 integration tests
└── docs/                           ← Documentation
```

---

## Common Tasks

### Run Tests
```bash
composer test                    # All tests
composer test:unit             # Unit only
composer test:integration      # Integration only
composer test:coverage         # With HTML report
```

### Add a Test
```bash
# Create file: tests/Unit/MyTest.php
class MyTest extends \SPM_TestCase {
    public function test_something() {
        $this->assertTrue(true);
    }
}
```

### Check Code Quality
```bash
composer phpcs                 # Check standards
composer phpcs:fix            # Auto-fix
```

### Deploy to Production
```bash
# 1. Run tests
composer test

# 2. Check coverage
composer test:coverage

# 3. Verify no errors
composer phpcs

# 4. Build/package plugin

# 5. Deploy!
```

---

## Class Guide

### Detection
**File**: `src/Detect/Sources.php`
- `detect_all()` → Array of all sources
- `detect_rank_math()` → RM detection
- `detect_yoast()` → Yoast detection
- `detect_redirection()` → Redirection detection

### Backup/Snapshots
**File**: `src/Backup/Snapshot.php`
- `create_pre_migration_snapshot()` → Backup before
- `create_post_migration_snapshot()` → Backup after
- `get_snapshot($id)` → Retrieve specific
- `list_snapshots()` → Get all snapshots

### Data Transformation
**File**: `src/Transform/Transformer.php`
- `normalize_url()` → Clean URLs
- `parse_rank_math_robots()` → Parse robots
- `invert_boolean()` → Flip 0/1 to yes/no
- `validate_redirect_regex()` → Check regex
- `translate_template_variables()` → %%title%% → ${post_title}

### Metadata Mapping
**File**: `src/Map/MetaMapper.php`
- `get_posts_with_vendor_meta()` → Find posts
- `batch_map_posts()` → Process posts
- `batch_map_terms()` → Process terms
- `apply_post_meta()` → Write to DB

### Options Mapping
**File**: `src/Map/OptionsMapper.php`
- `discover_vendor_options()` → Find settings
- `batch_migrate_options()` → Migrate settings
- `map_sitemap_settings()` → Handle sitemaps
- `apply_option()` → Save to DB

### Redirect Mapping
**File**: `src/Map/RedirectsMapper.php`
- `get_rank_math_redirects()` → Get RM redirects
- `get_redirection_redirects()` → Get Red redirects
- `migrate_rank_math_redirects()` → RM → SEOPress
- `migrate_redirection_redirects()` → Red → SEOPress

### Migration Runner
**File**: `src/Runner/Runner.php`
- `__construct()` → Initialize with snapshot ID
- `execute()` → Run migration
- `wait_for_completion()` → Wait for queue
- `get_queue_status()` → Check queue health

### Queue Management
**File**: `src/Runner/Queue.php`
- `schedule_batch()` → Add to queue
- `schedule_post_batches()` → Queue posts
- `wait_for_completion()` → Block until done
- `get_queue_status()` → Queue status

### Verification
**File**: `src/Verify/Verifier.php`
- `run_all()` → Run all checks
- `check_seopress_active()` → Is plugin active?
- `verify_sample_posts()` → Test posts
- `verify_sample_redirects()` → Test redirects
- `get_health_status()` → Overall health

### Admin Interface
**File**: `src/Admin/Wizard.php`
- `render()` → Display 5-step wizard
  - Step 1: Detect
  - Step 2: Configure
  - Step 3: Preview
  - Step 4: Migrate
  - Step 5: Verify

### Reporting
**File**: `src/Report/CsvReporter.php`
- `generate()` → Create CSV file
- `get_csv_string()` → Get CSV as string
- `generate_summary()` → Summary CSV
- `download()` → Trigger browser download

### REST API
**File**: `src/Api/Routes.php`
Endpoints:
- `GET /spm/v1/detect`
- `POST /spm/v1/dry-run`
- `POST /spm/v1/migrate`
- `GET /spm/v1/csv/{id}`
- `GET /spm/v1/verify/{id}`
- `GET /spm/v1/report/{id}`
- `POST /spm/v1/rollback/{id}`

### Logging
**File**: `src/Util/Logger.php`
- `log()` → Log message
- `get_entries()` → Get all logs
- `generate_html_report()` → HTML output
- `save_html_report()` → Save to file
- `get_summary()` → Summary stats

---

## REST API Quick Reference

### Detect Sources
```
GET /wp-json/spm/v1/detect
Response: { rank_math: {...}, yoast: {...}, ... }
```

### Preview Migration
```
POST /wp-json/spm/v1/dry-run
Body: { what: ["meta", "settings"], overwrite: "fill-blanks" }
Response: { snapshot_id: "...", preview: {...} }
```

### Execute Migration
```
POST /wp-json/spm/v1/migrate
Body: { what: ["meta"], overwrite: "fill-blanks" }
Response: { snapshot_id: "...", summary: {...} }
```

### Get CSV Report
```
GET /wp-json/spm/v1/csv/{snapshot_id}
Response: CSV file download
```

### Run Verification
```
GET /wp-json/spm/v1/verify/{snapshot_id}
Response: { checks: {...}, sample_posts: {...}, ... }
```

---

## WP-CLI Quick Reference

```bash
wp seopress-migrate detect              # Scan sources
wp seopress-migrate run --what=meta     # Migrate metadata
wp seopress-migrate list-snapshots      # List backups
wp seopress-migrate report --snapshot-id=X  # Get report
wp seopress-migrate queue-status        # Check queue
wp seopress-migrate clear-queue         # Clear pending
wp seopress-migrate rollback --snapshot-id=X # Restore
```

---

## Testing Quick Reference

### Run All Tests
```bash
composer test
```

### Run Specific Test
```bash
vendor/bin/phpunit --filter testNormalizeUrl
```

### View Coverage
```bash
composer test:coverage
open coverage/index.html
```

### Test Structure
```
SPM_TestCase (base class)
├── setUp()     → Start transaction
├── test_*()    → Test method
└── tearDown()  → Rollback transaction
```

---

## Configuration Files

### Metadata Mappings
**File**: `config/mapping.meta.json`
```json
{
  "rank_math_title": {
    "to": "_seopress_titles_title",
    "type": "string",
    "transform": "identity"
  }
}
```

### Template Variables
**File**: `config/mapping.templates.json`
```json
{
  "rank_math": {
    "%title%": "${post_title}",
    "%sitename%": "${site_title}"
  }
}
```

### Options Mappings
**File**: `config/mapping.options.json`
```json
{
  "rank-math-options-*": "seopress_*"
}
```

---

## Key Constants

```php
// Plugin constants
SPM_DIR        // Plugin directory
SPM_URL        // Plugin URL
SPM_VERSION    // Version number
SPM_UPLOAD_DIR // Upload directory

// Batch sizes (to prevent 502 errors)
BATCH_POSTS     = 50
BATCH_TERMS     = 50
BATCH_REDIRECTS = 75
```

---

## Database Tables Used

### Main Tables
- `wp_posts` — Post content
- `wp_postmeta` — Post metadata
- `wp_terms` — Taxonomies
- `wp_termmeta` — Term metadata
- `wp_options` — Global settings

### Vendor-specific
- `wp_rank_math_redirections` — Rank Math redirects
- `wp_redirection_items` — Redirection plugin
- `wp_actionscheduler_actions` — Queue jobs
- `wp_actionscheduler_logs` — Queue logs

---

## Common Errors & Solutions

### "SEOPress not found"
- Install & activate SEOPress plugin
- Run detection again

### "Action Scheduler not found"
- Install & activate Action Scheduler plugin
- Check WP-CLI or admin notice

### 502 Bad Gateway
- Already fixed with 50/50/75 batch sizes
- If persists, check server error logs

### Tests fail
- Run `composer install` first
- Check WordPress test library installation
- See `tests/README.md` for setup

---

## Performance Tips

### For Large Migrations (10k+ posts)
```php
// Disable queue for sync processing (if server allows)
$options = [ 'use_queue' => false ];
```

### For Slow Servers
```php
// Use smaller batches
// Edit Queue.php constants
define( 'BATCH_POSTS', 25 );  // Smaller
define( 'BATCH_TERMS', 25 );  // Smaller
```

### For Fast Servers
```php
// Increase batches if stable
define( 'BATCH_POSTS', 100 );
define( 'BATCH_TERMS', 100 );
```

---

## Development Checklist

- [ ] Read `PROJECT_SUMMARY.md` for overview
- [ ] Review `PHASE1_COMPLETE.md` through `PHASE5_COMPLETE.md`
- [ ] Run `composer test` to verify setup
- [ ] Check `tests/README.md` for testing guide
- [ ] Review relevant class docblocks
- [ ] Check `config/` for mapping details
- [ ] Test with WP-CLI: `wp seopress-migrate detect`

---

## Useful Links

- **Production Code**: `src/`
- **Tests**: `tests/`
- **Config**: `config/`
- **Assets**: `assets/`
- **Main Entry**: `seopress-migrator.php`
- **Plugin Bootstrap**: `src/Core/Plugin.php`

---

## Version Information

- **Plugin Version**: 1.0.0
- **Requires WordPress**: 5.5+
- **Requires PHP**: 7.4+
- **Tested up to**: 6.0+
- **License**: GPL-2.0-or-later

---

## Support Resources

1. **Test Coverage**: `composer test:coverage`
2. **Code Quality**: `composer phpcs`
3. **Documentation**: See `*.md` files
4. **Class Reference**: Check class docblocks
5. **Examples**: Review test files for usage patterns

---

## Quick Deployment

```bash
# 1. Verify everything works
composer test
composer test:coverage
composer phpcs

# 2. Create distribution
git archive --format zip --output release.zip HEAD

# 3. Upload to WordPress.org or server

# 4. Install on test site first
# 5. Run migration
# 6. Verify results
# 7. Deploy to production
```

---

**Last Updated**: Phase 5 Complete | **Status**: ✅ Production Ready
