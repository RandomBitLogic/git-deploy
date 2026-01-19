# Installation Guide

This guide provides detailed instructions for installing Git Deploy on your Cloudways server.

## Table of Contents

1. [Prerequisites](#prerequisites)
2. [Step 1: Create GitHub OAuth App](#step-1-create-github-oauth-app)
3. [Step 2: Upload Files to Server](#step-2-upload-files-to-server)
4. [Step 3: Configure Web Server](#step-3-configure-web-server)
5. [Step 4: Run Initial Setup](#step-4-run-initial-setup)
6. [Step 5: Connect GitHub](#step-5-connect-github)
7. [Alternative Installation Methods](#alternative-installation-methods)
8. [Upgrading](#upgrading)
9. [Uninstalling](#uninstalling)

---

## Prerequisites

Before installing, ensure you have:

### Server Requirements

| Requirement | Minimum | Recommended |
|-------------|---------|-------------|
| PHP Version | 7.4 | 8.0+ |
| cURL Extension | Required | Required |
| exec() Function | Enabled | Enabled |
| Git | Installed | Latest |

### Cloudways Verification

Cloudways servers meet all requirements by default. To verify:

1. **SSH into your server** or use the Cloudways terminal
2. Run these commands:

```bash
# Check PHP version
php -v

# Check if cURL is enabled
php -m | grep curl

# Check if exec is available
php -r "echo function_exists('exec') ? 'exec: OK' : 'exec: DISABLED';"

# Check Git version
git --version
```

Expected output:
```
PHP 8.1.x (cli)
curl
exec: OK
git version 2.x.x
```

---

## Step 1: Create GitHub OAuth App

### 1.1 Access GitHub Developer Settings

1. Log into your GitHub account
2. Click your profile picture → **Settings**
3. Scroll down to **Developer settings** (left sidebar)
4. Click **OAuth Apps**
5. Click **New OAuth App**

### 1.2 Fill Application Details

| Field | Value | Example |
|-------|-------|---------|
| **Application name** | Any descriptive name | `My Server Deploy` |
| **Homepage URL** | Your website URL | `https://example.com` |
| **Application description** | Optional | `Deployment tool for my server` |
| **Authorization callback URL** | **IMPORTANT**: Exact URL | `https://example.com/git-deploy/index.php?action=callback` |

> ⚠️ **Critical**: The callback URL must match exactly, including the protocol (https), domain, and path.

### 1.3 Register and Get Credentials

1. Click **Register application**
2. You'll see your **Client ID** - copy it
3. Click **Generate a new client secret**
4. Copy the **Client Secret** immediately (it won't be shown again)

### 1.4 Store Credentials Safely

Save these temporarily (you'll need them during setup):

```
Client ID: Ov23liXXXXXXXXXXXXXX
Client Secret: xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
```

---

## Step 2: Upload Files to Server

### Option A: Using SFTP (Recommended)

1. **Connect via SFTP** using credentials from Cloudways:
   - Host: Your server IP
   - Username: `master` (or application username)
   - Password: From Cloudways dashboard
   - Port: 22

2. **Navigate to your application folder**:
   ```
   /home/master/applications/YOUR_APP_NAME/public_html/
   ```

3. **Create `git-deploy` folder** and upload all files:
   ```
   public_html/
   └── git-deploy/
       ├── index.php
       ├── .htaccess
       ├── README.md
       ├── INSTALL.md
       ├── USAGE.md
       ├── SECURITY.md
       ├── TROUBLESHOOTING.md
       └── CHANGELOG.md
   ```

### Option B: Using SSH

```bash
# SSH into your server
ssh master@YOUR_SERVER_IP

# Navigate to public_html
cd /home/master/applications/YOUR_APP_NAME/public_html/

# Create directory
mkdir git-deploy

# Upload files (from your local machine)
scp -r git-deploy/* master@YOUR_SERVER_IP:/home/master/applications/YOUR_APP_NAME/public_html/git-deploy/
```

### Option C: Using Cloudways File Manager

1. Log into Cloudways dashboard
2. Go to **Applications** → Select your app
3. Click **File Manager** (or use the built-in terminal)
4. Navigate to `public_html`
5. Create `git-deploy` folder
6. Upload files

---

## Step 3: Configure Web Server

### Verify .htaccess is Active

The included `.htaccess` file protects sensitive files. Verify it's working:

```bash
# Try to access config file (should return 403 Forbidden)
curl -I https://yourdomain.com/git-deploy/.git-deploy-config.json
```

If you get a 403 error, protection is working.

### Set File Permissions

```bash
cd /home/master/applications/YOUR_APP_NAME/public_html/git-deploy/

# Set directory permissions
chmod 755 .

# Set file permissions
chmod 644 index.php
chmod 644 .htaccess
chmod 644 *.md
```

### Optional: Restrict by IP

Edit `.htaccess` to restrict access to your IP only:

```apache
# Add after existing rules
<Files "index.php">
    Order Deny,Allow
    Deny from all
    Allow from YOUR.IP.ADDRESS
</Files>
```

---

## Step 4: Run Initial Setup

### 4.1 Access Setup Page

Open your browser and navigate to:
```
https://yourdomain.com/git-deploy/
```

You should see the **Git Deploy Setup** screen.

### 4.2 Enter GitHub Credentials

1. **GitHub Client ID**: Paste the Client ID from Step 1
2. **GitHub Client Secret**: Paste the Client Secret from Step 1
3. **Admin Password**: Set a strong password (recommended)

### 4.3 Complete Setup

Click **"Complete Setup"**

The system will:
- Save your configuration to `.git-deploy-config.json`
- Set secure file permissions (600)
- Redirect you to the connection page

---

## Step 5: Connect GitHub

### 5.1 Authorize Application

1. Click **"Connect with GitHub"**
2. GitHub will ask you to authorize the application
3. Review the permissions (repository access)
4. Click **"Authorize [App Name]"**

### 5.2 Verify Connection

After authorization, you'll be redirected back with:
- ✅ "GitHub connected successfully!" message
- Your repositories will load in the dropdown

### 5.3 Initial Configuration

1. **Select Repository**: Choose from the dropdown
2. **Select Branch**: Choose default branch (main/master)
3. **Target Directory**: Click "Browse" to select deployment folder
4. Click **"Save Configuration"**

### 5.4 First Deployment

1. Click **"Initialize / Clone"** to clone the repository
2. Wait for the process to complete
3. Check the output for success message

---

## Alternative Installation Methods

### Install in Non-Public Directory

For extra security, install outside `public_html`:

```
/home/master/applications/YOUR_APP_NAME/
├── public_html/          # Your website
└── admin-tools/          # Private folder
    └── git-deploy/       # Install here
```

Then access via SSH tunnel or configure a subdomain with authentication.

### Install as Subdomain

1. Create a subdomain in Cloudways (e.g., `deploy.yourdomain.com`)
2. Upload Git Deploy to the subdomain's public folder
3. Add SSL certificate
4. Update GitHub OAuth callback URL accordingly

---

## Upgrading

### Backup First

```bash
# Backup configuration
cp /path/to/git-deploy/.git-deploy-config.json ~/backup-config.json
cp /path/to/git-deploy/.git-deploy.log ~/backup-log.txt
```

### Upgrade Steps

1. Download new version
2. Replace `index.php` and documentation files
3. Keep your `.git-deploy-config.json` (contains your settings)
4. Verify functionality

### Post-Upgrade Verification

1. Visit the admin panel
2. Check that GitHub is still connected
3. Test a pull operation

---

## Uninstalling

### Complete Removal

```bash
# Navigate to parent directory
cd /home/master/applications/YOUR_APP_NAME/public_html/

# Remove git-deploy folder and all contents
rm -rf git-deploy/
```

### Revoke GitHub Access

1. Go to GitHub → Settings → Applications → Authorized OAuth Apps
2. Find your app and click **Revoke**

### Delete OAuth App (Optional)

1. Go to GitHub → Settings → Developer settings → OAuth Apps
2. Select your app
3. Click **Delete application**

---

## Next Steps

After successful installation:

1. Read [USAGE.md](USAGE.md) for detailed usage instructions
2. Review [SECURITY.md](SECURITY.md) for security best practices
3. Bookmark [TROUBLESHOOTING.md](TROUBLESHOOTING.md) for common issues

---

## Need Help?

If you encounter issues during installation:

1. Check [TROUBLESHOOTING.md](TROUBLESHOOTING.md)
2. Verify all prerequisites are met
3. Ensure callback URL matches exactly
4. Check PHP error logs for details
