# Code Reference - SEOPress Migrator

**Developer's Guide to the Plugin Architecture**

---

## Directory Structure

```
seopress-migrator/
├── seopress-migrator.php          # Plugin main file
├── README.md                       # Plugin documentation
├── src/                           # Source code (PSR-4)
│   ├── Core/
│   │   └── Plugin.php             # Main plugin class, initialization
│   ├── Api/
│   │   └── Routes.php             # REST API endpoints & permissions
│   ├── Detect/
│   │   └── Sources.php            # Plugin detection system
│   ├── Map/
│   │   ├── MetaMapper.php         # Post/term metadata mapping
│   │   ├── OptionsMapper.php      # Settings/options mapping
│   │   └── RedirectsMapper.php    # Redirect mapping
│   ├── Transform/
│   │   ├── Transformer.php        # Field transformation logic
│   │   └── Mappers/
│   │       ├── RankMathMapper.php
│   │       └── YoastMapper.php
│   ├── Backup/
│   │   └── Snapshot.php           # Pre/post migration snapshots
│   ├── Verify/
│   │   └── Verifier.php           # Post-migration verification
│   ├── Report/
│   │   └── CsvReporter.php        # CSV export functionality
│   └── Util/
│       ├── Logger.php             # Logging system
│       └── Config.php             # Configuration & constants
├── templates/                     # Admin templates
│   ├── wizard-step-1.php          # Detection step
│   ├── wizard-step-2.php          # Configuration step
│   ├── wizard-step-3.php          # Preview step
│   ├── wizard-step-4.php          # Migration step
│   └── wizard-step-5.php          # Verification step
├── assets/
│   ├── js/wizard.js               # Frontend JavaScript/AJAX
│   └── css/wizard.css             # Wizard styling
├── tests/                         # Unit tests
│   ├── WizardTest.php
│   ├── DetectionTest.php
│   ├── MapperTest.php
│   └── ...
└── bootstrap.php                  # PSR-4 autoloader
```

---

## Core Classes

### 1. Plugin (src/Core/Plugin.php)

**Purpose**: Main plugin class, handles initialization

**Key Methods**:
```php
public static function initialize()
  - Registers all hooks and filters
  - Loads text domain
  - Initializes Routes class
  - Sets up admin wizard

public static function get_admin_url()
  - Returns admin page URL
  - Used by templates for navigation
```

**Key Variables**:
```php
public $nonce          // WordPress nonce for AJAX
public $restUrl        // REST API base URL
public $version        // Plugin version
public $pluginPath     // Plugin root path
```

---

### 2. Routes (src/Api/Routes.php)

**Purpose**: Registers and handles REST API endpoints

**Key Methods**:
```php
public static function register_endpoints()
  - Registers all REST routes
  - Sets permission callbacks

public static function detect_endpoint()
  - GET /spm/v1/detect
  - Returns detection results

public static function dry_run_endpoint()
  - POST /spm/v1/dry-run
  - Preview without making changes
  - Returns what would be migrated

public static function migrate_endpoint()
  - POST /spm/v1/migrate
  - Actually executes migration
  - Returns migration results

public static function verify_endpoint()
  - POST /spm/v1/verify
  - Verifies migration success
  - Returns verification results

public static function check_admin_permission()
  - Permission callback for all endpoints
  - Verifies admin user
  - Checks nonce (uses 'wp_rest' action)
```

**Error Handling**:
- All endpoints wrapped in try-catch
- Returns 500 with error details on exception
- Logs errors to /wp-content/debug.log
- Error format:
  ```json
  {
    "error": "Migration failed: [message]",
    "file": "/path/to/file.php",
    "line": 123
  }
  ```

---

### 3. Sources (src/Detect/Sources.php)

**Purpose**: Detects installed SEO plugins

**Key Methods**:
```php
public static function detect_all()
  - Detects all installed SEO plugins
  - Returns structured array of results

private static function detect_seopress()
  - 4-layer detection system:
    1. function_exists('seopress')
    2. Common paths (wp-seopress/, seopress/, seopress-free/)
    3. Plugin name search (case-insensitive)
    4. Database fallback (_seopress_% meta/options)
  - Returns version, active status, meta count

private static function detect_rank_math()
  - Similar detection pattern
  - Checks rank_math_ prefix

private static function detect_yoast()
  - Similar detection pattern
  - Checks _yoast_wpseo_ prefix
```

