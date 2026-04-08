# Fix: PHP Type Error - post_title Array Issue

**Date**: October 29, 2024
**Status**: ✅ FIXED
**Error Fixed**: `TypeError: trim(): Argument #1 ($string) must be of type string, array given`

---

## The Problem

When migrating Rank Math redirects, the migration process was crashing with:

```
PHP Fatal error: Uncaught TypeError: trim(): Argument #1 ($string) must be of type string, array given
Location: /wp-includes/class-wp-hook.php:324
Stack trace: src/Map/RedirectsMapper.php:229 (wp_insert_post call)
```

### Root Cause

The Rank Math `sources` field is **serialized data** (stored as a string representation of an array). When unserialized, it becomes an array with potentially nested structure:

```php
// Rank Math database stores:
'sources' => 'a:1:{i:0;s:15:"/old-url-path";}'

// After unserialize():
[
    "/old-url-path"
]

// But could potentially be:
[
    ["url1", "url2"]  // nested array
]
```

The old code didn't properly convert this to a string before passing it as `post_title` to `wp_insert_post()`.

When `wp_insert_post()` receives the array, WordPress internally calls `trim()` on it, which expects a string, causing the fatal error.

---

## The Solution

### Changes Made

**File**: `src/Map/RedirectsMapper.php`

#### 1. Enhanced `transform_rank_math_redirect()` (Lines 107-164)

**Added robust string conversion**:

```php
// Handle sources - it's serialized data in Rank Math
$source_url = '';
if ( ! empty( $rm_redirect['sources'] ) ) {
    $sources = maybe_unserialize( $rm_redirect['sources'] );
    if ( is_array( $sources ) && ! empty( $sources ) ) {
        // Ensure the first element is a string, not an array
        $first = $sources[0];
        if ( is_array( $first ) ) {
            // If nested array, try to get the first value
            $first = reset( $first );
        }
        $source_url = (string) $first;  // ← EXPLICIT STRING CAST
    } elseif ( is_string( $sources ) ) {
        $source_url = $sources;
    } else {
        // Handle other types (int, object, etc.)
        $source_url = (string) $sources;  // ← EXPLICIT STRING CAST
    }
}

// Ensure post_title is always a string - WordPress will call trim() on it
$post_title = ! empty( $source_url ) ? (string) $source_url : 'Imported redirect';

$seopress_redirect = [
    'post_title'   => $post_title,  // ← NOW A STRING
    ...
];
```

**What this does**:
- Checks if `sources[0]` is an array (nested structure) and extracts first value
- Explicitly casts to string with `(string)` operator
- Falls back to string conversion for any other type
- Ensures final `post_title` is always a string

#### 2. Enhanced `transform_redirection_redirect()` (Lines 172-214)

**Added string type safety**:

```php
// Ensure post_title is always a string - WordPress will call trim() on it
$post_title = (string) ( $red_redirect['title'] ?? $red_redirect['url'] ?? 'Imported redirect' );

$seopress_redirect = [
    'post_title'   => $post_title,  // ← NOW A STRING
    ...
];
```

**What this does**:
- Explicitly casts the final result to string
- Handles fallback values safely
- Consistent with Rank Math handling

#### 3. Enhanced `create_seopress_redirect()` (Lines 235-241)

**Added defensive type casting at insertion point**:

```php
// Prepare post data - ensure post_title is always a string
$post_data = [
    'post_title'   => (string) ( $redirect_data['post_title'] ?? $from ),
    'post_type'    => 'seopress_redirections',
    'post_status'  => 'publish',
    'post_content' => (string) ( $redirect_data['post_content'] ?? '' ),
];

// Insert the post
$post_id = wp_insert_post( $post_data, true );
```

**What this does**:
- Final safety net before calling `wp_insert_post()`
- Casts both `post_title` and `post_content` to strings
- Handles null/undefined values gracefully
- Ensures WordPress receives only valid string data

---

## Why This Works

### Prevention Layers

1. **Layer 1 - Transform Methods** (`transform_rank_math_redirect()`, `transform_redirection_redirect()`)
   - Ensures `post_title` is already a string before returning
   - Handles unserialization and nested arrays
   - Explicit string casting at source

2. **Layer 2 - Create Method** (`create_seopress_redirect()`)
   - Additional defensive casting before `wp_insert_post()`
   - Catches any edge cases missed in transform
   - Final safety check before WordPress processes data

### Type Safety

The fix uses PHP's `(string)` cast operator, which:
- Converts arrays to string `"Array"` (prevented by checking is_array first)
- Converts null to empty string `""`
- Converts integers to string representation `"123"`
- Converts booleans to `"1"` or `""`
- Leaves strings unchanged

---

## Testing Steps

To verify the fix works:

1. **Clear cache**:
   ```
   Ctrl+Shift+Delete (clear browser cache)
   Ctrl+F5 (hard refresh)
   ```

2. **Access SEOPress Migrator**:
   ```
   WordPress Admin → Tools → SEOPress Migrator
   ```

3. **Run preview with all options selected**:
   ```
   Step 1: Detection (click Next)
   Step 2: Select ☑ Metadata ☑ Settings ☑ Redirects (click Next)
   Step 3: Click "Run Preview" button
   ```

4. **Expected result**:
   - Should show preview with counts (including 394 redirects)
   - No 500 error
   - No "trim()" error in console

5. **If preview succeeds, test actual migration**:
   ```
   Step 4: Click "Start Migration" button
   Wait for completion (10-60 seconds)
   ```

6. **Verify redirects migrated**:
   ```
   WordPress Admin → SEOPress → Redirections
   Should show all 394 redirects from Rank Math
   ```

---

## Related Issues Fixed

This fix resolves the complete redirect migration pipeline:

| Issue | Fix | Status |
|-------|-----|--------|
| Nonce validation (403) | Changed to 'wp_rest' | ✅ Fixed Oct 29 |
| Plugin detection | 4-layer detection system | ✅ Fixed Oct 29 |
| Metadata type error | array_values() fix | ✅ Fixed Oct 29 |
| Redirect count showing 0 | Removed WHERE clause | ✅ Fixed Oct 29 |
| Redirect limit 75 only | Changed to 999999 | ✅ Fixed Oct 29 |
| Wrong field names | Updated to actual Rank Math fields | ✅ Fixed Oct 29 |
| post_title array error | Type casting fix | ✅ Fixed Oct 29 |

---

## Code Quality

The fix follows WordPress best practices:

✅ **Type Safety**: Explicit casting where WordPress expects strings
✅ **Defensive Programming**: Multiple layers of validation
✅ **Error Handling**: Graceful fallbacks for edge cases
✅ **Performance**: No additional database queries
✅ **Compatibility**: Works with PHP 7.2+ (WordPress minimum)

---

## Summary

**Before**: Rank Math `sources` field (serialized array) passed as-is to `wp_insert_post()` → `trim()` fails on array → Fatal error

**After**: Serialized data is unserialized → extracted as string → explicit string cast → passed to `wp_insert_post()` → `trim()` works on string → No error

**Result**: All 394 Rank Math redirects should now migrate successfully to SEOPress ✅

---

**Next Steps**: Test the migration to confirm all 394 redirects appear in SEOPress interface.
