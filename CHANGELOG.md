# Changelog

All notable changes to Git Deploy are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---

## [1.0.0] - 2025-01-19

### 🎉 Initial Release

First public release of Git Deploy for Cloudways servers.

### Added

#### Core Features
- **GitHub OAuth Integration**
  - One-click "Connect with GitHub" button
  - Secure OAuth 2.0 flow
  - Automatic token management
  - Support for private repositories

- **Repository Management**
  - Repository dropdown with all accessible repos
  - Private repo indicator (🔒)
  - Sorted by last updated

- **Branch and Tag Support**
  - Branch/Tag tabs for easy switching
  - Live refresh from GitHub API
  - Support for all remote branches
  - Tag deployment for releases
  - Branch/tag count display

- **Directory Browser**
  - Visual folder navigation
  - Git repository indicator badge
  - Read-only folder detection
  - Restricted to `/home` for security
  - One-click folder selection

- **Deployment Operations**
  - Initialize/Clone - First-time repository setup
  - Pull Latest - Deploy current branch
  - Fetch All - Update remote tracking branches
  - Status - View working directory state
  - Recent Commits - View commit history
  - Reset to Remote - Hard reset to remote state

- **Quick Branch Switch**
  - Combined branch/tag dropdown
  - One-click switch and pull
  - Grouped by branches and tags

#### Security Features
- Password-protected admin access
- Secure password hashing (bcrypt)
- Protected configuration files
- Protected log files
- Session-based authentication
- Directory traversal prevention
- HTTPS support

#### User Interface
- Modern dark theme
- Responsive design (mobile-friendly)
- Real-time operation output
- Loading indicators
- Success/error color coding
- Modal directory browser

#### Logging
- Activity logging for all operations
- Timestamp-based entries
- Protected log file

### Technical Details

#### Requirements
- PHP 7.4+
- cURL extension
- exec() function
- Git (pre-installed on Cloudways)

#### File Structure
```
git-deploy/
├── index.php           # Main application (single file)
├── .htaccess           # Apache security rules
├── README.md           # Project overview
├── INSTALL.md          # Installation guide
├── USAGE.md            # Usage instructions
├── SECURITY.md         # Security documentation
├── TROUBLESHOOTING.md  # Problem solving guide
└── CHANGELOG.md        # This file
```

#### Auto-Generated Files
```
.git-deploy-config.json  # Configuration storage
.git-deploy.log          # Activity log
```

---

## Roadmap

### Planned Features

#### Version 1.1.0 (Planned)
- [ ] Webhook support for automatic deployments
- [ ] Multiple repository configurations
- [ ] Deployment history view
- [ ] Rollback to specific commit
- [ ] Email notifications

#### Version 1.2.0 (Planned)
- [ ] GitLab support
- [ ] Bitbucket support
- [ ] Pre/post deployment scripts
- [ ] Environment file management
- [ ] Deployment scheduling

#### Version 2.0.0 (Future)
- [ ] Multi-server deployments
- [ ] Team access management
- [ ] Deployment pipelines
- [ ] Integration with CI/CD
- [ ] API for external integrations

---

## Version History Summary

| Version | Date | Highlights |
|---------|------|------------|
| 1.0.0 | 2025-01-19 | Initial release with full feature set |

---

## Contributing

When contributing, please:

1. Update CHANGELOG.md with your changes
2. Follow the existing format
3. Add entries under "Unreleased" section
4. Move to version section on release

### Change Types

- **Added** - New features
- **Changed** - Changes in existing functionality
- **Deprecated** - Soon-to-be removed features
- **Removed** - Removed features
- **Fixed** - Bug fixes
- **Security** - Vulnerability fixes

---

## Links

- [README.md](README.md) - Project overview
- [INSTALL.md](INSTALL.md) - Installation guide
- [USAGE.md](USAGE.md) - Usage instructions
- [SECURITY.md](SECURITY.md) - Security documentation
- [TROUBLESHOOTING.md](TROUBLESHOOTING.md) - Problem solving
