# Quick Start Guide - v0.1.4

**Status**: ✅ Ready to Deploy and Test
**Time to Test**: 10-15 minutes
**Expected Result**: All 394 redirects migrated and visible in SEOPress

---

## Pre-Test Checklist

- [ ] Have access to WordPress admin
- [ ] Have access to phpMyAdmin or database tool
- [ ] SEOPress plugin is active
- [ ] Rank Math plugin is active (with redirects)
- [ ] PHP memory limit is 256MB+

---

## Deploy Fix (30 seconds)

**Upload/Update Plugin Files:**
- `seopress-migrator.php` (version 0.1.4)
- `src/Map/RedirectsMapper.php` (all fixes applied)
- `src/Api/Routes.php` (all fixes applied)

OR if using git:
```bash
git pull  # Get latest changes
# Verify version is 0.1.4
grep "SPM_VERSION" seopress-migrator/seopress-migrator.php
```

---

## Clear Cache (2 minutes)

### Browser Cache
```
Ctrl+Shift+Delete
→ All time
→ Check all boxes
→ Clear data

Then: Ctrl+F5
```

### WordPress Cache (if you have cache plugins)
Go to Admin Panel and clear all caches

---

## Run Migration (10 minutes)

### Navigate
```
WordPress Admin → Tools → SEOPress Migrator
```

### Step 1: Detect (1 minute)
```
Click "Detect Sources"
Should see:
✓ SEOPress v9.2
✓ Rank Math - Redirects: 394
```

### Step 2: Configure (30 seconds)
```
Click "Next"
Verify all checked:
✓ Metadata
✓ Settings
✓ Redirects
Click "Next"
```

### Step 3: Preview (2 minutes)
```
Click "Run Preview"
Should see table:
post_meta    15397 ✓
options      7     ✓
redirects    394   ✓
total        15404 ✓
Click "Next"
```

### Step 4: Migrate (5 minutes)
```
Click "Start Migration"
Wait for "Migration Complete"
Should show:
post_meta: 15397 ✓
options: 7 ✓
redirects: 394 ✓
Click "Next"
```

### Step 5: Verify (2 minutes)
```
Click "Run Verification"
Should show:
✓ seopress_version: SEOPress v9.2
✓ meta_presence: Found 15199 SEOPress meta entries
✓ options_saved: Found 11 SEOPress options
✓ redirects_created: Found 394 SEOPress redirects
```

---

## Final Verification (1 minute)

### In SEOPress Admin
```
WordPress Admin → SEOPress → Redirections
Should see: List of 394 redirects
```

### Sample Check
```
Click a redirect
Should show:
- Source: /old-url
- Destination: /new-url
- Status: Enabled/Active
- Code: 301/302
```

---

## Success Indicators

✅ **Migration successful when:**
1. Preview shows 394 redirects in table
2. Migration reports 394 redirects created
3. Verification confirms 394 redirects
4. SEOPress admin lists 394 redirects
5. Sample redirects have correct from/to URLs

---

## If Something Goes Wrong

### Preview table is empty
1. Ctrl+F5 hard refresh
2. Clear browser cache again
3. Check WordPress error log

### Preview shows 0 redirects
1. Verify Rank Math has data: `SELECT COUNT(*) FROM wp_rank_math_redirections;`
2. Check that Rank Math is active
3. Try refreshing browser

### Migration shows fewer than 394
1. Check error log for migration errors
2. Check PHP memory limit
3. Increase PHP execution time if needed

### Redirects not visible in SEOPress
1. Check database: `SELECT COUNT(*) FROM wp_posts WHERE post_type='seopress_redirects';`
2. Make sure you're in "Redirections" not "Redirects"
3. Hard refresh SEOPress page

---

## Quick Database Checks

### Count Rank Math redirects
```sql
SELECT COUNT(*) FROM wp_rank_math_redirections;
-- Expected: 394
```

### Count migrated redirects
```sql
SELECT COUNT(*) FROM wp_posts WHERE post_type='seopress_redirects' AND post_status='publish';
-- Expected: 394
```

### Check for old incorrect posts
```sql
SELECT COUNT(*) FROM wp_posts WHERE post_type='seopress_redirections';
-- Expected: 0
```

### Sample migrated redirect
```sql
SELECT p.ID, p.post_title,
  (SELECT meta_value FROM wp_postmeta WHERE post_id=p.ID AND meta_key='_seopress_redirections_value_from') as 'from',
  (SELECT meta_value FROM wp_postmeta WHERE post_id=p.ID AND meta_key='_seopress_redirections_value') as 'to'
FROM wp_posts p WHERE p.post_type='seopress_redirects' LIMIT 3;
```

---

## Support Resources

- **Full Details**: See `ALL_FIXES_SUMMARY_V0.1.4.md`
- **Step-by-Step Guide**: See `STEP_BY_STEP_TEST.md`
- **Troubleshooting**: See individual fix documents
- **Error Log**: Check `wp-content/debug.log` if issues occur

---

## Summary

**v0.1.4 includes all 8 critical fixes:**
1. Nonce validation
2. Plugin detection
3. Metadata types
4. SQL syntax
5. post_title casting
6. Preview routing
7. Post type naming
8. Preview display

**All 394 Rank Math redirects should now:**
- ✅ Show in preview
- ✅ Migrate successfully
- ✅ Be visible in SEOPress admin
- ✅ Function as working redirects

---

**You're ready! Deploy and test now.** 🚀