**Detection Response**:
```php
[
  'seopress' => [
    'active' => true,
    'installed' => true,
    'version' => '7.5.0',
    'meta_count' => 1234
  ],
  'rank_math' => [
    'active' => true,
    'installed' => true,
    'version' => '1.0.98',
    'meta_count' => 5678
  ],
  ...
]
```

---

### 4. MetaMapper (src/Map/MetaMapper.php)

**Purpose**: Maps post and term metadata from vendors to SEOPress

**Key Methods**:
```php
public function get_posts_with_vendor_meta($prefix, $limit)
  - Finds posts with vendor-specific meta
  - Example: 'rank_math_%' or '_yoast_wpseo_%'
  - Returns array of post IDs

public function batch_map_posts($post_ids, $vendor)
  - Maps metadata for batch of posts
  - Transforms vendor format to SEOPress format
  - Handles overwrite policy
  - Returns results with migrated count

public function map_rank_math_post($post_id)
  - Maps single Rank Math post
  - Calls transform_meta with Rank Math mappings

public function map_yoast_post($post_id)
  - Maps single Yoast post
  - Calls transform_meta with Yoast mappings

private function transform_meta($post_id, $vendor_meta, $mappings, $vendor, $type)
  - Core transformation logic
  - Applies field mappings
  - Handles overwrite policies
  - Saves to SEOPress meta keys
```

**Overwrite Policies**:
```
'fill-blanks'  - Only migrate if SEOPress field empty
'force'        - Overwrite existing SEOPress data
```

---

### 5. OptionsMapper (src/Map/OptionsMapper.php)

**Purpose**: Maps global settings/options from vendors to SEOPress

**Key Methods**:
```php
public function discover_vendor_options($vendor_prefix)
  - Finds all vendor-specific options in wp_options
  - Returns array of option names and values
  - Example prefixes: 'rank-math', 'wpseo'

public function batch_migrate_options($vendors)
  - Migrates settings for multiple vendors
  - Calls batch_migrate_option for each
  - Returns results with migrated count

public function batch_migrate_option($option_prefix)
  - Migrates single vendor's options
  - Gets vendor options via get_option()
  - Transforms to SEOPress format
  - Saves as seopress_* options
```

**Example Transformations**:
```php
// Rank Math
rank_math_meta_robots → seopress_meta_robots

// Yoast
wpseo_titles → seopress_titles
wpseo_titles_default → seopress_titles_default
```

---

### 6. Transformer (src/Transform/Transformer.php)

**Purpose**: Transforms field values between formats

**Key Methods**:
```php
public static function transform_field($field_name, $value, $from_format, $to_format)
  - Transforms single field from vendor format to SEOPress
  - Example: 'focus_keyword' from Yoast to SEOPress
  - Returns transformed value

public static function map_field_name($field_name, $from_vendor, $to_vendor)
  - Maps field names between vendors
  - Example: yoast '_yoast_wpseo_title' → 'seopress_titles_title_home'
  - Returns SEOPress field name
```

**Mappings Stored In**: `src/Transform/Mappers/`

---

### 7. Logger (src/Util/Logger.php)

**Purpose**: Logs migration events and errors

**Key Methods**:
```php
public function __construct($snapshot_id)
  - Initialize logger with snapshot ID
  - Creates log file structure

public function log($message, $level = 'info')
  - Logs message with timestamp
  - Levels: 'info', 'warning', 'error'
  - Appends to log file

public function generate_html_report()
  - Generates HTML migration report
  - Shows before/after values
  - Lists all changes made

public function get_log_entries($level = null)
  - Retrieves log entries
  - Can filter by level
  - Returns array of entries
```

**Log Output**:
```
/wp-content/uploads/seopress-migrator/[snapshot-id].log

Format:
[2024-10-29 14:35:22] [INFO] Migration started
[2024-10-29 14:35:23] [INFO] Post #123: mapped focus_keyword
[2024-10-29 14:35:24] [ERROR] Post #456: transformation failed
```

---

### 8. Config (src/Util/Config.php)

**Purpose**: Stores configuration and mappings

