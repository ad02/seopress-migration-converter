# Fix: Preview Shows Empty Table (v0.1.4)

**Date**: October 29, 2024
**Status**: ✅ FIXED
**Version**: 0.1.4
**Issue**: Preview table was completely empty - no data displayed

---

## The Problem

When you clicked "Run Preview", the page showed:
```
Dry Run Preview

Type              Count    Status
─────────────────────────────────
(empty)
```

The table structure was there but **NO DATA** was being rendered.

---

## Root Cause

**Response Format Mismatch** 🔴

The `dry_run_endpoint()` was returning data in a different format than the JavaScript expected:

### What dry_run_endpoint was returning:
```php
return [
    'snapshot_id' => 'dry-run-...',
    'preview'     => [              // ← Data is here
        'meta'        => 15397,
        'settings'    => 7,
        'redirects'   => 394,
        ...
    ],
    'what'        => ['meta', 'settings', 'redirects'],
    'message'     => 'Preview generated successfully',
];
```

### What JavaScript was looking for:
```javascript
// renderMigrationResults() in admin.js, line 267
if (results.summary) {
    $.each(results.summary, function(type, count) {
        // Render table rows
    });
}
```

**The JavaScript was looking for `results.summary` but the API was returning `results.preview`!**

---

## The Fix

Changed the `dry_run_endpoint()` return statement to include a `summary` key in the same format as the `migrate_endpoint()`:

**File**: `src/Api/Routes.php` (lines 263-276)

### Before:
```php
return new \WP_REST_Response( [
    'snapshot_id' => $snapshot_id,
    'preview'     => $preview,  // JavaScript ignores this
    'what'        => $what,
    'message'     => 'Preview generated successfully',
], 200 );
```

### After:
```php
return new \WP_REST_Response( [
    'snapshot_id' => $snapshot_id,
    'summary'     => [  // ← Added this for JavaScript to find
        'post_meta'  => $preview['meta'] ?? 0,
        'options'    => $preview['settings'] ?? 0,
        'redirects'  => $preview['redirects'] ?? 0,
        'total'      => ( $preview['meta'] ?? 0 ) + ( $preview['settings'] ?? 0 ) + ( $preview['redirects'] ?? 0 ),
    ],
    'preview'     => $preview,  // Keep for debugging
    'what'        => $what,
    'message'     => 'Preview generated successfully',
    'status'      => 'success',
], 200 );
```

### Key changes:
1. **Added `summary` key** - JavaScript now has the data it expects
2. **Proper key mapping**:
   - `preview['meta']` → `summary['post_meta']`
   - `preview['settings']` → `summary['options']`
   - `preview['redirects']` → `summary['redirects']`
   - Calculated `summary['total']`
3. **Added `status` key** - For consistency with migrate_endpoint

---

## How It Works Now

```
User clicks "Run Preview"
    ↓
admin.js calls /migrate with dry_run: true
    ↓
migrate_endpoint() checks dry_run flag
    ↓
Routes to dry_run_endpoint()
    ↓
dry_run_endpoint() returns data with 'summary' key
    ↓
JavaScript finds results.summary
    ↓
renderMigrationResults() loops through summary
    ↓
Creates table rows:
Type              Count    Status
─────────────────────────────────
post_meta         15397    ✓
options           7        ✓
redirects         394      ✓
─────────────────────────────────
total             15404    ✓
```

---

## Testing

After applying this fix:

### Step 1: Clear Cache
```
Ctrl+Shift+Delete → "All time" → Clear
Ctrl+F5
```

### Step 2: Go to Preview Step
```
Tools → SEOPress Migrator
Step 1: Detect → Step 2: Configure → Step 3: Preview
```

### Step 3: Click "Run Preview"
```
Should now see:

Dry Run Preview

Type              Count    Status
─────────────────────────────────
post_meta         15397    ✓
options           7        ✓
redirects         394      ✓
─────────────────────────────────
total             15404    ✓
```

**If table is still empty**:
- Hard refresh again (Ctrl+F5)
- Check browser console (F12) for JavaScript errors
- Check WordPress error log (`wp-content/debug.log`)

**If table shows data**:
- ✅ Preview is working!
- Click "Next" and proceed to migration

---

## Why This Happened

The developer created `dry_run_endpoint()` with its own response format but forgot to align it with what the JavaScript expected. The JavaScript's `renderMigrationResults()` function was hardcoded to look for `results.summary`, but `dry_run_endpoint()` was providing `results.preview`.

This is a **JavaScript/API contract mismatch** - the backend and frontend weren't speaking the same language.

---

## Files Modified

- ✅ `src/Api/Routes.php` (lines 263-276 in dry_run_endpoint return statement)
- ✅ `seopress-migrator.php` (version bump to 0.1.4)

---

## Summary

The preview table was empty because the JavaScript couldn't find the data it was looking for in the API response. By adding the `summary` key in the expected format, the JavaScript can now properly render the preview table with all the correct counts.

This is a **simple but critical fix** that allows the preview to display properly before migration.

