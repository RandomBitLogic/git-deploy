# Security Guide

This document outlines security considerations, best practices, and recommendations for using Git Deploy safely.

## Table of Contents

1. [Security Overview](#security-overview)
2. [Built-in Security Features](#built-in-security-features)
3. [Authentication Security](#authentication-security)
4. [GitHub OAuth Security](#github-oauth-security)
5. [Server Security](#server-security)
6. [Network Security](#network-security)
7. [File and Directory Security](#file-and-directory-security)
8. [Logging and Auditing](#logging-and-auditing)
9. [Security Checklist](#security-checklist)
10. [Reporting Vulnerabilities](#reporting-vulnerabilities)

---

## Security Overview

Git Deploy handles sensitive operations:
- GitHub OAuth tokens
- Repository access
- Server file system access
- Code deployment

Understanding and implementing proper security measures is crucial.

### Threat Model

| Threat | Risk Level | Mitigation |
|--------|------------|------------|
| Unauthorized access | High | Password protection, IP restriction |
| Token theft | High | Secure storage, HTTPS only |
| Path traversal | Medium | Directory restriction to /home |
| CSRF attacks | Medium | Session-based authentication |
| Brute force | Medium | Rate limiting (recommended) |

---

## Built-in Security Features

### 1. Protected Configuration Files

The `.htaccess` file blocks access to sensitive files:

```apache
# Blocks access to:
# - .git-deploy-config.json (OAuth tokens, settings)
# - .git-deploy.log (activity logs)
# - All hidden files (.*)
```

Verification:
```bash
# This should return 403 Forbidden
curl -I https://yourdomain.com/git-deploy/.git-deploy-config.json
```

### 2. Secure Token Storage

- OAuth tokens stored server-side only
- Never exposed to browser/client
- Config file permissions set to 600 (owner read/write only)

### 3. Directory Browsing Restriction

- Browser limited to `/home` directory tree
- Cannot access system directories
- Cannot traverse above `/home`

### 4. Password Hashing

- Passwords hashed using `password_hash()` with bcrypt
- Original password never stored
- Secure verification with `password_verify()`

---

## Authentication Security

### Setting a Strong Password

During setup, set a strong admin password:

**Requirements (recommended):**
- Minimum 12 characters
- Mix of uppercase and lowercase
- Include numbers
- Include special characters

**Good example:** `K9$mP2xL#nQ7vR4w`  
**Bad example:** `password123`

### Session Security

Sessions are used for authentication:

```php
// Session is started securely
session_start();

// Authentication stored in session
$_SESSION['authenticated'] = true;
```

**Recommendations:**
- Configure PHP session security in `php.ini`:
  ```ini
  session.cookie_secure = 1
  session.cookie_httponly = 1
  session.cookie_samesite = Strict
  ```

### Implementing IP Restriction

Add to `.htaccess` for IP-based access control:

```apache
<Files "index.php">
    Order Deny,Allow
    Deny from all
    # Allow your IP addresses
    Allow from 192.168.1.100
    Allow from 10.0.0.50
    # Allow IP range
    Allow from 192.168.1.0/24
</Files>
```

### Two-Factor Authentication

Git Deploy doesn't include 2FA, but you can add protection:

**Option 1: Cloudflare Access**
- Set up Cloudflare Access for the git-deploy path
- Requires authentication before reaching the app

**Option 2: HTTP Basic Auth**
Add to `.htaccess`:
```apache
AuthType Basic
AuthName "Restricted Access"
AuthUserFile /path/to/.htpasswd
Require valid-user
```

Create password file:
```bash
htpasswd -c /path/to/.htpasswd admin
```

---

## GitHub OAuth Security

### OAuth Scope

Git Deploy requests the `repo` scope:
- Read/write access to repositories
- Required for cloning private repos
- Required for fetching branches

### Token Security

**What's stored:**
- GitHub OAuth access token
- Client ID and Secret

**Protection measures:**
- Stored in config file with 600 permissions
- Protected by .htaccess
- Never logged or displayed

### Revoking Access

If you suspect token compromise:

1. **Revoke OAuth token:**
   - GitHub → Settings → Applications → Authorized OAuth Apps
   - Find the app → Click Revoke

2. **Regenerate Client Secret:**
   - GitHub → Settings → Developer settings → OAuth Apps
   - Select your app → Generate new client secret

3. **Update Git Deploy:**
   - Run setup again with new credentials

### OAuth App Settings

Recommended OAuth app configuration:

| Setting | Recommendation |
|---------|----------------|
| Callback URL | Use HTTPS only |
| Homepage URL | Your actual domain |
| Application name | Identifiable name |

---

## Server Security

### File Permissions

```bash
# Recommended permissions
chmod 755 /path/to/git-deploy/          # Directory
chmod 644 /path/to/git-deploy/index.php # Main file
chmod 644 /path/to/git-deploy/.htaccess # Apache rules
chmod 600 /path/to/git-deploy/.git-deploy-config.json # Config (auto-set)
```

### PHP Security Settings

Recommended `php.ini` or `.user.ini` settings:

```ini
# Disable dangerous functions (except exec which we need)
disable_functions = shell_exec,passthru,system,popen,proc_open

# Hide PHP version
expose_php = Off

# Limit execution time
max_execution_time = 300

# Error handling
display_errors = Off
log_errors = On
```

> **Note:** `exec()` must remain enabled for Git operations.

### Web Server Security Headers

Add to `.htaccess`:

```apache
# Security Headers
<IfModule mod_headers.c>
    Header set X-Content-Type-Options "nosniff"
    Header set X-Frame-Options "DENY"
    Header set X-XSS-Protection "1; mode=block"
    Header set Referrer-Policy "strict-origin-when-cross-origin"
    Header set Content-Security-Policy "default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'"
</IfModule>
```

---

## Network Security

### HTTPS Requirement

**Always use HTTPS.** Git Deploy handles sensitive tokens.

Force HTTPS in `.htaccess`:
```apache
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

### Cloudflare Configuration

If using Cloudflare:

1. **SSL Mode:** Full (Strict)
2. **Always Use HTTPS:** Enabled
3. **Minimum TLS Version:** 1.2
4. **Automatic HTTPS Rewrites:** Enabled

### Firewall Considerations

Ensure outbound connections are allowed:
- `api.github.com` (port 443) - API calls
- `github.com` (port 443) - OAuth and Git operations

---

## File and Directory Security

### Target Directory Considerations

When selecting deployment target:

✅ **Safe locations:**
- `/home/master/applications/app/public_html`
- `/home/master/applications/app/private`
- Any directory within your application

❌ **Never deploy to:**
- System directories
- Other users' directories
- Directories with elevated permissions

### Protecting Deployed Files

In your repository, use `.gitignore` to exclude:
```gitignore
# Environment files
.env
.env.local
config/secrets.php

# Log files
*.log
logs/

# Cache
cache/
tmp/
```

### Sensitive Files in Repos

**Never commit:**
- API keys
- Database passwords
- OAuth secrets
- Private keys

**Use instead:**
- Environment variables
- Separate config files (excluded from repo)
- Secret management systems

---

## Logging and Auditing

### Activity Log

Git Deploy logs all actions to `.git-deploy.log`:

```
2024-01-15 10:30:45 | CONNECTED | GitHub account connected
2024-01-15 10:31:20 | CONFIGURED | Repo: user/app, Branch: main
2024-01-15 10:32:00 | PULL | Success
2024-01-15 14:15:30 | CHECKOUT | Switched to branch: feature/new-ui
```

### Log Security

- Log file protected by `.htaccess`
- Contains no sensitive tokens
- Review regularly for unauthorized access

### Log Rotation

Implement log rotation to prevent disk fill:

```bash
# Add to crontab
0 0 * * 0 mv /path/to/.git-deploy.log /path/to/.git-deploy.log.old
```

### Monitoring Recommendations

1. **Set up alerts** for:
   - Multiple failed login attempts
   - Unusual deployment times
   - Deployments from unknown IPs

2. **Review logs** weekly for:
   - Unexpected activities
   - Error patterns
   - Access patterns

---

## Security Checklist

### Initial Setup

- [ ] HTTPS enabled and enforced
- [ ] Strong admin password set
- [ ] GitHub OAuth app properly configured
- [ ] Callback URL uses HTTPS

### File Security

- [ ] `.htaccess` protection verified
- [ ] Config file permissions are 600
- [ ] Sensitive files not accessible via web

### Access Control

- [ ] IP restriction implemented (if possible)
- [ ] Unnecessary access revoked
- [ ] Regular password rotation scheduled

### Monitoring

- [ ] Activity logs reviewed regularly
- [ ] GitHub OAuth permissions reviewed
- [ ] Server access logs monitored

### Maintenance

- [ ] Keep PHP updated
- [ ] Keep Git updated
- [ ] Review and update security measures quarterly

---

## Incident Response

### If You Suspect Compromise

1. **Immediate Actions:**
   ```bash
   # Disable access temporarily
   mv /path/to/git-deploy /path/to/git-deploy.disabled
   ```

2. **Revoke GitHub Access:**
   - Revoke OAuth token immediately
   - Regenerate client secret

3. **Review:**
   - Check `.git-deploy.log` for unauthorized actions
   - Review server access logs
   - Check deployed files for modifications

4. **Recovery:**
   - Change admin password
   - Re-authorize with new credentials
   - Consider IP restriction

### Reporting Security Issues

If you discover a security vulnerability:

1. **Do not** disclose publicly
2. Document the issue with:
   - Description
   - Steps to reproduce
   - Potential impact
3. Contact the maintainer directly

---

## Security Updates

Stay informed about:
- PHP security updates
- Git security updates
- GitHub OAuth changes
- General web security best practices

---

## Additional Resources

- [OWASP Web Security Guidelines](https://owasp.org/www-project-web-security-testing-guide/)
- [GitHub OAuth Documentation](https://docs.github.com/en/developers/apps/building-oauth-apps)
- [PHP Security Best Practices](https://www.php.net/manual/en/security.php)
- [Cloudways Security Features](https://www.cloudways.com/en/security.php)
