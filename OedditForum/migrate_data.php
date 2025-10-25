<?php
require_once 'includes/config.php';
require_once '../Forum/config.php'; // Your old forum config

echo "<h2>Data Migration: Forum to Oeddit</h2>";

try {
    // Connect to both databases
    $oedditDb = new PDO("mysql:host=" . SERVER . ";dbname=" . DATABASE, USERNAME, PASSWORD);
    $oedditDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $forumDb = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $forumDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Connected to both databases successfully!<br><br>";
    
    // 1. Migrate Users
    echo "<h3>1. Migrating Users</h3>";
    $users = $forumDb->query("SELECT * FROM forum_users")->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($users as $user) {
        // Check if user already exists in Oeddit
        $existing = $oedditDb->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
        $existing->execute([$user['username']]);
        
        if ($existing->fetchColumn() == 0) {
            $stmt = $oedditDb->prepare("
                INSERT INTO users (username, email, password, reg_time, status, type) 
                VALUES (?, ?, ?, ?, 'NORMAL', 'NORMAL')
            ");
            $stmt->execute([
                $user['username'],
                $user['email'],
                $user['password'], // Assuming passwords are already hashed
                $user['created_at']
            ]);
            echo "✅ Migrated user: {$user['username']}<br>";
        } else {
            echo "⚠️ User already exists: {$user['username']}<br>";
        }
    }
    
    // 2. Create a general "RailJournal" society for posts
    echo "<br><h3>2. Creating RailJournal Society</h3>";
    $existingSociety = $oedditDb->prepare("SELECT COUNT(*) FROM societies WHERE name = ?");
    $existingSociety->execute(['RailJournal']);
    
    if ($existingSociety->fetchColumn() == 0) {
        $adminUser = $oedditDb->query("SELECT user_id FROM users WHERE username = 'adeel' LIMIT 1")->fetchColumn();
        if (!$adminUser) {
            $adminUser = 1; // fallback
        }
        
        $stmt = $oedditDb->prepare("
            INSERT INTO societies (name, description, created_by, create_time, status) 
            VALUES (?, ?, ?, NOW(), 'NORMAL')
        ");
        $stmt->execute([
            'RailJournal',
            'Migrated posts from the original RailJournal forum',
            $adminUser
        ]);
        $societyId = $oedditDb->lastInsertId();
        echo "✅ Created RailJournal society (ID: $societyId)<br>";
    } else {
        $societyId = $oedditDb->query("SELECT soc_id FROM societies WHERE name = 'RailJournal'")->fetchColumn();
        echo "⚠️ RailJournal society already exists (ID: $societyId)<br>";
    }
    
    // 3. Migrate Posts
    echo "<br><h3>3. Migrating Posts</h3>";
    $posts = $forumDb->query("
        SELECT p.*, u.username 
        FROM forum_posts p 
        JOIN forum_users u ON p.user_id = u.id 
        WHERE p.is_deleted = 0
        ORDER BY p.created_at DESC
        LIMIT 50
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($posts as $post) {
        // Get Oeddit user ID
        $oedditUser = $oedditDb->prepare("SELECT user_id FROM users WHERE username = ?");
        $oedditUser->execute([$post['username']]);
        $oedditUserId = $oedditUser->fetchColumn();
        
        if ($oedditUserId) {
            $stmt = $oedditDb->prepare("
                INSERT INTO posts (soc_id, user_id, title, text, post_time, status) 
                VALUES (?, ?, ?, ?, ?, 'NORMAL')
            ");
            $stmt->execute([
                $societyId,
                $oedditUserId,
                $post['title'],
                $post['content'],
                $post['created_at']
            ]);
            echo "✅ Migrated post: {$post['title']}<br>";
        } else {
            echo "⚠️ Could not find user for post: {$post['title']}<br>";
        }
    }
    
    echo "<br><h3>🎉 Migration Complete!</h3>";
    echo "<p>Your forum data has been migrated to Oeddit.</p>";
    echo "<p><strong>Next steps:</strong></p>";
    echo "<ul>";
    echo "<li>Visit <a href='index.php'>your new Oeddit forum</a></li>";
    echo "<li>Login with: adeel / 123 (admin account)</li>";
    echo "<li>Create new societies (subreddits) as needed</li>";
    echo "<li>Test the functionality</li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<h3>❌ Migration Error:</h3>";
    echo $e->getMessage();
}
?>