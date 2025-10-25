<?php
// Enable comprehensive error reporting and display
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/debug_errors.log');

// Start output buffering to catch any stray output before headers
ob_start();

// Add fatal error handler
register_shutdown_function(function () {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        http_response_code(500);
        echo '<pre style="padding:20px;background:#fff3f3;border:1px solid #f87171;color:#7f1d1d;font-family:monospace;">';
        echo '=== FATAL ERROR IN FORUM INDEX ===\n';
        echo 'Message: ' . htmlspecialchars($error['message']) . "\n";
        echo 'File: ' . htmlspecialchars($error['file']) . "\n";
        echo 'Line: ' . $error['line'] . "\n";
        echo 'Type: ' . $error['type'];
        echo '</pre>';
        error_log("FATAL ERROR IN FORUM INDEX: " . print_r($error, true));
    }
});

try {
    require_once 'config.php';
} catch (Throwable $e) {
    die('<pre style="color:red;font-family:monospace;padding:20px;">ERROR loading config.php: ' . htmlspecialchars($e->getMessage()) . "\n" . htmlspecialchars($e->getTraceAsString()) . '</pre>');
}

try {
    require_once 'Database.php';
} catch (Throwable $e) {
    die('<pre style="color:red;font-family:monospace;padding:20px;">ERROR loading Database.php: ' . htmlspecialchars($e->getMessage()) . "\n" . htmlspecialchars($e->getTraceAsString()) . '</pre>');
}

try {
    require_once 'Auth.php';
} catch (Throwable $e) {
    die('<pre style="color:red;font-family:monospace;padding:20px;">ERROR loading Auth.php: ' . htmlspecialchars($e->getMessage()) . "\n" . htmlspecialchars($e->getTraceAsString()) . '</pre>');
}

try {
    require_once 'PostManager.php';
} catch (Throwable $e) {
    die('<pre style="color:red;font-family:monospace;padding:20px;">ERROR loading PostManager.php: ' . htmlspecialchars($e->getMessage()) . "\n" . htmlspecialchars($e->getTraceAsString()) . '</pre>');
}

// Early debug logging for POST/FILES data
if (isset($_GET['debug']) && ($_POST || $_FILES)) {
    error_log("=== EARLY DEBUG - POST DATA ===");
    error_log("POST: " . print_r($_POST, true));
    error_log("FILES: " . print_r($_FILES, true));
    error_log("Content-Type: " . ($_SERVER['CONTENT_TYPE'] ?? 'Not set'));
    error_log("Content-Length: " . ($_SERVER['CONTENT_LENGTH'] ?? 'Not set'));
    error_log("===============================");
}

try {
    $auth = new Auth();
} catch (Throwable $e) {
    die('<pre style="color:red;font-family:monospace;padding:20px;">ERROR creating Auth instance: ' . htmlspecialchars($e->getMessage()) . "\n" . htmlspecialchars($e->getTraceAsString()) . '</pre>');
}

try {
    $postManager = new PostManager();
} catch (Throwable $e) {
    die('<pre style="color:red;font-family:monospace;padding:20px;">ERROR creating PostManager instance: ' . htmlspecialchars($e->getMessage()) . "\n" . htmlspecialchars($e->getTraceAsString()) . '</pre>');
}

try {
    $db = Database::getInstance();
} catch (Throwable $e) {
    die('<pre style="color:red;font-family:monospace;padding:20px;">ERROR creating Database instance: ' . htmlspecialchars($e->getMessage()) . "\n" . htmlspecialchars($e->getTraceAsString()) . '</pre>');
}

// Handle logout
if (isset($_GET['logout'])) {
    $auth->logout();
    header('Location: index.php');
    exit;
}

// Check remember me token
try {
    if (!$auth->isLoggedIn() && isset($_COOKIE['remember_token'])) {
        $user = $db->fetch(
            "SELECT * FROM forum_users WHERE remember_token = ? AND remember_expires_at > NOW() AND is_banned = 0",
            [$_COOKIE['remember_token']]
        );
        
        if ($user) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['csrf_token'] = $auth->generateCSRFToken();
        }
    }
} catch (Throwable $e) {
    error_log("ERROR in remember me token check: " . $e->getMessage());
    // Continue without remember me login
}

try {
    $currentUser = $auth->getCurrentUser();
} catch (Throwable $e) {
    error_log("ERROR getting current user: " . $e->getMessage());
    $currentUser = null;
}

