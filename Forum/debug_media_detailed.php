<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';
require_once 'Database.php';

$db = Database::getInstance();

// Get some posts first
$posts = $db->fetchAll("
    SELECT p.id, p.title 
    FROM forum_posts p 
    ORDER BY p.created_at DESC 
    LIMIT 5
");

echo "<h2>Testing loadMediaForPosts Logic</h2>";
echo "<h3>Step 1: Posts Retrieved</h3>";
echo "<pre>";
print_r($posts);
echo "</pre>";

// Extract post IDs like the code does
$postIds = array_column($posts, 'id');
echo "<h3>Step 2: Post IDs extracted with array_column</h3>";
echo "<pre>";
print_r($postIds);
echo "</pre>";

// Clean post IDs like loadMediaForPosts does
$postIds = array_values(array_filter(array_map('intval', $postIds)));
echo "<h3>Step 3: Post IDs after intval filtering</h3>";
echo "<pre>";
print_r($postIds);
echo "</pre>";

if (empty($postIds)) {
    echo "<p style='color:red;'>ERROR: Post IDs is empty after filtering!</p>";
    exit;
}

// Build the query like loadMediaForPosts does
$placeholders = implode(',', array_fill(0, count($postIds), '?'));
echo "<h3>Step 4: SQL Placeholders</h3>";
echo "<p>Placeholders: $placeholders</p>";

$sql = "SELECT post_id, file_path, original_name, mime_type, file_size FROM forum_media WHERE post_id IN ($placeholders) ORDER BY post_id, sort_order";
echo "<p>SQL Query: $sql</p>";

// Execute the query
try {
    $rows = $db->fetchAll($sql, $postIds);
    echo "<h3>Step 5: Media Records Retrieved</h3>";
    echo "<p>Count: " . count($rows) . "</p>";
    echo "<pre>";
    print_r($rows);
    echo "</pre>";
    
    // Build mediaMap like the code does
    if (empty($rows)) {
        echo "<p style='color:red;'>WARNING: No media rows returned from database!</p>";
    } else {
        $mediaMap = [];
        foreach ($rows as $row) {
            $postId = (int)($row['post_id'] ?? 0);
            if ($postId <= 0) {
                continue;
            }

            $relativePath = (string)($row['file_path'] ?? '');
            $publicPath = $relativePath;
            if ($relativePath !== '' && defined('APP_URL') && APP_URL !== '') {
                $publicPath = rtrim(APP_URL, '/') . '/' . ltrim($relativePath, '/');
            }

            $mediaRecord = [
                'path' => $publicPath,
                'name' => $row['original_name'] ?? '',
                'file_path' => $relativePath,
                'original_name' => $row['original_name'] ?? ''
            ];

            if (isset($row['mime_type'])) {
                $mediaRecord['mime_type'] = $row['mime_type'];
            }

            if (isset($row['file_size'])) {
                $mediaRecord['file_size'] = (int)$row['file_size'];
            }

            $mediaMap[$postId][] = $mediaRecord;
        }
        
        echo "<h3>Step 6: Media Map Built</h3>";
        echo "<pre>";
        print_r($mediaMap);
        echo "</pre>";
        
        echo "<h3>Step 7: APP_URL value</h3>";
        echo "<p>APP_URL = " . (defined('APP_URL') ? APP_URL : 'NOT DEFINED') . "</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color:red;'>ERROR: " . $e->getMessage() . "</p>";
}
