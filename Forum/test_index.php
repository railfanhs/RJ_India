<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Testing Index.php Requirements</h2>";

echo "<h3>1. File Exists Check</h3>";
$files = ['config.php', 'Database.php', 'Auth.php', 'PostManager.php'];
foreach ($files as $file) {
    $exists = file_exists(__DIR__ . '/' . $file);
    echo "<p>$file: " . ($exists ? '✓ EXISTS' : '✗ MISSING') . "</p>";
}

echo "<h3>2. Loading Files</h3>";
try {
    require_once 'config.php';
    echo "<p>✓ config.php loaded</p>";
} catch (Throwable $e) {
    echo "<p style='color:red;'>✗ config.php failed: " . htmlspecialchars($e->getMessage()) . "</p>";
    exit;
}

try {
    require_once 'Database.php';
    echo "<p>✓ Database.php loaded</p>";
} catch (Throwable $e) {
    echo "<p style='color:red;'>✗ Database.php failed: " . htmlspecialchars($e->getMessage()) . "</p>";
    exit;
}

try {
    require_once 'Auth.php';
    echo "<p>✓ Auth.php loaded</p>";
} catch (Throwable $e) {
    echo "<p style='color:red;'>✗ Auth.php failed: " . htmlspecialchars($e->getMessage()) . "</p>";
    exit;
}

try {
    require_once 'PostManager.php';
    echo "<p>✓ PostManager.php loaded</p>";
} catch (Throwable $e) {
    echo "<p style='color:red;'>✗ PostManager.php failed: " . htmlspecialchars($e->getMessage()) . "</p>";
    exit;
}

echo "<h3>3. Testing PostManager</h3>";
try {
    $db = Database::getInstance();
    echo "<p>✓ Database instance created</p>";
    
    $auth = new Auth();
    echo "<p>✓ Auth instance created</p>";
    
    $postManager = new PostManager();
    echo "<p>✓ PostManager instance created</p>";
    
    // Check if loadMediaForPosts exists
    $hasMethod = method_exists($postManager, 'loadMediaForPosts');
    echo "<p>loadMediaForPosts method: " . ($hasMethod ? '✓ EXISTS' : '✗ MISSING') . "</p>";
    
    // Try to get feed
    $posts = $postManager->getFeed(1, 'new');
    echo "<p>✓ getFeed() executed successfully</p>";
    echo "<p>Posts returned: " . count($posts) . "</p>";
    
    if (count($posts) > 0) {
        $firstPost = $posts[0];
        echo "<p>First post ID: " . $firstPost['id'] . "</p>";
        echo "<p>First post has media: " . (isset($firstPost['media']) ? count($firstPost['media']) : 0) . " items</p>";
        
        if (!empty($firstPost['media'])) {
            echo "<p style='color:green;font-weight:bold;'>✓ MEDIA IS LOADING!</p>";
            echo "<pre>";
            print_r($firstPost['media'][0]);
            echo "</pre>";
        } else {
            echo "<p style='color:orange;'>⚠ No media in first post</p>";
        }
    }
    
    echo "<h3 style='color:green;'>✓ ALL TESTS PASSED</h3>";
    echo "<p><a href='index.php'>Go to Index.php</a></p>";
    
} catch (Throwable $e) {
    echo "<p style='color:red;font-weight:bold;'>✗ ERROR: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}
