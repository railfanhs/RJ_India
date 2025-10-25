<?php
/**
 * RailJournal Forum - Minimal Consolidated Version for Debugging
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "<!-- Starting minimal version -->\n";

try {
    // Database connection
    $pdo = new PDO(
        "mysql:host=srv1989.hstgr.io;dbname=u975532886_newsportal;charset=utf8mb4",
        "u975532886_newsportal",
        "Newsportal@123",
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
    echo "<!-- Database connected successfully -->\n";
    
    // Test query
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM forum_posts WHERE is_deleted = 0");
    $result = $stmt->fetch();
    echo "<!-- Found {$result['count']} posts -->\n";
    
    // Fetch posts
    $stmt = $pdo->prepare("
        SELECT p.*, u.username 
        FROM forum_posts p
        LEFT JOIN forum_users u ON p.user_id = u.id
        WHERE p.is_deleted = 0
        ORDER BY p.created_at DESC
        LIMIT 20
    ");
    $stmt->execute();
    $posts = $stmt->fetchAll();
    echo "<!-- Retrieved " . count($posts) . " posts -->\n";
    
    // Simple output
    echo "<!DOCTYPE html><html><head><title>RailJournal - Debug</title></head><body>";
    echo "<h1>RailJournal Forum - Minimal Debug Version</h1>";
    echo "<p>Database connection: <strong style='color:green'>SUCCESS</strong></p>";
    echo "<p>Total posts: <strong>" . $result['count'] . "</strong></p>";
    echo "<h2>Recent Posts:</h2>";
    
    if (empty($posts)) {
        echo "<p>No posts found.</p>";
    } else {
        foreach ($posts as $post) {
            echo "<div style='border:1px solid #ddd; padding:15px; margin:10px 0;'>";
            echo "<h3>" . htmlspecialchars($post['title']) . "</h3>";
            echo "<p><small>by " . htmlspecialchars($post['username']) . " | " . $post['created_at'] . "</small></p>";
            if ($post['content']) {
                echo "<p>" . nl2br(htmlspecialchars(substr($post['content'], 0, 200))) . "...</p>";
            }
            echo "</div>";
        }
    }
    
    echo "</body></html>";
    
} catch (PDOException $e) {
    echo "<!DOCTYPE html><html><head><title>Error</title></head><body>";
    echo "<h1 style='color:red;'>Database Error</h1>";
    echo "<pre style='background:#f5f5f5;padding:20px;'>";
    echo "Error: " . htmlspecialchars($e->getMessage()) . "\n";
    echo "Code: " . $e->getCode() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
    echo "</pre>";
    echo "</body></html>";
} catch (Exception $e) {
    echo "<!DOCTYPE html><html><head><title>Error</title></head><body>";
    echo "<h1 style='color:red;'>Error</h1>";
    echo "<pre style='background:#f5f5f5;padding:20px;'>";
    echo htmlspecialchars($e->getMessage()) . "\n";
    echo htmlspecialchars($e->getTraceAsString());
    echo "</pre>";
    echo "</body></html>";
}
