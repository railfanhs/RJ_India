<?php
require_once 'config.php';

echo "<h2>Forum Database Connection Test</h2>";

echo "<p><strong>Config Check:</strong></p>";
echo "Host: " . DB_HOST . "<br>";
echo "Database: " . DB_NAME . "<br>";
echo "User: " . DB_USER . "<br>";
echo "Password: " . str_repeat('*', strlen(DB_PASS)) . "<br><br>";

try {
    // Test basic connection
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
    
    echo "<p style='color: green;'>✅ <strong>Basic connection successful!</strong></p>";
    
    // Show existing tables
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<p><strong>Existing tables in database:</strong></p>";
    echo "<ul>";
    foreach ($tables as $table) {
        echo "<li>$table</li>";
    }
    echo "</ul>";
    
    // Check for forum tables
    $forumTables = ['forum_users', 'forum_posts', 'forum_comments', 'forum_votes', 'forum_media'];
    echo "<p><strong>Forum tables status:</strong></p>";
    
    $missingTables = [];
    foreach ($forumTables as $table) {
        if (in_array($table, $tables)) {
            echo "<span style='color: green;'>✅ $table exists</span><br>";
        } else {
            echo "<span style='color: red;'>❌ $table missing</span><br>";
            $missingTables[] = $table;
        }
    }
    
    if (!empty($missingTables)) {
        echo "<br><p style='color: orange;'><strong>⚠️ Missing tables detected!</strong></p>";
        echo "<p>You need to create the forum tables. Run this SQL in phpMyAdmin:</p>";
        echo "<textarea style='width: 100%; height: 200px; font-family: monospace;'>";
        echo "-- Create missing forum tables\n";
        echo "-- Copy and paste this into phpMyAdmin SQL tab\n\n";
        
        foreach ($missingTables as $table) {
            switch ($table) {
                case 'forum_users':
                    echo "CREATE TABLE forum_users (
  id int(11) NOT NULL AUTO_INCREMENT,
  username varchar(50) NOT NULL,
  email varchar(255) NOT NULL,
  password_hash varchar(255) NOT NULL,
  is_verified tinyint(1) DEFAULT 0,
  verification_token varchar(100) DEFAULT NULL,
  otp_code varchar(6) DEFAULT NULL,
  otp_expires datetime DEFAULT NULL,
  remember_token varchar(100) DEFAULT NULL,
  karma int(11) DEFAULT 0,
    role enum('user','moderator','admin','god') DEFAULT 'user',
  bio text DEFAULT NULL,
  location varchar(100) DEFAULT NULL,
  favorite_route varchar(100) DEFAULT NULL,
  is_active tinyint(1) DEFAULT 1,
  last_login datetime DEFAULT NULL,
  created_at timestamp DEFAULT CURRENT_TIMESTAMP,
  updated_at timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY username (username),
  UNIQUE KEY email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;\n\n";
                    break;
                    
                case 'forum_posts':
                    echo "CREATE TABLE forum_posts (
  id int(11) NOT NULL AUTO_INCREMENT,
  user_id int(11) NOT NULL,
  title varchar(300) NOT NULL,
  content text DEFAULT NULL,
  link_url varchar(500) DEFAULT NULL,
  flair_type enum('general','station','locomotive','route','news','photo','video','discussion','question') DEFAULT 'general',
  flair_display varchar(50) DEFAULT NULL,
  score int(11) DEFAULT 0,
  upvotes int(11) DEFAULT 0,
  downvotes int(11) DEFAULT 0,
  comment_count int(11) DEFAULT 0,
  is_pinned tinyint(1) DEFAULT 0,
  is_locked tinyint(1) DEFAULT 0,
  is_deleted tinyint(1) DEFAULT 0,
  created_at timestamp DEFAULT CURRENT_TIMESTAMP,
  updated_at timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;\n\n";
                    break;
                    
                case 'forum_comments':
                    echo "CREATE TABLE forum_comments (
  id int(11) NOT NULL AUTO_INCREMENT,
  post_id int(11) NOT NULL,
  user_id int(11) NOT NULL,
  parent_id int(11) DEFAULT NULL,
  content text NOT NULL,
  score int(11) DEFAULT 0,
  upvotes int(11) DEFAULT 0,
  downvotes int(11) DEFAULT 0,
  is_deleted tinyint(1) DEFAULT 0,
  edited_at timestamp NULL DEFAULT NULL,
  created_at timestamp DEFAULT CURRENT_TIMESTAMP,
  updated_at timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;\n\n";
                    break;
                    
                case 'forum_votes':
                    echo "CREATE TABLE forum_votes (
  id int(11) NOT NULL AUTO_INCREMENT,
  user_id int(11) NOT NULL,
  content_type enum('post','comment') NOT NULL,
  content_id int(11) NOT NULL,
  vote_type tinyint(2) NOT NULL,
  created_at timestamp DEFAULT CURRENT_TIMESTAMP,
  updated_at timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY unique_vote (user_id,content_type,content_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;\n\n";
                    break;
                    
                case 'forum_media':
                    echo "CREATE TABLE forum_media (
  id int(11) NOT NULL AUTO_INCREMENT,
  post_id int(11) NOT NULL,
  file_path varchar(500) NOT NULL,
  original_name varchar(255) NOT NULL,
  file_size int(11) NOT NULL,
  mime_type varchar(100) NOT NULL,
  created_at timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;\n\n";
                    break;
            }
        }
        echo "</textarea>";
    } else {
        echo "<p style='color: green;'><strong>🎉 All forum tables exist! Forum should work now.</strong></p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'><strong>❌ Connection failed!</strong></p>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
    echo "<p>This shouldn't happen since your main app works. Check if config.php is being loaded correctly.</p>";
}
?>