**Key Methods**:
```php
public static function get_vendor_meta_mapping($vendor, $type)
  - Gets metadata field mappings
  - Parameters:
    - $vendor: 'rank_math' or 'yoast'
    - $type: 'post' or 'term'
  - Returns array of mappings

public static function get_vendor_option_mapping($vendor)
  - Gets options/settings mappings
  - Returns transformations for settings

public static function get_batch_size($section)
  - Returns safe batch size
  - Parameters:
    - 'meta': 50 posts per batch
    - 'options': 50 options per batch
    - 'redirects': 75 redirects per batch
```

**Batch Sizes** (User feedback to avoid 502 errors):
```
Posts (metadata):     50
Options (settings):   50
Redirects:            75
```

---

### 9. Snapshot (src/Backup/Snapshot.php)

**Purpose**: Creates backup snapshots before/after migration

**Key Methods**:
```php
public static function create_pre_migration_snapshot()
  - Creates backup before migration starts
  - Stores current state of SEO data
  - Returns snapshot ID

public static function create_post_migration_snapshot()
  - Creates backup after migration completes
  - Captures new SEOPress data
  - Allows comparing before/after
```

**Status**: Currently disabled to prevent crashes. Will be re-enabled after core migration is stable.

---

### 10. Verifier (src/Verify/Verifier.php)

**Purpose**: Verifies migration success

**Key Methods**:
```php
public function run_all()
  - Runs all verification checks
  - Returns verification results
  - Checks:
    - Post count with SEOPress meta
    - Options count
    - Redirect count
    - Data integrity
```

**Verification Output**:
```php
[
  'posts_with_seopress_meta' => 1234,
  'options_with_seopress' => 45,
  'redirects_created' => 89,
  'errors' => []
]
```

---

## REST API Endpoints

### GET /wp-json/spm/v1/detect
**Purpose**: Detect installed SEO plugins
**Response**:
```json
{
  "seopress": {
    "active": true,
    "version": "7.5.0",
    "meta_count": 1234
  },
  "rank_math": {
    "active": true,
    "version": "1.0.98",
    "meta_count": 5678
  }
}
```

### POST /wp-json/spm/v1/dry-run
**Purpose**: Preview migration without making changes
**Request**:
```json
{
  "what": ["meta", "settings", "redirects"],
  "overwrite": "fill-blanks"
}
```
**Response**:
```json
{
  "snapshot_id": "dry-run-20241029-143522-a1b2c3d4",
  "preview": {
    "meta": 1234,
    "settings": 45,
    "redirects": 89
  }
}
```

### POST /wp-json/spm/v1/migrate
**Purpose**: Execute actual migration
**Request**:
```json
{
  "what": ["meta", "settings", "redirects"],
  "overwrite": "fill-blanks"
}
```
**Response**:
```json
{
  "snapshot_id": "20241029-143522-a1b2c3d4",
  "summary": {
    "post_meta": 1234,
    "options": 45,
    "redirects": 89,
    "total": 1368
  },
  "status": "success"
}
```

### POST /wp-json/spm/v1/verify
**Purpose**: Verify migration results
**Response**:
```json
{
  "posts_with_seopress_meta": 1234,
  "options_migrated": 45,
  "redirects_created": 89
}
```

---

## Error Handling Architecture

### Try-Catch Structure

```
migrate_endpoint()
├─ try
│  ├─ Meta Migration
│  │  └─ try/catch (individual error)
│  ├─ Settings Migration
│  │  └─ try/catch (individual error)
│  ├─ Redirects Migration
│  │  └─ try/catch (individual error)
│  └─ return results
└─ catch (overall error)
   └─ return 500 with error details
```

### Error Logging

```
Location: /wp-content/debug.log
Pattern: [timestamp] SPM [Section] Error: [message]
Example: [2024-10-29 14:35:22] SPM Migration Meta Error: Call to undefined method
```

### Error Response Format

```json
{
  "error": "Migration failed: [specific error]",
  "file": "/path/to/file.php",
  "line": 123,
  "status": "error"
}
```

---

## Database Schema

### Created Tables

```
// SEOPress meta keys (stored in wp_postmeta)
_seopress_titles_title
_seopress_titles_meta_description
_seopress_analysis_score
_seopress_redirect
// ... more SEOPress meta keys

// SEOPress options (stored in wp_options)
seopress_pro_version
seopress_titles
seopress_redirections
// ... more SEOPress options
```

### Marker Meta Keys

