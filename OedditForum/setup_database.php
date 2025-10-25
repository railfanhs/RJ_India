<?php
require_once 'includes/config.php';

echo "<h2>Setting up Oeddit Database</h2>";

try {
    // Connect to MySQL
    $pdo = new PDO("mysql:host=" . SERVER . ";dbname=" . DATABASE, USERNAME, PASSWORD);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Connected to database successfully!<br><br>";
    
    // Debug: List all files in current directory
    echo "Files in current directory:<br>";
    $files = scandir(__DIR__);
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..') {
            echo "- $file<br>";
        }
    }
    echo "<br>";
    
    // Try to find any SQL file
    $sqlFiles = glob(__DIR__ . '/*.sql');
    echo "SQL files found: " . count($sqlFiles) . "<br>";
    foreach ($sqlFiles as $sqlFile) {
        echo "- " . basename($sqlFile) . "<br>";
    }
    
    // If no SQL files found, let's create the database manually
    if (empty($sqlFiles)) {
        echo "<h3>No SQL dump file found. Creating database structure manually...</h3>";
        
        // Basic Oeddit database structure
        $createStatements = [
            "CREATE TABLE IF NOT EXISTS `users` (
                `user_id` int(11) NOT NULL AUTO_INCREMENT,
                `username` varchar(50) NOT NULL,
                `email` varchar(100) NOT NULL,
                `password` varchar(255) NOT NULL,
                `reg_time` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `status` enum('NORMAL','BANNED') NOT NULL DEFAULT 'NORMAL',
                `type` enum('NORMAL','ADMIN') NOT NULL DEFAULT 'NORMAL',
                PRIMARY KEY (`user_id`),
                UNIQUE KEY `username` (`username`),
                UNIQUE KEY `email` (`email`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            
            "CREATE TABLE IF NOT EXISTS `societies` (
                `soc_id` int(11) NOT NULL AUTO_INCREMENT,
                `name` varchar(100) NOT NULL,
                `description` text,
                `created_by` int(11) NOT NULL,
                `create_time` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `status` enum('NORMAL','LOCKED') NOT NULL DEFAULT 'NORMAL',
                PRIMARY KEY (`soc_id`),
                UNIQUE KEY `name` (`name`),
                KEY `created_by` (`created_by`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            
            "CREATE TABLE IF NOT EXISTS `posts` (
                `post_id` int(11) NOT NULL AUTO_INCREMENT,
                `soc_id` int(11) NOT NULL,
                `user_id` int(11) NOT NULL,
                `title` varchar(200) NOT NULL,
                `text` text,
                `post_time` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `status` enum('NORMAL','DELETED') NOT NULL DEFAULT 'NORMAL',
                PRIMARY KEY (`post_id`),
                KEY `soc_id` (`soc_id`),
                KEY `user_id` (`user_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            
            "CREATE TABLE IF NOT EXISTS `comments` (
                `comm_id` int(11) NOT NULL AUTO_INCREMENT,
                `post_id` int(11) NOT NULL,
                `user_id` int(11) NOT NULL,
                `text` text NOT NULL,
                `time` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `status` enum('NORMAL','DELETED') NOT NULL DEFAULT 'NORMAL',
                `parent_id` int(11) DEFAULT NULL,
                PRIMARY KEY (`comm_id`),
                KEY `post_id` (`post_id`),
                KEY `user_id` (`user_id`),
                KEY `parent_id` (`parent_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            
            "INSERT IGNORE INTO `users` (`user_id`, `username`, `email`, `password`, `type`) VALUES 
            (1, 'adeel', 'admin@example.com', '$2y$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ADMIN')",
            
            "INSERT IGNORE INTO `societies` (`soc_id`, `name`, `description`, `created_by`) VALUES 
            (1, 'RailJournal', 'General discussion about railways and trains', 1)"
        ];
        
        $successCount = 0;
        foreach ($createStatements as $statement) {
            try {
                $pdo->exec($statement);
                $successCount++;
                echo "✅ Executed statement successfully<br>";
            } catch (PDOException $e) {
                echo "❌ Error: " . $e->getMessage() . "<br>";
            }
        }
        
        echo "<br><h3>Manual database setup complete!</h3>";
        echo "Successfully executed $successCount statements<br>";
        
        return; // Skip the file reading part
    }
    
    echo "Read SQL file successfully (" . strlen($sql) . " bytes)<br><br>";
    
    // Split SQL into individual statements
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    $successCount = 0;
    $errorCount = 0;
    
    echo "<h3>Executing SQL Statements:</h3>";
    
    foreach ($statements as $statement) {
        if (empty($statement) || strpos($statement, '--') === 0 || strpos($statement, '/*') === 0) {
            continue; // Skip comments and empty statements
        }
        
        try {
            $pdo->exec($statement);
            $successCount++;
            
            // Show table creation messages
            if (strpos($statement, 'CREATE TABLE') !== false) {
                preg_match('/CREATE TABLE.*?`([^`]+)`/', $statement, $matches);
                if (isset($matches[1])) {
                    echo "✅ Created table: {$matches[1]}<br>";
                }
            }
        } catch (PDOException $e) {
            $errorCount++;
            echo "❌ Error executing statement: " . $e->getMessage() . "<br>";
            echo "Statement: " . substr($statement, 0, 100) . "...<br><br>";
        }
    }
    
    echo "<br><h3>Summary:</h3>";
    echo "Successful statements: $successCount<br>";
    echo "Failed statements: $errorCount<br>";
    
    // Check what tables were created
    echo "<br><h3>Created Tables:</h3>";
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($tables as $table) {
        $count = $pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
        echo "📊 $table: $count records<br>";
    }
    
    echo "<br><h3>🎉 Oeddit database setup complete!</h3>";
    echo "<p><strong>Default admin login:</strong> adeel / 123</p>";
    echo "<p><a href='index.php'>Go to Oeddit Forum</a></p>";
    
} catch (Exception $e) {
    echo "<h3>❌ Error:</h3>";
    echo $e->getMessage();
}
?>