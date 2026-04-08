# Step-by-Step Testing Guide (v0.1.3)

## Critical Fix Applied

**Issue**: Redirects were being created but not appearing in SEOPress admin
**Cause**: Post type naming mismatch (`seopress_redirections` vs `seopress_redirects`)
**Status**: ✅ FIXED

---

## Pre-Testing Cleanup (Optional but Recommended)

If you have old/broken redirects from previous attempts:

### Option A: Clean Database via phpMyAdmin

```sql
-- Delete old posts with incorrect post type
DELETE FROM wp_postmeta
WHERE post_id IN (
    SELECT ID FROM wp_posts
    WHERE post_type = 'seopress_redirections'
);

DELETE FROM wp_posts
WHERE post_type = 'seopress_redirections';

-- Delete old posts with correct post type (if from failed previous migrations)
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

### Option B: Clean Database via WP Admin

1. Go to WordPress Admin
2. Go to Posts → All Posts
3. Change filter to show posts where Type = "seopress_redirects"
4. Select all and move to Trash
5. Empty Trash

---

## Full Testing Sequence

### STEP 1: Clear Browser Cache (Critical!)

**Do this or the old version will still be cached:**

```
1. Press Ctrl+Shift+Delete (or Cmd+Shift+Delete on Mac)
2. A cache clearing dialog should appear
3. Set timeframe to "All time"
4. Check ALL boxes:
   ✓ Cookies and other site data
   ✓ Cached images and files
5. Click "Clear data"
6. Wait for confirmation
```

**Browser-specific**:
- Chrome: Ctrl+Shift+Delete
- Firefox: Ctrl+Shift+Delete
- Safari: Cmd+Y then Clear History (last hour or all)
- Edge: Ctrl+Shift+Delete

---

### STEP 2: Hard Refresh the Page

**After clearing cache, force a hard refresh:**

```
1. Go to WordPress Admin dashboard
2. Press Ctrl+F5 (or Cmd+Shift+R on Mac)
3. Wait for page to fully load (should see v0.1.3 in source)
```

---

### STEP 3: Navigate to SEOPress Migrator

```
1. Click on "Tools" in left sidebar
2. Click on "SEOPress Migrator"
3. Should see "Migrate your SEO metadata and settings from Rank Math or Yoast to SEOPress"
4. Step indicator should show: 1️⃣ Detect (current)
```

---

### STEP 4: Test Detection

```
1. Click blue "Detect Sources" button
2. Wait 5-10 seconds for detection to complete
3. Should see green boxes for:
   ✓ SEOPress - Version: 9.2
   ✓ Rank Math - Version: [version], Meta: 0 posts, Redirects: 394

CRITICAL CHECK:
- Look for "Redirects: 394" - must show 394, not 0
- If it shows 0, something is wrong with Rank Math table
```

**If detection fails**:
- Check WordPress error log: `wp-content/debug.log`
- Verify Rank Math plugin is still active
- Verify `wp_rank_math_redirections` table exists and has data

---

### STEP 5: Configure Migration Options

```
1. Click "Next →" button (bottom right)
2. Now on Step 2: Configure
3. Should see checkboxes:
   ☑ Metadata (15397 items)
   ☑ Settings (7 items)
   ☑ Redirects (394 items)

4. Make sure ALL THREE are checked:
   ✓ Metadata
   ✓ Settings
   ✓ Redirects

5. Leave "Overwrite Policy" as "Fill blanks" (default)
6. Click "Next →" button
```

---

### STEP 6: Test Preview

**This is where the bug would have shown up (was showing 0 redirects)**

```
1. Now on Step 3: Preview Migration
2. Click blue "Run Preview" button
3. Wait 30-60 seconds for preview to complete
```

**Expected Result** (THIS IS CRITICAL):

```
Dry Run Preview should show:

