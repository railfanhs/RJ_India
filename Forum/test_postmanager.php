<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';
require_once 'Database.php';
require_once 'Auth.php';
require_once 'PostManager.php';

// We need to extend PostManager to test the private method
class TestPostManager extends PostManager {
    public function testLoadMedia($postIds) {
        return $this->loadMediaForPosts($postIds);
    }
}

$db = Database::getInstance();
$auth = new Auth($db);
$testManager = new TestPostManager($db, $auth);

echo "<h2>Testing PostManager->loadMediaForPosts() directly</h2>";

$postIds = [1001, 1000, 999, 998, 997];
echo "<p>Testing with post IDs: " . implode(', ', $postIds) . "</p>";

$mediaMap = $testManager->testLoadMedia($postIds);

echo "<h3>Result from loadMediaForPosts():</h3>";
echo "<p>Count: " . count($mediaMap) . "</p>";
echo "<pre>";
print_r($mediaMap);
echo "</pre>";

if (empty($mediaMap)) {
    echo "<p style='color:red;font-weight:bold;'>ERROR: loadMediaForPosts returned EMPTY array!</p>";
    echo "<p>This means the problem is in the loadMediaForPosts function itself.</p>";
} else {
    echo "<p style='color:green;font-weight:bold;'>SUCCESS: loadMediaForPosts returned data!</p>";
    echo "<p>This means the problem is elsewhere in the code flow.</p>";
}
