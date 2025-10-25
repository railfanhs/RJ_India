<?php
// Direct database connection test
echo "<h2>Direct Database Connection Test</h2>";

// Test 1: Direct connection with hardcoded values
echo "<h3>Test 1: Direct Connection</h3>";
$host = 'localhost';
$dbname = 'u975532886_newsportal';
$username = 'u975532886_newsportal';
$password = 'Newsportal@123';

echo "Host: $host<br>";
echo "Database: $dbname<br>";
echo "Username: $username<br>";
echo "Password: " . str_repeat('*', strlen($password)) . "<br><br>";

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5
        ]
    );
    
    echo "<span style='color: green;'>✅ Direct connection successful!</span><br>";
    
    // Test query
    $stmt = $pdo->query("SELECT VERSION() as version, NOW() as time");
    $result = $stmt->fetch();
    echo "MySQL Version: " . $result['version'] . "<br>";
    echo "Server Time: " . $result['time'] . "<br><br>";
    
    // Show tables
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "<strong>Existing tables (" . count($tables) . "):</strong><br>";
    foreach ($tables as $table) {
        echo "• $table<br>";
    }
    
} catch (PDOException $e) {
    echo "<span style='color: red;'>❌ Direct connection failed!</span><br>";
    echo "Error: " . $e->getMessage() . "<br><br>";
}

// Test 2: Check if config.php exists and loads
echo "<h3>Test 2: Config File Check</h3>";
if (file_exists('config.php')) {
    echo "✅ config.php exists<br>";
    
    // Try to include it
    try {
        require_once 'config.php';
        echo "✅ config.php loaded successfully<br>";
        
        // Check if constants are defined
        if (defined('DB_HOST')) {
            echo "DB_HOST: " . DB_HOST . "<br>";
            echo "DB_NAME: " . DB_NAME . "<br>";
            echo "DB_USER: " . DB_USER . "<br>";
            echo "DB_PASS: " . str_repeat('*', strlen(DB_PASS)) . "<br><br>";
            
            // Try connection with config values
            try {
                $pdo2 = new PDO(
                    "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                    DB_USER,
                    DB_PASS
                );
                echo "<span style='color: green;'>✅ Config-based connection successful!</span><br>";
            } catch (PDOException $e) {
                echo "<span style='color: red;'>❌ Config-based connection failed!</span><br>";
                echo "Error: " . $e->getMessage() . "<br>";
            }
        } else {
            echo "<span style='color: red;'>❌ Database constants not defined in config.php</span><br>";
        }
    } catch (Exception $e) {
        echo "<span style='color: red;'>❌ Error loading config.php: " . $e->getMessage() . "</span><br>";
    }
} else {
    echo "<span style='color: red;'>❌ config.php not found</span><br>";
}

// Test 3: Check PHP version and extensions
echo "<h3>Test 3: PHP Environment</h3>";
echo "PHP Version: " . phpversion() . "<br>";
echo "PDO Extension: " . (extension_loaded('pdo') ? '✅ Available' : '❌ Missing') . "<br>";
echo "PDO MySQL: " . (extension_loaded('pdo_mysql') ? '✅ Available' : '❌ Missing') . "<br>";
echo "Server IP: " . $_SERVER['SERVER_ADDR'] ?? 'Unknown' . "<br>";
echo "Client IP: " . $_SERVER['REMOTE_ADDR'] ?? 'Unknown' . "<br>";

// Test 4: File permissions
echo "<h3>Test 4: File System</h3>";
echo "Current directory: " . __DIR__ . "<br>";
echo "Files in current directory:<br>";
$files = scandir(__DIR__);
foreach ($files as $file) {
    if ($file != '.' && $file != '..') {
        echo "• $file<br>";
    }
}
?>