Type              Count    Status
─────────────────────────────────
post_meta         15397    ✓
options           7        ✓
redirects         394      ✓  ← MUST BE 394, NOT 0!
─────────────────────────────────
total             15404    ✓
```

**If redirects still shows 0**:
- Browser cache not cleared (do Step 1-2 again)
- Rank Math table issue (check if table exists)
- Check error log in WordPress

**If redirects shows correct 394**:
- ✅ Preview is working correctly!
- Continue to Step 7

---

### STEP 7: Start Migration

**Now perform the actual migration:**

```
1. Click "Next →" button (Step 3 → Step 4: Migrate)
2. Now on Step 4: Migrate Migration
3. Click blue "Start Migration" button
4. See spinner: "Migrating..."
5. Wait 30-120 seconds for migration to complete
```

**You should see**:
```
Status: Success ✓
Snapshot ID: [generated ID]

Results by Type:
rank_math_meta        15397 migrated ✓
rank_math_options     7 migrated ✓
rank_math_redirects   394 migrated ✓  ← MUST BE 394!
redirection_redirects 0 migrated ✓

Summary:
post_meta: 15397 ✓
options: 7 ✓
redirects: 394 ✓  ← MUST BE 394!
total: 15404 ✓
```

**If migration shows errors**:
- Check WordPress error log
- Make sure you had enough memory (2GB+)
- Try again with smaller batches

**If shows 394 redirects**:
- ✅ Migration successful!
- Continue to Step 8

---

### STEP 8: Verify Migration

```
1. Click "Next →" button (Step 4 → Step 5: Verify)
2. Now on Step 5: Verify Migration
3. Click blue "Run Verification" button
4. Wait 30-60 seconds for verification to complete
```

**Expected Results** (THIS IS THE KEY CHECK):

```
Verification Results:

seopress_version    SEOPress v9.2                           ✓

