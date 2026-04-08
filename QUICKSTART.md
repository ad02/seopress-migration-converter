# SEOPress Migrator — Phase 1 Quick Start

## Installation

1. Copy the `seopress-migrator` folder to your WordPress plugins directory:
   ```
   wp-content/plugins/seopress-migrator/
   ```

2. Activate the plugin in WordPress admin or via WP-CLI:
   ```bash
   wp plugin activate seopress-migrator
   ```

3. The plugin will automatically:
   - Create `/wp-content/uploads/seopress-migrator/` directory
   - Set version flags in options
   - Register admin menu

## What Phase 1 Includes

### ✅ Complete
- [x] Plugin bootstrap with PSR-4 autoloading
- [x] Source detection (Rank Math, Yoast, Redirection, SEOPress, Action Scheduler)
- [x] Pre/post migration snapshots (JSON backups)
- [x] Logger with JSONL and HTML reports
- [x] Configuration system with JSON mappings
- [x] Admin interface structure (CSS + JS)
- [x] Documentation (readme + this guide)

### ⏳ Coming in Phase 2
- [ ] MetaMapper (Rank Math/Yoast → SEOPress meta)
- [ ] OptionsMapper (global settings translation)
- [ ] RedirectsMapper (redirects migration)
- [ ] REST API endpoints
- [ ] WP-CLI command implementation
- [ ] Transformation functions

## File Structure

```
seopress-migrator/
├── seopress-migrator.php          # Main plugin file
├── readme.md                       # Full documentation
├── src/                            # PHP classes (PSR-4)
│   ├── Core/Plugin.php            # Main plugin class
│   ├── Detect/Sources.php         # Plugin detection
│   ├── Backup/Snapshot.php        # Backup system
│   └── Util/
│       ├── Logger.php             # Logging (JSONL + HTML)
│       └── Config.php             # Config file loader
├── config/                         # JSON configuration files
│   ├── mapping.meta.json          # Meta key mappings
│   ├── mapping.templates.json     # Template variable mappings
│   └── mapping.options.json       # Options mappings
└── assets/
    ├── admin.css                  # Admin styles
    └── admin.js                   # Admin wizard JavaScript
```

## Developers: How to Use Phase 1

### Load Configuration

```php
use SPM\Util\Config;

// Load meta mappings
$meta_mappings = Config::load('mapping.meta');

// Get Rank Math to SEOPress mappings
$rm_mappings = Config::get_vendor_meta_mapping('rank_math', 'post');

// Get template variable translations
$templates = Config::get_vendor_templates('rank_math');
```

### Detect Sources

```php
use SPM\Detect\Sources;

// Get complete detection report
$detection = Sources::detect_all();

// Check what sources have data
echo "Sources found: " . implode(', ', $detection['summary']['sources_found']);

// Get specific vendor info
$rank_math_meta = $detection['rank_math']['meta_count'];
$rank_math_redirects = $detection['rank_math']['redirect_count'];
```

### Create Backup Snapshot

```php
use SPM\Backup\Snapshot;

$config = [
    'include_options' => true,
    'include_meta' => true,
];

$result = Snapshot::create_pre_migration_snapshot($config);

if ($result['success']) {
    echo "Snapshot ID: " . $result['snapshot_id'];
    echo "Backed up to: " . $result['file_path'];
} else {
    echo "Error: " . $result['error'];
}
```

### Logging

```php
use SPM\Util\Logger;

$logger = new Logger('20241029-120000-abc12345');

// Log different event types
$logger->log('Migration started', 'info');
$logger->log('Missing dependency', 'warning', ['plugin' => 'action-scheduler']);
$logger->log_post_meta(123, 'rank_math', 'rank_math_title', '_seopress_titles_title', 'migrated');
$logger->log_redirect('/old-page', '/new-page', 'rank_math', 'skipped', 'Already exists');

// Get summary
$summary = $logger->get_summary();
echo "Total errors: " . count($summary['errors']);

// Generate reports
$logger->save_html_report(); // Saves to /backups/{id}/report.html
```

## Admin Interface

Visit **Tools → SEOPress Migrator** to see the wizard interface.

