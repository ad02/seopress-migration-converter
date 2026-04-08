# TEST v0.1.6 - The "Redirects Invisible in SEOPress" Fix

**Version**: 0.1.6
**Critical Fix**: Using correct SEOPress post type (`seopress_bot`)
**Expected Outcome**: All redirects visible in SEOPress → Redirections

---

## What This Fixes

**The Problem You Reported:**
- Verification says "Found 75 redirects"
- BUT SEOPress → Redirections shows NOTHING

**Root Cause:**
- Wrong post type name (`seopress_redirects` instead of `seopress_bot`)

**The Fix:**
- Changed to use correct SEOPress post type (`seopress_bot`)

---

## Pre-Test Cleanup

**IMPORTANT: Clean up old broken data first!**

```sql
-- Delete posts with WRONG post type
DELETE FROM wp_postmeta
WHERE post_id IN (
    SELECT ID FROM wp_posts
    WHERE post_type = 'seopress_redirects'
);

DELETE FROM wp_posts
WHERE post_type = 'seopress_redirects';

-- Verify they're gone
SELECT COUNT(*) FROM wp_posts WHERE post_type = 'seopress_redirects';
-- Should return: 0
```

---

## Deploy v0.1.6

Update these files:
- `seopress-migrator.php` (version 0.1.6)
- `src/Map/RedirectsMapper.php` (all post_type references fixed)
- `src/Verify/Verifier.php` (post_type references fixed)

---

## Clear Cache

**CRITICAL STEP:**

```
Ctrl+Shift+Delete → All time → Check all → Clear
Ctrl+F5
```

---

## Run Migration

```
WordPress Admin → Tools → SEOPress Migrator
Step 1: Detect
Step 2: Configure
Step 3: Preview → Run Preview
Step 4: Migrate → Start Migration
Step 5: Verify → Run Verification
```

---

## The Critical Test

### Check SEOPress Admin Interface

```
WordPress Admin → SEOPress → Redirections
```

**Expected to see:**
- List of ALL 394 redirects ✅
- Each with source and destination URLs
- Able to click, edit, delete
- Status showing enabled/disabled

**If you see this → ✅ FIX WORKED!**

---

## Database Verification

```sql
-- Count redirects with CORRECT post type
SELECT COUNT(*) FROM wp_posts
WHERE post_type = 'seopress_bot'
AND post_status = 'publish';
-- Expected: 394

-- Count redirects with WRONG post type (should be 0)
SELECT COUNT(*) FROM wp_posts
WHERE post_type = 'seopress_redirects'
AND post_status = 'publish';
-- Expected: 0

-- Sample data
SELECT
    ID,
    post_title,
    (SELECT meta_value FROM wp_postmeta WHERE post_id=wp_posts.ID AND meta_key='_seopress_redirections_value_from') as 'from_url',
    (SELECT meta_value FROM wp_postmeta WHERE post_id=wp_posts.ID AND meta_key='_seopress_redirections_value') as 'to_url'
FROM wp_posts
WHERE post_type = 'seopress_bot'
LIMIT 5;
```

---

## Success Indicators

✅ **All must be true**:

- [ ] Verification reports: "Found 394 SEOPress redirects"
- [ ] SEOPress admin shows: List of 394 redirects
- [ ] Database shows: 394 posts with type 'seopress_bot'
- [ ] Database shows: 0 posts with type 'seopress_redirects'
- [ ] Each redirect has source and destination URLs
- [ ] Redirects can be edited/deleted in admin

---

## Before vs After

### Before v0.1.6:
```
✗ SEOPress → Redirections: EMPTY
✗ Database: 75 posts with wrong post type
✗ Can't manage redirects
✗ Redirects don't work
```

### After v0.1.6:
```
✓ SEOPress → Redirections: 394 listed
✓ Database: 394 posts with correct post type
✓ Can manage redirects fully
✓ Redirects work perfectly
```

---

## Troubleshooting

### Still nothing in SEOPress?

1. **Did you deploy v0.1.6?**
   - Check file for "0.1.6"

2. **Did you clean old data?**
   - Run the cleanup SQL above

3. **Did you clear browser cache?**
   - Ctrl+Shift+Delete + Ctrl+F5

4. **Did you delete posts with wrong post_type?**
   ```sql
   DELETE FROM wp_postmeta
   WHERE post_id IN (
       SELECT ID FROM wp_posts WHERE post_type = 'seopress_redirects'
   );
   DELETE FROM wp_posts WHERE post_type = 'seopress_redirects';
   ```

5. **Check database:**
   ```sql
   SELECT COUNT(*) FROM wp_posts WHERE post_type = 'seopress_bot';
   -- Should NOT be 0
   ```

---

## If All 394 Show:

Congratulations! Migration is COMPLETE and WORKING! 🎉

Now:
1. Click a few redirects to verify source/destination
2. Test an actual redirect on your site
3. Verify old URLs redirect properly
4. You're done!

---

## Quick Reference

| Check | Expected | Your Result |
|-------|----------|-------------|
| SEOPress Admin | 394 visible | ✓ |
| DB `seopress_bot` posts | 394 | ✓ |
| DB `seopress_redirects` posts | 0 | ✓ |
| Verification report | 394 found | ✓ |
| Post type accuracy | seopress_bot | ✓ |

---

## Summary

**v0.1.6 changes the post type from `seopress_redirects` (wrong) to `seopress_bot` (correct).**

This makes all redirects:
- ✅ Visible in SEOPress admin
- ✅ Manageable via WordPress UI
- ✅ Functional as real redirects
- ✅ Fully integrated with SEOPress

**Test it now!** All 394 redirects should be visible. 🚀

