-- RailJournal Forum Database Schema
-- Generated: 2025-10-24

-- Drop existing tables if they exist (in reverse dependency order)
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `views_profile_log`;
DROP TABLE IF EXISTS `reports`;
DROP TABLE IF EXISTS `votes`;
DROP TABLE IF EXISTS `comments`;
DROP TABLE IF EXISTS `post_media`;
DROP TABLE IF EXISTS `posts`;
DROP TABLE IF EXISTS `user_badges`;
DROP TABLE IF EXISTS `badges`;
DROP TABLE IF EXISTS `password_resets`;
DROP TABLE IF EXISTS `otps`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `config`;

-- Configuration table
CREATE TABLE `config` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `key` varchar(100) NOT NULL UNIQUE,
    `value` text NOT NULL,
    `description` varchar(255) DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Users table
CREATE TABLE `users` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `username` varchar(50) NOT NULL UNIQUE,
    `email` varchar(100) NOT NULL UNIQUE,
    `password_hash` varchar(255) NOT NULL,
    `role` enum('user','moderator','admin','god') NOT NULL DEFAULT 'user',
    `karma` int(11) NOT NULL DEFAULT 0,
    `is_verified` tinyint(1) NOT NULL DEFAULT 0,
    `is_banned` tinyint(1) NOT NULL DEFAULT 0,
    `ban_expires_at` timestamp NULL DEFAULT NULL,
    `profile_views` int(11) NOT NULL DEFAULT 0,
    `bio` text,
    `avatar` varchar(255) DEFAULT NULL,
    `last_password_change` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `remember_token` varchar(100) DEFAULT NULL,
    `remember_expires_at` timestamp NULL DEFAULT NULL,
    `last_login_at` timestamp NULL DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_username` (`username`),
    INDEX `idx_email` (`email`),
    INDEX `idx_role` (`role`),
    INDEX `idx_karma` (`karma`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- OTP verification table
CREATE TABLE `otps` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `email` varchar(100) NOT NULL,
    `otp_code` varchar(6) NOT NULL,
    `type` enum('signup','login','reset') NOT NULL,
    `expires_at` timestamp NOT NULL,
    `used` tinyint(1) NOT NULL DEFAULT 0,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_email_type` (`email`, `type`),
    INDEX `idx_expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Password resets table
CREATE TABLE `password_resets` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `user_id` int(11) NOT NULL,
    `token` varchar(100) NOT NULL UNIQUE,
    `expires_at` timestamp NOT NULL,
    `used` tinyint(1) NOT NULL DEFAULT 0,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_token` (`token`),
    INDEX `idx_expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Badges table
CREATE TABLE `badges` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `name` varchar(100) NOT NULL UNIQUE,
    `description` varchar(255),
    `icon` varchar(100),
    `color` varchar(7) DEFAULT '#007bff',
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- User badges junction table
CREATE TABLE `user_badges` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `user_id` int(11) NOT NULL,
    `badge_id` int(11) NOT NULL,
    `granted_by` int(11) NOT NULL,
    `granted_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`badge_id`) REFERENCES `badges`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`granted_by`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `unique_user_badge` (`user_id`, `badge_id`),
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_badge_id` (`badge_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Posts table
CREATE TABLE `posts` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `user_id` int(11) NOT NULL,
    `title` varchar(255) NOT NULL,
    `content` text,
    `link_url` varchar(500) DEFAULT NULL,
    `flair_type` enum('station','train','loco') DEFAULT NULL,
    `flair_value` varchar(100) DEFAULT NULL,
    `flair_display` varchar(200) DEFAULT NULL,
    `score` int(11) NOT NULL DEFAULT 0,
    `upvotes` int(11) NOT NULL DEFAULT 0,
    `downvotes` int(11) NOT NULL DEFAULT 0,
    `comment_count` int(11) NOT NULL DEFAULT 0,
    `is_pinned` tinyint(1) NOT NULL DEFAULT 0,
    `is_hidden` tinyint(1) NOT NULL DEFAULT 0,
    `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
    `deleted_by` int(11) DEFAULT NULL,
    `deleted_reason` varchar(255) DEFAULT NULL,
    `hot_rank` decimal(10,6) NOT NULL DEFAULT 0,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`deleted_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_score` (`score`),
    INDEX `idx_hot_rank` (`hot_rank`),
    INDEX `idx_created_at` (`created_at`),
    INDEX `idx_flair` (`flair_type`, `flair_value`),
    INDEX `idx_pinned_hidden` (`is_pinned`, `is_hidden`),
    FULLTEXT KEY `ft_title_content` (`title`, `content`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Post media table
CREATE TABLE `post_media` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `post_id` int(11) NOT NULL,
    `filename` varchar(255) NOT NULL,
    `original_name` varchar(255) NOT NULL,
    `file_path` varchar(500) NOT NULL,
    `file_size` int(11) NOT NULL,
    `mime_type` varchar(100) NOT NULL,
    `width` int(11) DEFAULT NULL,
    `height` int(11) DEFAULT NULL,
    `sort_order` tinyint(3) NOT NULL DEFAULT 0,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`post_id`) REFERENCES `posts`(`id`) ON DELETE CASCADE,
    INDEX `idx_post_id` (`post_id`),
    INDEX `idx_sort_order` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Comments table
CREATE TABLE `comments` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `post_id` int(11) NOT NULL,
    `user_id` int(11) NOT NULL,
    `content` text NOT NULL,
    `score` int(11) NOT NULL DEFAULT 0,
    `upvotes` int(11) NOT NULL DEFAULT 0,
    `downvotes` int(11) NOT NULL DEFAULT 0,
    `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
    `deleted_by` int(11) DEFAULT NULL,
    `deleted_reason` varchar(255) DEFAULT NULL,
    `edited_at` timestamp NULL DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`post_id`) REFERENCES `posts`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`deleted_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    INDEX `idx_post_id` (`post_id`),
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_score` (`score`),
    INDEX `idx_created_at` (`created_at`),
    FULLTEXT KEY `ft_content` (`content`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Votes table
CREATE TABLE `votes` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `user_id` int(11) NOT NULL,
    `voteable_type` enum('post','comment') NOT NULL,
    `voteable_id` int(11) NOT NULL,
    `vote_type` tinyint(2) NOT NULL COMMENT '-1 for downvote, 1 for upvote',
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `unique_user_vote` (`user_id`, `voteable_type`, `voteable_id`),
    INDEX `idx_voteable` (`voteable_type`, `voteable_id`),
    INDEX `idx_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reports table
CREATE TABLE `reports` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `reporter_id` int(11) NOT NULL,
    `reportable_type` enum('post','comment') NOT NULL,
    `reportable_id` int(11) NOT NULL,
    `reason` varchar(500) NOT NULL,
    `status` enum('pending','reviewed','dismissed') NOT NULL DEFAULT 'pending',
    `reviewed_by` int(11) DEFAULT NULL,
    `reviewed_at` timestamp NULL DEFAULT NULL,
    `action_taken` varchar(255) DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`reporter_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`reviewed_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    INDEX `idx_reporter_id` (`reporter_id`),
    INDEX `idx_reportable` (`reportable_type`, `reportable_id`),
    INDEX `idx_status` (`status`),
    INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Profile views log table (god-only visibility)
CREATE TABLE `views_profile_log` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `profile_user_id` int(11) NOT NULL,
    `viewer_user_id` int(11) DEFAULT NULL,
    `ip_address` varchar(45) NOT NULL,
    `user_agent` varchar(500) DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`profile_user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`viewer_user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    INDEX `idx_profile_user` (`profile_user_id`),
    INDEX `idx_viewer_user` (`viewer_user_id`),
    INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Notifications table
CREATE TABLE `notifications` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `user_id` int(11) NOT NULL,
    `type` varchar(50) NOT NULL,
    `title` varchar(255) NOT NULL,
    `message` text NOT NULL,
    `data` json DEFAULT NULL,
    `is_read` tinyint(1) NOT NULL DEFAULT 0,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_is_read` (`is_read`),
    INDEX `idx_type` (`type`),
    INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default configuration
INSERT INTO `config` (`key`, `value`, `description`) VALUES
('auto_hide_threshold', '5', 'Number of reports before auto-hiding content'),
('otp_expiry_minutes', '30', 'OTP expiry time in minutes'),
('otp_resend_cooldown_seconds', '60', 'Cooldown between OTP resends'),
('max_otps_per_hour', '30', 'Maximum OTPs per email per hour'),
('password_expiry_days', '90', 'Password expiry in days'),
('force_logout_days', '15', 'Force logout after days without password change'),
('remember_me_days', '30', 'Remember me token validity in days'),
('comment_edit_window_days', '7', 'Comment edit window in days'),
('posts_per_page', '20', 'Posts per page for infinite scroll'),
('max_media_per_post', '4', 'Maximum media files per post'),
('max_file_size_mb', '10', 'Maximum file size in MB'),
('karma_post', '10', 'Karma points for creating a post'),
('karma_comment', '2', 'Karma points for creating a comment'),
('karma_upvote_received', '1', 'Karma points for receiving an upvote');

-- Insert default badges
INSERT INTO `badges` (`name`, `description`, `icon`, `color`) VALUES
('Founding Member', 'One of the first members', '🏆', '#FFD700'),
('Station Master', 'Expert in railway stations', '🚉', '#28a745'),
('Train Spotter', 'Excellent train knowledge', '🚂', '#007bff'),
('Loco Expert', 'Locomotive specialist', '🚃', '#dc3545'),
('Helper', 'Always helpful to community', '🤝', '#17a2b8'),
('Photographer', 'Great railway photography', '📸', '#6f42c1'),
('Moderator', 'Community moderator', '🛡️', '#fd7e14'),
('Admin', 'Administrator', '👑', '#e83e8c');

-- Create god user (password: railjournal123)
INSERT INTO `users` (`username`, `email`, `password_hash`, `role`, `is_verified`, `karma`) VALUES
('railgod', 'god@railjournal.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'god', 1, 1000);