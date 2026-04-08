# Testing Checklist - Redirect Migration Fix

## Quick Test Steps

### 1. Clear Browser Cache
```
Ctrl+Shift+Delete (or Cmd+Shift+Delete on Mac)
→ Select "All time"
→ Check "Cookies and other site data" and "Cached images and files"
→ Click "Clear data"
```

### 2. Hard Refresh
```
Ctrl+F5 (or Cmd+Shift+R on Mac)
```

### 3. Test Detection
```
Navigate to: WordPress Admin → Tools → SEOPress Migrator
Click "Detect Sources"
Verify: Rank Math shows "Redirects: 394"
```

### 4. Test Preview
```
Step 2: Click "Next"
Verify: All checkboxes are checked (meta, settings, redirects)
Click "Next"
Step 3: Click "Run Preview"

EXPECTED RESULT:
✓ post_meta: 15397
✓ options: 7
✓ redirects: 394    ← SHOULD BE 394, NOT 0
✓ total: 15404
```

**If preview still shows 0:**
- Hard refresh again (Ctrl+F5)
- Check browser console (F12) for errors
- Check WordPress error log

### 5. Test Migration
```
Step 4: Click "Start Migration"
⏳ Wait 30-60 seconds for completion

EXPECTED RESULT:
✓ Shows "Migration Complete"
✓ post_meta: 15397
✓ options: 7
✓ redirects: 394    ← SHOULD BE 394, NOT 75
✓ total: 15404
```

### 6. Test Verification
```
Step 5: Click "Run Verification"

EXPECTED RESULT:
✓ seopress_version: SEOPress v9.2
✓ meta_presence: Found 15199 SEOPress meta entries
✓ options_saved: Found 11 SEOPress options
✓ redirects_created: Found 394 SEOPress redirects ← SHOULD BE 394, NOT 75
```

### 7. Verify in SEOPress Admin
```
WordPress Admin → SEOPress → Redirections
→ Should see all 394 redirects listed
→ Check a few to verify source and destination are correct
```

---

## Troubleshooting

| Symptom | Solution |
|---------|----------|
| Preview still shows 0 | Hard refresh (Ctrl+F5), check console errors |
| Migration shows 75 not 394 | Old data cached, delete plugin and reinstall |
| SEOPress shows empty | Check that SEOPress is activated |
| 500 error on preview | Check WordPress error log |

---

## Success Criteria

✅ All 4 criteria must be true for complete success:

1. **Detection** shows 394 Rank Math redirects
2. **Preview** shows 394 redirects to migrate
3. **Migration** creates 394 redirects (not 75)
4. **Verification** confirms 394 redirects in SEOPress

---

## Database Verification (Advanced)

If you want to verify in the database directly:

```sql
-- Count Rank Math redirects
SELECT COUNT(*) FROM wp_rank_math_redirections;
-- Should return: 394

-- Count migrated SEOPress redirects
SELECT COUNT(*) FROM wp_posts WHERE post_type = 'seopress_redirections';
-- Should return: 394
```

---

## What Changed

**Version 0.1.2** fixes:
1. SQL query syntax for table names
2. Preview endpoint routing (dry_run flag)
3. Type safety for post titles

These fixes allow the preview to correctly count all 394 redirects and the migration to properly create all of them in SEOPress.

