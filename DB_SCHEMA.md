# RailJournal Database Schema

## Expected Tables and Columns

### 1. **forum_users**
```sql
CREATE TABLE forum_users (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    first_name VARCHAR(100),
    last_name VARCHAR(100),
    gender ENUM('male', 'female', 'other', 'prefer_not_to_say'),
    dob DATE,
    profile_photo VARCHAR(255),
    home_station_code VARCHAR(10),
    current_station_code VARCHAR(10),
    fav_train_no VARCHAR(20),
    about_me TEXT,
    instagram_url VARCHAR(255),
    youtube_url VARCHAR(255),
    x_url VARCHAR(255),
    website_url VARCHAR(255),
    is_verified TINYINT(1) DEFAULT 0,
    verification_token VARCHAR(100),
    otp_code VARCHAR(6),
    otp_expires DATETIME,
    remember_token VARCHAR(100),
    remember_expires_at DATETIME,
    karma INT(11) DEFAULT 0,
    role ENUM('user','moderator','admin','god') DEFAULT 'user',
    bio TEXT,
    location VARCHAR(100),
    is_active TINYINT(1) DEFAULT 1,
    is_banned TINYINT(1) DEFAULT 0,
    last_login DATETIME,
    last_password_change DATETIME,
    last_notification_email DATETIME,
    completed_registration TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_home_station (home_station_code),
    KEY idx_current_station (current_station_code)
)
```

### 2. **forum_posts**
```sql
CREATE TABLE forum_posts (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    user_id INT(11) NOT NULL,
    title VARCHAR(300) NOT NULL,
    content TEXT,
    link_url VARCHAR(500),
    flair_type ENUM('general','station','locomotive','route','news','photo','video','discussion','question') DEFAULT 'general',
    flair_display VARCHAR(50),
    flair_trainno VARCHAR(20),
    flair_locono VARCHAR(20),
    flair_stationcode VARCHAR(10),
    score INT(11) DEFAULT 0,
    upvotes INT(11) DEFAULT 0,
    downvotes INT(11) DEFAULT 0,
    comment_count INT(11) DEFAULT 0,
    is_pinned TINYINT(1) DEFAULT 0,
    is_locked TINYINT(1) DEFAULT 0,
    is_deleted TINYINT(1) DEFAULT 0,
    is_hidden TINYINT(1) DEFAULT 0,
    hot_rank DECIMAL(10,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_user_id (user_id),
    KEY idx_created_at (created_at),
    KEY idx_score (score)
)
```

### 3. **forum_comments**
```sql
CREATE TABLE forum_comments (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    post_id INT(11) NOT NULL,
    user_id INT(11) NOT NULL,
    parent_id INT(11),
    content TEXT NOT NULL,
    score INT(11) DEFAULT 0,
    upvotes INT(11) DEFAULT 0,
    downvotes INT(11) DEFAULT 0,
    is_deleted TINYINT(1) DEFAULT 0,
    edited_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_post_id (post_id),
    KEY idx_user_id (user_id),
    KEY idx_parent_id (parent_id)
)
```

### 4. **forum_votes**
```sql
CREATE TABLE forum_votes (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    user_id INT(11) NOT NULL,
    content_type ENUM('post', 'comment') NOT NULL,
    content_id INT(11) NOT NULL,
    vote_type TINYINT(2) NOT NULL,
    voteable_type VARCHAR(20),
    voteable_id INT(11),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_vote (user_id, content_type, content_id)
)
```

### 5. **forum_media**
```sql
CREATE TABLE forum_media (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    post_id INT(11) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_name VARCHAR(255),
    file_type VARCHAR(50),
    file_size INT(11),
    width INT(11),
    height INT(11),
    mime_type VARCHAR(100),
    is_compressed TINYINT(1) DEFAULT 0,
    original_size INT(11),
    sort_order INT(11) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_post_id (post_id)
)
```

### 6. **forum_notifications**
```sql
CREATE TABLE forum_notifications (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    user_id INT(11) NOT NULL,
    actor_id INT(11),
    type VARCHAR(50),
    title VARCHAR(255),
    message TEXT,
    link_url VARCHAR(500),
    is_read TINYINT(1) DEFAULT 0,
    read_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_user_id (user_id),
    KEY idx_is_read (is_read)
)
```

### 7. **otps**
```sql
CREATE TABLE otps (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(100) NOT NULL,
    otp_code VARCHAR(6) NOT NULL,
    type ENUM('signup', 'login', 'reset'),
    expires_at DATETIME NOT NULL,
    used TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_email_type (email, type),
    KEY idx_expires_at (expires_at)
)
```

### 8. **config**
```sql
CREATE TABLE config (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    config_key VARCHAR(255) UNIQUE NOT NULL,
    config_value TEXT,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY idx_config_key (config_key)
)
```

## Key Requirements

1. All tables must be in the same database: `u975532886_newsportal`
2. All timestamps should use UTC (though Application uses +05:30 for display)
3. InnoDB engine with utf8mb4 charset
4. All foreign keys should cascade on delete
5. The forum_media table must have an index on post_id for efficient lookups
6. The forum_notifications and otps tables must be optimized for queries on is_read and expires_at

## Verification Queries

Run these to verify your database structure:

```sql
-- Check all tables exist
SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = 'u975532886_newsportal';

-- Check forum_users columns
DESCRIBE forum_users;

-- Check forum_posts columns
DESCRIBE forum_posts;

-- Check forum_media columns
DESCRIBE forum_media;

-- Verify indexes
SHOW INDEX FROM forum_media WHERE Column_name = 'post_id';
SHOW INDEX FROM forum_notifications WHERE Column_name = 'is_read';
```
