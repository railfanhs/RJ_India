<?php
// Minimal test to replicate the exact sequence from index.php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/Forum/debug_errors.log');

ob_start();

echo "Starting test...<br>";

try {
    require_once 'Forum/config.php';
    echo "Config loaded<br>";
} catch (Throwable $e) {
    die('Config error: ' . $e->getMessage());
}

try {
    require_once 'Forum/Database.php';
    echo "Database loaded<br>";
} catch (Throwable $e) {
    die('Database error: ' . $e->getMessage());
}

try {
    require_once 'Forum/Auth.php';
    echo "Auth loaded<br>";
} catch (Throwable $e) {
    die('Auth error: ' . $e->getMessage());
}

try {
    require_once 'Forum/PostManager.php';
    echo "PostManager loaded<br>";
} catch (Throwable $e) {
    die('PostManager error: ' . $e->getMessage());
}

// Store original directory and change to Forum directory
$originalDir = getcwd();
chdir(__DIR__ . '/Forum');
echo "Changed to Forum directory<br>";

echo "Attempting to create Auth instance...<br>";
$auth = new Auth();
echo "Auth created<br>";

echo "Attempting to create PostManager instance...<br>";
$postManager = new PostManager();
echo "PostManager created<br>";

echo "Getting current user...<br>";
$currentUser = $auth->getCurrentUser();
echo "Current user retrieved<br>";

echo "Getting unread notifications...<br>";
$unreadNotificationCount = 0;
if ($currentUser) {
    $unreadNotificationCount = $postManager->getUnreadNotificationCount($currentUser['id']);
}
echo "Unread count: $unreadNotificationCount<br>";

echo "Generating CSRF token...<br>";
$csrfToken = $auth->generateCSRFToken();
echo "CSRF token generated: " . substr($csrfToken, 0, 10) . "...<br>";

echo "<h2>SUCCESS! All basic initialization completed without errors.</h2>";
?>