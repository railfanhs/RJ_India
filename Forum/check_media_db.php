<?php
require_once 'config.php';
require_once 'Database.php';

$db = Database::getInstance();

echo "Checking database tables...\n\n";

// Check if forum_media table exists
$tables = $db->fetchAll("SHOW TABLES LIKE 'forum_media'");
echo "forum_media table exists: " . (count($tables) > 0 ? "Yes" : "No") . "\n";

if (count($tables) > 0) {
    echo "\nforum_media table structure:\n";
    $columns = $db->fetchAll("DESCRIBE forum_media");
    foreach ($columns as $column) {
        echo "- " . $column['Field'] . " (" . $column['Type'] . ")\n";
    }
    
    echo "\nTotal records in forum_media: ";
    $count = $db->fetch("SELECT COUNT(*) as count FROM forum_media");
    echo $count['count'] . "\n";
    
    echo "\nRecent media entries:\n";
    $media = $db->fetchAll("SELECT * FROM forum_media ORDER BY created_at DESC LIMIT 5");
    if (empty($media)) {
        echo "No media entries found.\n";
    } else {
        foreach ($media as $m) {
            echo "ID: {$m['id']}, Post ID: {$m['post_id']}, Path: {$m['file_path']}\n";
        }
    }
}

echo "\nChecking recent posts with media query:\n";
$posts = $db->fetchAll("
    SELECT p.id, p.title, 
           GROUP_CONCAT(DISTINCT pm.file_path ORDER BY pm.sort_order) as media_paths,
           GROUP_CONCAT(DISTINCT pm.original_name ORDER BY pm.sort_order) as media_names
    FROM forum_posts p
    LEFT JOIN forum_media pm ON p.id = pm.post_id
    WHERE p.is_deleted = 0
    GROUP BY p.id
    ORDER BY p.created_at DESC
    LIMIT 5
");

foreach ($posts as $post) {
    echo "Post {$post['id']}: '{$post['title']}' - Media: " . ($post['media_paths'] ? $post['media_paths'] : 'None') . "\n";
}
?>