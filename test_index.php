<?php
// Simple test file to check if includes work
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Testing includes...<br>";

try {
    require_once 'Forum/config.php';
    echo "✅ config.php loaded successfully<br>";
} catch (Throwable $e) {
    echo "❌ Failed to load config.php: " . $e->getMessage() . "<br>";
}

try {
    require_once 'Forum/Database.php';
    echo "✅ Database.php loaded successfully<br>";
} catch (Throwable $e) {
    echo "❌ Failed to load Database.php: " . $e->getMessage() . "<br>";
}

try {
    require_once 'Forum/Auth.php';
    echo "✅ Auth.php loaded successfully<br>";
} catch (Throwable $e) {
    echo "❌ Failed to load Auth.php: " . $e->getMessage() . "<br>";
}

try {
    require_once 'Forum/PostManager.php';
    echo "✅ PostManager.php loaded successfully<br>";
} catch (Throwable $e) {
    echo "❌ Failed to load PostManager.php: " . $e->getMessage() . "<br>";
}

echo "<br>Test completed!";
?>