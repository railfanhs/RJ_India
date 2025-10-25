<?php
// Simple database connection test
echo "Testing database connection...\n\n";

// Database credentials from config
$host = 'srv1648.hstgr.io';
$dbname = 'u975532886_newsportal';
$username = 'u975532886_newsportal';
$password = 'Newsportal@123';

echo "Host: $host\n";
echo "Database: $dbname\n";
echo "Username: $username\n";
echo "Password: " . str_repeat('*', strlen($password)) . "\n\n";

try {
    // Try basic connection
    echo "Attempting PDO connection...\n";
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 10
        ]
    );
    
    echo "✅ Connection successful!\n";
    
    // Test query
    $stmt = $pdo->query("SELECT VERSION() as version, NOW() as current_time");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "✅ MySQL Version: " . $result['version'] . "\n";
    echo "✅ Server Time: " . $result['current_time'] . "\n";
    
    // Check if forum tables exist
    echo "\nChecking for forum tables...\n";
    $tables = ['forum_users', 'forum_posts', 'forum_comments', 'forum_votes', 'forum_media'];
    
    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            echo "✅ Table '$table' exists\n";
        } else {
            echo "❌ Table '$table' missing\n";
        }
    }
    
} catch (PDOException $e) {
    echo "❌ Connection failed!\n";
    echo "Error: " . $e->getMessage() . "\n\n";
    
    echo "Possible solutions:\n";
    echo "1. Check if your IP is whitelisted in hosting panel\n";
    echo "2. Verify database credentials in hosting panel\n";
    echo "3. Try connecting from the server where files are hosted\n";
    echo "4. Check if database user has proper permissions\n";
    echo "5. Contact hosting support if issue persists\n";
}
?>