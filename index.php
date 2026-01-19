<?php
/**
 * Git Deploy - Simple GitHub Deployment Tool for Cloudways
 * 
 * Setup:
 * 1. Create a GitHub OAuth App at: https://github.com/settings/developers
 *    - Set callback URL to: https://yourdomain.com/git-deploy/index.php?action=callback
 * 2. Upload this folder to your server
 * 3. Visit the URL and enter your GitHub OAuth credentials
 * 4. Connect and deploy!
 */

session_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Config file path
define('CONFIG_FILE', __DIR__ . '/.git-deploy-config.json');
define('LOG_FILE', __DIR__ . '/.git-deploy.log');

// ============================================================================
// HELPER FUNCTIONS
// ============================================================================

function loadConfig() {
    if (file_exists(CONFIG_FILE)) {
        return json_decode(file_get_contents(CONFIG_FILE), true) ?: [];
    }
    return [];
}

function saveConfig($config) {
    file_put_contents(CONFIG_FILE, json_encode($config, JSON_PRETTY_PRINT));
    chmod(CONFIG_FILE, 0600);
}

function isSetupComplete() {
    $config = loadConfig();
    return !empty($config['client_id']) && !empty($config['client_secret']);
}

function isConnected() {
    $config = loadConfig();
    return !empty($config['access_token']);
}

function isAuthenticated() {
    $config = loadConfig();
    if (empty($config['admin_password'])) return true; // No password set yet
    return isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true;
}

function logAction($action, $details = '') {
    $log = date('Y-m-d H:i:s') . " | $action | $details\n";
    file_put_contents(LOG_FILE, $log, FILE_APPEND);
}

function githubAPI($endpoint, $token, $method = 'GET', $data = null) {
    $ch = curl_init();
    
    $url = strpos($endpoint, 'https://') === 0 ? $endpoint : "https://api.github.com$endpoint";
    
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $token,
            'Accept: application/vnd.github.v3+json',
            'User-Agent: Git-Deploy-Tool'
        ],
        CURLOPT_CUSTOMREQUEST => $method,
    ]);
    
    if ($data) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return ['code' => $httpCode, 'data' => json_decode($response, true)];
}

function runGit($command, $targetDir) {
    $fullCommand = sprintf('cd %s && /usr/bin/git %s 2>&1',
        escapeshellarg($targetDir),
        $command
    );
    
    exec($fullCommand, $output, $returnCode);
    
    return [
        'success' => $returnCode === 0,
        'output' => implode("\n", $output),
        'code' => $returnCode
    ];
}

function initializeRepo($repoUrl, $targetDir, $branch = 'main') {
    set_time_limit(300);
    
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }
    
    // Check if already a git repo
    if (is_dir($targetDir . '/.git')) {
        // Update remote URL
        runGit("remote set-url origin " . escapeshellarg($repoUrl), $targetDir);
        return runGit("fetch --all", $targetDir);
    }
    
    // Clone the repo
    $parentDir = dirname($targetDir);
    $folderName = basename($targetDir);
    
    $command = sprintf(
        'cd %s && /usr/bin/git clone %s %s 2>&1',
        escapeshellarg($parentDir),
        escapeshellarg($repoUrl),
        escapeshellarg($folderName)
    );
    
    exec($command, $output, $returnCode);
    
    return [
        'success' => $returnCode === 0,
        'output' => implode("\n", $output),
        'code' => $returnCode
    ];
}

/**
 * Get directory listing for the directory picker
 */
function getDirectoryListing($path) {
    $path = realpath($path);
    
    if (!$path || !is_dir($path) || !is_readable($path)) {
        return ['error' => 'Cannot access directory'];
    }
    
    // Security: Only allow browsing within /home
    if (strpos($path, '/home') !== 0 && $path !== '/home') {
        return ['error' => 'Access restricted to /home directory'];
    }
    
    $items = [];
    $dirs = [];
    
    try {
        $iterator = new DirectoryIterator($path);
        
        foreach ($iterator as $item) {
            if ($item->isDot()) continue;
            if (!$item->isDir()) continue;
            if (strpos($item->getFilename(), '.') === 0) continue; // Skip hidden
            
            $fullPath = $item->getPathname();
            
            $dirs[] = [
                'name' => $item->getFilename(),
                'path' => $fullPath,
                'writable' => is_writable($fullPath),
                'has_git' => is_dir($fullPath . '/.git')
            ];
        }
        
        // Sort alphabetically
        usort($dirs, fn($a, $b) => strcasecmp($a['name'], $b['name']));
        
    } catch (Exception $e) {
        return ['error' => 'Error reading directory'];
    }
    
    return [
        'current' => $path,
        'parent' => dirname($path),
        'can_go_up' => $path !== '/home' && strpos(dirname($path), '/home') === 0,
        'directories' => $dirs
    ];
}

// ============================================================================
// ROUTE HANDLING
// ============================================================================

$action = $_GET['action'] ?? $_POST['action'] ?? 'home';

