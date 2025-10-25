<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';
require_once 'Database.php';

$db = Database::getInstance();

// Check if forum_media table has data
$mediaCount = $db->fetch("SELECT COUNT(*) as count FROM forum_media");
echo "<h2>Total media records: " . $mediaCount['count'] . "</h2>";

// Get sample media records
$sampleMedia = $db->fetchAll("SELECT * FROM forum_media LIMIT 5");
echo "<h3>Sample media records:</h3>";
echo "<pre>";
print_r($sampleMedia);
echo "</pre>";

// Get posts with media
$postsWithMedia = $db->fetchAll("
    SELECT p.id, p.title, COUNT(m.id) as media_count 
    FROM forum_posts p 
    LEFT JOIN forum_media m ON p.id = m.post_id 
    GROUP BY p.id 
    HAVING media_count > 0 
    LIMIT 5
");
echo "<h3>Posts with media:</h3>";
echo "<pre>";
print_r($postsWithMedia);
echo "</pre>";
?>
