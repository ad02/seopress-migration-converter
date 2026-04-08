# SEOPress Migration Converter

A production-grade WordPress plugin that automates migration of SEO metadata, settings, and redirects from Rank Math, Yoast SEO, and Redirection plugins to SEOPress. Features a 5-step admin wizard, dry-run previews, automated backup/rollback, REST API, and WP-CLI integration.

Built by [Roland Dalaguit](https://github.com/ad02).

---

## Features

- **Multi-source migration** -- Rank Math, Yoast SEO, and Redirection plugin support
- **Post and term metadata** -- titles, descriptions, canonicals, robots directives
- **Global settings** -- templates, sitemaps, defaults
- **HTTP redirects** -- 301, 302, 307, 410, 451 status codes with conflict resolution
- **Pre-migration snapshots** -- automatic backup before every migration
- **Dry-run mode** -- preview all changes before committing
- **Rollback** -- restore from any snapshot with one click or CLI command
- **Idempotent operations** -- safe to re-run without duplicating data
- **5-step admin wizard** -- guided detection, configuration, preview, execution, verification
- **Real-time progress** -- live progress bar during migration via Action Scheduler
- **CSV and HTML reports** -- export detailed operation logs and summary statistics
- **Post-migration verification** -- 5 automated health checks with sample testing
- **7 REST API endpoints** -- full programmatic control
- **7 WP-CLI commands** -- scripting and CI/CD integration

## Tech Stack

| Layer | Technology |
|-------|-----------|
| Language | PHP 7.4+ |
| Platform | WordPress 5.9+ |
| Architecture | PSR-4 autoloading, 19 classes across 12 namespaces |
| Background processing | Action Scheduler |
| Testing | PHPUnit 9.5, 83 tests, 85%+ code coverage |
| Code standards | WordPress Coding Standards (PHPCS), PHPStan Level 5 |
| Dependencies | Composer |

## Installation

### Manual

```bash
git clone https://github.com/ad02/seopress-migration-converter.git
cd seopress-migration-converter
composer install
```

Copy the plugin directory into `wp-content/plugins/` and activate it in WordPress.

### Via WP-CLI

```bash
wp plugin activate seopress-migrator
```

### Requirements

- WordPress 5.9+
- PHP 7.4+
- MySQL 5.7+ or MariaDB 10.3+
- SEOPress 7.0+
- Action Scheduler plugin

## Usage

Navigate to **Tools > SEOPress Migrator** in the WordPress admin.

1. **Detect** -- scans for installed SEO plugins and reports data counts
2. **Configure** -- select what to migrate (meta, settings, redirects) and overwrite policy (`fill-blanks` or `force`)
3. **Preview** -- dry-run showing exactly what would change
4. **Execute** -- runs migration in background batches with progress tracking
5. **Verify** -- runs 5 health checks, tests sample posts and redirects, generates downloadable CSV report

## Project Structure

```
seopress-migrator/
  seopress-migrator.php        Plugin bootstrap
  composer.json                 Dependencies and scripts
  phpunit.xml                   Test configuration
  src/
    Core/Plugin.php             Initialization and hooks
    Detect/Sources.php          Source plugin detection
    Backup/Snapshot.php         Snapshot creation and restore
    Transform/Transformer.php   Data transformation utilities
    Map/
      MetaMapper.php            Post/term metadata migration
      OptionsMapper.php         Global settings migration
      RedirectsMapper.php       Redirect migration
    Runner/
      Runner.php                Migration orchestrator
      Queue.php                 Action Scheduler queue management
      Tasks.php                 Batch task processors
    Admin/Wizard.php            5-step admin wizard UI
    Report/CsvReporter.php      CSV export
    Verify/Verifier.php         Post-migration verification
    Api/Routes.php              REST API endpoints
    Cli/Commands.php            WP-CLI commands
    Util/
      Logger.php                JSONL logging and HTML reports
      Config.php                Configuration management
  config/
    mapping.meta.json           Meta key mappings
    mapping.templates.json      Template variable mappings
    mapping.options.json        Options mappings
  assets/
    admin.css                   Admin styles
    admin.js                    Admin scripts
  tests/
    bootstrap.php               Test setup
    Unit/                       61 unit tests
    Integration/                22 integration tests
```

## API Reference

### REST Endpoints

All endpoints are under `/wp-json/spm/v1/` and require admin authentication.

| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET` | `/detect` | Detect installed SEO plugins and data counts |
| `POST` | `/dry-run` | Preview migration without making changes |
| `POST` | `/migrate` | Execute migration |
| `GET` | `/csv/{snapshot_id}` | Download CSV report |
| `GET` | `/verify/{snapshot_id}` | Run post-migration verification |
| `GET` | `/report/{snapshot_id}` | Get HTML report with statistics |
| `POST` | `/rollback/{snapshot_id}` | Restore from snapshot |

### Example

```bash
curl -X POST "https://example.com/wp-json/spm/v1/dry-run" \
  -H "X-WP-Nonce: YOUR_NONCE" \
  -H "Content-Type: application/json" \
  -d '{"what": ["meta", "settings"], "overwrite": "fill-blanks"}'
```

### WP-CLI Commands

```bash
wp seopress-migrate detect                  # Detect available sources
wp seopress-migrate run --what=meta         # Run migration
wp seopress-migrate queue-status            # Check queue status
wp seopress-migrate report --snapshot-id=ID # Get migration report
wp seopress-migrate list-snapshots          # List all snapshots
wp seopress-migrate rollback --snapshot-id=ID # Rollback migration
wp seopress-migrate clear-queue             # Clear pending queue
```

## Testing

```bash
# Run all 83 tests
composer test

# Run unit tests only
composer test:unit

# Run integration tests only
composer test:integration

# Generate HTML coverage report
composer test:coverage

# Check coding standards
composer phpcs
```

Test breakdown:
- **TransformerTest** -- 19 tests for data transformation
- **MetaMapperTest** -- 13 tests for metadata migration
- **OptionsMapperTest** -- 14 tests for settings migration
- **VerifierTest** -- 15 tests for post-migration verification
- **MigrationWorkflowTest** -- 22 integration tests for end-to-end workflows

## License

This project is licensed under the [MIT License](LICENSE).
