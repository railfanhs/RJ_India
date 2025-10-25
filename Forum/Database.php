<?php
/**
 * Database connection and utility class
 */

class Database {
    private static $instance = null;
    private $pdo;
    
    private function __construct() {
        try {
            $this->pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
            
            // Set MySQL timezone to match PHP timezone
            $this->pdo->exec("SET time_zone = '+05:30'");
            
            // Auto-create tables and columns if they don't exist
            $this->ensureTablesExist();
            
        } catch (PDOException $e) {
            die("Database connection failed: " . $e->getMessage());
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->pdo;
    }
    
    public function query($sql, $params = []) {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }
    
    public function fetch($sql, $params = []) {
        return $this->query($sql, $params)->fetch();
    }
    
    public function fetchAll($sql, $params = []) {
        return $this->query($sql, $params)->fetchAll();
    }
    
    public function insert($table, $data) {
        // Filter out null values and arrays to prevent issues
        $filteredData = [];
        foreach ($data as $key => $value) {
            if ($value !== null && !is_array($value)) {
                $filteredData[$key] = $value;
            }
        }
        
        $fields = array_keys($filteredData);
        $placeholders = ':' . implode(', :', $fields);
        $sql = "INSERT INTO {$table} (" . implode(', ', $fields) . ") VALUES ({$placeholders})";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($filteredData);
        return $this->pdo->lastInsertId();
    }
    
    public function update($table, $data, $where, $whereParams = []) {
        $fields = array_keys($data);
        $setClause = implode(' = ?, ', $fields) . ' = ?';
        $sql = "UPDATE {$table} SET {$setClause} WHERE {$where}";
        
        $params = array_merge(array_values($data), $whereParams);
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }
    
    public function delete($table, $where, $params = []) {
        $sql = "DELETE FROM {$table} WHERE {$where}";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }
    
    public function beginTransaction() {
        return $this->pdo->beginTransaction();
    }
    
    public function commit() {
        return $this->pdo->commit();
    }
    
    public function rollback() {
        return $this->pdo->rollback();
    }
    
    private function ensureTablesExist() {
        $this->createForumUsersTable();
        $this->createForumPostsTable();
        $this->createForumCommentsTable();
        $this->createForumVotesTable();
        $this->createForumMediaTable();
        $this->createForumNotificationsTable();
        $this->createForumReportsTable();
        $this->createOtpsTable();
        $this->createSignupAttemptsTable();
        $this->createConfigTable();
    }
    
    private function tableExists($tableName) {
        $stmt = $this->pdo->query("SHOW TABLES LIKE '$tableName'");
        return $stmt->rowCount() > 0;
    }
    
    private function columnExists($tableName, $columnName) {
        try {
            $stmt = $this->pdo->query("SHOW COLUMNS FROM `$tableName` LIKE '$columnName'");
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            // Table doesn't exist, so column doesn't exist
            return false;
        }
    }
    
    private function createForumUsersTable() {
        if (!$this->tableExists('forum_users')) {
            $sql = "CREATE TABLE `forum_users` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `username` varchar(50) NOT NULL,
                `email` varchar(255) NOT NULL,
                `password_hash` varchar(255) NOT NULL,
                `first_name` varchar(100) DEFAULT NULL,
                `last_name` varchar(100) DEFAULT NULL,
                `gender` enum('male','female','other','prefer_not_to_say') DEFAULT NULL,
                `dob` date DEFAULT NULL,
                `profile_photo` varchar(255) DEFAULT NULL,
                `home_station_code` varchar(10) DEFAULT NULL,
                `current_station_code` varchar(10) DEFAULT NULL,
                `fav_train_no` varchar(20) DEFAULT NULL,
                `about_me` text DEFAULT NULL,
                `instagram_url` varchar(255) DEFAULT NULL,
                `youtube_url` varchar(255) DEFAULT NULL,
                `x_url` varchar(255) DEFAULT NULL,
                `website_url` varchar(255) DEFAULT NULL,
                `is_verified` tinyint(1) DEFAULT 0,
                `verification_token` varchar(100) DEFAULT NULL,
                `otp_code` varchar(6) DEFAULT NULL,
                `otp_expires` datetime DEFAULT NULL,
                `remember_token` varchar(100) DEFAULT NULL,
                `remember_expires_at` datetime DEFAULT NULL,
                `karma` int(11) DEFAULT 0,
                `role` enum('user','moderator','admin','god') DEFAULT 'user',
                `bio` text DEFAULT NULL,
                `location` varchar(100) DEFAULT NULL,
                `is_active` tinyint(1) DEFAULT 1,
                `is_banned` tinyint(1) DEFAULT 0,
                `last_login` datetime DEFAULT NULL,
                `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `username` (`username`),
                UNIQUE KEY `email` (`email`),
                KEY `idx_home_station` (`home_station_code`),
                KEY `idx_current_station` (`current_station_code`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            $this->pdo->exec($sql);
        } else {
            // Add missing profile columns if they don't exist
            $this->addColumnIfNotExists('forum_users', 'first_name', 'varchar(100) DEFAULT NULL');
            $this->addColumnIfNotExists('forum_users', 'last_name', 'varchar(100) DEFAULT NULL');
            $this->addColumnIfNotExists('forum_users', 'gender', "enum('male','female','other','prefer_not_to_say') DEFAULT NULL");
            $this->addColumnIfNotExists('forum_users', 'dob', 'date DEFAULT NULL');
            $this->addColumnIfNotExists('forum_users', 'profile_photo', 'varchar(255) DEFAULT NULL');
            $this->addColumnIfNotExists('forum_users', 'home_station_code', 'varchar(10) DEFAULT NULL');
            $this->addColumnIfNotExists('forum_users', 'current_station_code', 'varchar(10) DEFAULT NULL');
            $this->addColumnIfNotExists('forum_users', 'fav_train_no', 'varchar(20) DEFAULT NULL');
            $this->addColumnIfNotExists('forum_users', 'about_me', 'text DEFAULT NULL');
            $this->addColumnIfNotExists('forum_users', 'instagram_url', 'varchar(255) DEFAULT NULL');
            $this->addColumnIfNotExists('forum_users', 'youtube_url', 'varchar(255) DEFAULT NULL');
            $this->addColumnIfNotExists('forum_users', 'x_url', 'varchar(255) DEFAULT NULL');
            $this->addColumnIfNotExists('forum_users', 'website_url', 'varchar(255) DEFAULT NULL');
            $this->addColumnIfNotExists('forum_users', 'last_password_change', 'datetime DEFAULT NULL');
            $this->addColumnIfNotExists('forum_users', 'last_notification_email', 'datetime DEFAULT NULL');
            $this->addColumnIfNotExists('forum_users', 'completed_registration', 'tinyint(1) DEFAULT 0');
            // Add missing columns if they don't exist
            if (!$this->columnExists('forum_users', 'is_banned')) {
                $this->pdo->exec("ALTER TABLE `forum_users` ADD COLUMN `is_banned` tinyint(1) DEFAULT 0");
            }
            if (!$this->columnExists('forum_users', 'remember_expires_at')) {
                $this->pdo->exec("ALTER TABLE `forum_users` ADD COLUMN `remember_expires_at` datetime DEFAULT NULL");
            }
            $this->ensureRoleEnumIncludesGod();
        }

        // Ensure enum includes god even on first creation
        $this->ensureRoleEnumIncludesGod();
        }

    private function ensureRoleEnumIncludesGod() {
        try {
            $column = $this->pdo->query("SHOW COLUMNS FROM `forum_users` LIKE 'role'")->fetch(PDO::FETCH_ASSOC);
            if ($column && isset($column['Type']) && strpos($column['Type'], "'god'") === false) {
                $this->pdo->exec("ALTER TABLE `forum_users` MODIFY `role` enum('user','moderator','admin','god') DEFAULT 'user'");
            }
        } catch (PDOException $e) {
            // Ignore if table doesn't exist yet or cannot be altered
        }
    }
    
    private function createForumPostsTable() {
        if (!$this->tableExists('forum_posts')) {
            $sql = "CREATE TABLE `forum_posts` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `user_id` int(11) NOT NULL,
                `title` varchar(300) NOT NULL,
                `content` text DEFAULT NULL,
                `link_url` varchar(500) DEFAULT NULL,
                `flair_type` enum('general','station','locomotive','route','news','photo','video','discussion','question') DEFAULT 'general',
                `flair_display` varchar(50) DEFAULT NULL,
                `flair_trainno` varchar(20) DEFAULT NULL,
                `flair_locono` varchar(20) DEFAULT NULL,
                `flair_stationcode` varchar(10) DEFAULT NULL,
                `score` int(11) DEFAULT 0,
                `upvotes` int(11) DEFAULT 0,
                `downvotes` int(11) DEFAULT 0,
                `comment_count` int(11) DEFAULT 0,
                `is_pinned` tinyint(1) DEFAULT 0,
                `is_locked` tinyint(1) DEFAULT 0,
                `is_deleted` tinyint(1) DEFAULT 0,
                `is_hidden` tinyint(1) DEFAULT 0,
                `hot_rank` decimal(10,2) DEFAULT 0.00,
                `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_user_id` (`user_id`),
                KEY `idx_created_at` (`created_at`),
                KEY `idx_score` (`score`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            $this->pdo->exec($sql);
        } else {
            // Add missing columns if they don't exist
            if (!$this->columnExists('forum_posts', 'is_hidden')) {
                $this->pdo->exec("ALTER TABLE `forum_posts` ADD COLUMN `is_hidden` tinyint(1) DEFAULT 0");
            }
            if (!$this->columnExists('forum_posts', 'hot_rank')) {
                $this->pdo->exec("ALTER TABLE `forum_posts` ADD COLUMN `hot_rank` decimal(10,2) DEFAULT 0.00");
            }
            if (!$this->columnExists('forum_posts', 'flair_trainno')) {
                $this->pdo->exec("ALTER TABLE `forum_posts` ADD COLUMN `flair_trainno` varchar(20) DEFAULT NULL");
            }
            if (!$this->columnExists('forum_posts', 'flair_locono')) {
                $this->pdo->exec("ALTER TABLE `forum_posts` ADD COLUMN `flair_locono` varchar(20) DEFAULT NULL");
            }
            if (!$this->columnExists('forum_posts', 'flair_stationcode')) {
                $this->pdo->exec("ALTER TABLE `forum_posts` ADD COLUMN `flair_stationcode` varchar(10) DEFAULT NULL");
            }
        }
    }
    
    private function createForumCommentsTable() {
        if (!$this->tableExists('forum_comments')) {
            $sql = "CREATE TABLE `forum_comments` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `post_id` int(11) NOT NULL,
                `user_id` int(11) NOT NULL,
                `parent_id` int(11) DEFAULT NULL,
                `content` text NOT NULL,
                `score` int(11) DEFAULT 0,
                `upvotes` int(11) DEFAULT 0,
                `downvotes` int(11) DEFAULT 0,
                `is_deleted` tinyint(1) DEFAULT 0,
                `edited_at` timestamp NULL DEFAULT NULL,
                `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_post_id` (`post_id`),
                KEY `idx_user_id` (`user_id`),
                KEY `idx_parent_id` (`parent_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            $this->pdo->exec($sql);
        }
    }
    
    private function createForumVotesTable() {
        if (!$this->tableExists('forum_votes')) {
            $sql = "CREATE TABLE `forum_votes` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `user_id` int(11) NOT NULL,
                `content_type` enum('post','comment') NOT NULL,
                `content_id` int(11) NOT NULL,
                `vote_type` tinyint(2) NOT NULL,
                `voteable_type` varchar(20) DEFAULT NULL,
                `voteable_id` int(11) DEFAULT NULL,
                `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `unique_vote` (`user_id`,`content_type`,`content_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            $this->pdo->exec($sql);
        } else {
            // Add missing columns for backward compatibility
            if (!$this->columnExists('forum_votes', 'voteable_type')) {
                $this->pdo->exec("ALTER TABLE `forum_votes` ADD COLUMN `voteable_type` varchar(20) DEFAULT NULL");
            }
            if (!$this->columnExists('forum_votes', 'voteable_id')) {
                $this->pdo->exec("ALTER TABLE `forum_votes` ADD COLUMN `voteable_id` int(11) DEFAULT NULL");
            }
        }
    }
    
    private function createForumMediaTable() {
        if (!$this->tableExists('forum_media')) {
            $sql = "CREATE TABLE `forum_media` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `post_id` int(11) NOT NULL,
                `file_path` varchar(500) NOT NULL,
                `original_name` varchar(255) NOT NULL,
                `file_size` int(11) NOT NULL,
                `mime_type` varchar(100) NOT NULL,
                `sort_order` int(11) DEFAULT 0,
                `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_post_id` (`post_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            $this->pdo->exec($sql);
        } else {
            // Add missing columns if they don't exist
            if (!$this->columnExists('forum_media', 'sort_order')) {
                $this->pdo->exec("ALTER TABLE `forum_media` ADD COLUMN `sort_order` int(11) DEFAULT 0");
            }
        }
    }
    
    private function createForumNotificationsTable() {
        if (!$this->tableExists('forum_notifications')) {
            $sql = "CREATE TABLE `forum_notifications` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `user_id` int(11) NOT NULL,
                `type` enum('comment','vote','mention','follow','system') NOT NULL,
                `title` varchar(255) NOT NULL,
                `message` text NOT NULL,
                `link_url` varchar(500) DEFAULT NULL,
                `is_read` tinyint(1) DEFAULT 0,
                `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_user_id` (`user_id`),
                KEY `idx_is_read` (`is_read`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            $this->pdo->exec($sql);
        }
    }
    
    private function createForumReportsTable() {
        if (!$this->tableExists('forum_reports')) {
            $sql = "CREATE TABLE `forum_reports` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `reporter_id` int(11) NOT NULL,
                `content_type` enum('post','comment','user') NOT NULL,
                `content_id` int(11) NOT NULL,
                `reason` enum('spam','harassment','inappropriate','misinformation','other') NOT NULL,
                `description` text DEFAULT NULL,
                `status` enum('pending','reviewed','resolved','dismissed') DEFAULT 'pending',
                `reviewed_by` int(11) DEFAULT NULL,
                `reviewed_at` timestamp NULL DEFAULT NULL,
                `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_reporter_id` (`reporter_id`),
                KEY `idx_content` (`content_type`,`content_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            $this->pdo->exec($sql);
        }
    }
    
    private function createOtpsTable() {
        if (!$this->tableExists('otps')) {
            $sql = "CREATE TABLE `otps` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `email` varchar(255) NOT NULL,
                `otp_code` varchar(6) NOT NULL,
                `type` enum('signup','login','reset') DEFAULT 'signup',
                `expires_at` datetime NOT NULL,
                `is_used` tinyint(1) DEFAULT 0,
                `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_email` (`email`),
                KEY `idx_expires_at` (`expires_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            $this->pdo->exec($sql);
        } else {
            // Check if is_used column exists, if not add it
            $columns = $this->pdo->query("SHOW COLUMNS FROM otps LIKE 'is_used'")->fetchAll();
            if (empty($columns)) {
                $this->pdo->exec("ALTER TABLE otps ADD COLUMN is_used tinyint(1) DEFAULT 0");
            }
        }
    }
    
    private function createSignupAttemptsTable() {
        if (!$this->tableExists('signup_attempts')) {
            $sql = "CREATE TABLE `signup_attempts` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `email` varchar(255) NOT NULL,
                `step` enum('email_submitted','otp_sent','otp_verified','registration_completed') NOT NULL,
                `ip_address` varchar(45) DEFAULT NULL,
                `user_agent` text DEFAULT NULL,
                `session_id` varchar(255) DEFAULT NULL,
                `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_email` (`email`),
                KEY `idx_step` (`step`),
                KEY `idx_created_at` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            $this->pdo->exec($sql);
        }
    }
    
    private function createConfigTable() {
        if (!$this->tableExists('config')) {
            $sql = "CREATE TABLE `config` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `config_key` varchar(255) NOT NULL UNIQUE,
                `config_value` text,
                `description` text,
                `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `idx_config_key` (`config_key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            $this->pdo->exec($sql);
            
            // Insert default SMTP configuration
            $defaultConfigs = [
                ['smtp_host', 'smtp.gmail.com', 'SMTP server hostname'],
                ['smtp_port', '587', 'SMTP server port'],
                ['smtp_username', '', 'SMTP username/email'],
                ['smtp_password', '', 'SMTP password'],
                ['smtp_encryption', 'tls', 'SMTP encryption (tls/ssl)'],
                ['from_email', 'noreply@railjournal.in', 'From email address'],
                ['from_name', 'RailJournal', 'From name'],
                ['site_name', 'RailJournal', 'Site name']
            ];
            
            $stmt = $this->pdo->prepare("INSERT INTO config (config_key, config_value, description) VALUES (?, ?, ?)");
            foreach ($defaultConfigs as $config) {
                $stmt->execute($config);
            }
        }
    }
    
    private function addColumnIfNotExists($table, $column, $definition) {
        $columns = $this->pdo->query("SHOW COLUMNS FROM {$table} LIKE '{$column}'")->fetchAll();
        if (empty($columns)) {
            $this->pdo->exec("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}");
        }
    }
}
?>