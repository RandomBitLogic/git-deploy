# Troubleshooting Guide

Solutions to common issues you may encounter with Git Deploy.

## Table of Contents

1. [Quick Diagnostics](#quick-diagnostics)
2. [Installation Issues](#installation-issues)
3. [GitHub OAuth Issues](#github-oauth-issues)
4. [Git Operation Errors](#git-operation-errors)
5. [Permission Errors](#permission-errors)
6. [Connection Issues](#connection-issues)
7. [Branch and Tag Issues](#branch-and-tag-issues)
8. [Directory Browser Issues](#directory-browser-issues)
9. [Performance Issues](#performance-issues)
10. [Getting More Help](#getting-more-help)

---

## Quick Diagnostics

### System Check Script

Create a diagnostic script to verify your setup:

```php
<?php
// diagnostic.php - Upload and run this to check your system

echo "<h2>Git Deploy Diagnostics</h2><pre>";

// PHP Version
echo "PHP Version: " . phpversion() . "\n";
echo "PHP Version OK: " . (version_compare(phpversion(), '7.4.0', '>=') ? '✅ Yes' : '❌ No') . "\n\n";

// Required Functions
echo "exec() available: " . (function_exists('exec') ? '✅ Yes' : '❌ No') . "\n";
echo "curl_init() available: " . (function_exists('curl_init') ? '✅ Yes' : '❌ No') . "\n";
echo "json_encode() available: " . (function_exists('json_encode') ? '✅ Yes' : '❌ No') . "\n\n";

// Git
exec('which git 2>&1', $gitPath);
echo "Git path: " . ($gitPath[0] ?? 'Not found') . "\n";
exec('git --version 2>&1', $gitVersion);
echo "Git version: " . ($gitVersion[0] ?? 'Not found') . "\n\n";

// Disabled Functions
$disabled = ini_get('disable_functions');
echo "Disabled functions: " . ($disabled ?: 'None') . "\n\n";

// Write Test
$testFile = __DIR__ . '/.write-test';
$canWrite = @file_put_contents($testFile, 'test');
@unlink($testFile);
echo "Directory writable: " . ($canWrite ? '✅ Yes' : '❌ No') . "\n\n";

// Config File
$configExists = file_exists(__DIR__ . '/.git-deploy-config.json');
echo "Config file exists: " . ($configExists ? '✅ Yes' : '⚠️ Not yet (run setup)') . "\n";

echo "</pre>";
?>
```

Upload this to your git-deploy folder and access it via browser.

---

## Installation Issues

### Issue: Blank Page After Setup

**Symptoms:**
- White/blank screen when accessing Git Deploy
- No error messages visible

**Solutions:**

1. **Enable error display temporarily:**
   ```php
   // Add at the top of index.php (after <?php)
   ini_set('display_errors', 1);
   error_reporting(E_ALL);
   ```

2. **Check PHP error log:**
   ```bash
   # On Cloudways
   tail -50 /home/master/applications/YOUR_APP/logs/error.log
   ```

3. **Verify PHP version:**
   ```bash
   php -v
   # Must be 7.4 or higher
   ```

### Issue: 500 Internal Server Error

**Symptoms:**
- HTTP 500 error when accessing the page

**Solutions:**

1. **Check .htaccess syntax:**
   ```bash
   # Test Apache config
   apachectl configtest
   ```

2. **Temporarily rename .htaccess:**
   ```bash
   mv .htaccess .htaccess.bak
   # Test if page loads, then restore
   mv .htaccess.bak .htaccess
   ```

3. **Check file permissions:**
   ```bash
   chmod 644 index.php
   chmod 644 .htaccess
   ```

### Issue: Setup Page Not Loading

**Symptoms:**
- File not found (404)
- Wrong content displayed

**Solutions:**

1. **Verify file location:**
   ```bash
   ls -la /home/master/applications/YOUR_APP/public_html/git-deploy/
   ```

2. **Check file exists:**
   ```bash
   cat /path/to/git-deploy/index.php | head -20
   ```

3. **Verify URL:**
   - Correct: `https://domain.com/git-deploy/`
   - Wrong: `https://domain.com/git-deploy` (missing trailing slash)

---

## GitHub OAuth Issues

### Issue: OAuth Callback Failed

**Symptoms:**
- Redirected to error page after GitHub authorization
- "OAuth failed" message

**Solutions:**

1. **Verify callback URL matches exactly:**
   
   In GitHub OAuth App settings:
   ```
   https://yourdomain.com/git-deploy/index.php?action=callback
   ```
   
   Common mistakes:
   - HTTP vs HTTPS mismatch
   - Missing `index.php`
   - Wrong domain
   - Trailing slash issues

2. **Check Client ID and Secret:**
   - Re-copy from GitHub (no extra spaces)
   - Regenerate secret if unsure

3. **Test GitHub API connectivity:**
   ```bash
   curl -I https://api.github.com
   # Should return HTTP 200
   ```

### Issue: "Bad Credentials" Error

**Symptoms:**
- API calls fail
- Repositories don't load

**Solutions:**

1. **Token may have expired or been revoked:**
   - Go to GitHub → Settings → Applications
   - Check if the app is still authorized
   - If not, disconnect and reconnect in Git Deploy

2. **Regenerate OAuth:**
   - Click "Disconnect GitHub"
   - Click "Connect with GitHub"
   - Re-authorize

### Issue: Repositories Not Loading

**Symptoms:**
- "Loading repositories..." never completes
- Dropdown shows error

**Solutions:**

1. **Check browser console:**
   - Press F12 → Console tab
   - Look for JavaScript errors

2. **Check API response:**
   - Press F12 → Network tab
   - Look for `api_repos` request
   - Check response for errors

3. **Organization permissions:**
   - During OAuth, grant access to organizations
   - Or: Organization admin needs to approve the app

### Issue: Private Repos Not Visible

**Symptoms:**
- Only public repos appear
- Private repos missing

**Solutions:**

1. **Re-authorize with correct scope:**
   - Disconnect GitHub
   - Reconnect (scope includes `repo` for private access)

2. **For organization repos:**
   - Organization must approve OAuth apps
   - Or: Admin grants access during OAuth

---

## Git Operation Errors

### Issue: "Permission Denied" During Clone/Pull

**Symptoms:**
```
fatal: could not read Username for 'https://github.com': terminal prompts disabled
```

**Solutions:**

1. **Token not in URL (automatic - shouldn't happen):**
   - Disconnect and reconnect GitHub
   - Token will be refreshed

2. **Check target directory permissions:**
   ```bash
   ls -la /path/to/target/
   # Should be writable by www-data or PHP user
   chmod -R 755 /path/to/target/
   ```

### Issue: "Not a Git Repository"

**Symptoms:**
```
fatal: not a git repository (or any of the parent directories): .git
```

**Solutions:**

1. **Initialize first:**
   - Click "Initialize / Clone" button
   - Wait for completion

2. **Verify .git folder exists:**
   ```bash
   ls -la /path/to/target/.git
   ```

### Issue: Merge Conflicts

**Symptoms:**
```
CONFLICT (content): Merge conflict in file.php
Automatic merge failed; fix conflicts and then commit the result.
```

**Solutions:**

1. **Option A - Reset to remote (loses local changes):**
   - Click "Reset to Remote" button

2. **Option B - Resolve manually via SSH:**
   ```bash
   cd /path/to/target
   git status  # See conflicted files
   git checkout --theirs .  # Accept remote version
   git add .
   git commit -m "Resolved conflicts"
   ```

3. **Option C - Abort and retry:**
   ```bash
   git merge --abort
   ```

### Issue: "Detached HEAD" State

**Symptoms:**
```
HEAD detached at abc1234
```

**Solutions:**

1. **Switch back to a branch:**
   - Use Quick Branch Switch
   - Select `main` or your working branch
   - Click "Switch & Pull"

2. **Or via SSH:**
   ```bash
   git checkout main
   ```

### Issue: Clone Timeout

**Symptoms:**
- Clone operation hangs
- Eventually times out

**Solutions:**

1. **Increase PHP timeout:**
   ```php
   // Already set in code, but verify:
   set_time_limit(300);  // 5 minutes
   ```

2. **For very large repos, clone via SSH first:**
   ```bash
   cd /path/to/target/parent
   git clone https://github.com/user/repo.git target-folder
   ```
   Then use Git Deploy for subsequent pulls.

---

## Permission Errors

### Issue: Cannot Write to Target Directory

**Symptoms:**
```
error: unable to create file xxx: Permission denied
```

**Solutions:**

1. **Check directory ownership:**
   ```bash
   ls -la /path/to/target/
   # Should be owned by master or www-data
   ```

2. **Fix permissions:**
   ```bash
   # On Cloudways
   chmod -R 755 /path/to/target/
   chown -R master:master /path/to/target/
   ```

3. **Check PHP user:**
   ```php
   echo exec('whoami');
   // Shows which user PHP runs as
   ```

### Issue: Cannot Create Config File

**Symptoms:**
- Setup fails silently
- Config not saved

**Solutions:**

1. **Make git-deploy directory writable:**
   ```bash
   chmod 755 /path/to/git-deploy/
   ```

2. **Check disk space:**
   ```bash
   df -h
   ```

---

## Connection Issues

### Issue: "Could Not Resolve Host"

**Symptoms:**
```
curl: (6) Could not resolve host: api.github.com
```

**Solutions:**

1. **Check server DNS:**
   ```bash
   nslookup api.github.com
   ping api.github.com
   ```

2. **Check outbound connectivity:**
   ```bash
   curl -I https://api.github.com
   ```

3. **Contact hosting provider** if DNS fails

### Issue: SSL Certificate Errors

**Symptoms:**
```
SSL certificate problem: unable to get local issuer certificate
```

**Solutions:**

1. **Update CA certificates:**
   ```bash
   # On Ubuntu/Debian
   sudo apt-get update
   sudo apt-get install ca-certificates
   ```

2. **Check certificate bundle in PHP:**
   ```php
   echo ini_get('curl.cainfo');
   echo ini_get('openssl.cafile');
   ```

---

## Branch and Tag Issues

### Issue: New Branches Not Appearing

**Symptoms:**
- Recently pushed branch not in dropdown
- Tag not visible

**Solutions:**

1. **Click Refresh button:**
   - Located next to branch dropdown
   - Fetches latest from GitHub API

2. **Check branch exists on GitHub:**
   - Visit repository on GitHub
   - Verify branch/tag exists

3. **API rate limiting:**
   - GitHub limits API calls
   - Wait a few minutes and retry

### Issue: Branch Checkout Fails

**Symptoms:**
```
error: pathspec 'branch-name' did not match any file(s) known to git
```

**Solutions:**

1. **Fetch first:**
   - Click "Fetch All" before checkout
   
2. **Branch may be deleted:**
   - Check if branch still exists on GitHub
   - Click Refresh to update list

---

## Directory Browser Issues

### Issue: Directory Browser Empty

**Symptoms:**
- No folders shown
- "No subdirectories" message

**Solutions:**

1. **Directory might be empty:**
   - This is normal for empty directories
   - You can still select it

2. **Permission issue:**
   - PHP cannot read directory
   - Check permissions

### Issue: Cannot Navigate Above /home

**Symptoms:**
- "Access restricted" error

**Solutions:**

This is **intentional security**:
- Browser restricted to `/home` tree
- Cannot access system directories
- If you need a different location, type path manually

### Issue: Directory Shows as Read-Only

**Symptoms:**
- Red "Read-only" badge
- Cannot deploy there

**Solutions:**

1. **Fix permissions:**
   ```bash
   chmod 755 /path/to/directory
   ```

2. **Check ownership:**
   ```bash
   chown master:master /path/to/directory
   ```

---

## Performance Issues

### Issue: Slow Page Load

**Symptoms:**
- Dashboard takes long to load
- API calls slow

**Solutions:**

1. **Reduce repository count:**
   - GitHub API fetches 100 repos max
   - Archive unused repos

2. **Check server resources:**
   - CPU/Memory usage
   - Network latency to GitHub

### Issue: Pull Takes Too Long

**Symptoms:**
- Pull operation very slow
- Timeout errors

**Solutions:**

1. **Large binary files:**
   - Consider Git LFS
   - Exclude large files from repo

2. **Shallow clone option (manual):**
   ```bash
   git clone --depth 1 https://github.com/user/repo.git
   ```

3. **Network speed:**
   - Check server bandwidth
   - Try during off-peak hours

---

## Getting More Help

### Collect Debug Information

When seeking help, gather:

1. **PHP version and settings:**
   ```bash
   php -v
   php -m | grep -E "curl|json"
   ```

2. **Git version:**
   ```bash
   git --version
   ```

3. **Error messages:**
   - Full error text from output panel
   - PHP error log entries
   - Browser console errors (F12)

4. **Server details:**
   - Cloudways application type (PHP, Laravel, etc.)
   - Server location
   - PHP version setting in Cloudways

### Log Files to Check

```bash
# PHP/Application errors
/home/master/applications/YOUR_APP/logs/error.log

# Apache access log
/home/master/applications/YOUR_APP/logs/access.log

# Git Deploy activity log
/path/to/git-deploy/.git-deploy.log
```

### Common Log Entries

```bash
# View recent errors
tail -100 /path/to/error.log | grep -i "git-deploy\|fatal\|error"

# View Git Deploy activity
cat /path/to/git-deploy/.git-deploy.log
```

### Still Stuck?

1. Re-read relevant documentation section
2. Try the solution on a test environment first
3. Check if issue is reproducible
4. Search for similar issues online
5. Reach out with detailed debug information
