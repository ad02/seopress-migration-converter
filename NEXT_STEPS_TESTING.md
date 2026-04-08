# Next Steps: Testing and Debugging the Migration

**Current Status**: Error handling has been improved to provide detailed diagnostics

**Your Task**: Test the migration and report back with the specific error message

---

## Step 1: Clear All Caches

### Browser Cache
```
Press: Ctrl+Shift+Delete (or Cmd+Shift+Delete on Mac)
Select: All time
Check: ☑ Cookies and other site data
Check: ☑ Cached images and files
Click: Clear data
```

### WordPress Cache (if using caching plugin)
```
WordPress Admin → Plugin name (e.g., WP Super Cache)
Click: "Clear Cache" or "Purge All Caches"
```

### Hard Refresh
```
After clearing cache:
Press: Ctrl+F5 (or Cmd+Shift+R on Mac)
This forces a complete reload
```

---

## Step 2: Access the Migrator Wizard

```
1. Log into WordPress admin
2. Go to: Tools → SEOPress Migrator
3. Wait for page to fully load (watch for loading spinner)
4. You should see the 5-step wizard
```

---

## Step 3: Run the Preview (Dry Run)

This is the safest test - it shows what WOULD be migrated without making changes:

```
1. Step 1: Detection (should complete ✅)
2. Step 2: Configure - Select options (select what to migrate)
3. Step 3: Preview - Click "Run Preview" button
4. Wait for response
```

---

## Step 4: Capture the Error (IMPORTANT)

### Option A: Browser Console (Easiest)
```
1. Press: F12 (or Right-click → Inspect)
2. Click: Console tab
3. Click: "Run Preview" button
4. Look for red error message
5. Screenshot or copy the entire error text
```

**What you're looking for**:
```
Error: {
  error: "Migration failed: [SPECIFIC MESSAGE HERE]",
  file: "path/to/file.php",
  line: 123
}
```

### Option B: WordPress Debug Log
```
1. Connect via FTP or File Manager
2. Navigate to: /wp-content/debug.log
3. Open the file (last 20-30 lines)
4. Look for lines with: "SPM Migration Error:"
5. Copy the relevant lines
```

### Option C: Server Error Log
```
Contact your hosting provider's support and ask for:
- PHP error logs for today
- Any 500 errors from the last hour
```

---

## Step 5: Report Back With This Information

After clicking "Run Preview", provide:

1. **The exact error message** (from console or debug.log)
2. **Which step failed**: Preview or Migrate?
3. **What did you select** in Step 2 (meta, settings, redirects)?
4. **Any file/line numbers** mentioned in the error
5. **Full browser console output** (screenshot is fine)

**Example of good report**:
```
I clicked "Run Preview" in Step 3 after selecting:
✓ Metadata (meta)
✓ Settings (settings)
✓ Redirects (redirects)

Error from browser console:
{
  error: "Migration failed: Call to undefined method batch_map_posts()",
  file: "/path/to/src/Map/MetaMapper.php",
  line: 234
}

Debug.log shows:
[error-timestamp] SPM Migration Meta Error: Call to undefined method batch_map_posts()
```

---

## What Each Error Might Mean

### "Call to undefined method"
- ❌ A method doesn't exist in a class
- ✅ Solution: Need to implement the missing method

### "Class not found"
- ❌ A mapper class doesn't exist or autoloader issue
- ✅ Solution: Check namespace or clear autoloader cache

### "Call to undefined function"
- ❌ A function doesn't exist
- ✅ Solution: Need to implement the missing function

### "Property of non-object"
- ❌ Trying to use property on null/non-object
- ✅ Solution: Need null checks in the code

### "Undefined array key"
- ❌ Accessing array index that doesn't exist
- ✅ Solution: Add null coalescing (??) checks

---

## How the Error Handling Works

The code now catches errors at multiple levels:

```
1. Outer try-catch → Catches ANY error and returns it with file/line
2. Meta try-catch → Catches meta-specific errors
3. Settings try-catch → Catches settings-specific errors
4. Redirects try-catch → Catches redirect-specific errors
```

This means:
- ✅ You'll get a specific error message, not just "500 error"
- ✅ You'll know which section failed (meta, settings, or redirects)
- ✅ You'll get the exact file and line number
- ✅ Errors are logged to debug.log for audit trail

---

## Troubleshooting Checklist

If you don't see an error message:

- [ ] Did browser console open? (F12)
- [ ] Did you click "Run Preview" button?
- [ ] Is the page fully loaded? (check for spinners)
- [ ] Is there any error in browser console? (check for red text)
- [ ] Did you hard refresh after clearing cache? (Ctrl+F5)
- [ ] Is JavaScript enabled in browser?
- [ ] Does debug.log exist? (/wp-content/debug.log)

---

## After You Report the Error

Once you provide the specific error:

1. I'll identify exactly which method/function is missing
2. I'll implement or fix it
3. You'll test again
4. We iterate until migration works ✅

---

## Expected Timeline

- **Preview Error** (if any): Can usually be fixed in minutes
- **Migration Testing**: After preview works, we test actual migration
- **Full Testing**: Test on a staging copy of your site first
- **Live Migration**: Only after staging is successful

---

## Important Notes

⚠️ **DO NOT** click "Start Migration" yet
- ✅ Click "Run Preview" first
- ✅ Once preview works, then try migration
- ✅ Do migration on staging site first

⚠️ **DO NOT** migrant production data until we verify it works

✅ **DO** take screenshots of any errors

✅ **DO** clear cache between each test

✅ **DO** wait for full page load before clicking buttons

---

## Questions?

If you're unsure about anything:

1. Check this document again
2. Look at your browser console (F12)
3. Check WordPress debug.log
4. Report what you see with as much detail as possible

---

**Current Code Status**:
- ✅ Nonce validation fixed
- ✅ SEOPress detection improved
- ✅ Error handling added
- ⏳ Waiting for your test results to proceed

**Proceed with Step 1: Clear All Caches** ⬆️