// Handle AJAX requests
if (isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    
    if (!$auth->validateCSRF($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }
    
    switch ($_POST['action']) {
        case 'vote':
            if (!$currentUser) {
                echo json_encode(['success' => false, 'message' => 'Login required']);
                exit;
            }
            
            $result = $postManager->vote(
                $currentUser['id'],
                $_POST['type'],
                (int)$_POST['id'],
                (int)$_POST['vote']
            );
            echo json_encode($result);
            exit;
            
        case 'comment':
            if (!$currentUser) {
                echo json_encode(['success' => false, 'message' => 'Login required']);
                exit;
            }
            
            $result = $postManager->addComment(
                $currentUser['id'],
                (int)$_POST['post_id'],
                $_POST['content']
            );
            echo json_encode($result);
            exit;
            
        case 'load_more':
            $page = (int)($_POST['page'] ?? 1);
            $sort = $_POST['sort'] ?? 'hot';
            $posts = $postManager->getFeed($page, $sort);
            echo json_encode(['success' => true, 'posts' => $posts]);
            exit;
            
        case 'delete_post':
            if (!$currentUser) {
                echo json_encode(['success' => false, 'message' => 'Login required']);
                exit;
            }
            
            $result = $postManager->deletePost(
                (int)$_POST['post_id'],
                $currentUser['id']
            );
            echo json_encode($result);
            exit;
    }
}

// Handle new post submission
if ($_POST && isset($_POST['create_post']) && $currentUser) {
    if ($auth->validateCSRF($_POST['csrf_token'] ?? '')) {
        $mediaFiles = [];
        if (isset($_FILES['media']) && is_array($_FILES['media']['name'])) {
            error_log("Media files received: " . count($_FILES['media']['name']));
            for ($i = 0; $i < count($_FILES['media']['name']); $i++) {
                error_log("File $i - Name: " . $_FILES['media']['name'][$i] . ", Error: " . $_FILES['media']['error'][$i] . ", Size: " . $_FILES['media']['size'][$i]);
                if ($_FILES['media']['error'][$i] === UPLOAD_ERR_OK) {
                    $mediaFiles[] = [
                        'name' => $_FILES['media']['name'][$i],
                        'type' => $_FILES['media']['type'][$i],
                        'tmp_name' => $_FILES['media']['tmp_name'][$i],
                        'error' => $_FILES['media']['error'][$i],
                        'size' => $_FILES['media']['size'][$i]
                    ];
                }
            }
        } else {
            error_log("No media files received or not array format");
        }
        error_log("Total valid media files: " . count($mediaFiles));
        
        $result = $postManager->createPost(
            $currentUser['id'],
            $_POST['title'],
            $_POST['content'],
            $_POST['link_url'] ?? null,
            $_POST['flair_type'] ?? null,
            null, // flair_value removed
            $mediaFiles,
            $_POST['flair_trainno'] ?? null,
            $_POST['flair_locono'] ?? null,
            $_POST['flair_stationcode'] ?? null
        );
        
        if ($result['success']) {
            error_log("Post created successfully with ID: " . $result['post_id'] . ", Media files: " . count($mediaFiles));
            header('Location: post.php?id=' . $result['post_id']);
            exit;
        } else {
            error_log("Post creation failed: " . $result['message']);
            $error = $result['message'];
        }
    } else {
        $error = 'Invalid CSRF token';
    }
}

// Get feed
$sort = $_GET['sort'] ?? 'hot';
try {
    $posts = $postManager->getFeed(1, $sort);
} catch (Throwable $e) {
    error_log("ERROR getting posts feed: " . $e->getMessage());
    $posts = [];
}

// Get pinned post
try {
    $pinnedPost = $db->fetch("
        SELECT p.*, u.username 
        FROM forum_posts p 
        JOIN forum_users u ON p.user_id = u.id 
        WHERE p.is_pinned = 1 AND p.is_deleted = 0 
        ORDER BY p.created_at DESC 
        LIMIT 1
    ");
} catch (Throwable $e) {
    error_log("ERROR getting pinned post: " . $e->getMessage());
    $pinnedPost = null;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RailJournal - Railway Community Forum</title>
    <!-- Cache bust: <?= time() ?> -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
    <style>
        :root {
            --brand: #2563eb;
            --brand-secondary: #3b82f6;
            --text: #0f172a;
            --muted: #64748b;
            --bg: #ffffff;
            --surface-strong: rgba(255, 255, 255, 0.95);
            --stroke: rgba(148, 163, 184, 0.3);
            --hover: #f1f5f9;
            --shadow-soft: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            --radius-md: 12px;
            --blue: #0f65c9;
            --green: #2e7d32;
            --orange: #ff9800;
            --border: #e2e8f0;
            --card-bg: #ffffff;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.6;
            min-height: 100vh;
        }
        
        .bg-glow {
            position: fixed;
            inset: -20vmax;
            z-index: -2;
            filter: blur(60px);
            background:
                radial-gradient(40vmax 35vmax at 20% 25%, rgba(15,101,201,.06), transparent 60%),
                radial-gradient(40vmax 35vmax at 75% 80%, rgba(46,125,50,.04), transparent 60%);
            animation: bgFloat 20s ease-in-out infinite alternate;
        }
        
        @keyframes bgFloat {
            from { transform: translate(-0.5%, -0.5%); }
            to { transform: translate(0.5%, 0.5%); }
        }
        

        
        .bg-glow {
            position: fixed;
            inset: -40vh -40vw 0;
            background: radial-gradient(ellipse at top, rgba(59, 130, 246, 0.18) 0%, rgba(59, 130, 246, 0) 60%),
                        radial-gradient(ellipse at center, rgba(14, 165, 233, 0.16) 0%, rgba(14, 165, 233, 0) 70%);
            filter: blur(30px);
            opacity: 0.85;
            pointer-events: none;
            z-index: 0;
        }

        .main-wrapper {
            min-height: 100vh;
            background: #DAE0E6;
            padding-top: 80px;
        }

        .content-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            gap: 24px;
            padding: 20px;
        }

        .main-content {
            flex: 1;
            max-width: 640px;
        }

        .sidebar {
            width: 312px;
            position: sticky;
            top: 100px;
            height: fit-content;
        }

        /* Create Post Card */
        .create-post-card {
            background: white;
            border: 1px solid #ccc;
            border-radius: 4px;
            padding: 8px;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .create-post-avatar {
            width: 38px;
            height: 38px;
        }

        .user-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: var(--brand);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 16px;
        }

        .create-post-input {
            flex: 1;
            background: #f6f7f8;
            border: 1px solid #ccc;
            border-radius: 4px;
            padding: 8px 16px;
            font-family: inherit;
            font-size: 14px;
            color: #878a8c;
            cursor: pointer;
            text-align: left;
        }

        .create-post-input:hover {
            border-color: var(--brand);
        }

        .create-post-actions {
            display: flex;
            gap: 4px;
        }

        .create-action-btn {
            width: 32px;
            height: 32px;
            border: none;
            background: transparent;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #878a8c;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .create-action-btn:hover {
            background: #f6f7f8;
        }

        /* Login Prompt Card */
        .login-prompt-card {
            background: white;
            border: 1px solid #ccc;
            border-radius: 4px;
            padding: 16px;
            margin-bottom: 16px;
            text-align: center;
        }

        .login-prompt-card h3 {
            color: var(--text);
            margin-bottom: 8px;
        }

        .login-prompt-card p {
            color: var(--muted);
            margin-bottom: 16px;
        }

        .login-actions {
            display: flex;
            gap: 8px;
            justify-content: center;
        }

        /* Sort Tabs */
        .sort-tabs {
            background: white;
            border: 1px solid #ccc;
            border-radius: 4px 4px 0 0;
            display: flex;
            border-bottom: none;
        }

        .sort-tab {
            flex: 1;
            padding: 12px 16px;
            text-decoration: none;
            color: var(--muted);
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 6px;
            justify-content: center;
            transition: all 0.2s ease;
            border-right: 1px solid #ccc;
        }

        .sort-tab:last-child {
            border-right: none;
        }

        .sort-tab:hover {
            background: #f6f7f8;
        }

        .sort-tab.active {
            color: var(--brand);
            border-bottom: 2px solid var(--brand);
            background: white;
        }

        .sort-tab .material-symbols-outlined {
            font-size: 18px;
        }

        /* Posts Feed */
        .posts-feed {
            background: white;
            border: 1px solid #ccc;
            border-radius: 0 0 4px 4px;
        }

        /* Reddit Post Cards */
        .reddit-post {
            display: flex;
            background: white;
            border-bottom: 1px solid #ccc;
            padding: 8px;
            transition: all 0.2s ease;
        }

        .reddit-post:hover {
            background: #f8f9fa;
        }

        .reddit-post:last-child {
            border-bottom: none;
        }

        .reddit-post.pinned {
            background: #f7fcff;
            border-left: 3px solid var(--brand);
        }

        .post-vote {
            width: 40px;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 4px;
            margin-right: 8px;
        }

        .vote-btn {
            background: none;
            border: none;
            width: 24px;
            height: 24px;
            border-radius: 2px;
            cursor: pointer;
            color: #878a8c;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }

        .vote-btn:hover {
            background: #f6f7f8;
        }

        .vote-btn.upvote.active {
            color: #ff4500;
        }

        .vote-btn.downvote.active {
            color: #7193ff;
        }

        .vote-count {
            font-size: 12px;
            font-weight: 700;
            color: var(--text);
            margin: 2px 0;
        }

        .pin-indicator {
            color: var(--brand);
        }

        .post-content {
            flex: 1;
            min-width: 0;
        }

        .post-meta {
            font-size: 12px;
            color: var(--muted);
            margin-bottom: 8px;
            line-height: 1.3;
        }

        .community {
            font-weight: 700;
            color: var(--text);
        }

        .separator {
            margin: 0 4px;
        }

        .author {
            font-weight: 500;
        }

        .pinned-label {
            color: var(--brand);
            font-weight: 600;
        }

        .post-title {
            margin: 0 0 8px 0;
            font-size: 18px;
            font-weight: 400;
            line-height: 1.3;
        }

        .post-title a {
            color: var(--text);
            text-decoration: none;
        }

        .post-title a:hover {
            color: var(--brand);
        }

        .post-flairs {
            margin-bottom: 8px;
        }

        .post-flair {
            display: inline-block;
            background: #0079d3;
            color: white;
            font-size: 11px;
            font-weight: 500;
            padding: 2px 8px;
            border-radius: 12px;
            margin-right: 4px;
        }

        .post-text {
            font-size: 14px;
            line-height: 1.5;
            color: var(--text);
            margin-bottom: 8px;
            max-height: 200px;
            overflow: hidden;
        }

        .post-link {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            color: var(--brand);
            text-decoration: none;
            font-size: 14px;
            margin-bottom: 8px;
        }

        .post-media {
            margin-bottom: 8px;
        }

        .post-media img {
            max-width: 100%;
            height: auto;
            border-radius: 4px;
            cursor: pointer;
        }

        .post-actions {
            display: flex;
            gap: 8px;
            margin-top: 8px;
        }

        .action-btn {
            background: none;
            border: none;
            color: var(--muted);
            font-size: 12px;
            font-weight: 700;
            padding: 4px 8px;
            border-radius: 2px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 4px;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .action-btn:hover {
            background: #f6f7f8;
        }

        .action-btn.danger {
            color: #ff4500;
        }

        .action-btn .material-symbols-outlined {
            font-size: 16px;
        }

        /* Sidebar Cards */
        .community-card,
        .rules-card {
            background: white;
            border: 1px solid #ccc;
            border-radius: 4px;
            margin-bottom: 16px;
            overflow: hidden;
        }

        .community-header {
            background: var(--brand);
            color: white;
            padding: 12px 16px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .community-icon {
            font-size: 20px;
        }

        .community-info h3 {
            margin: 0;
            font-size: 16px;
        }

        .community-info p {
            margin: 0;
            font-size: 12px;
            opacity: 0.9;
        }

        .community-description {
            padding: 12px 16px;
            font-size: 13px;
            line-height: 1.4;
            color: var(--text);
        }

        .community-stats {
            display: flex;
            padding: 12px 16px;
            border-top: 1px solid #edeff1;
            border-bottom: 1px solid #edeff1;
        }

        .stat {
            flex: 1;
            text-align: center;
        }

        .stat-number {
            font-size: 16px;
            font-weight: 700;
            color: var(--text);
        }

        .stat-label {
            font-size: 12px;
            color: var(--muted);
        }

        .rules-card {
            padding: 16px;
        }

        .rules-card h4 {
            margin: 0 0 12px 0;
            font-size: 14px;
            font-weight: 600;
            color: var(--text);
        }

        .rule {
            display: flex;
            gap: 8px;
            margin-bottom: 8px;
            font-size: 13px;
        }

        .rule-number {
            color: var(--muted);
            font-weight: 600;
            min-width: 20px;
        }

        .rule-text {
            color: var(--text);
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 14px;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s ease;
            border: 1px solid transparent;
            line-height: 1;
        }

        .btn-primary {
            background: var(--brand);
            color: white;
        }

        .btn-primary:hover {
            background: #1c5fb7;
        }

        .btn-outline {
            background: transparent;
            color: var(--brand);
            border: 1px solid var(--brand);
        }

        .btn-outline:hover {
            background: var(--brand);
            color: white;
        }

        .full-width {
            width: 100%;
            margin: 12px 16px;
            margin-left: 0;
            margin-right: 0;
        }

        .load-more {
            padding: 16px;
            text-align: center;
        }
        
        .header {
            position: sticky;
            top: 0;
            z-index: 100;
            backdrop-filter: blur(20px);
            background: rgba(255, 255, 255, 0.9);
            border-bottom: 1px solid var(--stroke);
            box-shadow: 0 24px 48px -32px rgba(15, 23, 42, 0.45);
        }
        
        .header-content {
            max-width: 1180px;
            margin: 0 auto;
            padding: 14px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
        }
        
        .brand-link {
            display: inline-flex;
            align-items: center;
            text-decoration: none;
            font-weight: 700;
            font-size: 18px;
            letter-spacing: 0.02em;
            color: var(--text);
        }
        
        .brand-link:hover {
            color: var(--brand);
        }
        
        .search-container {
            flex: 1;
            max-width: 400px;
            margin: 0 24px;
        }
        
        .search-input-wrapper {
            position: relative;
            width: 100%;
        }
        
        .nav-search-input {
            width: 100%;
            height: 38px;
            border: 1px solid rgba(148, 163, 184, 0.28);
            border-radius: 19px;
            background: rgba(255, 255, 255, 0.7);
            padding: 0 16px 0 44px;
            font-family: inherit;
            font-size: 14px;
            color: var(--text);
            outline: none;
            transition: all 0.2s ease;
        }
        
        .nav-search-input::placeholder {
            color: var(--muted);
        }
        
        .nav-search-input:focus {
            border-color: var(--brand);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
            background: rgba(255, 255, 255, 0.95);
        }
        
        .search-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--muted);
            font-size: 20px;
            pointer-events: none;
            z-index: 1;
        }
        
        .search-results {
            position: absolute;
            top: calc(100% + 8px);
            left: 0;
            right: 0;
            background: var(--surface-strong);
            border: 1px solid var(--stroke);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-soft);
            max-height: 400px;
            overflow-y: auto;
            z-index: 230;
        }
        
        .search-result-item {
            display: block;
            padding: 12px 16px;
            text-decoration: none;
            color: var(--text);
            border-bottom: 1px solid var(--stroke);
            transition: all 0.2s ease;
        }
        
        .search-result-item:last-child {
            border-bottom: none;
        }
        
        .search-result-item:hover {
            background: var(--hover);
            color: var(--brand);
        }
        
        .search-result-title {
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 4px;
        }
        
        .search-result-meta {
            font-size: 12px;
            color: var(--muted);
        }
        
        .search-empty {
            padding: 20px;
            text-align: center;
            color: var(--muted);
            font-size: 14px;
        }
        
        @media (max-width: 768px) {
            .search-container {
                display: none;
            }
        }
        
        .topbar-actions {
            display: inline-flex;
            align-items: center;
            gap: 12px;
        }
        
        .material-symbols-outlined {
            font-variation-settings:
                'FILL' 0,
                'wght' 300,
                'GRAD' 0,
                'opsz' 24;
        }
        
        .icon-button {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            border: 1px solid rgba(148, 163, 184, 0.28);
            background: rgba(255, 255, 255, 0.7);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--muted);
            padding: 0;
            line-height: 1;
            font-family: inherit;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s ease;
            position: relative;
        }
        
        .icon-button .material-symbols-outlined {
            font-size: 22px;
        }
        
        .icon-button:hover,
        .icon-button:focus {
            color: var(--brand);
            border-color: rgba(37, 99, 235, 0.5);
            box-shadow: 0 14px 24px -22px rgba(37, 99, 235, 0.55);
        }
        
        .icon-button:focus {
            outline: none;
        }
        
        .icon-button--accent {
            background: linear-gradient(135deg, var(--brand), var(--brand-secondary));
            color: #fff;
            border-color: transparent;
            box-shadow: 0 16px 28px -20px rgba(37, 99, 235, 0.6);
        }
        
        .icon-button--accent:hover,
        .icon-button--accent:focus {
            box-shadow: 0 20px 34px -24px rgba(37, 99, 235, 0.65);
        }
        
        .notification-count {
            position: absolute;
            top: -6px;
            right: -4px;
            background: var(--brand-secondary);
            color: #fff;
            font-size: 10px;
            font-weight: 700;
            padding: 2px 5px;
            border-radius: 999px;
            min-width: 18px;
            text-align: center;
        }
        
        .notification-container {
            position: relative;
        }
        
        .notification-trigger {
            position: relative;
        }
        
        .notification-panel {
            position: absolute;
            top: calc(100% + 12px);
            right: 0;
            width: 320px;
            background: var(--surface-strong);
            border: 1px solid var(--stroke);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-soft);
            padding: 16px;
            display: none;
            flex-direction: column;
            gap: 12px;
            z-index: 220;
        }
        
        .notification-panel[data-open="true"] {
            display: flex;
        }
        
        .notification-panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-weight: 600;
            color: var(--text);
        }
        
        .notification-refresh {
            border: none;
            background: transparent;
            color: var(--brand);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            padding: 4px 0;
        }
        
        .notification-refresh:hover {
            text-decoration: underline;
        }
        
        .notification-list {
            max-height: 320px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .notification-item {
            display: block;
            text-decoration: none;
            background: rgba(255, 255, 255, 0.7);
            border-radius: 12px;
            padding: 12px;
            border: 1px solid rgba(148, 163, 184, 0.2);
            transition: all 0.2s ease;
            color: var(--text);
        }
        
        .notification-item.unread {
            border-color: rgba(37, 99, 235, 0.35);
            background: rgba(37, 99, 235, 0.08);
        }
        
        .notification-item:hover {
            border-color: rgba(37, 99, 235, 0.45);
            box-shadow: 0 12px 24px -18px rgba(37, 99, 235, 0.45);
        }
        
        .notification-item-title {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 6px;
        }
        
        .notification-item-message {
            font-size: 13px;
            color: var(--muted);
            margin-bottom: 8px;
        }
        
        .notification-time {
            font-size: 12px;
            color: rgba(71, 85, 105, 0.85);
        }
        
        .notification-empty,
        .notification-loading {
            font-size: 13px;
            color: var(--muted);
            text-align: center;
            padding: 16px;
        }
        
        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }
        
        .profile-menu {
            position: relative;
        }
        
        .profile-dropdown {
            position: absolute;
            top: calc(100% + 10px);
            right: 0;
            background: var(--surface-strong);
            border: 1px solid var(--stroke);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-soft);
            padding: 12px;
            min-width: 200px;
            display: none;
            flex-direction: column;
            gap: 8px;
            z-index: 210;
        }
        
        .profile-dropdown[data-open="true"] {
            display: flex;
        }
        
        .profile-meta {
            display: flex;
            flex-direction: column;
            gap: 2px;
            padding: 8px 0;
            border-bottom: 1px solid var(--stroke);
            margin-bottom: 8px;
        }
        
        .profile-name {
            font-weight: 600;
            color: var(--text);
        }
        
        .profile-karma {
            font-size: 13px;
            color: var(--muted);
        }
        
        .profile-dropdown a {
            display: block;
            text-decoration: none;
            color: var(--text);
            padding: 8px 12px;
            border-radius: 8px;
            transition: all 0.2s ease;
        }
        
        .profile-dropdown a:hover {
            background: var(--hover);
            color: var(--brand);
        }
        
        .post-composer {
            background: #fff;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .post-composer h3 {
            margin-bottom: 15px;
            color: #333;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }
        
        .form-control {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #007bff;
        }
        
        textarea.form-control {
            min-height: 100px;
            resize: vertical;
        }
        
        .flair-group {
            display: flex;
            gap: 10px;
            align-items: end;
        }
        
        .flair-group .form-group {
            margin-bottom: 0;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        
        .btn-primary {
            background: #007bff;
            color: #fff;
        }
        
        .btn-primary:hover {
            background: #0056b3;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: #fff;
        }
        
        .btn-outline {
            background: transparent;
            border: 1px solid #ddd;
            color: #666;
        }
        
        .sort-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .sort-tab {
            padding: 8px 16px;
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 20px;
            text-decoration: none;
            color: #666;
            font-size: 14px;
        }
        
        .sort-tab.active {
            background: #007bff;
            color: #fff;
            border-color: #007bff;
        }
        
        .post-card {
            background: #fff;
            border-radius: 8px;
            margin-bottom: 15px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .post-card.pinned {
            border-left: 4px solid #28a745;
        }
        
        .post-header {
            padding: 15px 20px 0;
            display: flex;
            flex-direction: column;
            gap: 8px;
            font-size: 14px;
            color: #666;
        }
        
        .post-meta {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .post-author {
            font-weight: 500;
            color: var(--text);
        }
        
        .post-time {
            color: var(--muted);
        }
        
        .post-flairs {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        
        .post-flair {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 500;
            line-height: 1;
        }
        
        .flair-general {
            background: var(--blue);
            color: white;
        }
        
        .flair-train {
            background: #10b981;
            color: white;
        }
        
        .flair-loco {
            background: #f59e0b;
            color: white;
        }
        
        .flair-station {
            background: #8b5cf6;
            color: white;
        }
        
        .post-content {
            padding: 10px 20px;
        }
        
        .post-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
        }
        
        .post-text {
            color: #666;
            margin-bottom: 10px;
        }
        
        .post-media {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin: 10px 0;
        }
        
        .post-media img {
            max-width: 200px;
            max-height: 150px;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .post-actions {
            padding: 10px 20px;
            border-top: 1px solid #f0f0f0;
            display: flex;
            gap: 20px;
            align-items: center;
        }
        
        .vote-buttons {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .vote-btn {
            background: none;
            border: none;
            color: #666;
            cursor: pointer;
            padding: 5px;
            border-radius: 4px;
        }
        
        .vote-btn:hover {
            background: #f0f0f0;
        }
        
        .vote-btn.active.upvote {
            color: #ff4500;
        }
        
        .vote-btn.active.downvote {
            color: #7193ff;
        }
        
        .post-link {
            color: #007bff;
            text-decoration: none;
            font-size: 14px;
        }
        
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
        }
        
        .login-prompt {
            text-align: center;
            padding: 40px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .media-preview {
            display: flex;
            gap: 10px;
            margin-top: 10px;
            flex-wrap: wrap;
        }
        
        .media-item {
            position: relative;
            max-width: 100px;
        }
        
        .media-item img {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 4px;
        }
        
        .remove-media {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #dc3545;
            color: #fff;
            border: none;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            cursor: pointer;
            font-size: 12px;
        }
        
        .load-more {
            text-align: center;
            padding: 20px;
        }
        
        /* Simple Post Composer Styles */
        .simple-post-composer {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 8px;
            margin-bottom: 20px;
            padding: 16px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .post-form {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        
        .title-input {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 16px;
            font-weight: 500;
            font-family: inherit;
            background: var(--bg);
            transition: all 0.2s ease;
        }
        
        .title-input:focus {
            outline: none;
            border-color: var(--blue);
            box-shadow: 0 0 0 3px rgba(15, 101, 201, 0.1);
        }
        
        .body-textarea {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
            background: var(--bg);
            resize: vertical;
            min-height: 80px;
            transition: all 0.2s ease;
        }
        
        .body-textarea:focus {
            outline: none;
            border-color: var(--blue);
            box-shadow: 0 0 0 3px rgba(15, 101, 201, 0.1);
        }
        
        .action-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid var(--border);
            padding-top: 12px;
        }
        
        .action-icons {
            display: flex;
            gap: 8px;
        }
        
        .icon-btn {
            background: none;
            border: 1px solid var(--border);
            padding: 8px;
            border-radius: 6px;
            cursor: pointer;
            color: var(--muted);
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .icon-btn:hover {
            background: var(--hover);
            color: var(--text);
            border-color: var(--blue);
        }
        
        .icon-btn.active {
            background: var(--blue);
            color: white;
            border-color: var(--blue);
        }
        
        .post-btn {
            background: var(--blue);
            color: white;
            border: none;
            padding: 8px 24px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.2s ease;
        }
        
        .post-btn:hover {
            background: #0d5bb3;
            transform: translateY(-1px);
        }
        
        .post-btn:disabled {
            background: var(--muted);
            cursor: not-allowed;
            transform: none;
        }
        
        .media-preview {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
            gap: 8px;
            padding: 12px;
            background: var(--hover);
            border-radius: 6px;
            border: 1px solid var(--border);
        }
        
        .media-item {
            position: relative;
            border-radius: 4px;
            overflow: hidden;
        }
        
        .media-item img {
            width: 100%;
            height: 80px;
            object-fit: cover;
        }
        
        .remove-media {
            position: absolute;
            top: 4px;
            right: 4px;
            background: rgba(0,0,0,0.7);
            color: white;
            border: none;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            cursor: pointer;
            font-size: 12px;
        }
        
        .flair-menu {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 16px;
            margin-top: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .flair-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }
        
        .flair-header h4 {
            margin: 0;
            font-size: 16px;
            font-weight: 600;
            color: var(--text);
        }
        
        .close-flair {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            color: var(--muted);
            padding: 0;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .close-flair:hover {
            color: var(--text);
        }
        
        .flair-inputs {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        
        .flair-group {
            position: relative;
        }
        
        .flair-group label {
            display: block;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 6px;
            color: var(--text);
        }
        
        .flair-group input {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border);
            border-radius: 6px;
            font-size: 14px;
            font-family: inherit;
            background: var(--bg);
            transition: all 0.2s ease;
        }
        
        .flair-group input:focus {
            outline: none;
            border-color: var(--blue);
            box-shadow: 0 0 0 3px rgba(15, 101, 201, 0.1);
        }
        
        .autocomplete-container {
            position: relative;
        }
        
        .suggestions {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid var(--border);
            border-top: none;
            border-radius: 0 0 6px 6px;
            max-height: 150px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .suggestion-item {
            padding: 10px 12px;
            cursor: pointer;
            font-size: 14px;
            border-bottom: 1px solid var(--border);
            transition: background 0.1s ease;
        }
        
        .suggestion-item:last-child {
            border-bottom: none;
        }
        
        .suggestion-item:hover,
        .suggestion-item.selected {
            background: var(--hover);
        }
        
        .selected-flairs {
            margin-top: 12px;
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        
        .selected-flair {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 8px;
            background: var(--blue);
            color: white;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .remove-flair {
            background: none;
            border: none;
            color: rgba(255,255,255,0.8);
            cursor: pointer;
            padding: 0;
            font-size: 14px;
            line-height: 1;
        }
        
        .remove-flair:hover {
            color: white;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }
            
            .header-content {
                padding: 0 10px;
            }
            
            .flair-group {
                flex-direction: column;
                gap: 15px;
                align-items: stretch;
            }
            
            .simple-post-composer {
                padding: 12px;
            }
            
            .action-bar {
                flex-direction: column;
                gap: 12px;
                align-items: stretch;
            }
            
            .action-icons {
                justify-content: center;
            }
            
            .flair-menu {
                margin: 8px -12px 0 -12px;
                border-radius: 0;
            }
        }
    </style>
</head>
<body>
    <div class="bg-glow"></div>
    <div class="header">
        <div class="header-content">
            <a href="index.php" class="brand-link">RailJournal</a>
            <?php if ($currentUser): ?>
                <div class="search-container">
                    <div class="search-input-wrapper">
                        <span class="material-symbols-outlined search-icon">search</span>
                        <input type="text" id="navSearch" placeholder="Search posts, users, trains..." class="nav-search-input">
                        <div class="search-results" id="searchResults" hidden></div>
                    </div>
                </div>
                <div class="topbar-actions">
                    <a class="icon-button icon-button--accent" href="#post-composer">
                        <span class="material-symbols-outlined" aria-hidden="true">post_add</span>
                        <span class="sr-only">Create a new post</span>
                    </a>
                    <div class="notification-container">
                        <button type="button" class="icon-button notification-trigger" id="notificationToggle" aria-haspopup="true" aria-expanded="false">
                            <span class="material-symbols-outlined" aria-hidden="true">notifications_none</span>
                            <span class="sr-only">Toggle notifications</span>
                            <?php if ($currentUser): $unreadCount = $postManager->getUnreadNotificationCount($currentUser['id']); if ($unreadCount > 0): ?>
                            <span class="notification-count" id="notificationCount"><?= $unreadCount ?></span>
                            <?php endif; endif; ?>
                        </button>
                        <div class="notification-panel" id="notificationPanel" hidden data-open="false">
                            <div class="notification-panel-header">
                                <span>Notifications</span>
                                <button type="button" class="notification-refresh" id="notificationRefresh">Refresh</button>
                            </div>
                            <div class="notification-list" id="notificationList">
                                <div class="notification-empty">You're all caught up.</div>
                            </div>
                        </div>
                    </div>
                    <div class="profile-menu">
                        <button type="button" class="icon-button profile-button" id="profileToggle" aria-haspopup="true" aria-expanded="false">
                            <span class="material-symbols-outlined" aria-hidden="true">person</span>
                            <span class="sr-only">Open profile menu</span>
                        </button>
                        <div class="profile-dropdown" id="profileDropdown" hidden data-open="false">
                            <div class="profile-meta">
                                <span class="profile-name">u/<?= htmlspecialchars($currentUser['username']) ?></span>
                                <span class="profile-karma"><?= number_format((int)($currentUser['karma'] ?? 0)) ?> karma</span>
                            </div>
                            <a href="profile.php?u=<?= urlencode($currentUser['username']) ?>">My Profile</a>
                            <a href="index.php?logout=1">Logout</a>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="topbar-actions">
                    <a class="icon-button" href="login.php">
                        <span class="material-symbols-outlined" aria-hidden="true">login</span>
                        <span class="sr-only">Log in</span>
                    </a>
                    <a class="icon-button icon-button--accent" href="signup.php">
                        <span class="material-symbols-outlined" aria-hidden="true">person_add</span>
                        <span class="sr-only">Sign up</span>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="main-wrapper">
        <div class="content-container">
            <div class="main-content">
                <?php if (isset($error)): ?>
                    <div class="error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <!-- Create Post Section -->
                <?php if ($currentUser): ?>
                    <div class="create-post-card">
                        <div class="create-post-avatar">
                            <div class="user-avatar"><?= strtoupper(substr($currentUser['username'], 0, 1)) ?></div>
                        </div>
                        <button class="create-post-input" onclick="openCreatePostModal()" id="post-composer">
                            Create a post
                        </button>
                        <div class="create-post-actions">
                            <button class="create-action-btn" onclick="openCreatePostModal('image')" title="Image">
                                <span class="material-symbols-outlined">image</span>
                            </button>
                            <button class="create-action-btn" onclick="openCreatePostModal('link')" title="Link">
                                <span class="material-symbols-outlined">link</span>
                            </button>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="login-prompt-card">
                        <h3>Welcome to RailJournal!</h3>
                        <p>Join our community of railway enthusiasts to share stories, photos, and connect with fellow railfans.</p>
                        <div class="login-actions">
                            <a href="login.php" class="btn btn-primary">Log In</a>
                            <a href="signup.php" class="btn btn-outline">Sign Up</a>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Sort Tabs -->
                <div class="sort-tabs">
                    <a href="?sort=hot" class="sort-tab <?= $sort === 'hot' ? 'active' : '' ?>">
                        <span class="material-symbols-outlined">whatshot</span>
                        Hot
                    </a>
                    <a href="?sort=new" class="sort-tab <?= $sort === 'new' ? 'active' : '' ?>">
                        <span class="material-symbols-outlined">fiber_new</span>
                        New
                    </a>
                    <a href="?sort=top" class="sort-tab <?= $sort === 'top' ? 'active' : '' ?>">
                        <span class="material-symbols-outlined">trending_up</span>
                        Top
                    </a>
                </div>
                    
                    <!-- Hidden File Input -->
                    <input type="file" id="media" name="media[]" accept="image/jpeg,image/jpg,image/png,image/webp,image/heic,image/heif" multiple style="display: none;">
                    
                    <!-- Media Preview -->
                    <div id="media-preview" class="media-preview" style="display: none;"></div>
                    
                    <!-- Flair Menu (Hidden by default) -->
                    <div id="flair-menu" class="flair-menu" style="display: none;">
                        <div class="flair-header">
                            <h4>Add Flairs</h4>
                            <button type="button" class="close-flair" id="close-flair">×</button>
                        </div>
                        <div class="flair-inputs">
                            <div class="flair-group">
                                <label>🚂 Train Number</label>
                                <div class="autocomplete-container">
                                    <input type="text" id="flair_trainno" name="flair_trainno" 
                                           placeholder="Search train number..." maxlength="20" autocomplete="off">
                                    <div class="suggestions" id="train-suggestions"></div>
                                </div>
                            </div>
                            
                            <div class="flair-group">
                                <label>🚂 Locomotive Number</label>
                                <div class="autocomplete-container">
                                    <input type="text" id="flair_locono" name="flair_locono" 
                                           placeholder="Search loco number..." maxlength="20" autocomplete="off">
                                    <div class="suggestions" id="loco-suggestions"></div>
                                </div>
                            </div>
                            
                            <div class="flair-group">
                                <label> Station Code</label>
                                <div class="autocomplete-container">
                                    <input type="text" id="flair_stationcode" name="flair_stationcode" 
                                           placeholder="Search station code..." maxlength="10" 
                                           style="text-transform: uppercase;" autocomplete="off">
                                    <div class="suggestions" id="station-suggestions"></div>
                                </div>
                            </div>
                        </div>
                        <div class="selected-flairs" id="selected-flairs"></div>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="login-prompt">
                <h3>Welcome to RailJournal!</h3>
                <p>Join our community of railway enthusiasts to share stories, photos, and connect with fellow railfans.</p>
                <br>
                <a href="login.php" class="btn btn-primary">Login</a>
                <a href="signup.php" class="btn btn-secondary">Sign Up</a>
            </div>
        <?php endif; ?>

                </div>

                <!-- Posts Container -->
                <div class="posts-feed">
                    <?php if ($pinnedPost): ?>
                        <div class="reddit-post pinned">
                            <div class="post-vote">
                                <div class="pin-indicator">
                                    <span class="material-symbols-outlined">push_pin</span>
                                </div>
                            </div>
                            <div class="post-content">
                                <div class="post-meta">
                                    <span class="community">r/railjournal</span>
                                    <span class="separator">•</span>
                                    <span class="author">Posted by u/<?= htmlspecialchars($pinnedPost['username']) ?></span>
                                    <span class="separator">•</span>
                                    <span class="time"><?= (new PostManager())->timeAgo($pinnedPost['created_at']) ?></span>
                                    <span class="pinned-label">• Pinned by moderators</span>
                                </div>
                                <h3 class="post-title">
                                    <a href="post.php?id=<?= $pinnedPost['id'] ?>"><?= htmlspecialchars($pinnedPost['title']) ?></a>
                                </h3>
                                <?php if ($pinnedPost['content']): ?>
                                    <div class="post-text"><?= nl2br(htmlspecialchars($pinnedPost['content'])) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php foreach ($posts as $post): ?>
                        <div class="reddit-post">
                            <div class="post-vote">
                                <?php if ($currentUser): ?>
                                    <button class="vote-btn upvote <?= $post['user_vote'] == 1 ? 'active' : '' ?>" 
                                            onclick="vote('post', <?= $post['id'] ?>, 1)">
                                        <span class="material-symbols-outlined">keyboard_arrow_up</span>
                                    </button>
                                <?php endif; ?>
                                <span class="vote-count"><?= number_format($post['score']) ?></span>
                                <?php if ($currentUser): ?>
                                    <button class="vote-btn downvote <?= $post['user_vote'] == -1 ? 'active' : '' ?>" 
                                            onclick="vote('post', <?= $post['id'] ?>, -1)">
                                        <span class="material-symbols-outlined">keyboard_arrow_down</span>
                                    </button>
                                <?php endif; ?>
                            </div>
                            <div class="post-content">
                                <div class="post-meta">
                                    <span class="community">r/railjournal</span>
                                    <span class="separator">•</span>
                                    <span class="author">Posted by u/<?= htmlspecialchars($post['username']) ?></span>
                                    <span class="separator">•</span>
                                    <span class="time"><?= $post['time_ago'] ?></span>
                                </div>
                                
                                <h3 class="post-title">
                                    <a href="post.php?id=<?= $post['id'] ?>"><?= htmlspecialchars($post['title']) ?></a>
                                </h3>
                                
                                <?php if ($post['flair_display']): ?>
                                    <div class="post-flairs">
                                        <span class="post-flair"><?= htmlspecialchars($post['flair_display']) ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($post['content']): ?>
                                    <div class="post-text"><?= nl2br(htmlspecialchars($post['content_preview'])) ?></div>
                                <?php endif; ?>
                                
                                <?php if ($post['link_url']): ?>
                                    <a href="<?= htmlspecialchars($post['link_url']) ?>" target="_blank" class="post-link">
                                        <span class="material-symbols-outlined">link</span>
                                        <?= htmlspecialchars($post['link_url']) ?>
                                    </a>
                                <?php endif; ?>
                                
                                <?php if (!empty($post['media'])): ?>
                                    <div class="post-media">
                                        <?php foreach ($post['media'] as $media): ?>
                                            <img src="<?= htmlspecialchars($media['path']) ?>" alt="<?= htmlspecialchars($media['name']) ?>"
                                                 onclick="openImageModal(this.src)">
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="post-actions">
                                    <a href="post.php?id=<?= $post['id'] ?>" class="action-btn">
                                        <span class="material-symbols-outlined">comment</span>
                                        <?= $post['comment_count'] ?> Comments
                                    </a>
                                    <button class="action-btn" onclick="sharePost(<?= $post['id'] ?>)">
                                        <span class="material-symbols-outlined">share</span>
                                        Share
                                    </button>
                                    <button class="action-btn" onclick="savePost(<?= $post['id'] ?>)">
                                        <span class="material-symbols-outlined">bookmark</span>
                                        Save
                                    </button>
                                    <?php if ($currentUser && ($currentUser['id'] == $post['user_id'] || $currentUser['role'] === 'admin')): ?>
                                        <button class="action-btn danger" onclick="deletePost(<?= $post['id'] ?>)">
                                            <span class="material-symbols-outlined">delete</span>
                                            Delete
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <div class="load-more">
                        <button id="load-more-btn" class="btn btn-outline" onclick="loadMore()">Load More Posts</button>
                    </div>
                </div>
            </div>
            
            <!-- Sidebar -->
            <div class="sidebar">
                <div class="community-card">
                    <div class="community-header">
                        <div class="community-icon">🚂</div>
                        <div class="community-info">
                            <h3>r/railjournal</h3>
                            <p>Railway Community</p>
                        </div>
                    </div>
                    <div class="community-description">
                        <p>Welcome to RailJournal - A community for railway enthusiasts, train spotters, and anyone passionate about trains and railway systems.</p>
                    </div>
                    <div class="community-stats">
                        <div class="stat">
                            <div class="stat-number">1.2k</div>
                            <div class="stat-label">Members</div>
                        </div>
                        <div class="stat">
                            <div class="stat-number">45</div>
                            <div class="stat-label">Online</div>
                        </div>
                        <div class="stat">
                            <div class="stat-number">2019</div>
                            <div class="stat-label">Created</div>
                        </div>
                    </div>
                    <?php if ($currentUser): ?>
                        <button class="btn btn-primary full-width" onclick="openCreatePostModal()">
                            Create Post
                        </button>
                    <?php else: ?>
                        <a href="signup.php" class="btn btn-primary full-width">
                            Join Community
                        </a>
                    <?php endif; ?>
                </div>
                
                <div class="rules-card">
                    <h4>r/railjournal Rules</h4>
                    <div class="rule">
                        <span class="rule-number">1.</span>
                        <span class="rule-text">Be respectful and civil</span>
                    </div>
                    <div class="rule">
                        <span class="rule-number">2.</span>
                        <span class="rule-text">Stay on topic - railway related content only</span>
                    </div>
                    <div class="rule">
                        <span class="rule-number">3.</span>
                        <span class="rule-text">No spam or self-promotion</span>
                    </div>
                    <div class="rule">
                        <span class="rule-number">4.</span>
                        <span class="rule-text">Use descriptive titles</span>
                    </div>
                    <div class="rule">
                        <span class="rule-number">5.</span>
                        <span class="rule-text">Mark NSFW content appropriately</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let currentPage = 1;
        let currentSort = '<?= $sort ?>';
        let loading = false;

        <?php if ($currentUser): ?>
        function vote(type, id, voteType) {
            fetch('index.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    ajax: '1',
                    action: 'vote',
                    type: type,
                    id: id,
                    vote: voteType,
                    csrf_token: '<?= $auth->generateCSRFToken() ?>'
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message);
                }
            });
        }
        
        function deletePost(postId) {
            if (!confirm('Are you sure you want to delete this post? This action cannot be undone.')) {
                return;
            }
            
            fetch('index.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    ajax: '1',
                    action: 'delete_post',
                    post_id: postId,
                    csrf_token: '<?= $auth->generateCSRFToken() ?>'
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message);
                }
            });
        }
        <?php endif; ?>

        function loadMore() {
            if (loading) return;
            
            loading = true;
            const btn = document.getElementById('load-more-btn');
            btn.textContent = 'Loading...';
            btn.disabled = true;
            
            fetch('index.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    ajax: '1',
                    action: 'load_more',
                    page: currentPage + 1,
                    sort: currentSort,
                    csrf_token: '<?= $auth->generateCSRFToken() ?>'
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.posts.length > 0) {
                    // Add posts to container
                    const container = document.getElementById('posts-container');
                    data.posts.forEach(post => {
                        const postHtml = createPostHtml(post);
                        container.insertAdjacentHTML('beforeend', postHtml);
                    });
                    currentPage++;
                } else {
                    btn.style.display = 'none';
                }
                
                loading = false;
                btn.textContent = 'Load More Posts';
                btn.disabled = false;
            });
        }

        function createPostHtml(post) {
            // This would be a more complex function to generate post HTML
            // For now, just reload the page when needed
            return '';
        }

        // Media preview functionality
        document.getElementById('media').addEventListener('change', function(e) {
            const preview = document.getElementById('media-preview');
            preview.innerHTML = '';
            
            for (let i = 0; i < Math.min(e.target.files.length, 4); i++) {
                const file = e.target.files[i];
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const div = document.createElement('div');
                        div.className = 'media-item';
                        div.innerHTML = `
                            <img src="${e.target.result}" alt="Preview">
                            <button type="button" class="remove-media" onclick="removeMedia(${i})">&times;</button>
                        `;
                        preview.appendChild(div);
                    };
                    reader.readAsDataURL(file);
                }
            }
        });

        function removeMedia(index) {
            // Remove media item (simplified)
            const mediaInput = document.getElementById('media');
            const dt = new DataTransfer();
            
            for (let i = 0; i < mediaInput.files.length; i++) {
                if (i !== index) {
                    dt.items.add(mediaInput.files[i]);
                }
            }
            
            mediaInput.files = dt.files;
            mediaInput.dispatchEvent(new Event('change'));
        }
        
        // Simple Post Composer JavaScript
        document.addEventListener('DOMContentLoaded', function() {
            const attachmentIcon = document.getElementById('attachment-icon');
            const flairIcon = document.getElementById('flair-icon');
            const mediaInput = document.getElementById('media');
            const mediaPreview = document.getElementById('media-preview');
            const flairMenu = document.getElementById('flair-menu');
            const closeFlair = document.getElementById('close-flair');
            const selectedFlairsContainer = document.getElementById('selected-flairs');
            
            let selectedFlairs = {
                train: null,
                loco: null,
                station: null
            };
            
            // Attachment icon click
            if (attachmentIcon) {
                attachmentIcon.addEventListener('click', function() {
                    console.log('Attachment icon clicked');
                    mediaInput.click();
                });
            }
            
            // Debug file selection
            if (mediaInput) {
                mediaInput.addEventListener('change', function(e) {
                    console.log('Files selected:', e.target.files.length);
                    for (let i = 0; i < e.target.files.length; i++) {
                        console.log('File ' + i + ':', e.target.files[i].name, e.target.files[i].type, e.target.files[i].size);
                    }
                });
            }
            
            // Flair icon click
            if (flairIcon) {
                flairIcon.addEventListener('click', function() {
                    flairIcon.classList.toggle('active');
                    flairMenu.style.display = flairMenu.style.display === 'none' ? 'block' : 'none';
                });
            }
            
            // Close flair menu
            if (closeFlair) {
                closeFlair.addEventListener('click', function() {
                    flairMenu.style.display = 'none';
                    flairIcon.classList.remove('active');
                });
            }
            
            // Media file selection
            if (mediaInput) {
                mediaInput.addEventListener('change', function(e) {
                    const files = Array.from(e.target.files);
                    if (files.length > 0) {
                        showMediaPreview(files);
                    }
                });
            }
            
            function showMediaPreview(files) {
                mediaPreview.innerHTML = '';
                files.forEach((file, index) => {
                    if (file.type.startsWith('image/')) {
                        const item = document.createElement('div');
                        item.className = 'media-item';
                        
                        const img = document.createElement('img');
                        img.src = URL.createObjectURL(file);
                        img.alt = file.name;
                        
                        const removeBtn = document.createElement('button');
                        removeBtn.className = 'remove-media';
                        removeBtn.innerHTML = '×';
                        removeBtn.onclick = () => removeMedia(index);
                        
                        item.appendChild(img);
                        item.appendChild(removeBtn);
                        mediaPreview.appendChild(item);
                    }
                });
                
                if (files.length > 0) {
                    mediaPreview.style.display = 'grid';
                }
            }
            
            function removeMedia(index) {
                const dt = new DataTransfer();
                const files = Array.from(mediaInput.files);
                files.splice(index, 1);
                files.forEach(file => dt.items.add(file));
                mediaInput.files = dt.files;
                
                if (files.length === 0) {
                    mediaPreview.style.display = 'none';
                } else {
                    showMediaPreview(files);
                }
            }
            
            // Autocomplete functionality
            function setupAutocomplete(inputId, suggestionsId, searchUrl, formatResult) {
                const input = document.getElementById(inputId);
                const suggestions = document.getElementById(suggestionsId);
                let selectedIndex = -1;
                let debounceTimer;
                
                if (!input || !suggestions) return;
                
                input.addEventListener('input', function() {
                    clearTimeout(debounceTimer);
                    const query = this.value.trim();
                    
                    if (query.length < 1) {
                        suggestions.style.display = 'none';
                        return;
                    }
                    
                    debounceTimer = setTimeout(() => {
                        fetch(searchUrl + '?q=' + encodeURIComponent(query))
                            .then(response => response.json())
                            .then(data => {
                                suggestions.innerHTML = '';
                                selectedIndex = -1;
                                
                                if (data.length > 0) {
                                    data.forEach((item, index) => {
                                        const div = document.createElement('div');
                                        div.className = 'suggestion-item';
                                        div.innerHTML = formatResult(item);
                                        div.addEventListener('click', () => {
                                            input.value = item.display || item.train_number || item.Code || item.loco_no;
                                            suggestions.style.display = 'none';
                                            updateSelectedFlair(inputId, item);
                                        });
                                        suggestions.appendChild(div);
                                    });
                                    suggestions.style.display = 'block';
                                } else {
                                    suggestions.style.display = 'none';
                                }
                            })
                            .catch(() => {
                                suggestions.style.display = 'none';
                            });
                    }, 300);
                });
                
                input.addEventListener('keydown', function(e) {
                    const items = suggestions.querySelectorAll('.suggestion-item');
                    if (items.length === 0) return;
                    
                    if (e.key === 'ArrowDown') {
                        e.preventDefault();
                        selectedIndex = Math.min(selectedIndex + 1, items.length - 1);
                        updateSelection(items);
                    } else if (e.key === 'ArrowUp') {
                        e.preventDefault();
                        selectedIndex = Math.max(selectedIndex - 1, -1);
                        updateSelection(items);
                    } else if (e.key === 'Enter' && selectedIndex >= 0) {
                        e.preventDefault();
                        items[selectedIndex].click();
                    } else if (e.key === 'Escape') {
                        suggestions.style.display = 'none';
                        selectedIndex = -1;
                    }
                });
                
                input.addEventListener('blur', function() {
                    setTimeout(() => {
                        suggestions.style.display = 'none';
                    }, 200);
                });
                
                function updateSelection(items) {
                    items.forEach((item, index) => {
                        item.classList.toggle('selected', index === selectedIndex);
                    });
                }
            }
            
            function updateSelectedFlair(inputId, item) {
                let flairType = null;
                let flairValue = null;
                
                if (inputId === 'flair_trainno') {
                    flairType = 'train';
                    flairValue = item.train_number;
                    selectedFlairs.train = item;
                } else if (inputId === 'flair_locono') {
                    flairType = 'loco';
                    flairValue = item.display;
                    selectedFlairs.loco = item;
                } else if (inputId === 'flair_stationcode') {
                    flairType = 'station';
                    flairValue = item.Code;
                    selectedFlairs.station = item;
                }
                
                updateFlairDisplay();
            }
            
            function updateFlairDisplay() {
                selectedFlairsContainer.innerHTML = '';
                
                Object.keys(selectedFlairs).forEach(type => {
                    const flair = selectedFlairs[type];
                    if (flair) {
                        const flairEl = document.createElement('div');
                        flairEl.className = 'selected-flair';
                        
                        let icon = '';
                        let text = '';
                        
                        if (type === 'train') {
                            icon = '🚂';
                            text = flair.train_number;
                        } else if (type === 'loco') {
                            icon = '🚂';
                            text = flair.display;
                        } else if (type === 'station') {
                            icon = '🚉';
                            text = flair.Code;
                        }
                        
                        flairEl.innerHTML = `
                            ${icon} ${text}
                            <button type="button" class="remove-flair" data-type="${type}">×</button>
                        `;
                        
                        selectedFlairsContainer.appendChild(flairEl);
                    }
                });
                
                // Add event listeners to remove buttons
                selectedFlairsContainer.querySelectorAll('.remove-flair').forEach(btn => {
                    btn.addEventListener('click', function() {
                        const type = this.dataset.type;
                        selectedFlairs[type] = null;
                        document.getElementById(`flair_${type === 'train' ? 'trainno' : type === 'loco' ? 'locono' : 'stationcode'}`).value = '';
                        updateFlairDisplay();
                    });
                });
            }
            
            // Setup autocomplete for all three flair types
            setupAutocomplete('flair_trainno', 'train-suggestions', 'train_search.php', item => 
                `<div class="train-suggestion">
                    <div class="train-number">${item.train_number}</div>
                    <div class="train-name">${item.train_name}</div>
                </div>`);
                
            setupAutocomplete('flair_locono', 'loco-suggestions', 'loco_search.php', item => 
                `<div class="loco-suggestion">
                    <div class="loco-display">${item.display}</div>
                </div>`);
                
            setupAutocomplete('flair_stationcode', 'station-suggestions', 'station_search.php', item => 
                `<div class="station-suggestion">
                    <div class="station-code">${item.Code}</div>
                    <div class="station-name">${item.Name}</div>
                </div>`);
        });

        // Navigation dropdown functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Notification dropdown
            const notificationToggle = document.getElementById('notificationToggle');
            const notificationPanel = document.getElementById('notificationPanel');
            
            if (notificationToggle && notificationPanel) {
                notificationToggle.addEventListener('click', function(e) {
                    e.stopPropagation();
                    const isOpen = notificationPanel.getAttribute('data-open') === 'true';
                    
                    // Close other dropdowns
                    closeAllDropdowns();
                    
                    if (!isOpen) {
                        notificationPanel.setAttribute('data-open', 'true');
                        notificationPanel.removeAttribute('hidden');
                        notificationToggle.setAttribute('aria-expanded', 'true');
                        loadNotifications();
                    }
                });
            }
            
            // Profile dropdown
            const profileToggle = document.getElementById('profileToggle');
            const profileDropdown = document.getElementById('profileDropdown');
            
            if (profileToggle && profileDropdown) {
                profileToggle.addEventListener('click', function(e) {
                    e.stopPropagation();
                    const isOpen = profileDropdown.getAttribute('data-open') === 'true';
                    
                    // Close other dropdowns
                    closeAllDropdowns();
                    
                    if (!isOpen) {
                        profileDropdown.setAttribute('data-open', 'true');
                        profileDropdown.removeAttribute('hidden');
                        profileToggle.setAttribute('aria-expanded', 'true');
                    }
                });
            }
            
            // Notification refresh
            const notificationRefresh = document.getElementById('notificationRefresh');
            if (notificationRefresh) {
                notificationRefresh.addEventListener('click', function(e) {
                    e.preventDefault();
                    loadNotifications();
                });
            }
            
            // Close dropdowns when clicking outside
            document.addEventListener('click', function() {
                closeAllDropdowns();
            });
            
            // Prevent dropdown from closing when clicking inside
            if (notificationPanel) {
                notificationPanel.addEventListener('click', function(e) {
                    e.stopPropagation();
                });
            }
            
            if (profileDropdown) {
                profileDropdown.addEventListener('click', function(e) {
                    e.stopPropagation();
                });
            }
        });
        
        function closeAllDropdowns() {
            const dropdowns = [
                { toggle: 'notificationToggle', panel: 'notificationPanel' },
                { toggle: 'profileToggle', panel: 'profileDropdown' }
            ];
            
            dropdowns.forEach(dropdown => {
                const toggle = document.getElementById(dropdown.toggle);
                const panel = document.getElementById(dropdown.panel);
                
                if (toggle && panel) {
                    panel.setAttribute('data-open', 'false');
                    panel.setAttribute('hidden', '');
                    toggle.setAttribute('aria-expanded', 'false');
                }
            });
        }
        
        function loadNotifications() {
            const notificationList = document.getElementById('notificationList');
            if (!notificationList) return;
            
            notificationList.innerHTML = '<div class="notification-loading">Loading...</div>';
            
            // This would normally fetch from your notification API
            // For now, show the empty state
            setTimeout(() => {
                notificationList.innerHTML = '<div class="notification-empty">You\'re all caught up.</div>';
            }, 500);
        }

        // Navigation search functionality
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('navSearch');
            const searchResults = document.getElementById('searchResults');
            let searchTimeout;
            
            if (searchInput && searchResults) {
                searchInput.addEventListener('input', function() {
                    const query = this.value.trim();
                    
                    clearTimeout(searchTimeout);
                    
                    if (query.length < 2) {
                        searchResults.setAttribute('hidden', '');
                        return;
                    }
                    
                    searchTimeout = setTimeout(() => {
                        performSearch(query);
                    }, 300);
                });
                
                searchInput.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        const query = this.value.trim();
                        if (query.length >= 2) {
                            performSearch(query);
                        }
                    }
                    
                    if (e.key === 'Escape') {
                        searchResults.setAttribute('hidden', '');
                        this.blur();
                    }
                });
                
                // Close search results when clicking outside
                document.addEventListener('click', function(e) {
                    if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
                        searchResults.setAttribute('hidden', '');
                    }
                });
            }
        });
        
        function performSearch(query) {
            const searchResults = document.getElementById('searchResults');
            if (!searchResults) return;
            
            searchResults.innerHTML = '<div class="search-empty">Searching...</div>';
            searchResults.removeAttribute('hidden');
            
            // Perform the actual search
            fetch('search.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    ajax: '1',
                    q: query,
                    csrf_token: '<?= $auth->generateCSRFToken() ?>'
                })
            })
            .then(response => response.json())
            .then(data => {
                displaySearchResults(data);
            })
            .catch(error => {
                console.error('Search error:', error);
                searchResults.innerHTML = '<div class="search-empty">Search failed. Please try again.</div>';
            });
        }
        
        function displaySearchResults(data) {
            const searchResults = document.getElementById('searchResults');
            if (!searchResults) return;
            
            if (!data.results || data.results.length === 0) {
                searchResults.innerHTML = '<div class="search-empty">No results found.</div>';
                return;
            }
            
            let html = '';
            data.results.forEach(result => {
                if (result.type === 'post') {
                    html += `
                        <a href="post.php?id=${result.id}" class="search-result-item">
                            <div class="search-result-title">${escapeHtml(result.title)}</div>
                            <div class="search-result-meta">Post by u/${escapeHtml(result.username)} • ${result.time_ago}</div>
                        </a>
                    `;
                } else if (result.type === 'user') {
                    html += `
                        <a href="profile.php?u=${encodeURIComponent(result.username)}" class="search-result-item">
                            <div class="search-result-title">u/${escapeHtml(result.username)}</div>
                            <div class="search-result-meta">${result.karma} karma</div>
                        </a>
                    `;
                } else if (result.type === 'train') {
                    html += `
                        <a href="index.php?search=${encodeURIComponent(result.train_number)}" class="search-result-item">
                            <div class="search-result-title">🚂 ${escapeHtml(result.train_number)}</div>
                            <div class="search-result-meta">${escapeHtml(result.train_name)}</div>
                        </a>
                    `;
                }
            });
            
            searchResults.innerHTML = html;
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Reddit-like functionality
        function openCreatePostModal(type = 'text') {
            // For now, create a simple modal or redirect to dedicated page
            // This could be enhanced with a proper modal later
            const modal = document.createElement('div');
            modal.className = 'create-post-modal';
            modal.innerHTML = `
                <div class="modal-overlay" onclick="closeCreatePostModal()"></div>
                <div class="modal-content">
                    <div class="modal-header">
                        <h3>Create a post</h3>
                        <button onclick="closeCreatePostModal()" class="close-btn">&times;</button>
                    </div>
                    <form method="POST" enctype="multipart/form-data" class="post-form">
                        <input type="hidden" name="csrf_token" value="<?= $auth->generateCSRFToken() ?>">
                        <input type="hidden" name="create_post" value="1">
                        
                        <div class="form-group">
                            <input type="text" name="title" placeholder="Title" required maxlength="300" class="modal-input">
                        </div>
                        
                        <div class="form-group">
                            <textarea name="content" placeholder="Text (optional)" rows="6" class="modal-textarea"></textarea>
                        </div>
                        
                        <div class="form-group">
                            <input type="url" name="link_url" placeholder="Url (optional)" class="modal-input">
                        </div>
                        
                        <div class="form-group">
                            <input type="file" name="media[]" multiple accept="image/*,video/*" class="modal-input">
                        </div>
                        
                        <div class="modal-actions">
                            <button type="button" onclick="closeCreatePostModal()" class="btn btn-outline">Cancel</button>
                            <button type="submit" class="btn btn-primary">Post</button>
                        </div>
                    </form>
                </div>
            `;
            
            document.body.appendChild(modal);
        }

        function closeCreatePostModal() {
            const modal = document.querySelector('.create-post-modal');
            if (modal) {
                modal.remove();
            }
        }

        function sharePost(postId) {
            const url = window.location.origin + '/post.php?id=' + postId;
            if (navigator.share) {
                navigator.share({
                    title: 'Check out this post on RailJournal',
                    url: url
                });
            } else {
                navigator.clipboard.writeText(url).then(() => {
                    alert('Link copied to clipboard!');
                });
            }
        }

        function savePost(postId) {
            // This would typically save to user's saved posts
            alert('Post saved! (Feature to be implemented)');
        }

        function openImageModal(src) {
            const modal = document.createElement('div');
            modal.className = 'image-modal';
            modal.innerHTML = `
                <div class="modal-overlay" onclick="this.parentElement.remove()"></div>
                <div class="image-container">
                    <img src="${src}" alt="Full size image">
                    <button onclick="this.parentElement.parentElement.remove()" class="close-btn">&times;</button>
                </div>
            `;
            document.body.appendChild(modal);
        }
    </script>

    <!-- Create Post Modal Styles -->
    <style>
        .create-post-modal {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
        }

        .modal-content {
            background: white;
            border-radius: 4px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
            z-index: 1;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px;
            border-bottom: 1px solid #edeff1;
        }

        .modal-header h3 {
            margin: 0;
            font-size: 16px;
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: var(--muted);
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
        }

        .close-btn:hover {
            background: #f6f7f8;
        }

        .post-form {
            padding: 16px;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .modal-input,
        .modal-textarea {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-family: inherit;
            font-size: 14px;
            color: var(--text);
            background: white;
        }

        .modal-input:focus,
        .modal-textarea:focus {
            outline: none;
            border-color: var(--brand);
        }

        .modal-textarea {
            resize: vertical;
            min-height: 100px;
        }

        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin-top: 16px;
        }

        .image-modal {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 2000;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(0, 0, 0, 0.9);
        }

        .image-container {
            position: relative;
            max-width: 90%;
            max-height: 90%;
        }

        .image-container img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        .image-container .close-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(0, 0, 0, 0.5);
            color: white;
            border-radius: 50%;
        }

        @media (max-width: 768px) {
            .content-container {
                flex-direction: column;
                padding: 10px;
            }

            .sidebar {
                width: 100%;
                position: static;
            }

            .main-content {
                max-width: 100%;
            }

            .create-post-actions {
                display: none;
            }

            .sort-tab {
                font-size: 12px;
                padding: 8px 12px;
            }

            .sort-tab .material-symbols-outlined {
                font-size: 16px;
            }
        }
    </style>

    <!-- DEBUG: Clean version loaded at <?= date('Y-m-d H:i:s') ?> -->
</body>
</html>