// Handle GitHub OAuth callback
if ($action === 'callback' && isset($_GET['code'])) {
    $config = loadConfig();
    
    $ch = curl_init('https://github.com/login/oauth/access_token');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POSTFIELDS => http_build_query([
            'client_id' => $config['client_id'],
            'client_secret' => $config['client_secret'],
            'code' => $_GET['code']
        ]),
        CURLOPT_HTTPHEADER => ['Accept: application/json']
    ]);
    
    $response = json_decode(curl_exec($ch), true);
    curl_close($ch);
    
    if (isset($response['access_token'])) {
        $config['access_token'] = $response['access_token'];
        saveConfig($config);
        logAction('CONNECTED', 'GitHub account connected');
        header('Location: ?action=home&msg=connected');
        exit;
    } else {
        header('Location: ?action=home&error=oauth_failed');
        exit;
    }
}

// Handle login
if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $config = loadConfig();
    if (password_verify($_POST['password'] ?? '', $config['admin_password'] ?? '')) {
        $_SESSION['authenticated'] = true;
        header('Location: ?action=home');
        exit;
    }
    $loginError = 'Invalid password';
}

// Handle setup
if ($action === 'setup' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $config = loadConfig();
    $config['client_id'] = trim($_POST['client_id']);
    $config['client_secret'] = trim($_POST['client_secret']);
    
    if (!empty($_POST['admin_password'])) {
        $config['admin_password'] = password_hash($_POST['admin_password'], PASSWORD_DEFAULT);
    }
    
    saveConfig($config);
    $_SESSION['authenticated'] = true;
    header('Location: ?action=home&msg=setup_complete');
    exit;
}

// Handle repo configuration
if ($action === 'configure' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isAuthenticated()) die('Unauthorized');
    
    $config = loadConfig();
    $config['repo'] = $_POST['repo'];
    $config['branch'] = $_POST['branch'] ?? 'main';
    $config['target_dir'] = rtrim($_POST['target_dir'], '/');
    saveConfig($config);
    
    logAction('CONFIGURED', "Repo: {$config['repo']}, Branch: {$config['branch']}");
    header('Location: ?action=home&msg=configured');
    exit;
}

// Handle Git operations
if ($action === 'git' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isAuthenticated()) die('Unauthorized');
    
    $config = loadConfig();
    $operation = $_POST['operation'] ?? '';
    $targetDir = $config['target_dir'] ?? '';
    
    header('Content-Type: application/json');
    
    if (empty($targetDir)) {
        echo json_encode(['success' => false, 'output' => 'Target directory not configured']);
        exit;
    }
    
    switch ($operation) {
        case 'init':
            $repoUrl = 'https://' . $config['access_token'] . '@github.com/' . $config['repo'] . '.git';
            $result = initializeRepo($repoUrl, $targetDir, $config['branch'] ?? 'main');
            logAction('INIT', $result['output']);
            break;
            
        case 'fetch':
            $result = runGit('fetch --all --prune', $targetDir);
            logAction('FETCH', $result['success'] ? 'Success' : $result['output']);
            break;
            
        case 'pull':
            set_time_limit(300);
            $branch = escapeshellarg($config['branch'] ?? 'main');
            $result = runGit("pull origin $branch", $targetDir);
            logAction('PULL', $result['success'] ? 'Success' : $result['output']);
            break;
            
        case 'checkout':
            $branch = $_POST['branch'] ?? 'main';
            // Update config with new branch
            $config['branch'] = $branch;
            saveConfig($config);
            
            $branchEsc = escapeshellarg($branch);
            // Fetch first, then checkout
            runGit('fetch --all', $targetDir);
            $result = runGit("checkout $branchEsc", $targetDir);
            if ($result['success']) {
                $result = runGit("pull origin $branchEsc", $targetDir);
            }
            logAction('CHECKOUT', "Switched to branch: $branch");
            break;
            
        case 'status':
            $result = runGit('status', $targetDir);
            break;
            
        case 'log':
            $result = runGit('log --oneline -n 15', $targetDir);
            break;
            
        case 'reset':
            $branch = escapeshellarg($config['branch'] ?? 'main');
            $result = runGit("reset --hard origin/$branch", $targetDir);
            logAction('RESET', $result['success'] ? 'Success' : $result['output']);
            break;
            
        case 'local_branches':
            $result = runGit('branch -a', $targetDir);
            break;
            
        default:
            $result = ['success' => false, 'output' => 'Unknown operation'];
    }
    
    echo json_encode($result);
    exit;
}

// Disconnect GitHub
if ($action === 'disconnect') {
    if (!isAuthenticated()) die('Unauthorized');
    
    $config = loadConfig();
    unset($config['access_token']);
    unset($config['repo']);
    unset($config['branch']);
    saveConfig($config);
    
    header('Location: ?action=home&msg=disconnected');
    exit;
}

// Logout
if ($action === 'logout') {
    session_destroy();
    header('Location: ?action=home');
    exit;
}

