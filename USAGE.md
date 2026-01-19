# Usage Guide

Complete guide to using Git Deploy for managing your deployments.

## Table of Contents

1. [Dashboard Overview](#dashboard-overview)
2. [Repository Configuration](#repository-configuration)
3. [Branch Management](#branch-management)
4. [Directory Selection](#directory-selection)
5. [Deployment Operations](#deployment-operations)
6. [Quick Branch Switch](#quick-branch-switch)
7. [Viewing Status and Logs](#viewing-status-and-logs)
8. [Common Workflows](#common-workflows)
9. [Tips and Best Practices](#tips-and-best-practices)

---

## Dashboard Overview

After logging in, you'll see the main dashboard with these sections:

```
┌─────────────────────────────────────────────────────────┐
│ 🚀 Git Deploy                           ● Connected     │
├─────────────────────────────────────────────────────────┤
│ 📁 Repository Settings                                  │
│   Current configuration display                         │
│   Repository/Branch/Target selectors                    │
├─────────────────────────────────────────────────────────┤
│ ⚡ Quick Branch Switch                                  │
│   Fast branch switching with one click                  │
├─────────────────────────────────────────────────────────┤
│ 🚀 Deploy Actions                                       │
│   Git operation buttons                                 │
├─────────────────────────────────────────────────────────┤
│ Output                                                  │
│   Command results display                               │
└─────────────────────────────────────────────────────────┘
```

### Status Indicator

| Status | Meaning |
|--------|---------|
| ● Connected | GitHub OAuth active, ready to deploy |
| ● Disconnected | Need to reconnect GitHub |

---

## Repository Configuration

### Selecting a Repository

1. Click the **Repository** dropdown
2. Your GitHub repositories are listed (sorted by last updated)
3. Private repos show a 🔒 icon
4. Select the repository you want to deploy

> **Note**: Only repositories you have access to will appear. For organization repos, ensure you've granted OAuth access to the organization.

### Repository Not Listed?

If your repository doesn't appear:

1. Check if it's in an organization you haven't authorized
2. During GitHub OAuth, click "Grant" next to the organization
3. Or: Disconnect and reconnect GitHub to re-authorize

---

## Branch Management

### Selecting a Branch

1. Click the **Branches** tab (default)
2. Select a branch from the dropdown
3. The dropdown shows all remote branches

### Selecting a Tag

1. Click the **Tags** tab
2. Select a tag from the dropdown
3. Tags are useful for deploying specific releases

### Refreshing Branches

When new branches are pushed to GitHub:

1. Click the **🔄 Refresh** button
2. Wait for the loading to complete
3. New branches will appear in the dropdown
4. The count updates: "15 branches, 3 tags available"

### Understanding the Count

```
15 branches, 3 tags available
```

This shows:
- Total branches fetched from GitHub API
- Total tags available for deployment

---

## Directory Selection

### Using the Directory Browser

1. Click **📂 Browse** next to the Target Directory field
2. A modal opens showing server directories
3. Navigate by clicking folder names
4. Use **⬆ Up** to go to parent directory

### Directory Browser Features

| Badge | Meaning |
|-------|---------|
| **Git** | Directory already contains a `.git` folder |
| **Read-only** | Directory is not writable (can't deploy here) |

### Navigation

```
┌────────────────────────────────────────────────────┐
│ [⬆ Up] /home/master/applications/myapp             │
├────────────────────────────────────────────────────┤
│ 📁 public_html                              [Git]  │  ← Click to enter
│ 📁 private_html                                    │
│ 📁 logs                               [Read-only]  │
│ 📁 tmp                                             │
└────────────────────────────────────────────────────┘
```

### Selecting a Directory

1. Navigate to your desired directory
2. Click **"Select This Folder"**
3. The path is inserted into the Target Directory field
4. Click **"Save Configuration"** to confirm

### Manual Path Entry

You can also type the path directly:

```
/home/master/applications/myapp/public_html
```

> **Security Note**: Directory browser is restricted to `/home` for security.

---

## Deployment Operations

### Available Actions

| Button | Action | When to Use |
|--------|--------|-------------|
| **Status** | Show git status | Check for uncommitted changes |
| **Recent Commits** | Show last 15 commits | Review deployment history |
| **Fetch All** | Fetch from all remotes | Get latest refs without merging |
| **Pull Latest** | Pull current branch | Deploy latest changes |
| **Initialize / Clone** | Clone or init repo | First-time setup |
| **Reset to Remote** | Hard reset | Discard all local changes |

### Initialize / Clone

Use this for **first-time setup**:

1. Click **"Initialize / Clone"**
2. Wait for the clone to complete (may take time for large repos)
3. Check output for success message

What it does:
- Creates target directory if needed
- Clones repository if not exists
- Updates remote URL if already initialized
- Fetches all branches

### Pull Latest

The primary deployment action:

1. Click **"⬇ Pull Latest"**
2. Wait for completion
3. Check output for changes

Output examples:
```
# Success - changes pulled
Updating a1b2c3d..e4f5g6h
Fast-forward
 index.php | 10 +++++-----
 1 file changed, 5 insertions(+), 5 deletions(-)

# Already up to date
Already up to date.

# Conflict (needs resolution)
CONFLICT (content): Merge conflict in index.php
```

### Fetch All

Fetches without merging:

1. Click **"Fetch All"**
2. Updates all remote-tracking branches
3. Use before switching branches

### Reset to Remote

⚠️ **Destructive Operation**

1. Confirmation prompt appears
2. Click OK to proceed
3. All local changes are **permanently lost**

Use when:
- Local files are corrupted
- You want to match remote exactly
- Resolving complex merge conflicts

---

## Quick Branch Switch

### Purpose

Quickly switch branches AND pull in one action. Perfect for:
- Deploying a feature branch for testing
- Switching between staging/production
- Deploying a specific release tag

### How to Use

1. Select branch/tag from the **Quick Branch Switch** dropdown
2. Branches and tags are grouped separately
3. Click **"⬇ Switch & Pull"**
4. Confirm the action
5. Wait for completion

### What Happens

1. Fetches all remote changes
2. Checks out the selected branch/tag
3. Pulls latest changes
4. Updates the "Current Branch" display

### Dropdown Organization

```
┌─────────────────────────────────┐
│ Branches                        │
│   main                          │
│   develop                       │
│   feature/new-login             │
│   feature/payment-gateway       │
│ Tags                            │
│   🏷 v1.0.0                     │
│   🏷 v1.1.0                     │
│   🏷 v2.0.0-beta                │
└─────────────────────────────────┘
```

---

## Viewing Status and Logs

### Git Status

Shows the current state of your working directory:

```
On branch main
Your branch is up to date with 'origin/main'.

nothing to commit, working tree clean
```

Or with changes:
```
On branch main
Changes not staged for commit:
  modified:   config.php

Untracked files:
  debug.log
```

### Recent Commits

Shows the last 15 commits:

```
e4f5g6h Deploy payment integration
a1b2c3d Fix header styling
9876543 Update dependencies
...
```

### Output Panel

All command results appear in the output panel at the bottom:
- Green text = Success
- Red text = Error or warning
- Scrollable for long output

---

## Common Workflows

### Workflow 1: Daily Deployment

```
1. Open Git Deploy dashboard
2. Click "Fetch All" to get latest changes
3. Review "Recent Commits" to see what's new
4. Click "Pull Latest" to deploy
5. Verify output shows success
```

### Workflow 2: Deploy a Feature Branch

```
1. Push your feature branch to GitHub
2. Open Git Deploy dashboard
3. Click "🔄 Refresh" to load new branches
4. Use Quick Branch Switch → Select feature branch
5. Click "Switch & Pull"
6. Test the feature
7. When done, switch back to main
```

### Workflow 3: Deploy a Release Tag

```
1. Create and push a tag on GitHub (e.g., v1.2.0)
2. Open Git Deploy dashboard
3. Click "🔄 Refresh"
4. Click "Tags" tab
5. Select the release tag
6. Click "Save Configuration"
7. Click "Pull Latest"
```

### Workflow 4: Emergency Rollback

```
1. Identify the last good commit or tag
2. Quick Branch Switch → Select the tag
3. Click "Switch & Pull"
   OR
4. Use "Reset to Remote" if on correct branch
```

### Workflow 5: Initial Server Setup

```
1. Complete GitHub OAuth connection
2. Select repository from dropdown
3. Click "🔄 Refresh" to load all branches
4. Select the branch (usually main or production)
5. Click "📂 Browse" → Navigate to target
6. Click "Select This Folder"
7. Click "Save Configuration"
8. Click "Initialize / Clone"
9. Wait for clone to complete
10. Verify with "Status"
```

---

## Tips and Best Practices

### Before Deploying

✅ Always fetch before deploying to see all changes  
✅ Review recent commits to know what's being deployed  
✅ Test on staging before production  
✅ Have a rollback plan ready  

### Branch Strategy

```
main (or master)     → Production deployments
develop              → Staging/testing
feature/*            → Feature testing
release/*            → Release candidates
tags (v1.0.0)        → Stable releases
```

### Recommended Deployment Flow

```
Development → Feature Branch → Develop → Staging Test → Main → Production
```

### Don't Do This

❌ Deploy untested code directly to production  
❌ Use "Reset to Remote" without understanding consequences  
❌ Ignore error messages in output  
❌ Deploy during peak traffic hours  

### Performance Tips

- Large repositories may take longer to clone initially
- Subsequent pulls are much faster
- Use tags for production (more stable than branches)

### Troubleshooting Quick Tips

| Issue | Quick Fix |
|-------|-----------|
| "Permission denied" | Check directory permissions |
| "Merge conflict" | Reset to remote or resolve manually via SSH |
| "Branch not found" | Click Refresh to update branch list |
| "Connection timeout" | Check server internet connectivity |

For more detailed troubleshooting, see [TROUBLESHOOTING.md](TROUBLESHOOTING.md).

---

## Keyboard Shortcuts

Currently, Git Deploy is mouse/touch driven. Future versions may include keyboard shortcuts.

---

## Need More Help?

- [TROUBLESHOOTING.md](TROUBLESHOOTING.md) - Common problems and solutions
- [SECURITY.md](SECURITY.md) - Security best practices
- [INSTALL.md](INSTALL.md) - Installation issues