The current interface shows:
- Plugin structure (Steps 1-5)
- Style framework for:
  - Step indicators
  - Status cards
  - Progress bars
  - Alert messages
  - Buttons and forms

Phase 2 will add the actual content and functionality.

## Configuration Files

### Meta Mappings (`config/mapping.meta.json`)

Maps vendor meta keys to SEOPress keys with transformations:

```json
{
  "rank_math": {
    "post": {
      "rank_math_title": {
        "to": "_seopress_titles_title",
        "type": "string",
        "transform": null
      },
      "rank_math_robots": {
        "to": ["_seopress_robots_index", "_seopress_robots_follow"],
        "type": "robots_flags",
        "transform": "parse_rank_math_robots"
      }
    }
  }
}
```

### Template Mappings (`config/mapping.templates.json`)

Translates template variables between vendors:

```json
{
  "rank_math_to_seopress": {
    "%title%": "${post_title}",
    "%sitename%": "${site_title}",
    "%sep%": "${separator}"
  },
  "yoast_to_seopress": {
    "%%title%%": "${post_title}",
    "%%sitename%%": "${site_title}"
  }
}
```

### Options Mappings (`config/mapping.options.json`)

Maps global options/settings from vendors to SEOPress:

```json
{
  "rank_math": {
    "sitemap_enabled": {
      "from": "rank-math-options-sitemap",
      "from_key": "enabled",
      "to": "seopress_xml_sitemap_enabled",
      "type": "boolean"
    }
  }
}
```

## Constants Available

```php
SPM_VERSION          // Plugin version (0.1.0)
SPM_DIR              // Plugin directory path
SPM_URL              // Plugin URL
SPM_BASENAME         // Plugin basename for WordPress
SPM_UPLOAD_DIR       // Backup directory path
SPM_UPLOAD_URL       // Backup directory URL
```

## Important Notes

1. **Action Scheduler Required**: The plugin requires Action Scheduler for batch processing. During Phase 2, we'll check for it and guide users to install if missing.

2. **Configuration Files are Editable**: Users can customize the JSON mappings to handle site-specific variations or additional vendor versions.

3. **Snapshot ID Format**: `YYYYMMDD-HHMMSS-{8-char-hash}`
   - Example: `20241029-143022-a1b2c3d4`
   - Used to organize all backup data for a migration run

4. **Log Files**: JSONL format (one JSON object per line)
   - Efficient for parsing and streaming
   - Human-readable with proper formatting
   - Can be processed line-by-line without loading entire file

5. **REST API Ready**: JavaScript in `admin.js` expects REST endpoints:
   - POST `/wp-json/spm/v1/detect`
   - POST `/wp-json/spm/v1/migrate`
   - POST `/wp-json/spm/v1/verify`

## Next Steps (Phase 2)

When ready to proceed with Phase 2, you'll need to:

1. ✅ Create MetaMapper with transformers
2. ✅ Create OptionsMapper with template translation
3. ✅ Create RedirectsMapper for both Rank Math and Redirection
4. ✅ Implement all transformation functions
5. ✅ Create REST API endpoints
6. ✅ Implement WP-CLI commands

All the groundwork is done. Phase 2 will fill in the logic to actually perform the migrations.

## Testing Phase 1

Quick test to verify everything works:

```bash
# Activate the plugin
wp plugin activate seopress-migrator

# Test that plugin loads without errors
wp eval 'echo "✓ Plugin loaded successfully\n";'

# Test detection
wp eval 'echo "Testing detection...\n"; $r = \SPM\Detect\Sources::detect_all(); echo "✓ Found " . count($r["summary"]["sources_found"]) . " sources\n";'

# Test config loading
wp eval 'echo "Testing config...\n"; $c = \SPM\Util\Config::get_meta_mappings(); echo "✓ Loaded " . count($c) . " vendor mappings\n";'
```

## Support

- **Full Documentation**: See `readme.md`
- **Phase 1 Summary**: See `PHASE1_COMPLETE.md`
- **Plan & Architecture**: See `SEOPress-Migrator-Plan.md`

---

**Phase 1 is complete and ready for Phase 2!** 🚀