// API: Get repositories
if ($action === 'api_repos') {
    if (!isAuthenticated() || !isConnected()) die('Unauthorized');
    
    $config = loadConfig();
    $repos = githubAPI('/user/repos?per_page=100&sort=updated', $config['access_token']);
    
    header('Content-Type: application/json');
    echo json_encode($repos['data']);
    exit;
}

// API: Get branches (with force refresh option)
if ($action === 'api_branches' && isset($_GET['repo'])) {
    if (!isAuthenticated() || !isConnected()) die('Unauthorized');
    
    $config = loadConfig();
    $repo = $_GET['repo'];
    
    // Get all branches with pagination
    $allBranches = [];
    $page = 1;
    
    do {
        $branches = githubAPI("/repos/$repo/branches?per_page=100&page=$page", $config['access_token']);
        if (!empty($branches['data']) && is_array($branches['data'])) {
            $allBranches = array_merge($allBranches, $branches['data']);
        }
        $page++;
    } while (!empty($branches['data']) && count($branches['data']) === 100 && $page <= 10);
    
    header('Content-Type: application/json');
    echo json_encode($allBranches);
    exit;
}

// API: Get tags
if ($action === 'api_tags' && isset($_GET['repo'])) {
    if (!isAuthenticated() || !isConnected()) die('Unauthorized');
    
    $config = loadConfig();
    $repo = $_GET['repo'];
    
    $tags = githubAPI("/repos/$repo/tags?per_page=100", $config['access_token']);
    
    header('Content-Type: application/json');
    echo json_encode($tags['data']);
    exit;
}

// API: Browse directories
if ($action === 'api_browse') {
    if (!isAuthenticated()) die('Unauthorized');
    
    $path = $_GET['path'] ?? '/home';
    
    header('Content-Type: application/json');
    echo json_encode(getDirectoryListing($path));
    exit;
}

// ============================================================================
// PAGE RENDERING
// ============================================================================

