<?php
require_once 'config.php';
require_once 'Database.php';

$db = Database::getInstance();

echo "<h2>Latest Post Media Check</h2>";

// Get the latest post
$latestPost = $db->fetch("SELECT id, title, created_at FROM forum_posts ORDER BY id DESC LIMIT 1");

if ($latestPost) {
    echo "<h3>Latest Post: {$latestPost['title']} (ID: {$latestPost['id']})</h3>";
    
    // Check media for this post
    $media = $db->fetchAll("SELECT * FROM forum_media WHERE post_id = ?", [$latestPost['id']]);
    
    echo "<h4>Media Records:</h4>";
    if (empty($media)) {
        echo "<strong>No media found for this post</strong><br>";
    } else {
        echo "Found " . count($media) . " media files:<br>";
        foreach ($media as $m) {
            echo "- Original: {$m['original_name']}<br>";
            echo "- Path: {$m['file_path']}<br>";
            echo "- Size: {$m['file_size']} bytes<br>";
            echo "- MIME: {$m['mime_type']}<br>";
            echo "- File exists: " . (file_exists($m['file_path']) ? 'Yes' : 'No') . "<br>";
            echo "- Full server path: " . __DIR__ . '/' . $m['file_path'] . "<br>";
            echo "- Full path exists: " . (file_exists(__DIR__ . '/' . $m['file_path']) ? 'Yes' : 'No') . "<br>";
            echo "<br>";
        }
    }
    
    // Check how this looks in the feed query
    echo "<h4>Feed Query Test:</h4>";
    $feedTest = $db->fetch("
        SELECT p.*, u.username,
               GROUP_CONCAT(DISTINCT pm.file_path ORDER BY pm.sort_order) as media_paths,
               GROUP_CONCAT(DISTINCT pm.original_name ORDER BY pm.sort_order) as media_names
        FROM forum_posts p
        JOIN forum_users u ON p.user_id = u.id
        LEFT JOIN forum_media pm ON p.id = pm.post_id
        WHERE p.id = ?
        GROUP BY p.id
    ", [$latestPost['id']]);
    
    echo "Media paths from feed query: " . ($feedTest['media_paths'] ?? 'NULL') . "<br>";
    echo "Media names from feed query: " . ($feedTest['media_names'] ?? 'NULL') . "<br>";
    
    if ($feedTest['media_paths']) {
        $paths = explode(',', $feedTest['media_paths']);
        $names = explode(',', $feedTest['media_names']);
        
        echo "<h4>Processed Media Array:</h4>";
        foreach ($paths as $i => $path) {
            echo "Media $i:<br>";
            echo "- Path: $path<br>";
            echo "- Name: " . ($names[$i] ?? 'N/A') . "<br>";
            echo "- File exists: " . (file_exists($path) ? 'Yes' : 'No') . "<br>";
            echo "- Full path exists: " . (file_exists(__DIR__ . '/' . $path) ? 'Yes' : 'No') . "<br>";
            echo "<br>";
        }
    }
    
} else {
    echo "No posts found";
}
?>