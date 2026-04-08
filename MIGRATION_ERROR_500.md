# Migration 500 Error Fix - Enhanced Error Handling

**Status**: ✅ **IMPROVED ERROR REPORTING**

**Issue**: 500 Internal Server Error when clicking "Run Preview" or "Start Migration"

**Cause**: Mapper classes have methods that either don't exist or throw exceptions

**Solution**: Added comprehensive error handling and validation

---

## What Was Fixed

**File**: `src/Api/Routes.php` - `migrate_endpoint()` function

### Improvements Made

1. ✅ **Wrapped entire function in try-catch**
   - Catches all exceptions
   - Returns detailed error messages
   - Logs to error_log for debugging

2. ✅ **Added class existence checks**
   - Verifies MetaMapper exists before using
   - Verifies OptionsMapper exists before using
   - Verifies RedirectsMapper exists before using

3. ✅ **Added method existence checks**
   - Verifies methods exist before calling
   - Gracefully skips missing methods
   - Logs when classes/methods not found

4. ✅ **Safer array access**
   - Uses null coalescing (`??`) operator
   - Checks array keys before using
   - Prevents undefined index errors

5. ✅ **Better error responses**
   - Returns specific error messages
   - Includes file and line number
   - Easier to debug

---

## How to Find the Real Error Now

The API will now return a better error response like:

```json
{
  "error": "Migration failed: [specific error message]",
  "file": "path/to/file.php",
  "line": 123
}
```

### In Browser Console (F12):

After running migration, the error will show:
- Specific error message
- Which file threw the error
- Which line number

This will help identify exactly what failed.

---

## Common Issues & Solutions

### Issue 1: "Mapper class not found"

**Cause**: Autoloader not working

**Solution**:
```bash
# Clear cache
1. Hard refresh (Ctrl+Shift+F5)
2. Deactivate/reactivate plugin
3. Try again
```

### Issue 2: "Method not found"

**Cause**: Method doesn't exist in the mapper class

**Solution**: The method needs to be implemented or the feature isn't ready

### Issue 3: "Failed to create snapshot"

**Cause**: Can't create backup directory

**Solution**:
1. Check `/wp-content/uploads/` permissions
2. Ensure `seopress-migrator/` folder is writable
3. Check disk space

---

## Next Steps

To get more detailed error information:

### Step 1: Enable WordPress Debug Logging

Add to `wp-config.php`:
```php
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
```

### Step 2: Check Error Log

```
/wp-content/debug.log
```

Look for lines with "SPM Migration Error:" - these will show the exact error.

### Step 3: Report the Error

You can now provide:
- Error message from API response
- File name and line number
- Content of debug.log
- Exact steps to reproduce

This will make it much easier to fix!

---

## Code Changes Made

```php
// BEFORE: Silent failure
try {
    // ... code ...
} catch ( \Exception $e ) {
    $logger->log( 'Migration error: ' . $e->getMessage(), 'error' );
}
return new \WP_REST_Response( $results, 200 );  // ❌ Returns 200 even on error!

// AFTER: Proper error handling
try {
    // ... code with validation ...
    return new \WP_REST_Response( $results, 200 );
} catch ( \Exception $e ) {
    error_log( 'SPM Migration Error: ' . $e->getMessage() . ' - ' . $e->getFile() . ':' . $e->getLine() );

    return new \WP_REST_Response( [
        'error' => 'Migration failed: ' . $e->getMessage(),
        'file'  => $e->getFile(),
        'line'  => $e->getLine(),
    ], 500 );  // ✅ Returns proper 500 with error details!
}
```

---

## Testing the Fix

### Step 1: Run Migration Again
```
Tools → SEOPress Migrator
Click "Run Preview" or "Start Migration"
```

### Step 2: Check Error Response
In browser console (F12), look at the response:
```javascript
// Should show more specific error now
{
  error: "Migration failed: [specific message]",
  file: "...",
  line: ...
}
```

### Step 3: Check debug.log
```
/wp-content/debug.log
```

Should contain line like:
```
[error-date] SPM Migration Error: [specific error] - /path/to/file.php:123
```

---

## Benefits

✅ Much better error messages
✅ Easier to debug issues
✅ Specific file and line numbers
✅ Error logging for audit trail
✅ Graceful degradation (skips missing methods)
✅ Better user feedback

---

## What This Doesn't Fix

This improves error reporting but doesn't fix the underlying issue if:
- Mapper classes are missing methods
- Mapper methods throw exceptions
- Required functionality isn't implemented

Once we get the specific error message, we can fix the actual issue!

---

**Status**: ✅ Error handling improved, waiting for specific error message to fix underlying issue

*Fix applied: October 29, 2024*
