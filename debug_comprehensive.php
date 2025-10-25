<?php
// Comprehensive debug file to identify the issue
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "<h2>Debug Information</h2>";
echo "PHP Version: " . phpversion() . "<br>";
echo "Current working directory: " . getcwd() . "<br>";
echo "Script directory: " . __DIR__ . "<br>";
echo "Memory limit: " . ini_get('memory_limit') . "<br>";
echo "Max execution time: " . ini_get('max_execution_time') . "<br>";

// Test 1: Check if files exist
echo "<h3>File Existence Check</h3>";
$files = [
    'Forum/config.php',
    'Forum/Database.php', 
    'Forum/Auth.php',
    'Forum/PostManager.php'
];

foreach ($files as $file) {
    echo "$file: " . (file_exists($file) ? 'EXISTS' : 'NOT FOUND') . "<br>";
}

// Test 2: Try loading config
echo "<h3>Loading Config</h3>";
try {
    require_once 'Forum/config.php';
    echo "✓ Config loaded successfully<br>";
    echo "DB_HOST: " . (defined('DB_HOST') ? DB_HOST : 'NOT DEFINED') . "<br>";
    echo "DB_NAME: " . (defined('DB_NAME') ? DB_NAME : 'NOT DEFINED') . "<br>";
} catch (Exception $e) {
    echo "✗ Config error: " . $e->getMessage() . "<br>";
}

// Test 3: Try loading Database class
echo "<h3>Loading Database Class</h3>";
try {
    require_once 'Forum/Database.php';
    echo "✓ Database class loaded successfully<br>";
} catch (Exception $e) {
    echo "✗ Database class error: " . $e->getMessage() . "<br>";
}

// Test 4: Try database connection
echo "<h3>Database Connection Test</h3>";
try {
    $db = Database::getInstance();
    echo "✓ Database connection established successfully<br>";
    
    // Test a simple query
    $stmt = $db->query("SELECT 1 as test");
    $result = $stmt->fetch();
    echo "✓ Database query test: " . $result['test'] . "<br>";
} catch (Exception $e) {
    echo "✗ Database connection error: " . $e->getMessage() . "<br>";
    echo "Error details: " . $e->getTraceAsString() . "<br>";
}

// Test 5: Try loading Auth class
echo "<h3>Loading Auth Class</h3>";
try {
    require_once 'Forum/Auth.php';
    echo "✓ Auth class loaded successfully<br>";
    
    $auth = new Auth();
    echo "✓ Auth object created successfully<br>";
} catch (Exception $e) {
    echo "✗ Auth class error: " . $e->getMessage() . "<br>";
    echo "Error details: " . $e->getTraceAsString() . "<br>";
}

// Test 6: Try loading PostManager class
echo "<h3>Loading PostManager Class</h3>";
try {
    require_once 'Forum/PostManager.php';
    echo "✓ PostManager class loaded successfully<br>";
    
    $postManager = new PostManager();
    echo "✓ PostManager object created successfully<br>";
} catch (Exception $e) {
    echo "✗ PostManager class error: " . $e->getMessage() . "<br>";
    echo "Error details: " . $e->getTraceAsString() . "<br>";
}

// Test 7: Check directory permissions
echo "<h3>Directory Permissions</h3>";
$dirs = [
    '.',
    'Forum',
    'Forum/uploads',
    'cache'
];

foreach ($dirs as $dir) {
    if (is_dir($dir)) {
        echo "$dir: " . (is_writable($dir) ? 'WRITABLE' : 'NOT WRITABLE') . "<br>";
    } else {
        echo "$dir: DIRECTORY NOT FOUND<br>";
    }
}

echo "<h3>Complete - Check above for any errors</h3>";
?>