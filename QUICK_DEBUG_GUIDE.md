# Quick Debug Guide - SEOPress Migrator

**Use this if something goes wrong** ⚡

---

## Instant Diagnostics

### Step 1: Clear Cache (30 seconds)
```bash
Ctrl+Shift+Delete  →  All time  →  Clear
Ctrl+F5  (hard refresh)
```

### Step 2: Test Migration (1 minute)
```
Tools → SEOPress Migrator
Step 3: Click "Run Preview"
Wait for response...
```

### Step 3: Find the Error (2 minutes)

**Option A - Browser Console (BEST)**
```
F12  →  Console tab
Look for RED text
Screenshot the error
```

**Option B - Debug Log**
```
/wp-content/debug.log
Last 20 lines
Look for "SPM Migration Error:"
Copy relevant lines
```

---

## Common Errors & Quick Fixes

### Error: "Call to undefined method"
```
What: A method doesn't exist in a class
Where: Browser console shows file + line number
Fix: Report the method name to developer
```

### Error: "Class not found"
```
What: A mapper class isn't loading
Where: Browser console shows class name
Fix: Try deactivate/reactivate plugin
     Or clear WordPress cache
```

### Error: "Property of non-object"
```
What: Code trying to use property on null
Where: Browser console shows file + line
Fix: Report the full error message
```

### Error: "Undefined array key"
```
What: Array doesn't have expected key
Where: Browser console shows key name
Fix: Report the key name + error message
```

### Error: 403 Forbidden
```
What: Security token (nonce) invalid
Where: Network tab shows 403 response
Fix: Already fixed! If still happening:
     1. Clear browser cache
     2. Hard refresh (Ctrl+F5)
     3. Check WordPress debug.log
```

### Error: 500 Internal Server Error
```
What: Server error - something crashed
Where: Browser console shows response details
Fix: 1. Check /wp-content/debug.log
     2. Look for "SPM Migration Error:"
     3. Report the specific error message
```

---

## Error Message Format (What To Report)

**Good Error Report**:
```
Clicked: Run Preview
Selected: ☑ Meta ☑ Settings ☑ Redirects
Error Message:
{
  error: "Migration failed: [SPECIFIC ERROR]",
  file: "/path/to/File.php",
  line: 123
}
Browser console shows:
[error details here]
```

**Location**:
```
Browser Console (F12):
File: src/Api/Routes.php:216
```

---

## Test Checklist

Before reporting error, verify:

- [ ] Cache cleared? (Ctrl+Shift+Delete)
- [ ] Hard refreshed? (Ctrl+F5)
- [ ] Page fully loaded? (no spinners)
- [ ] Clicked "Run Preview"? (not "Start Migration")
- [ ] Waited for response? (30 seconds max)
- [ ] Checked browser console? (F12)
- [ ] Looked at debug.log? (/wp-content/debug.log)

---

## What Each Step Does

| Step | Purpose | What Happens |
|------|---------|--------------|
| 1 | Detect | Finds Rank Math, Yoast, SEOPress |
| 2 | Configure | Selects what to migrate |
| 3 | Preview | Shows what WOULD migrate (no changes) |
| 4 | Migrate | ACTUALLY migrates data |
| 5 | Verify | Checks if migration worked |

---

## Which Step To Test First

**ALWAYS test Step 3 (Preview) first**
- ✅ Safe - makes NO changes
- ✅ Shows errors clearly
- ✅ Only after preview works → test Step 4 (Migrate)

**When Step 3 works**:
- Preview shows numbers without error ✅
- Then test Step 4 on STAGING site (not production)

**When Step 4 works on staging**:
- Data was moved correctly ✅
- Redirects work ✅
- Then can test on production site

---

## Where to Report Issues

Once you have the error message:

**Report with**:
1. Screenshot of browser console (F12)
2. Error message text (copy-paste)
3. File and line number (if shown)
4. What you selected in Step 2
5. How many posts/settings/redirects were there

**Example Report**:
```
Clicked: Run Preview
Selected:
  ☑ Migrate Metadata
  ☑ Migrate Settings
  ☑ Migrate Redirects

Error shown in browser console:
---
{
  error: "Migration failed: Call to undefined method foo()",
  file: "/path/to/src/Map/MetaMapper.php",
  line: 234
}
---

Debug.log shows:
---
[2024-10-29 14:35:22] SPM Migration Meta Error: Call to undefined method foo()
---
```

---

## If No Error Shown

If Step 3 completes without error:
```
✅ Preview shows success
✅ Shows number of items to migrate
✅ No red error text in console
```

**This means**:
- Code is working
- Ready to test Step 4 (actual migration)
- Do this on STAGING site first

---

## If Error Is "File Not Found"

```
Error: /wp-content/debug.log doesn't exist
Fix: Create it first:
  1. Connect via FTP
  2. Go to /wp-content/
  3. Create file: debug.log
  4. Set permissions to 644
  5. Test again
```

Or check if debugging is enabled:

```php
// In wp-config.php, add:
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
```

---

## Performance Expectations

**Normal timing**:
- Detection: <1 second
- Preview: 1-5 seconds
- Migration: 10-60 seconds (depends on data)
- Verification: 5-30 seconds

**If takes longer**: Something went wrong

---

## When To Contact Support

**Report error when**:
1. Error message shown in console
2. Migration doesn't complete
3. Data not moved correctly
4. Redirects not working
5. Anything else unexpected

**Include**:
- Browser console screenshot (F12)
- Error message text
- File/line numbers (if shown)
- Steps you took
- What you selected

---

## Quick Reset If Stuck

If wizard gets stuck:

```
1. Reload page: F5
2. Clear cache: Ctrl+Shift+Delete
3. Hard refresh: Ctrl+F5
4. Go back to: Tools → SEOPress Migrator
5. Try again from Step 1
```

---

## File Locations

**Debug Log**:
```
/wp-content/debug.log
```

**Plugin Files**:
```
/wp-content/plugins/seopress-migrator/
```

**Migration Report** (after migration):
```
/wp-content/uploads/seopress-migrator/
```

---

**Remember**: Preview (Step 3) is SAFE - it makes NO changes.

Only run Step 4 (Migrate) after Step 3 shows success.

**Good luck! 🚀**
