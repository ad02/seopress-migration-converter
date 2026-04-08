# Troubleshooting: 403 Forbidden Error on API Endpoints

**Issue**: "Detection failed" or API returns 403 Forbidden error

**Root Causes**: Multiple factors can cause 403 errors on WordPress REST API endpoints

---

## Quick Fixes (Try These First)

### 1. Clear Cache and Reload
```
1. Hard refresh browser: Ctrl+Shift+Delete (or Cmd+Shift+Delete on Mac)
2. Clear browser cache completely
3. Reload WordPress admin page
4. Try "Detect Sources" again
```

### 2. Check Admin Permissions
```
1. Verify you are logged in as admin (manage_options capability)
2. Check user role: WordPress Admin → Users → Your User
3. If not admin, ask site admin to grant permission
4. Try logging out and back in
```

### 3. Check Plugin Activation
```
1. Go to Plugins → Installed Plugins
2. Find "SEOpress Migrator"
3. Ensure it says "Deactivate" (meaning it's active)
4. If not active, click "Activate"
5. If already active, deactivate then reactivate
```

### 4. Disable Cache Plugins
Cache plugins can interfere with nonce validation:
```
1. Deactivate any caching plugins:
   - WP Fastest Cache
   - W3 Total Cache
   - WP Super Cache
   - LiteSpeed Cache
   - etc.
2. Clear all cache
3. Try again
```

---

## Diagnostic Checks

### Check 1: Open Browser Console
```
1. Press F12 (or right-click → Inspect)
2. Go to "Console" tab
3. Look for red errors
4. Note the exact error message
```

### Check 2: Check JavaScript Configuration
In browser console, run:
```javascript
console.log(spmConfig);
console.log(spmConfig.nonce);
console.log(spmConfig.restUrl);
```

**Expected output**:
```javascript
{
  restUrl: "https://yoursite.com/wp-json/spm/v1/",
  nonce: "a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5",
  i18n: {...}
}
```

**If undefined**: Plugin assets not loading → See "Fix: Plugin Assets Not Loading"

### Check 3: Test API Endpoint Directly
In browser console, run:
```javascript
fetch('https://yoursite.com/wp-json/spm/v1/detect', {
  method: 'GET',
  headers: {
    'X-WP-Nonce': spmConfig.nonce,
  },
  credentials: 'include'
})
.then(r => r.json())
.then(d => console.log('Success:', d))
.catch(e => console.error('Error:', e));
```

**Expected**: Shows detection results or specific error message

### Check 4: Verify REST API is Enabled
In browser console:
```javascript
fetch('/wp-json/')
  .then(r => r.json())
  .then(d => console.log('REST API OK:', d))
  .catch(e => console.error('REST API blocked:', e));
```

**Expected**: Shows WordPress and available endpoints

---

## Common Issues & Fixes

### Issue 1: "Invalid nonce" Error

**Cause**: Nonce has expired or is invalid

**Fixes**:
```
1. Hard refresh the page (Ctrl+Shift+F5)
2. Check if page was open for a long time (nonces expire)
3. Ensure cookies are enabled in browser
4. Try in incognito/private window
```

### Issue 2: Permission Denied (403)

**Cause**: User doesn't have admin rights

**Fixes**:
```
1. Verify you're logged in as admin:
   - Go to Users in WordPress admin
   - Check your role is "Administrator"

2. If not admin:
   - Ask site admin to grant "manage_options" capability
   - Or add your user to Administrators role

3. If you are admin:
   - Check if a security plugin is blocking access
   - Temporarily disable security plugins
```

### Issue 3: "API endpoint not found" (404)

**Cause**: Plugin not properly activated or REST routes not registered

**Fixes**:
```
1. Verify plugin is active:
   - Plugins → Installed Plugins → SEOpress Migrator
   - Should show "Deactivate" button

2. Re-register REST routes:
   - Deactivate plugin
   - Wait 5 seconds
   - Activate plugin
   - Test again

3. Check if REST API is accessible:
   - Visit: https://yoursite.com/wp-json/
   - Should show WordPress REST API info
   - If blocked: Check .htaccess or nginx config
```

### Issue 4: Mixed Content Error (HTTPS/HTTP)

**Cause**: Trying to access HTTP endpoint from HTTPS page or vice versa

**Fixes**:
```
1. Ensure all URLs match (both HTTPS or both HTTP)
2. Update WordPress URL:
   - Settings → General
   - Both URLs should be HTTPS (recommended)
   - Save changes

3. Update .htaccess if needed:
   - Force HTTPS redirect
   - Clear cache after changes
```

