<?php
require_once 'config.php';
require_once 'Database.php';

$db = Database::getInstance();

// Check the latest posts and their media
echo "<h2>Latest Posts with Media Check</h2>";

// Check specifically for post 16
echo "<h3>Checking Post 16 specifically:</h3>";
$mediaCount = $db->fetch("SELECT COUNT(*) as count FROM forum_media WHERE post_id = 16");
echo "Media records for post 16: {$mediaCount['count']}<br><br>";

$posts = $db->fetchAll("SELECT id, title, created_at FROM forum_posts ORDER BY id DESC LIMIT 5");

foreach ($posts as $post) {
    echo "<h3>Post {$post['id']}: {$post['title']}</h3>";
    
    $media = $db->fetchAll("SELECT * FROM forum_media WHERE post_id = ?", [$post['id']]);
    
    if (empty($media)) {
        echo "No media found<br>";
    } else {
        echo "Media files found: " . count($media) . "<br>";
        foreach ($media as $m) {
            echo "- File: {$m['original_name']}<br>";
            echo "- Path: {$m['file_path']}<br>";
            echo "- Size: {$m['file_size']} bytes<br>";
            echo "- Type: {$m['mime_type']}<br>";
            echo "- File exists: " . (file_exists($m['file_path']) ? 'Yes' : 'No') . "<br>";
            echo "<br>";
        }
    }
    echo "<hr>";
}

// Check total media count
$totalMedia = $db->fetch("SELECT COUNT(*) as count FROM forum_media");
echo "<h3>Total media records: {$totalMedia['count']}</h3>";
?>