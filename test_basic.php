<?php
// Basic PHP test file
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "PHP is working!<br>";
echo "PHP Version: " . phpversion() . "<br>";
echo "Current working directory: " . getcwd() . "<br>";
echo "Script directory: " . __DIR__ . "<br>";

// Test database connection
try {
    require_once 'Forum/config.php';
    echo "Config loaded successfully<br>";
    
    require_once 'Forum/Database.php';
    echo "Database class loaded successfully<br>";
    
    $db = Database::getInstance();
    echo "Database connection established successfully<br>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "<br>";
    echo "Trace: " . $e->getTraceAsString() . "<br>";
}
?>