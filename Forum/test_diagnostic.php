<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "<h1>PHP Diagnostic Test</h1>";
echo "<p>PHP Version: " . PHP_VERSION . "</p>";

try {
    echo "<h2>Testing config.php</h2>";
    require_once 'config.php';
    echo "<p style='color:green;'>✓ config.php loaded successfully</p>";
    
    echo "<h2>Testing Database.php</h2>";
    require_once 'Database.php';
    echo "<p style='color:green;'>✓ Database.php loaded successfully</p>";
    
    echo "<h2>Testing Database Connection</h2>";
    $db = Database::getInstance();
    echo "<p style='color:green;'>✓ Database connected successfully</p>";
    
    echo "<h2>Testing Auth.php</h2>";
    require_once 'Auth.php';
    echo "<p style='color:green;'>✓ Auth.php loaded successfully</p>";
    
    echo "<h2>Testing PostManager.php</h2>";
    require_once 'PostManager.php';
    echo "<p style='color:green;'>✓ PostManager.php loaded successfully</p>";
    
    echo "<h2>Testing PostManager initialization</h2>";
    $postManager = new PostManager();
    echo "<p style='color:green;'>✓ PostManager initialized successfully</p>";
    
    echo "<h2>Testing getFeed()</h2>";
    $posts = $postManager->getFeed(1, 'hot');
    echo "<p style='color:green;'>✓ getFeed() executed successfully. Retrieved " . count($posts) . " posts</p>";
    
    echo "<h1 style='color:green;'>✓ All tests passed!</h1>";
    echo "<p>If you see this, the issue is likely in the HTML/JavaScript portion of index.php</p>";
    
} catch (Exception $e) {
    echo "<h2 style='color:red;'>✗ Error Caught!</h2>";
    echo "<pre style='background:#ffebee;padding:20px;border:2px solid red;'>";
    echo "Error: " . $e->getMessage() . "\n\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n\n";
    echo "Stack Trace:\n" . $e->getTraceAsString();
    echo "</pre>";
}
