# QA Verification System - Implementation Plan v0.1.15

## Backup Created ✅
**Filename:** `seopress-migrator-v0.1.14-backup.tar.gz`
**Size:** 169K
**Can be restored if needed**

---

## Requirements Confirmed

### ✅ QA Scope
- Run verification on ALL migrated data
- No sampling - check everything

### ✅ UI/UX
- Show checkbox to deactivate plugins
- List which SEO plugins are installed (Rank Math, Yoast, Redirection)
- Display detailed report with issues found

### ✅ Failure Handling
- Suggest fixes for issues before allowing deactivation
- Block deactivation if issues found
- Show what needs to be fixed

### ✅ Trigger Method
- On-demand: User clicks "Run Verification" button in Step 5
- Not automatic after migration

---

## Architecture Design

### QA System Structure

```
src/QA/
├── VerificationRunner.php      (Orchestrator - runs all checks)
├── MetadataVerifier.php        (Verify post SEO data)
├── SettingsVerifier.php        (Verify plugin options)
├── SitemapVerifier.php         (Verify sitemap config)
├── RedirectVerifier.php        (Verify redirects)
└── PluginDetector.php          (Detect installed SEO plugins)
```

### Data Flow

```
User clicks "Run Verification"
    ↓
REST API: POST /seopress/v1/verify-migration
    ↓
VerificationRunner::run_all_checks()
    ├── MetadataVerifier::verify_all_posts()
    ├── SettingsVerifier::verify_settings()
    ├── SitemapVerifier::verify_sitemap()
    ├── RedirectVerifier::verify_redirects()
    └── PluginDetector::get_installed_plugins()
    ↓
Compile Results & Issues
    ↓
Return JSON with:
    - Overall status (pass/fail)
    - Detailed results for each check
    - List of issues found
    - Recommended fixes
    - Installed plugins list
    ↓
Frontend displays report
    ↓
If issues: Show them, disable deactivation checkbox
If no issues: Enable deactivation checkbox
    ↓
User decides: Deactivate plugins or not
```

---

## Verification Checks

### 1. Metadata Verification
**What to check:**
- Count posts with SEOPress metadata vs Rank Math
- Check: SEO title, meta description, robots settings
- Verify: Focus keyword, readability score copied
- Flag: Posts with missing critical data

**Expected Output:**
```json
{
  "total_posts": 1234,
  "posts_with_metadata": 1200,
  "posts_with_seopress_titles": 1195,
  "posts_with_descriptions": 1188,
  "issues": [
    "5 posts missing SEOPress title",
    "12 posts missing meta description"
  ],
  "status": "warning"
}
```

### 2. Settings Verification
**What to check:**
- Homepage settings migrated
- Post type settings migrated
- Taxonomy settings migrated
- Default template settings
- Feature toggles (redirects, sitemap, etc.)

**Expected Output:**
```json
{
  "homepage_title": "migrated",
  "homepage_description": "migrated",
  "post_settings": "migrated",
  "taxonomy_settings": "migrated",
  "feature_flags": {
    "redirects_enabled": true,
    "sitemap_enabled": true
  },
  "issues": [],
  "status": "success"
}
```

### 3. Sitemap Verification
**What to check:**
- Sitemap file exists and is accessible
- Sitemap is valid XML
- URLs count matches (should be similar to source)
- Included post types are correct

**Expected Output:**
```json
{
  "sitemap_exists": true,
  "is_valid_xml": true,
  "url_count": 4567,
  "included_post_types": ["post", "page", "product"],
  "issues": [],
  "status": "success"
}
```

### 4. Redirect Verification
**What to check:**
- Total redirects in SEOPress
- Total redirects from Rank Math source
- No duplicate redirects
- Redirect format is correct

**Expected Output:**
```json
{
  "total_imported": 387,
  "total_in_source": 394,
  "skipped_duplicates": 7,
  "no_duplicates_found": true,
  "format_valid": true,
  "issues": [],
  "status": "success"
}
```

### 5. Plugin Detection
**What to check:**
- Which SEO plugins are installed
- Which plugins are active
- Which should be deactivated

**Expected Output:**
```json
{
  "installed_plugins": [
    {
      "name": "Rank Math",
      "status": "active",
      "should_deactivate": true
    },
    {
      "name": "Yoast SEO",
      "status": "inactive",
      "should_deactivate": false
    },
    {
      "name": "Redirection",
      "status": "active",
      "should_deactivate": true
    }
  ]
}
```