$config = loadConfig();
$pageTitle = 'Git Deploy';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            min-height: 100vh;
            color: #e4e4e7;
            padding: 20px;
        }
        
        .container {
            max-width: 900px;
            margin: 0 auto;
        }
        
        .card {
            background: rgba(255,255,255,0.05);
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 20px;
            border: 1px solid rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
        }
        
        h1 {
            font-size: 28px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        h1 svg { width: 32px; height: 32px; }
        
        h2 {
            font-size: 18px;
            margin-bottom: 20px;
            color: #a1a1aa;
            font-weight: 400;
        }
        
        h3 {
            font-size: 16px;
            margin-bottom: 15px;
            color: #fff;
        }
        
        .subtitle {
            color: #71717a;
            font-size: 14px;
            margin-bottom: 30px;
        }
        
        label {
            display: block;
            margin-bottom: 6px;
            font-size: 14px;
            color: #a1a1aa;
        }
        
        input, select {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 8px;
            background: rgba(0,0,0,0.3);
            color: #fff;
            font-size: 14px;
            margin-bottom: 16px;
            transition: border-color 0.2s;
        }
        
        input:focus, select:focus {
            outline: none;
            border-color: #6366f1;
        }
        
        select option { background: #1a1a2e; }
        
        button, .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
        }
        
        .btn-primary {
            background: #6366f1;
            color: #fff;
        }
        
        .btn-primary:hover { background: #4f46e5; }
        
        .btn-github {
            background: #333;
            color: #fff;
            width: 100%;
            padding: 14px;
            font-size: 16px;
        }
        
        .btn-github:hover { background: #444; }
        
        .btn-secondary {
            background: rgba(255,255,255,0.1);
            color: #fff;
        }
        
        .btn-secondary:hover { background: rgba(255,255,255,0.15); }
        
        .btn-danger {
            background: #dc2626;
            color: #fff;
        }
        
        .btn-danger:hover { background: #b91c1c; }
        
        .btn-success {
            background: #059669;
            color: #fff;
        }
        
        .btn-success:hover { background: #047857; }
        
        .btn-sm {
            padding: 8px 16px;
            font-size: 13px;
        }
        
        .btn-group {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .btn-group button { flex: 1; min-width: 120px; }
        
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .alert-success {
            background: rgba(5, 150, 105, 0.2);
            border: 1px solid #059669;
            color: #34d399;
        }
        
        .alert-error {
            background: rgba(220, 38, 38, 0.2);
            border: 1px solid #dc2626;
            color: #f87171;
        }
        
        .alert-info {
            background: rgba(99, 102, 241, 0.2);
            border: 1px solid #6366f1;
            color: #a5b4fc;
        }
        
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-connected {
            background: rgba(5, 150, 105, 0.2);
            color: #34d399;
        }
        
        .status-disconnected {
            background: rgba(220, 38, 38, 0.2);
            color: #f87171;
        }
        
        .output {
            background: #0d0d0d;
            border-radius: 8px;
            padding: 16px;
            font-family: 'Monaco', 'Menlo', monospace;
            font-size: 13px;
            line-height: 1.6;
            max-height: 300px;
            overflow-y: auto;
            white-space: pre-wrap;
            word-break: break-all;
        }
        
        .output:empty::before {
            content: 'Output will appear here...';
            color: #52525b;
        }
        
        .config-display {
            background: rgba(0,0,0,0.2);
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 20px;
        }
        
        .config-display p {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            font-size: 14px;
        }
        
        .config-display p:last-child { border-bottom: none; }
        .config-display span:first-child { color: #71717a; }
        .config-display span:last-child { color: #fff; font-family: monospace; }
        
        .help-text {
            font-size: 12px;
            color: #71717a;
            margin-top: -12px;
            margin-bottom: 16px;
        }
        
        .divider {
            height: 1px;
            background: rgba(255,255,255,0.1);
            margin: 24px 0;
        }
        
        .header-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .loading {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255,255,255,0.3);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .hidden { display: none; }
        
        /* Input group for branch selector */
        .input-group {
            display: flex;
            gap: 8px;
            margin-bottom: 16px;
        }
        
        .input-group select,
        .input-group input {
            flex: 1;
            margin-bottom: 0;
        }
        
        .input-group button {
            flex-shrink: 0;
        }
        
        /* Directory picker modal */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.7);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            padding: 20px;
        }
        
        .modal {
            background: #1a1a2e;
            border-radius: 16px;
            width: 100%;
            max-width: 600px;
            max-height: 80vh;
            display: flex;
            flex-direction: column;
            border: 1px solid rgba(255,255,255,0.1);
        }
        
        .modal-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h3 {
            margin: 0;
        }
        
        .modal-close {
            background: none;
            border: none;
            color: #71717a;
            font-size: 24px;
            cursor: pointer;
            padding: 0;
            line-height: 1;
        }
        
        .modal-close:hover {
            color: #fff;
        }
        
        .modal-body {
            padding: 20px;
            overflow-y: auto;
            flex: 1;
        }
        
        .modal-footer {
            padding: 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }
        
        .current-path {
            background: rgba(0,0,0,0.3);
            padding: 10px 14px;
            border-radius: 6px;
            font-family: monospace;
            font-size: 13px;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .current-path span {
            flex: 1;
            word-break: break-all;
        }
        
        .dir-list {
            list-style: none;
        }
        
        .dir-item {
            display: flex;
            align-items: center;
            padding: 12px 14px;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.2s;
            gap: 12px;
        }
        
        .dir-item:hover {
            background: rgba(255,255,255,0.05);
        }
        
        .dir-item.selected {
            background: rgba(99, 102, 241, 0.2);
            border: 1px solid #6366f1;
        }
        
        .dir-item svg {
            width: 20px;
            height: 20px;
            color: #6366f1;
            flex-shrink: 0;
        }
        
        .dir-item .dir-name {
            flex: 1;
            font-size: 14px;
        }
        
        .dir-item .dir-badges {
            display: flex;
            gap: 6px;
        }
        
        .dir-item .badge {
            font-size: 10px;
            padding: 2px 6px;
            border-radius: 4px;
            text-transform: uppercase;
        }
        
        .badge-git {
            background: rgba(5, 150, 105, 0.2);
            color: #34d399;
        }
        
        .badge-readonly {
            background: rgba(220, 38, 38, 0.2);
            color: #f87171;
        }
        
        .dir-empty {
            text-align: center;
            padding: 40px;
            color: #71717a;
        }
        
        /* Branch/Tag tabs */
        .ref-tabs {
            display: flex;
            gap: 4px;
            margin-bottom: 12px;
        }
        
        .ref-tab {
            padding: 8px 16px;
            border-radius: 6px;
            background: rgba(255,255,255,0.05);
            border: none;
            color: #a1a1aa;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.2s;
        }
        
        .ref-tab:hover {
            background: rgba(255,255,255,0.1);
        }
        
        .ref-tab.active {
            background: #6366f1;
            color: #fff;
        }
        
        @media (max-width: 600px) {
            .btn-group { flex-direction: column; }
            .btn-group button { width: 100%; }
            .input-group { flex-direction: column; }
        }
    </style>
</head>
<body>
    <div class="container">
        
        <?php if (!isSetupComplete()): ?>
        <!-- SETUP SCREEN -->
        <div class="card">
            <h1>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                </svg>
                Git Deploy Setup
            </h1>
            <p class="subtitle">Connect your GitHub account to deploy repositories</p>
            
            <div class="alert alert-info">
                <strong>Step 1:</strong> Create a GitHub OAuth App<br><br>
                1. Go to <a href="https://github.com/settings/developers" target="_blank" style="color:#a5b4fc">GitHub Developer Settings</a><br>
                2. Click "New OAuth App"<br>
                3. Set Homepage URL to: <code><?= "https://{$_SERVER['HTTP_HOST']}" ?></code><br>
                4. Set Callback URL to: <code><?= "https://{$_SERVER['HTTP_HOST']}{$_SERVER['REQUEST_URI']}?action=callback" ?></code><br>
                5. Copy the Client ID and Client Secret below
            </div>
            
            <form method="POST" action="?action=setup">
                <label>GitHub Client ID</label>
                <input type="text" name="client_id" required placeholder="Ov23li...">
                
                <label>GitHub Client Secret</label>
                <input type="password" name="client_secret" required placeholder="••••••••">
                
                <div class="divider"></div>
                
                <label>Admin Password (optional but recommended)</label>
                <input type="password" name="admin_password" placeholder="Leave empty for no password">
                <p class="help-text">Protect this tool with a password</p>
                
                <button type="submit" class="btn btn-primary" style="width:100%">
                    Complete Setup
                </button>
            </form>
        </div>
        
        <?php elseif (!isAuthenticated()): ?>
        <!-- LOGIN SCREEN -->
        <div class="card">
            <h1>🔒 Git Deploy</h1>
            <p class="subtitle">Enter your password to continue</p>
            
            <?php if (isset($loginError)): ?>
                <div class="alert alert-error"><?= htmlspecialchars($loginError) ?></div>
            <?php endif; ?>
            
            <form method="POST" action="?action=login">
                <label>Password</label>
                <input type="password" name="password" required autofocus>
                
                <button type="submit" class="btn btn-primary" style="width:100%">
                    Login
                </button>
            </form>
        </div>
        
        <?php elseif (!isConnected()): ?>
        <!-- CONNECT GITHUB SCREEN -->
        <div class="card">
            <h1>
                <svg viewBox="0 0 24 24" fill="currentColor" width="32" height="32">
                    <path d="M12 0C5.37 0 0 5.37 0 12c0 5.31 3.435 9.795 8.205 11.385.6.105.825-.255.825-.57 0-.285-.015-1.23-.015-2.235-3.015.555-3.795-.735-4.035-1.41-.135-.345-.72-1.41-1.23-1.695-.42-.225-1.02-.78-.015-.795.945-.015 1.62.87 1.845 1.23 1.08 1.815 2.805 1.305 3.495.99.105-.78.42-1.305.765-1.605-2.67-.3-5.46-1.335-5.46-5.925 0-1.305.465-2.385 1.23-3.225-.12-.3-.54-1.53.12-3.18 0 0 1.005-.315 3.3 1.23.96-.27 1.98-.405 3-.405s2.04.135 3 .405c2.295-1.56 3.3-1.23 3.3-1.23.66 1.65.24 2.88.12 3.18.765.84 1.23 1.905 1.23 3.225 0 4.605-2.805 5.625-5.475 5.925.435.375.81 1.095.81 2.22 0 1.605-.015 2.895-.015 3.3 0 .315.225.69.825.57A12.02 12.02 0 0024 12c0-6.63-5.37-12-12-12z"/>
                </svg>
                Connect to GitHub
            </h1>
            <p class="subtitle">Authorize access to your repositories</p>
            
            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-error">OAuth failed. Please try again.</div>
            <?php endif; ?>
            
            <?php
            $oauthUrl = 'https://github.com/login/oauth/authorize?' . http_build_query([
                'client_id' => $config['client_id'],
                'scope' => 'repo',
                'redirect_uri' => "https://{$_SERVER['HTTP_HOST']}{$_SERVER['SCRIPT_NAME']}?action=callback"
            ]);
            ?>
            
            <a href="<?= $oauthUrl ?>" class="btn btn-github">
                <svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20">
                    <path d="M12 0C5.37 0 0 5.37 0 12c0 5.31 3.435 9.795 8.205 11.385.6.105.825-.255.825-.57 0-.285-.015-1.23-.015-2.235-3.015.555-3.795-.735-4.035-1.41-.135-.345-.72-1.41-1.23-1.695-.42-.225-1.02-.78-.015-.795.945-.015 1.62.87 1.845 1.23 1.08 1.815 2.805 1.305 3.495.99.105-.78.42-1.305.765-1.605-2.67-.3-5.46-1.335-5.46-5.925 0-1.305.465-2.385 1.23-3.225-.12-.3-.54-1.53.12-3.18 0 0 1.005-.315 3.3 1.23.96-.27 1.98-.405 3-.405s2.04.135 3 .405c2.295-1.56 3.3-1.23 3.3-1.23.66 1.65.24 2.88.12 3.18.765.84 1.23 1.905 1.23 3.225 0 4.605-2.805 5.625-5.475 5.925.435.375.81 1.095.81 2.22 0 1.605-.015 2.895-.015 3.3 0 .315.225.69.825.57A12.02 12.02 0 0024 12c0-6.63-5.37-12-12-12z"/>
                </svg>
                Connect with GitHub
            </a>
        </div>
        
        <?php else: ?>
        <!-- MAIN DASHBOARD -->
        <div class="card">
            <div class="header-actions">
                <h1>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="32" height="32">
                        <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                    </svg>
                    Git Deploy
                </h1>
                <div>
                    <span class="status-badge status-connected">● Connected</span>
                </div>
            </div>
            
            <?php if (isset($_GET['msg'])): ?>
                <div class="alert alert-success">
                    <?php
                    $messages = [
                        'connected' => 'GitHub connected successfully!',
                        'configured' => 'Repository configured successfully!',
                        'disconnected' => 'GitHub disconnected.'
                    ];
                    echo $messages[$_GET['msg']] ?? 'Success!';
                    ?>
                </div>
            <?php endif; ?>
            
            <!-- Repository Configuration -->
            <h3>📁 Repository Settings</h3>
            
            <?php if (!empty($config['repo'])): ?>
            <div class="config-display">
                <p><span>Repository</span> <span><?= htmlspecialchars($config['repo']) ?></span></p>
                <p><span>Branch</span> <span id="currentBranchDisplay"><?= htmlspecialchars($config['branch'] ?? 'main') ?></span></p>
                <p><span>Target Directory</span> <span><?= htmlspecialchars($config['target_dir'] ?? 'Not set') ?></span></p>
            </div>
            <?php endif; ?>
            
            <form method="POST" action="?action=configure" id="configForm">
                <label>Select Repository</label>
                <select name="repo" id="repoSelect" required>
                    <option value="">Loading repositories...</option>
                </select>
                
                <label>Branch / Tag</label>
                <div class="ref-tabs">
                    <button type="button" class="ref-tab active" data-type="branch">Branches</button>
                    <button type="button" class="ref-tab" data-type="tag">Tags</button>
                </div>
                <div class="input-group">
                    <select name="branch" id="branchSelect">
                        <option value="main">main</option>
                    </select>
                    <button type="button" class="btn btn-secondary btn-sm" onclick="refreshBranches()" id="refreshBtn" title="Fetch latest branches from GitHub">
                        🔄 Refresh
                    </button>
                </div>
                <p class="help-text" id="branchCount"></p>
                
                <label>Target Directory</label>
                <div class="input-group">
                    <input type="text" name="target_dir" id="targetDir" 
                           value="<?= htmlspecialchars($config['target_dir'] ?? '') ?>"
                           placeholder="/home/master/applications/yourapp/public_html"
                           required>
                    <button type="button" class="btn btn-secondary btn-sm" onclick="openDirectoryPicker()">
                        📂 Browse
                    </button>
                </div>
                <p class="help-text">The folder where files will be deployed</p>
                
                <button type="submit" class="btn btn-primary">Save Configuration</button>
            </form>
            
            <div class="divider"></div>
            
            <!-- Quick Branch Switch -->
            <?php if (!empty($config['repo'])): ?>
            <h3>⚡ Quick Branch Switch</h3>
            <p class="help-text" style="margin-top: -10px; margin-bottom: 16px;">Switch branch and pull in one click</p>
            
            <div class="input-group" style="margin-bottom: 20px;">
                <select id="quickBranchSelect">
                    <option value="">Loading branches...</option>
                </select>
                <button type="button" class="btn btn-success btn-sm" onclick="quickSwitchBranch()">
                    ⬇ Switch & Pull
                </button>
            </div>
            
            <div class="divider"></div>
            <?php endif; ?>
            
            <!-- Git Operations -->
            <h3>🚀 Deploy Actions</h3>
            
            <div class="btn-group" style="margin-bottom: 20px;">
                <button class="btn btn-secondary" onclick="gitAction('status')">
                    Status
                </button>
                <button class="btn btn-secondary" onclick="gitAction('log')">
                    Recent Commits
                </button>
                <button class="btn btn-primary" onclick="gitAction('fetch')">
                    Fetch All
                </button>
                <button class="btn btn-success" onclick="gitAction('pull')">
                    ⬇ Pull Latest
                </button>
            </div>
            
            <div class="btn-group" style="margin-bottom: 20px;">
                <button class="btn btn-secondary" onclick="gitAction('init')">
                    Initialize / Clone
                </button>
                <button class="btn btn-danger" onclick="if(confirm('Reset all local changes? This cannot be undone.')) gitAction('reset')">
                    Reset to Remote
                </button>
            </div>
            
            <label>Output</label>
            <div class="output" id="output"></div>
            
            <div class="divider"></div>
            
            <!-- Account Actions -->
            <div class="btn-group">
                <a href="?action=disconnect" class="btn btn-secondary" onclick="return confirm('Disconnect GitHub?')">
                    Disconnect GitHub
                </a>
                <a href="?action=logout" class="btn btn-secondary">
                    Logout
                </a>
            </div>
        </div>
        
        <!-- Directory Picker Modal -->
        <div class="modal-overlay hidden" id="dirPickerModal">
            <div class="modal">
                <div class="modal-header">
                    <h3>📂 Select Target Directory</h3>
                    <button class="modal-close" onclick="closeDirectoryPicker()">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="current-path">
                        <button class="btn btn-secondary btn-sm" onclick="navigateUp()" id="upBtn">⬆ Up</button>
                        <span id="currentPathDisplay">/home</span>
                    </div>
                    <ul class="dir-list" id="dirList">
                        <li class="dir-empty">Loading...</li>
                    </ul>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" onclick="closeDirectoryPicker()">Cancel</button>
                    <button class="btn btn-primary" onclick="selectDirectory()" id="selectDirBtn">Select This Folder</button>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
    </div>
    
    <script>
    let currentBrowsePath = '/home';
    let selectedPath = null;
    let currentRefType = 'branch';
    let branchesCache = [];
    let tagsCache = [];
    
    // Load repositories
    async function loadRepos() {
        const select = document.getElementById('repoSelect');
        if (!select) return;
        
        try {
            const response = await fetch('?action=api_repos');
            const repos = await response.json();
            
            select.innerHTML = '<option value="">Select a repository...</option>';
            
            repos.forEach(repo => {
                const option = document.createElement('option');
                option.value = repo.full_name;
                option.textContent = repo.full_name + (repo.private ? ' 🔒' : '');
                
                // Pre-select if matches config
                if (repo.full_name === '<?= addslashes($config['repo'] ?? '') ?>') {
                    option.selected = true;
                }
                
                select.appendChild(option);
            });
            
            // Load branches for selected repo
            if (select.value) {
                await loadBranches(select.value);
                await loadTags(select.value);
                updateQuickBranchSelect();
            }
            
        } catch (e) {
            select.innerHTML = '<option value="">Error loading repositories</option>';
        }
    }
    
    // Load branches for selected repo
    async function loadBranches(repo, showLoading = true) {
        const select = document.getElementById('branchSelect');
        if (!select || !repo) return;
        
        if (showLoading && currentRefType === 'branch') {
            select.innerHTML = '<option value="">Loading branches...</option>';
        }
        
        try {
            const response = await fetch('?action=api_branches&repo=' + encodeURIComponent(repo) + '&t=' + Date.now());
            branchesCache = await response.json();
            
            if (currentRefType === 'branch') {
                populateBranchSelect(branchesCache, 'branch');
            }
            
            document.getElementById('branchCount').textContent = 
                `${branchesCache.length} branches, ${tagsCache.length} tags available`;
            
        } catch (e) {
            if (currentRefType === 'branch') {
                select.innerHTML = '<option value="main">main</option>';
            }
            branchesCache = [];
        }
    }
    
    // Load tags for selected repo
    async function loadTags(repo) {
        if (!repo) return;
        
        try {
            const response = await fetch('?action=api_tags&repo=' + encodeURIComponent(repo) + '&t=' + Date.now());
            tagsCache = await response.json() || [];
            
            document.getElementById('branchCount').textContent = 
                `${branchesCache.length} branches, ${tagsCache.length} tags available`;
        } catch (e) {
            tagsCache = [];
        }
    }
    
    // Populate branch/tag select
    function populateBranchSelect(items, type) {
        const select = document.getElementById('branchSelect');
        select.innerHTML = '';
        
        if (!items || items.length === 0) {
            select.innerHTML = `<option value="">No ${type}s found</option>`;
            return;
        }
        
        items.forEach(item => {
            const option = document.createElement('option');
            option.value = item.name;
            option.textContent = item.name;
            
            // Pre-select if matches config
            if (item.name === '<?= addslashes($config['branch'] ?? 'main') ?>') {
                option.selected = true;
            }
            
            select.appendChild(option);
        });
    }
    
    // Update quick branch select
    function updateQuickBranchSelect() {
        const select = document.getElementById('quickBranchSelect');
        if (!select) return;
        
        select.innerHTML = '';
        
        // Add branches
        if (branchesCache.length > 0) {
            const optgroup = document.createElement('optgroup');
            optgroup.label = 'Branches';
            branchesCache.forEach(branch => {
                const option = document.createElement('option');
                option.value = branch.name;
                option.textContent = branch.name;
                if (branch.name === '<?= addslashes($config['branch'] ?? 'main') ?>') {
                    option.selected = true;
                }
                optgroup.appendChild(option);
            });
            select.appendChild(optgroup);
        }
        
        // Add tags
        if (tagsCache.length > 0) {
            const optgroup = document.createElement('optgroup');
            optgroup.label = 'Tags';
            tagsCache.forEach(tag => {
                const option = document.createElement('option');
                option.value = tag.name;
                option.textContent = '🏷 ' + tag.name;
                optgroup.appendChild(option);
            });
            select.appendChild(optgroup);
        }
    }
    
    // Refresh branches from GitHub
    async function refreshBranches() {
        const repo = document.getElementById('repoSelect').value;
        if (!repo) {
            alert('Please select a repository first');
            return;
        }
        
        const btn = document.getElementById('refreshBtn');
        btn.disabled = true;
        btn.textContent = '⏳ Loading...';
        
        try {
            await loadBranches(repo, true);
            await loadTags(repo);
            updateQuickBranchSelect();
        } finally {
            btn.disabled = false;
            btn.textContent = '🔄 Refresh';
        }
    }
    
    // Tab switching
    document.querySelectorAll('.ref-tab').forEach(tab => {
        tab.addEventListener('click', function() {
            document.querySelectorAll('.ref-tab').forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            currentRefType = this.dataset.type;
            
            if (currentRefType === 'branch') {
                populateBranchSelect(branchesCache, 'branch');
            } else {
                populateBranchSelect(tagsCache, 'tag');
            }
        });
    });
    
    // Repo change handler
    document.getElementById('repoSelect')?.addEventListener('change', async function() {
        await loadBranches(this.value);
        await loadTags(this.value);
        updateQuickBranchSelect();
    });
    
    // Quick switch branch and pull
    async function quickSwitchBranch() {
        const branch = document.getElementById('quickBranchSelect').value;
        if (!branch) {
            alert('Please select a branch');
            return;
        }
        
        if (!confirm(`Switch to "${branch}" and pull latest changes?`)) {
            return;
        }
        
        const output = document.getElementById('output');
        output.innerHTML = '<span class="loading"></span> Switching to ' + branch + '...';
        output.style.color = '#fff';
        
        try {
            const response = await fetch('?action=git', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'operation=checkout&branch=' + encodeURIComponent(branch)
            });
            
            const result = await response.json();
            
            output.innerHTML = result.output || (result.success ? 'Done!' : 'No output');
            output.style.color = result.success ? '#34d399' : '#f87171';
            
            // Update displayed branch
            if (result.success) {
                const display = document.getElementById('currentBranchDisplay');
                if (display) display.textContent = branch;
            }
            
        } catch (e) {
            output.innerHTML = 'Error: ' + e.message;
            output.style.color = '#f87171';
        }
    }
    
    // Git operations
    async function gitAction(operation) {
        const output = document.getElementById('output');
        output.innerHTML = '<span class="loading"></span> Running...';
        output.style.color = '#fff';
        
        try {
            const response = await fetch('?action=git', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'operation=' + operation
            });
            
            const result = await response.json();
            
            output.innerHTML = result.output || (result.success ? 'Done!' : 'No output');
            output.style.color = result.success ? '#34d399' : '#f87171';
            
        } catch (e) {
            output.innerHTML = 'Error: ' + e.message;
            output.style.color = '#f87171';
        }
    }
    
    // Directory Picker
    function openDirectoryPicker() {
        document.getElementById('dirPickerModal').classList.remove('hidden');
        const currentTarget = document.getElementById('targetDir').value;
        currentBrowsePath = currentTarget || '/home';
        browseTo(currentBrowsePath);
    }
    
    function closeDirectoryPicker() {
        document.getElementById('dirPickerModal').classList.add('hidden');
    }
    
    async function browseTo(path) {
        const dirList = document.getElementById('dirList');
        dirList.innerHTML = '<li class="dir-empty"><span class="loading"></span> Loading...</li>';
        
        try {
            const response = await fetch('?action=api_browse&path=' + encodeURIComponent(path));
            const data = await response.json();
            
            if (data.error) {
                // Try parent directory on error
                if (path !== '/home') {
                    browseTo('/home');
                    return;
                }
                dirList.innerHTML = '<li class="dir-empty">' + data.error + '</li>';
                return;
            }
            
            currentBrowsePath = data.current;
            selectedPath = data.current;
            document.getElementById('currentPathDisplay').textContent = data.current;
            document.getElementById('upBtn').disabled = !data.can_go_up;
            
            if (data.directories.length === 0) {
                dirList.innerHTML = '<li class="dir-empty">No subdirectories (you can select this folder)</li>';
                return;
            }
            
            dirList.innerHTML = '';
            
            data.directories.forEach(dir => {
                const li = document.createElement('li');
                li.className = 'dir-item';
                li.onclick = () => browseTo(dir.path);
                
                let badges = '';
                if (dir.has_git) badges += '<span class="badge badge-git">Git</span>';
                if (!dir.writable) badges += '<span class="badge badge-readonly">Read-only</span>';
                
                li.innerHTML = `
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>
                    </svg>
                    <span class="dir-name">${dir.name}</span>
                    <div class="dir-badges">${badges}</div>
                `;
                
                dirList.appendChild(li);
            });
            
        } catch (e) {
            dirList.innerHTML = '<li class="dir-empty">Error loading directory</li>';
        }
    }
    
    function navigateUp() {
        const parent = currentBrowsePath.split('/').slice(0, -1).join('/') || '/home';
        browseTo(parent);
    }
    
    function selectDirectory() {
        document.getElementById('targetDir').value = selectedPath;
        closeDirectoryPicker();
    }
    
    // Close modal on overlay click
    document.getElementById('dirPickerModal')?.addEventListener('click', function(e) {
        if (e.target === this) closeDirectoryPicker();
    });
    
    // Initialize
    document.addEventListener('DOMContentLoaded', loadRepos);
    </script>
</body>
</html>
