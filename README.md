# Git Deploy

A self-contained PHP deployment tool for Cloudways servers with GitHub OAuth integration. Deploy your repositories with one click - no SSH keys, no API tokens, no complex CI/CD setup required.

![PHP](https://img.shields.io/badge/PHP-7.4+-purple)
![License](https://img.shields.io/badge/License-MIT-green)
![Platform](https://img.shields.io/badge/Platform-Cloudways-blue)

## Features

- **🔐 One-Click GitHub Connect** - OAuth integration, no manual token management
- **📁 Visual Directory Browser** - Browse and select deployment target on your server
- **🌿 Branch & Tag Support** - Switch between branches and tags with live refresh
- **⚡ Quick Deploy** - One-click pull for rapid deployments
- **🔄 Auto-Refresh** - Fetch latest branches from GitHub anytime
- **📊 Git Status & Logs** - View repository status and commit history
- **🔒 Password Protection** - Optional admin authentication
- **📝 Activity Logging** - Track all deployment actions

## Quick Start

### 1. Create GitHub OAuth App

1. Go to [GitHub Developer Settings](https://github.com/settings/developers)
2. Click **"New OAuth App"**
3. Fill in:
   - **Application name**: `My Deploy Tool` (or any name)
   - **Homepage URL**: `https://yourdomain.com`
   - **Authorization callback URL**: `https://yourdomain.com/git-deploy/index.php?action=callback`
4. Click **"Register application"**
5. Copy your **Client ID**
6. Click **"Generate a new client secret"** and copy it

### 2. Upload to Server

Upload the `git-deploy` folder to your Cloudways server:

```
/home/master/applications/YOUR_APP/public_html/git-deploy/
```

### 3. Run Setup

1. Visit `https://yourdomain.com/git-deploy/`
2. Enter your GitHub Client ID and Client Secret
3. Set an admin password (recommended)
4. Click **"Complete Setup"**

### 4. Connect & Deploy

1. Click **"Connect with GitHub"**
2. Authorize the application
3. Select your repository
4. Choose a branch
5. Browse and select target directory
6. Click **"Initialize / Clone"** for first-time setup
7. Use **"Pull Latest"** for future deployments

## Documentation

| Document | Description |
|----------|-------------|
| [INSTALL.md](INSTALL.md) | Detailed installation guide |
| [USAGE.md](USAGE.md) | Complete usage instructions |
| [SECURITY.md](SECURITY.md) | Security best practices |
| [TROUBLESHOOTING.md](TROUBLESHOOTING.md) | Common issues and solutions |
| [CHANGELOG.md](CHANGELOG.md) | Version history |

## Requirements

- PHP 7.4 or higher
- cURL extension enabled
- `exec()` function enabled (default on Cloudways)
- Git installed on server (pre-installed on Cloudways)

## File Structure

```
git-deploy/
├── index.php                    # Main application
├── .htaccess                    # Security rules
├── README.md                    # This file
├── INSTALL.md                   # Installation guide
├── USAGE.md                     # Usage instructions
├── SECURITY.md                  # Security documentation
├── TROUBLESHOOTING.md           # Troubleshooting guide
├── CHANGELOG.md                 # Version history
├── .git-deploy-config.json      # Configuration (auto-created)
└── .git-deploy.log              # Activity log (auto-created)
```

## How It Works

```
┌─────────────┐     ┌─────────────┐     ┌─────────────┐
│   GitHub    │────▶│  Git Deploy │────▶│   Server    │
│  (OAuth)    │     │   (Admin)   │     │  (Target)   │
└─────────────┘     └─────────────┘     └─────────────┘
       │                   │                   │
       │  1. Authorize     │  3. Clone/Pull    │
       │◀─────────────────▶│─────────────────▶│
       │                   │                   │
       │  2. Get Repos     │  4. Deploy!       │
       │◀─────────────────▶│─────────────────▶│
```

1. **Authorize**: User connects GitHub account via OAuth
2. **Configure**: Select repository, branch, and target directory
3. **Initialize**: Clone repository to target directory
4. **Deploy**: Pull latest changes with one click

## Screenshots

### Main Dashboard
```
┌────────────────────────────────────────────────────┐
│ 🚀 Git Deploy                        ● Connected   │
├────────────────────────────────────────────────────┤
│ Repository    │ username/my-project                │
│ Branch        │ main                               │
│ Target        │ /home/master/applications/app/...  │
├────────────────────────────────────────────────────┤
│ ⚡ Quick Branch Switch                             │
│ ┌──────────────────────────────┐ ┌──────────────┐ │
│ │ feature/new-feature        ▼ │ │⬇ Switch&Pull│ │
│ └──────────────────────────────┘ └──────────────┘ │
├────────────────────────────────────────────────────┤
│ 🚀 Deploy Actions                                  │
│ [Status] [Commits] [Fetch All] [⬇ Pull Latest]    │
│ [Initialize/Clone] [Reset to Remote]              │
├────────────────────────────────────────────────────┤
│ Output:                                            │
│ Already up to date.                                │
└────────────────────────────────────────────────────┘
```

### Directory Browser
```
┌────────────────────────────────────────────────────┐
│ 📂 Select Target Directory                      ✕  │
├────────────────────────────────────────────────────┤
│ [⬆ Up] /home/master/applications                   │
├────────────────────────────────────────────────────┤
│ 📁 myapp                                    [Git]  │
│ 📁 staging                                         │
│ 📁 production                               [Git]  │
│ 📁 backups                            [Read-only]  │
├────────────────────────────────────────────────────┤
│                    [Cancel] [Select This Folder]   │
└────────────────────────────────────────────────────┘
```

## Support

- **Issues**: Open an issue on GitHub
- **Security**: See [SECURITY.md](SECURITY.md) for reporting vulnerabilities

## License

MIT License - See [LICENSE](LICENSE) for details.

---

Made with ❤️ for the Cloudways community
