<?php
require_once 'config.php';
require_once 'Database.php';

try {
    $db = Database::getInstance();
    echo "✅ Database connection successful!\n";
    
    $conn = $db->getConnection();
    $stmt = $conn->query("SELECT 1 as test");
    $result = $stmt->fetch();
    echo "✅ Database query test passed!\n";
    
    // Check if forum tables exist
    $stmt = $conn->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Forum tables exist!\n";
    } else {
        echo "⚠️ Forum tables not found. Please import schema.sql\n";
    }
    
} catch (Exception $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "\n";
    echo "\nPlease check:\n";
    echo "1. Database credentials in config.php\n";
    echo "2. Database server is accessible\n";
    echo "3. Database exists\n";
    echo "4. User has proper permissions\n";
}
?>