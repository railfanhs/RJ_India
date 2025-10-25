<?php
// Step-by-step debugging to isolate the exact issue
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Step 1: Basic PHP is working<br>";

echo "Step 2: Attempting to load config...<br>";
try {
    require_once 'Forum/config.php';
    echo "✓ Config loaded<br>";
} catch (Throwable $e) {
    die("✗ Config failed: " . $e->getMessage());
}

echo "Step 3: Attempting to load Database class...<br>";
try {
    require_once 'Forum/Database.php';
    echo "✓ Database class loaded<br>";
} catch (Throwable $e) {
    die("✗ Database class failed: " . $e->getMessage());
}

echo "Step 4: Attempting to create Database instance...<br>";
try {
    $db = Database::getInstance();
    echo "✓ Database instance created<br>";
} catch (Throwable $e) {
    die("✗ Database instance failed: " . $e->getMessage() . "<br>Trace: " . $e->getTraceAsString());
}

echo "Step 5: Attempting to load Auth class...<br>";
try {
    require_once 'Forum/Auth.php';
    echo "✓ Auth class loaded<br>";
} catch (Throwable $e) {
    die("✗ Auth class failed: " . $e->getMessage());
}

echo "Step 6: Attempting to create Auth instance...<br>";
try {
    $auth = new Auth();
    echo "✓ Auth instance created<br>";
} catch (Throwable $e) {
    die("✗ Auth instance failed: " . $e->getMessage() . "<br>Trace: " . $e->getTraceAsString());
}

echo "Step 7: Attempting to load PostManager class...<br>";
try {
    require_once 'Forum/PostManager.php';
    echo "✓ PostManager class loaded<br>";
} catch (Throwable $e) {
    die("✗ PostManager class failed: " . $e->getMessage());
}

echo "Step 8: Attempting to create PostManager instance...<br>";
try {
    $postManager = new PostManager();
    echo "✓ PostManager instance created<br>";
} catch (Throwable $e) {
    die("✗ PostManager instance failed: " . $e->getMessage() . "<br>Trace: " . $e->getTraceAsString());
}

echo "<h2>All steps completed successfully!</h2>";
echo "The issue is likely in the main index.php logic after these basic initializations.";
?>