### Issue 5: CORS Error

**Cause**: Cross-Origin Request blocked

**Fixes**:
```
This shouldn't happen on same-domain requests, but if you see:
"Access-Control-Allow-Origin"

1. Check browser console details
2. Ensure you're on the actual site domain
3. Not accessing via different subdomain
4. Check if security headers are correct
```

### Issue 6: Security Plugin Blocking

**Cause**: Wordfence, iThemes Security, etc. blocking API

**Fixes**:
```
1. Temporarily disable security plugin:
   - Plugins → Installed Plugins
   - Find security plugin
   - Click "Deactivate"
   - Test migration wizard
   - Reactivate plugin

2. If it works when disabled:
   - Go to security plugin settings
   - Find "REST API" settings
   - Add `/spm/` to whitelist
   - Or allow WordPress core REST endpoints

3. Common settings:
   - Wordfence: Security → Firewall → API Security
   - iThemes Security: Settings → Advanced → REST API
   - Sucuri: WAF → Whitelisting
```

### Issue 7: Server Configuration Issues

**Cause**: Web server blocking REST API or specific headers

**Fixes**:

**For Apache (.htaccess)**:
```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteBase /

    # Allow REST API
    RewriteRule ^wp-json(/.*)?$ - [L]
    RewriteRule ^index\.php$ - [L]
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule . /index.php [L]
</IfModule>
```

**For Nginx**:
```nginx
location /wp-json/ {
    try_files $uri $uri/ /index.php?$args;
}
```

---

## Debug Mode

### Enable WordPress Debug Logging

Add to `wp-config.php`:
```php
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
define( 'SCRIPT_DEBUG', true );
```

Check error log:
```
/wp-content/debug.log
```

Look for messages like:
```
[error-date] Failed nonce verification
[error-date] Permission denied for user
[error-date] REST API error
```

### Enable REST API Debug

Add to your plugin or functions.php temporarily:
```php
add_filter( 'rest_authentication_errors', function( $result ) {
    if ( ! empty( $result ) ) {
        error_log( 'REST Auth Error: ' . print_r( $result, true ) );
    }
    return $result;
});
```

### Check Server Headers

In browser DevTools → Network tab:
1. Click the "Detect Sources" button
2. Look for the failed `detect` request
3. Check Response Headers for:
   - `X-WP-Nonce` (should not be in response)
   - `Content-Type: application/json`
   - `Allow: GET`

---

## Testing with curl

If you have SSH access:

```bash
# Get nonce value from a logged-in session
# (This is complex; usually only for advanced troubleshooting)

# Test if REST API responds
curl -X GET "https://yoursite.com/wp-json/wp/v2/posts" \
  -H "Content-Type: application/json"

# If this works, REST API is enabled
```

---

## Still Not Working?

### Gather Diagnostic Info

Before asking for help, collect:

1. **Browser console screenshot** (F12 → Console)
2. **WordPress version**: Settings → General (bottom)
3. **PHP version**: Your hosting control panel
4. **Active plugins**: Plugins → Installed Plugins (list of active ones)
5. **Server type**: Apache or Nginx (ask hosting)
6. **WordPress debug.log** (if available)

### Create Support Ticket

Include:
```
Site URL: [your site]
WordPress Version:
PHP Version:
Active Plugins:
Error message from console:
Steps to reproduce:
```

---

## Prevention Tips

To avoid 403 errors in the future:

1. ✅ Keep WordPress updated
2. ✅ Keep plugins updated
3. ✅ Use security plugins with REST API whitelist
4. ✅ Monitor error logs regularly
5. ✅ Test after major plugin updates
6. ✅ Keep backup of working config

---

## Related Documentation

- [WordPress REST API Docs](https://developer.wordpress.org/rest-api/)
- [Nonce Documentation](https://developer.wordpress.org/plugins/security/nonces/)
- [WordPress Security](https://wordpress.org/support/article/hardening-wordpress/)

---

## Quick Reference

| Issue | Likely Cause | Quick Fix |
|-------|--------------|-----------|
| 403 Forbidden | Permission/Nonce | Refresh, login as admin, clear cache |
| 404 Not Found | Plugin not active | Activate plugin, flush permalinks |
| CORS Error | Cross-domain | Check domain/subdomain match |
| Mixed Content | HTTP/HTTPS mismatch | Use HTTPS everywhere |
| Black Screen | Syntax error | Check error logs, disable caching |

---

**Last Updated**: October 29, 2024

**Plugin Version**: 1.0.0+

**Applies To**: WordPress 5.5+ with REST API enabled