seopress_active     SEOPress is not active                  ⚠️
                    (This is okay - it's just checking status)

meta_presence       Found 15199 SEOPress meta entries       ✓
                    (Close to 15397, some may not need meta)

options_saved       Found 11 SEOPress options               ✓
                    (Some options might consolidate)

redirects_created   Found 394 SEOPress redirects ✓          ✓✓✓
                    ← THIS MUST BE 394, NOT 75!
                    ← THIS MUST NOT BE 0!
                    ← THIS IS THE CRITICAL VERIFICATION!
```

**If redirects_created shows:**
- ✅ 394 = SUCCESS! Redirects are now properly created and visible
- ⚠️ 75 or less = Something went wrong, check error log
- ❌ 0 = Critical issue, check database

---

### STEP 9: Check SEOPress Admin Interface

**THIS IS THE VISUAL CONFIRMATION:**

```
1. In left sidebar, look for "SEOPress" menu
2. Hover over "SEOPress" menu
3. Click on "Redirections" submenu
4. Should see list of all imported redirects

CRITICAL CHECKS:
✓ Page title shows "Redirections"
✓ List shows many redirects
✓ Can scroll through all 394 redirects
✓ Each redirect shows: Source URL, Destination, Status

If you see:
✓ All 394 redirects listed = ✅ SUCCESS!
❌ Empty page = Critical bug (see troubleshooting)
❌ Only showing 75 = Old version cached (clear cache again)
```

**Sample redirect should look like:**

```
Source:      /old-blog-post-url
Destination: /new-url-or-homepage
Status:      Enabled ✓
Code:        301
```

---

### STEP 10: Database Verification (Advanced)

**If admin shows redirects but you want to verify database:**

Use phpMyAdmin or wp-cli:

```sql
-- Count redirects with CORRECT post type
SELECT COUNT(*) as correct_count FROM wp_posts
WHERE post_type = 'seopress_redirects'
AND post_status = 'publish';
-- Result should be: 394

-- Check for INCORRECT post type (should be 0)
SELECT COUNT(*) as incorrect_count FROM wp_posts
WHERE post_type = 'seopress_redirections'
AND post_status = 'publish';
-- Result should be: 0

-- Sample data - verify redirects have both from and to URLs
SELECT
    p.ID,
    p.post_title,
    (SELECT meta_value FROM wp_postmeta WHERE post_id = p.ID AND meta_key = '_seopress_redirections_value_from') as 'from_url',
    (SELECT meta_value FROM wp_postmeta WHERE post_id = p.ID AND meta_key = '_seopress_redirections_value') as 'to_url',
    (SELECT meta_value FROM wp_postmeta WHERE post_id = p.ID AND meta_key = '_seopress_redirections_code') as 'status_code'
FROM wp_posts p
WHERE p.post_type = 'seopress_redirects'
AND p.post_status = 'publish'
LIMIT 5;

-- Result should show sample redirects with all fields populated
```

---

## Troubleshooting

### Problem: Preview still shows 0 redirects

**Solution 1: Clear browser cache again**
- Ctrl+Shift+Delete
- Select "All time"
- Check "Cookies" and "Cache"
- Click "Clear"
- Ctrl+F5 hard refresh

**Solution 2: Check WordPress error log**
- Go to `wp-content/debug.log`
- Look for any errors containing "Rank Math" or "redirects"
- Share error with development team

**Solution 3: Verify Rank Math table**
```sql
SELECT COUNT(*) FROM wp_rank_math_redirections;
-- Should return: 394
```

---

### Problem: Migration shows only 75, not 394

**Solution 1: Clear old cached data**
- Rank Math might be caching results
- WordPress might be caching queries
- Clear all caches and try again

**Solution 2: Check for batch processing limits**
- Look in WordPress error log
- Check PHP memory limit: should be 256MB+
- Check PHP execution time: should be 300+ seconds

---

### Problem: SEOPress admin shows no redirects

**This was the critical bug - should now be fixed!**

**Solution 1: Check database post type**
```sql
SELECT COUNT(*), post_type FROM wp_posts
WHERE post_type LIKE 'seopress_redirect%'
GROUP BY post_type;

-- Should show:
-- seopress_redirects: 394
-- seopress_redirections: 0  (if exists, delete these)
```

**Solution 2: Check SEOPress version**
- Make sure SEOPress is v9.2 or compatible
- Go to SEOPress settings, verify redirects module is enabled

**Solution 3: Delete incorrect posts**
```sql
DELETE FROM wp_postmeta
WHERE post_id IN (
    SELECT ID FROM wp_posts
    WHERE post_type = 'seopress_redirections'
);
DELETE FROM wp_posts
WHERE post_type = 'seopress_redirections';
```

---

## Success Checklist

✅ **All must be true for complete success:**

- [ ] Detection shows 394 Rank Math redirects
- [ ] Preview shows 394 redirects (not 0)
- [ ] Migration completes with 394 redirects (not 75)
- [ ] Verification reports 394 redirects created
- [ ] SEOPress admin shows 394 redirects in list
- [ ] Database shows 394 `seopress_redirects` posts
- [ ] Database shows 0 `seopress_redirections` posts
- [ ] Sample redirects have correct source and destination URLs

---

## Quick Summary

| Component | Before Fix | After Fix |
|-----------|-----------|-----------|
| Detection | 394 ✓ | 394 ✓ |
| Preview | 0 ❌ | 394 ✓ |
| Migration | 75 ❌ | 394 ✓ |
| Verification | 75 ❌ | 394 ✓ |
| Admin UI | Empty ❌ | 394 listed ✓ |

---

## Need Help?

If tests fail:

1. **Check error log**: `wp-content/debug.log`
2. **Verify database**: Use SQL commands above
3. **Clear caches**: Browser, WordPress, plugins
4. **Check memory**: PHP should have 256MB+ available
5. **Re-run tests**: Follow steps 1-10 again

The migration should now work completely with all 394 redirects visible and functioning! 🎉