---

## Frontend UI Changes

### Step 5 Enhancement

**Current:**
```
Verify Migration [Button]
Results container
```

**New:**
```
Verify Migration [Button]

Results:
┌─────────────────────────────────────────┐
│ ✅ Metadata: 1200/1234 posts migrated   │
│ ✅ Settings: 15/15 options migrated     │
│ ✅ Sitemap: Valid (4,567 URLs)          │
│ ✅ Redirects: 387/387 imported          │
│                                         │
│ ⚠️ Issues Found:                        │
│ • 5 posts missing SEOPress titles       │
│ • 12 posts missing descriptions         │
│                                         │
│ Recommended Fixes:                      │
│ 1. Review and add missing titles        │
│ 2. Add missing descriptions             │
└─────────────────────────────────────────┘

Plugins to Deactivate:
☐ Rank Math (active)
☐ Redirection (active)
☐ Yoast SEO (inactive - skip)

[⚠️ Issues found - Fix before deactivating]
[Deactivate Selected Plugins] [DISABLED]
```

**After fixes:**
```
[✅ All checks passed - Ready to deactivate]
[Deactivate Selected Plugins] [ENABLED]
```

---

## Implementation Steps

### Phase 1: Create Verifiers
1. Create PluginDetector.php - Detect installed SEO plugins
2. Create MetadataVerifier.php - Check post metadata
3. Create SettingsVerifier.php - Check plugin options
4. Create SitemapVerifier.php - Check sitemap
5. Create RedirectVerifier.php - Check redirects

### Phase 2: Create Orchestrator
1. Create VerificationRunner.php - Run all checks
2. Aggregate results from all verifiers
3. Identify issues and suggest fixes
4. Return comprehensive report

### Phase 3: Update Backend
1. Update Routes.php with new endpoint `/seopress/v1/verify-migration`
2. Add method to handle deactivation request
3. Add validation before deactivating plugins

### Phase 4: Update Frontend
1. Update admin.js with verification trigger
2. Add results display logic
3. Add deactivation checkbox handling
4. Show detailed report with issues

### Phase 5: Update UI
1. Update Wizard.php Step 5
2. Add verification button
3. Add results container
4. Add deactivation checkboxes
5. Add issue display section

### Phase 6: Polish & Release
1. Update version to v0.1.15
2. Create documentation
3. Test all scenarios
4. Ready for deployment

---

## File Changes Summary

### New Files (5)
- `src/QA/VerificationRunner.php` - 200-300 lines
- `src/QA/MetadataVerifier.php` - 150-200 lines
- `src/QA/SettingsVerifier.php` - 100-150 lines
- `src/QA/SitemapVerifier.php` - 100-150 lines
- `src/QA/RedirectVerifier.php` - 100-150 lines

### Modified Files (3)
- `src/Api/Routes.php` - Add verification endpoint
- `assets/admin.js` - Add verification UI and deactivation
- `src/Admin/Wizard.php` - Update Step 5 UI

### Version Update (1)
- `seopress-migrator.php` - Bump to v0.1.15

---

## Expected Outcomes

### Success Criteria
✅ All verifiers complete without errors
✅ Detailed report shows all checks
✅ Issues are clearly identified
✅ Fixes are suggested
✅ Plugins can be safely deactivated
✅ No data loss or corruption

### Edge Cases Handled
- Partial migrations
- Mixed plugin states (one active, one inactive)
- Missing metadata on some posts
- Duplicate redirects
- Invalid sitemap

---

## Testing Plan

### Test Scenarios
1. **All pass:** Show green checkmarks, enable deactivation
2. **Some issues:** Show warnings, suggest fixes, disable deactivation
3. **Critical issues:** Show errors, list must-fix items
4. **No issues:** Enable deactivation immediately
5. **Mixed plugins:** Show which to deactivate, which to skip

---

## Rollback Plan

If issues arise:
```bash
cd /path/to/wordpress/wp-content/plugins
rm -rf seopress-migrator
tar -xzf ../../../seopress-migrator-v0.1.14-backup.tar.gz
```

---

## Status

🟡 **Ready to Implement**
- Requirements confirmed
- Architecture designed
- Backup created
- Implementation plan detailed

**Next:** Start Phase 1 - Create Verifier Classes