```php
_spm_migrated_from      // Marks post as migrated
_spm_migration_date     // Date of migration
_spm_migration_snapshot // Snapshot ID for audit
```

---

## Key Configuration Values

### Batch Sizes (From Config.php)
```php
BATCH_META = 50              // Posts per batch
BATCH_OPTIONS = 50           // Options per batch
BATCH_REDIRECTS = 75         // Redirects per batch
```

### Nonce Configuration
```php
NONCE_ACTION = 'wp_rest'     // WordPress standard action
NONCE_LIFETIME = 24 hours    // Nonce expiration
```

### Permission Requirements
```php
CAPABILITY_REQUIRED = 'manage_options'  // Admin only
```

---

## Common Development Tasks

### Adding a New Mapper

1. Create new file: `src/Transform/Mappers/NewPluginMapper.php`
2. Implement transformation methods
3. Add to Config.php mappings
4. Update Sources.php detection
5. Add to migration logic

### Adding a New Endpoint

1. Add to Routes.php `register_endpoints()`
2. Create callback method
3. Add permission check
4. Wrap in try-catch
5. Log errors to debug.log
6. Document response format

### Adding Error Handling

```php
try {
    // Your code here
} catch ( \Exception $e ) {
    error_log( 'SPM Section Error: ' . $e->getMessage() );
    // Handle or return error
}
```

### Debugging

**Enable WordPress Debugging**:
```php
// wp-config.php
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
```

**Check Logs**:
```
/wp-content/debug.log     // All WordPress errors
/wp-content/uploads/seopress-migrator/[id].log  // Migration log
```

**Browser Console**:
```javascript
console.log('Config:', spmConfig);
console.log('Results:', apiResponse);
```

---

## Testing

### Unit Tests Location
```
/tests/
├── WizardTest.php
├── DetectionTest.php
├── MapperTest.php
├── TransformerTest.php
└── ...
```

### Running Tests
```bash
# From plugin directory
phpunit tests/
```

### Test Coverage
```
✅ Detection system (4 methods)
✅ Meta mapping (Rank Math + Yoast)
✅ Options mapping (global settings)
✅ Error handling (try-catch blocks)
✅ Permission checking (nonce validation)
```

---

## Performance Considerations

### Batch Processing
```
Small batches prevent:
- 502 Bad Gateway errors
- Memory exhaustion
- Database connection timeouts
- PHP timeout errors
```

### Query Optimization
```php
// Use LIMIT with batch processing
SELECT * FROM wp_postmeta WHERE ... LIMIT 50

// Use indexed columns
WHERE meta_key LIKE 'rank_math_%'
WHERE meta_key LIKE '_yoast_wpseo_%'
```

### Caching
```
WordPress transients for:
- Plugin detection results (1 hour)
- Batch processing state
- Transformation mappings
```

---

## Security Features

### Nonce Validation
```php
// All REST endpoints use:
wp_verify_nonce( $nonce, 'wp_rest' )
```

### Permission Checking
```php
// All endpoints require:
current_user_can( 'manage_options' )  // Admin only
```

### Input Sanitization
```php
// All inputs are:
sanitize_text_field( wp_unslash( $input ) )
```

### Data Escaping
```php
// All outputs are escaped:
esc_html(), esc_attr(), wp_json_encode()
```

---

## Namespace Structure

```php
SPM\                               // Root namespace
├── Api\Routes                     // REST API
├── Backup\Snapshot                // Snapshots
├── Core\Plugin                    // Main class
├── Detect\Sources                 // Detection
├── Map\MetaMapper                 // Meta mapping
├── Map\OptionsMapper              // Options mapping
├── Map\RedirectsMapper            // Redirects
├── Report\CsvReporter             // Reporting
├── Transform\Transformer          // Transformations
├── Transform\Mappers\RankMathMapper
├── Transform\Mappers\YoastMapper
├── Util\Config                    // Configuration
├── Util\Logger                    // Logging
└── Verify\Verifier                // Verification
```

---

## Future Enhancements

### Planned for Phase 6+
- [ ] Snapshot functionality (currently disabled)
- [ ] Action Scheduler integration
- [ ] Live progress updates
- [ ] Advanced conflict resolution
- [ ] Rollback functionality
- [ ] Data validation reports
- [ ] Multi-language support

---

**This reference provides a complete overview of the plugin architecture and can be used as a guide for development and debugging.**
