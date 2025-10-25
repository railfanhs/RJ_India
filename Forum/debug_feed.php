<?php
// Debug script for feed issues
require_once 'config.php';
require_once 'Database.php';
require_once 'PostManager.php';

echo "<h1>Feed Debug</h1>";

try {
    $db = Database::getInstance();
    echo "<p style='color: green;'>✅ Database connection successful</p>";

    $postManager = new PostManager();

    // Test basic query
    $count = $postManager->getTotalPostsCount();
    echo "<p>Total posts: $count</p>";

    // Check raw query
    $rawCount = $db->fetchColumn("SELECT COUNT(*) FROM forum_posts");
    echo "<p>Raw post count: $rawCount</p>";

    $hiddenCount = $db->fetchColumn("SELECT COUNT(*) FROM forum_posts WHERE is_hidden = 1");
    echo "<p>Hidden posts: $hiddenCount</p>";

    $deletedCount = $db->fetchColumn("SELECT COUNT(*) FROM forum_posts WHERE is_deleted = 1");
    echo "<p>Deleted posts: $deletedCount</p>";

    // Test feed query
    $posts = $postManager->getFeed(1, 'hot');
    echo "<p>Posts loaded: " . count($posts) . "</p>";

    if (count($posts) > 0) {
        echo "<h2>First post:</h2>";
        echo "<pre>" . print_r($posts[0], true) . "</pre>";
    } else {
        echo "<p style='color: orange;'>⚠️ No posts found</p>";

        // Check if table exists
        $tables = $db->query("SHOW TABLES LIKE 'forum_posts'")->fetchAll();
        if (empty($tables)) {
            echo "<p style='color: red;'>❌ forum_posts table does not exist</p>";
        } else {
            echo "<p style='color: green;'>✅ forum_posts table exists</p>";

            // Check table structure
            $columns = $db->query("DESCRIBE forum_posts")->fetchAll();
            echo "<h3>Table structure:</h3>";
            echo "<ul>";
            foreach ($columns as $col) {
                echo "<li>{$col['Field']} - {$col['Type']}</li>";
            }
            echo "</ul>";
        }
    }

} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}
?>