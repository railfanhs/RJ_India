<?php
// Test file to verify Forum components work correctly
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Forum Component Test</h2>";

echo "Testing config...<br>";
try {
    require_once 'config.php';
    echo "✓ Config loaded<br>";
} catch (Exception $e) {
    echo "✗ Config failed: " . $e->getMessage() . "<br>";
    exit;
}

echo "Testing Database...<br>";
try {
    require_once 'Database.php';
    $db = Database::getInstance();
    echo "✓ Database connected<br>";
} catch (Exception $e) {
    echo "✗ Database failed: " . $e->getMessage() . "<br>";
    exit;
}

echo "Testing Auth...<br>";
try {
    require_once 'Auth.php';
    $auth = new Auth();
    echo "✓ Auth created<br>";
} catch (Exception $e) {
    echo "✗ Auth failed: " . $e->getMessage() . "<br>";
    exit;
}

echo "Testing PostManager...<br>";
try {
    require_once 'PostManager.php';
    $postManager = new PostManager();
    echo "✓ PostManager created<br>";
} catch (Exception $e) {
    echo "✗ PostManager failed: " . $e->getMessage() . "<br>";
    exit;
}

echo "Testing basic database query...<br>";
try {
    $result = $db->query("SELECT 1 as test")->fetch();
    echo "✓ Database query works: " . $result['test'] . "<br>";
} catch (Exception $e) {
    echo "✗ Database query failed: " . $e->getMessage() . "<br>";
}

echo "Testing getFeed method...<br>";
try {
    $posts = $postManager->getFeed(1, 'hot');
    echo "✓ getFeed works - returned " . count($posts) . " posts<br>";
} catch (Exception $e) {
    echo "✗ getFeed failed: " . $e->getMessage() . "<br>";
    echo "Stack trace: " . $e->getTraceAsString() . "<br>";
}

echo "Testing pinned post query...<br>";
try {
    $pinnedPost = $db->fetch("
        SELECT p.*, u.username 
        FROM forum_posts p 
        JOIN forum_users u ON p.user_id = u.id 
        WHERE p.is_pinned = 1 AND p.is_deleted = 0 
        ORDER BY p.created_at DESC 
        LIMIT 1
    ");
    echo "✓ Pinned post query works<br>";
} catch (Exception $e) {
    echo "✗ Pinned post query failed: " . $e->getMessage() . "<br>";
}

echo "<h3>All tests completed!</h3>";
?>