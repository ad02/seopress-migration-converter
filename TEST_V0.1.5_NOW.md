# Test v0.1.5 - The "75 Redirects" Fix

**Version**: 0.1.5
**Critical Fix**: Field name mismatch causing only 75 redirects to migrate
**Expected Outcome**: All 394 redirects should migrate

---

## What This Fix Does

Fixes the bug where migration only created 75 redirects instead of all 394.

**Root cause**: Using wrong field names when extracting Rank Math redirect data.

---

## Pre-Test Steps

### Option A: Keep Existing 75 (Quick Test)
Just run migration again - should add 319 more (75 + 319 = 394 total)

### Option B: Clean Slate (Recommended)
Delete the incomplete 75 first:

```sql
-- DELETE old broken 75 redirects
DELETE FROM wp_postmeta
WHERE post_id IN (
    SELECT ID FROM wp_posts
    WHERE post_type = 'seopress_redirects'
    AND post_status = 'publish'
    AND post_date > DATE_SUB(NOW(), INTERVAL 1 DAY)
);

DELETE FROM wp_posts
WHERE post_type = 'seopress_redirects'
AND post_status = 'publish'
AND post_date > DATE_SUB(NOW(), INTERVAL 1 DAY);
```

---

## Deploy v0.1.5

Update these files:
- `seopress-migrator.php` (version 0.1.5)
- `src/Map/RedirectsMapper.php` (migrate_redirects_batch method fixed)

---

## Test Migration

### Step 1: Clear Cache
```
Ctrl+Shift+Delete → "All time" → Check all → Clear
Ctrl+F5
```

### Step 2: Run Full Migration
```
WordPress Admin → Tools → SEOPress Migrator
Step 1: Detect Sources → Click "Detect Sources"
Step 2: Configure → Click "Next"
Step 3: Preview → Click "Run Preview" (should show 394)
Step 3: Preview → Click "Next"
Step 4: Migrate → Click "Start Migration"
```

**Key Milestone - Migration Should Show:**
```
✅ post_meta: 15397
✅ options: 7
✅ redirects: 394    ← CRITICAL: Must be 394, not 75!
✅ total: 15404
```

### Step 3: Verify
```
Step 5: Verify → Click "Run Verification"
```

**Expected:**
```
✅ redirects_created: Found 394 SEOPress redirects
                     (NOT 75!)
```

### Step 4: Check SEOPress Admin
```
WordPress Admin → SEOPress → Redirections
→ Should list all 394 redirects
→ Scroll through to verify count
```

---

## Success Checklist

✅ **All must be true**:

- [ ] Preview shows 394 redirects
- [ ] Migration shows 394 redirects created
- [ ] Verification reports 394 redirects
- [ ] SEOPress admin lists 394 redirects
- [ ] Database query shows 394 posts with type 'seopress_redirects'

---

## Database Verification

After migration, verify:

```sql
-- Count total redirects created
SELECT COUNT(*) as total
FROM wp_posts
WHERE post_type = 'seopress_redirects'
AND post_status = 'publish';
-- Expected: 394

-- Check for correct post type (singular)
SELECT COUNT(*) as correct
FROM wp_posts
WHERE post_type = 'seopress_redirects'
AND post_status = 'publish';
-- Expected: 394

-- Check for old wrong post type (should be 0)
SELECT COUNT(*) as wrong_type
FROM wp_posts
WHERE post_type = 'seopress_redirections'
AND post_status = 'publish';
-- Expected: 0

-- Sample redirects with proper data
SELECT
    p.ID,
    p.post_title as 'source_in_title',
    (SELECT meta_value FROM wp_postmeta WHERE post_id=p.ID AND meta_key='_seopress_redirections_value_from') as 'from_url',
    (SELECT meta_value FROM wp_postmeta WHERE post_id=p.ID AND meta_key='_seopress_redirections_value') as 'to_url'
FROM wp_posts p
WHERE p.post_type = 'seopress_redirects'
AND p.post_status = 'publish'
LIMIT 10;
```

---

## What to Expect

### Before v0.1.5:
```
Migration Report: 75 redirects migrated ❌
Verification: Found 75 redirects ❌
SEOPress Admin: Shows 75 redirects ❌
Missing: 319 redirects
```

### After v0.1.5:
```
Migration Report: 394 redirects migrated ✅
Verification: Found 394 redirects ✅
SEOPress Admin: Shows 394 redirects ✅
Missing: 0 redirects
```

---

## Troubleshooting

### If still shows 75 or less:

1. **Did you deploy v0.1.5?**
   - Check seopress-migrator.php header
   - Should say Version: 0.1.5

2. **Did you clear cache?**
   - Ctrl+Shift+Delete → All time
   - Ctrl+F5

3. **Did you delete old 75 first?**
   - If not, try cleaning them first
   - Then run migration again

4. **Check error log**:
   ```
   wp-content/debug.log
   Look for "SPM" errors
   ```

5. **Check database**:
   ```sql
   -- See what got created
   SELECT COUNT(*) FROM wp_posts
   WHERE post_type = 'seopress_redirects';
   ```

---

## If All 394 Show:

Congratulations! Migration is working perfectly! 🎉

Now:
1. Click through all redirects in SEOPress admin
2. Spot-check a few to verify source/dest are correct
3. Test an actual redirect on your site
4. Verify old URLs now redirect to new ones

---

## Quick Reference

| Issue | Solution |
|-------|----------|
| Still 75 | Deploy v0.1.5, clear cache, re-run |
| Can't find v0.1.5 file | Make sure updated files uploaded |
| SEOPress shows nothing | Check post_type in database |
| Error during migration | Check wp-content/debug.log |

---

## Support

- **Full details**: See `FIX_75_REDIRECTS_ONLY_V0.1.5.md`
- **All fixes**: See `ALL_FIXES_SUMMARY_V0.1.4.md` (update to v0.1.5)
- **Original issue**: See `COMPLETE_FIX_SUMMARY.md`

---

## Summary

**v0.1.5 fixes the "only 75 redirects" bug** by properly handling Rank Math field names.

**Expected**: All 394 Rank Math redirects migrated and visible.

**Time to test**: 10-15 minutes

**Go test it now!** 🚀

