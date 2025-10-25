<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';
require_once 'Database.php';
require_once 'Auth.php';
require_once 'PostManager.php';

// Initialize
$db = Database::getInstance();
$auth = new Auth($db);
$postManager = new PostManager($db, $auth);

// Get posts
echo "<h2>Testing Media Loading</h2>";
$posts = $postManager->getFeed(1, 'new');

echo "<p>Total posts retrieved: " . count($posts) . "</p>";

// Check first few posts
$counter = 0;
foreach ($posts as $post) {
    echo "<hr>";
    echo "<h3>Post ID: " . htmlspecialchars($post['id']) . "</h3>";
    echo "<p>Title: " . htmlspecialchars($post['title'] ?? 'No title') . "</p>";
    echo "<p>Media count: " . (isset($post['media']) ? count($post['media']) : 0) . "</p>";
    
    if (!empty($post['media'])) {
        echo "<p>Media details:</p><pre>";
        print_r($post['media']);
        echo "</pre>";
    } else {
        echo "<p>No media attached.</p>";
        
        // Check if this post has media in database
        $dbMedia = $db->fetchAll(
            "SELECT * FROM forum_media WHERE post_id = ?",
            [(int)$post['id']]
        );
        echo "<p>Database check for post " . $post['id'] . ": " . count($dbMedia) . " media records</p>";
        if (!empty($dbMedia)) {
            echo "<pre>";
            print_r($dbMedia);
            echo "</pre>";
        }
    }
    
    $counter++;
    if ($counter >= 5) break; // Only show first 5 posts
}
