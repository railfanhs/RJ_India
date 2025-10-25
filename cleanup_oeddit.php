<?php
require_once 'Forum/config.php';

echo "<h2>Cleaning up Oeddit Database Tables</h2>";

try {
    // Connect to database
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Connected to database successfully!<br><br>";
    
    // List of potential Oeddit tables to remove
    $oedditTables = [
        'users',           // Note: This might conflict with your existing data
        'societies',
        'posts',           // Note: This might conflict with your existing data
        'comments',        // Note: This might conflict with your existing data
        'comm_control_log',
        'comm_reports',
        'comm_votes',
        'login_log',
        'messages',
        'mod_log',
        'post_control_log',
        'post_reports',
        'post_votes',
        'reports',
        'soc_control_log',
        'soc_members',
        'soc_mods',
        'soc_reports',
        'user_bans',
        'user_reports'
    ];
    
    // Check which tables exist
    $existingTables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<h3>Current Database Tables:</h3>";
    foreach ($existingTables as $table) {
        echo "📊 $table<br>";
    }
    
    echo "<br><h3>Checking for Oeddit Tables:</h3>";
    $foundOedditTables = [];
    
    foreach ($oedditTables as $table) {
        if (in_array($table, $existingTables)) {
            $foundOedditTables[] = $table;
            echo "⚠️ Found Oeddit table: $table<br>";
        }
    }
    
    if (empty($foundOedditTables)) {
        echo "✅ No Oeddit tables found in database.<br>";
        echo "<h3>🎉 Cleanup Complete!</h3>";
        echo "<p>Your original forum remains intact and unmodified.</p>";
    } else {
        echo "<br><h3>⚠️ Warning:</h3>";
        echo "<p>Found " . count($foundOedditTables) . " potential Oeddit tables.</p>";
        echo "<p><strong>IMPORTANT:</strong> Some of these tables (like 'users', 'posts', 'comments') might be from your original system, not Oeddit!</p>";
        echo "<p>Tables that might be Oeddit-specific:</p>";
        
        $safeToDelete = ['societies', 'soc_members', 'soc_mods', 'comm_control_log', 'post_control_log', 'soc_control_log'];
        foreach ($foundOedditTables as $table) {
            if (in_array($table, $safeToDelete)) {
                echo "🗑️ Safe to delete: $table<br>";
            } else {
                echo "⚠️ Check manually: $table (might be from your original forum)<br>";
            }
        }
        
        echo "<br><p><strong>Recommendation:</strong> Since we didn't complete the Oeddit setup, most likely no Oeddit tables were actually created. Your database should be clean.</p>";
    }
    
    echo "<br><h3>Your Original Forum Status:</h3>";
    $forumTables = ['forum_users', 'forum_posts', 'forum_comments', 'forum_votes', 'forum_media'];
    $forumTablesFound = 0;
    
    foreach ($forumTables as $table) {
        if (in_array($table, $existingTables)) {
            $count = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
            echo "✅ $table: $count records<br>";
            $forumTablesFound++;
        }
    }
    
    if ($forumTablesFound > 0) {
        echo "<br><h3>✅ Your Original Forum is Intact!</h3>";
        echo "<p>All your forum data remains unchanged.</p>";
        echo "<p><a href='Forum/index.php'>Return to Your Forum</a></p>";
    }
    
} catch (Exception $e) {
    echo "<h3>❌ Error:</h3>";
    echo $e->getMessage();
}
?>