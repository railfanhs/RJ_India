<?php
require_once 'config.php';
require_once 'Database.php';
require_once 'Auth.php';

$auth = new Auth();
$db = Database::getInstance()->getConnection();
$currentUser = $auth->getCurrentUser();

if (!isset($_GET['u'])) {
    header('Location: index.php');
    exit;
}

$username = $_GET['u'];
$isOwnProfile = $currentUser && $currentUser['username'] === $username;

// Get user profile
$stmt = $db->prepare("
    SELECT 
        u.*,
        DATE_FORMAT(u.created_at, '%M %d, %Y') as join_date,
        TIMESTAMPDIFF(DAY, u.created_at, NOW()) as days_since_join
    FROM forum_users u 
    WHERE u.username = ? AND u.is_active = 1
");
$stmt->execute([$username]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header('Location: index.php');
    exit;
}

// Get user's posts
$stmt = $db->prepare("
    SELECT 
        p.*,
        DATE_FORMAT(p.created_at, '%M %d, %Y') as formatted_date,
        TIMESTAMPDIFF(MINUTE, p.created_at, NOW()) as minutes_ago,
        TIMESTAMPDIFF(HOUR, p.created_at, NOW()) as hours_ago,
        TIMESTAMPDIFF(DAY, p.created_at, NOW()) as days_ago,
        (SELECT COUNT(*) FROM forum_comments c WHERE c.post_id = p.id AND c.is_deleted = 0) as comment_count
    FROM forum_posts p
    WHERE p.user_id = ? AND p.is_deleted = 0
    ORDER BY p.created_at DESC
    LIMIT 20
");
$stmt->execute([$user['id']]);
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Format time ago for posts
foreach ($posts as &$post) {
    $post['time_ago'] = formatTimeAgo($post['minutes_ago'], $post['hours_ago'], $post['days_ago']);
}

// Get user's recent comments
$stmt = $db->prepare("
    SELECT 
        c.*,
        p.title as post_title,
        p.id as post_id,
        TIMESTAMPDIFF(MINUTE, c.created_at, NOW()) as minutes_ago,
        TIMESTAMPDIFF(HOUR, c.created_at, NOW()) as hours_ago,
        TIMESTAMPDIFF(DAY, c.created_at, NOW()) as days_ago
    FROM forum_comments c
    JOIN forum_posts p ON c.post_id = p.id
    WHERE c.user_id = ? AND c.is_deleted = 0 AND p.is_deleted = 0
    ORDER BY c.created_at DESC
    LIMIT 10
");
$stmt->execute([$user['id']]);
$comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Format time ago for comments
foreach ($comments as &$comment) {
    $comment['time_ago'] = formatTimeAgo($comment['minutes_ago'], $comment['hours_ago'], $comment['days_ago']);
}

// Get user stats
$stmt = $db->prepare("
    SELECT 
        (SELECT COUNT(*) FROM forum_posts WHERE user_id = ? AND is_deleted = 0) as post_count,
        (SELECT COUNT(*) FROM forum_comments WHERE user_id = ? AND is_deleted = 0) as comment_count,
        (SELECT COALESCE(SUM(score), 0) FROM forum_posts WHERE user_id = ? AND is_deleted = 0) as post_karma,
        (SELECT COALESCE(SUM(score), 0) FROM forum_comments WHERE user_id = ? AND is_deleted = 0) as comment_karma
");
$stmt->execute([$user['id'], $user['id'], $user['id'], $user['id']]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

function formatTimeAgo($minutes, $hours, $days) {
    if ($minutes < 1) return 'just now';
    if ($minutes < 60) return $minutes . 'm ago';
    if ($hours < 24) return $hours . 'h ago';
    if ($days < 30) return $days . 'd ago';
    return date('M d, Y', strtotime('-' . $days . ' days'));
}

// Handle profile updates
if ($_POST && $isOwnProfile && isset($_POST['update_profile'])) {
    if ($auth->validateCSRF($_POST['csrf_token'] ?? '')) {
        $bio = trim($_POST['bio'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $dob = trim($_POST['dob'] ?? '');
        $profile_photo = trim($_POST['profile_photo'] ?? '');
        $home_station_code = trim($_POST['home_station_code'] ?? '');
        $current_station_code = trim($_POST['current_station_code'] ?? '');
        $fav_train_no = trim($_POST['fav_train_no'] ?? '');
        $about_me = trim($_POST['about_me'] ?? '');
        $instagram_url = trim($_POST['instagram_url'] ?? '');
        $youtube_url = trim($_POST['youtube_url'] ?? '');
        $x_url = trim($_POST['x_url'] ?? '');
        $website_url = trim($_POST['website_url'] ?? '');
        
        $stmt = $db->prepare("
            UPDATE forum_users 
            SET bio = ?, location = ?, dob = ?, profile_photo = ?, home_station_code = ?, current_station_code = ?, 
                fav_train_no = ?, about_me = ?, instagram_url = ?, youtube_url = ?, x_url = ?, 
                website_url = ?, updated_at = NOW()
            WHERE id = ?
        ");
        
        if ($stmt->execute([$bio, $location, $dob, $profile_photo, $home_station_code, $current_station_code, 
                           $fav_train_no, $about_me, $instagram_url, $youtube_url, $x_url, 
                           $website_url, $user['id']])) {
            $success = "Profile updated successfully!";
            // Refresh user data
            $user['bio'] = $bio;
            $user['location'] = $location;
            $user['dob'] = $dob;
            $user['profile_photo'] = $profile_photo;
            $user['home_station_code'] = $home_station_code;
            $user['current_station_code'] = $current_station_code;
            $user['fav_train_no'] = $fav_train_no;
            $user['about_me'] = $about_me;
            $user['instagram_url'] = $instagram_url;
            $user['youtube_url'] = $youtube_url;
            $user['x_url'] = $x_url;
            $user['website_url'] = $website_url;
        } else {
            $error = "Failed to update profile.";
        }
    } else {
        $error = "Invalid CSRF token.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>u/<?= htmlspecialchars($user['username']) ?> - RailJournal</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f8f9fa;
            color: #333;
            line-height: 1.6;
        }
        
        .header {
            background: #fff;
            padding: 15px 0;
            border-bottom: 1px solid #e9ecef;
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .logo {
            font-size: 24px;
            font-weight: bold;
            color: #007bff;
            text-decoration: none;
        }
        
        .nav {
            display: flex;
            gap: 20px;
            align-items: center;
        }
        
        .nav a {
            text-decoration: none;
            color: #666;
            font-weight: 500;
        }
        
        .nav a:hover {
            color: #007bff;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 20px;
        }
        
        .profile-sidebar {
            background: #fff;
            border-radius: 8px;
            padding: 30px;
            height: fit-content;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: #007bff;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 40px;
            font-weight: bold;
            margin: 0 auto 20px;
        }
        
        .profile-username {
            text-align: center;
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .profile-karma {
            text-align: center;
            color: #007bff;
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 20px;
        }
        
        .profile-info {
            margin-bottom: 20px;
        }
        
        .profile-info div {
            margin-bottom: 15px;
        }
        
        .profile-info label {
            display: block;
            font-weight: 600;
            color: #666;
            margin-bottom: 5px;
        }
        
        .profile-info span {
            color: #333;
        }
        
        .profile-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-top: 20px;
        }
        
        .stat-item {
            text-align: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 6px;
        }
        
        .stat-value {
            font-size: 20px;
            font-weight: 700;
            color: #007bff;
        }
        
        .stat-label {
            font-size: 14px;
            color: #666;
        }
        
        .edit-profile-btn {
            width: 100%;
            padding: 10px;
            background: #007bff;
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            margin-top: 20px;
        }
        
        .edit-profile-btn:hover {
            background: #0056b3;
        }
        
        .profile-content {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .content-tabs {
            display: flex;
            border-bottom: 1px solid #e9ecef;
        }
        
        .tab-btn {
            padding: 15px 20px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 16px;
            font-weight: 500;
            color: #666;
            border-bottom: 3px solid transparent;
        }
        
        .tab-btn.active {
            color: #007bff;
            border-bottom-color: #007bff;
        }
        
        .tab-content {
            padding: 30px;
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .post-item {
            padding: 20px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .post-item:last-child {
            border-bottom: none;
        }
        
        .post-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .post-title a {
            color: #007bff;
            text-decoration: none;
        }
        
        .post-title a:hover {
            text-decoration: underline;
        }
        
        .post-meta {
            display: flex;
            gap: 15px;
            align-items: center;
            font-size: 14px;
            color: #666;
            margin-bottom: 10px;
        }
        
        .post-flair {
            background: #007bff;
            color: #fff;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 12px;
        }
        
        .post-content {
            color: #666;
            line-height: 1.5;
        }
        
        .comment-item {
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .comment-item:last-child {
            border-bottom: none;
        }
        
        .comment-context {
            font-size: 14px;
            color: #007bff;
            margin-bottom: 8px;
        }
        
        .comment-context a {
            color: inherit;
            text-decoration: none;
        }
        
        .comment-content {
            color: #333;
            line-height: 1.5;
            margin-bottom: 8px;
        }
        
        .comment-meta {
            font-size: 14px;
            color: #666;
        }
        
        .edit-form {
            display: none;
        }
        
        .edit-form.active {
            display: block;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
        }
        
        .form-control {
            width: 100%;
            padding: 10px;
            border: 2px solid #e1e5e9;
            border-radius: 6px;
            font-size: 14px;
            font-family: inherit;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #007bff;
        }
        
        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            margin-right: 10px;
        }
        
        .btn-primary {
            background: #007bff;
            color: #fff;
        }
        
        .btn-primary:hover {
            background: #0056b3;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: #fff;
        }
        
        .btn-secondary:hover {
            background: #545b62;
        }
        
        .success {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        
        .empty-state i {
            font-size: 48px;
            margin-bottom: 20px;
            color: #ccc;
        }
        
        @media (max-width: 768px) {
            .container {
                grid-template-columns: 1fr;
                padding: 10px;
            }
            
            .profile-sidebar {
                padding: 20px;
            }
            
            .profile-content {
                margin-top: 20px;
            }
            
            .tab-content {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <a href="index.php" class="logo">🚂 RailJournal</a>
            <div class="nav">
                <a href="index.php">Home</a>
                <a href="search.php">Search</a>
                <?php if ($currentUser): ?>
                    <a href="profile.php?u=<?= $currentUser['username'] ?>">
                        <?= htmlspecialchars($currentUser['username']) ?>
                    </a>
                    <span class="karma"><?= number_format($currentUser['karma']) ?> karma</span>
                    <a href="index.php?logout=1">Logout</a>
                <?php else: ?>
                    <a href="login.php">Login</a>
                    <a href="signup.php">Sign Up</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="profile-sidebar">
            <div class="profile-avatar">
                <?php if ($user['profile_photo']): ?>
                    <img src="<?= htmlspecialchars($user['profile_photo']) ?>" alt="Profile Photo" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
                <?php else: ?>
                    <?= strtoupper(substr($user['username'], 0, 1)) ?>
                <?php endif; ?>
            </div>
            
            <div class="profile-username">
                u/<?= htmlspecialchars($user['username']) ?>
            </div>
            
            <div class="profile-karma">
                <?= number_format($user['karma']) ?> karma
            </div>
            
            <?php if (isset($success)): ?>
                <div class="success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <div class="profile-info" id="profile-view">
                <div>
                    <label>📅 Joined</label>
                    <span><?= $user['join_date'] ?> (<?= $user['days_since_join'] ?> days ago)</span>
                </div>
                
                <?php if ($user['location']): ?>
                    <div>
                        <label>📍 Location</label>
                        <span><?= htmlspecialchars($user['location']) ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if ($user['dob']): ?>
                    <div>
                        <label>🎂 Date of Birth</label>
                        <span><?= htmlspecialchars(date('M d, Y', strtotime($user['dob']))) ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if ($user['home_station_code']): ?>
                    <div>
                        <label>🏠 Home Station</label>
                        <span><?= htmlspecialchars($user['home_station_code']) ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if ($user['current_station_code']): ?>
                    <div>
                        <label>📍 Current Station</label>
                        <span><?= htmlspecialchars($user['current_station_code']) ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if ($user['fav_train_no']): ?>
                    <div>
                        <label>🚂 Favorite Train</label>
                        <span>Train #<?= htmlspecialchars($user['fav_train_no']) ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if ($user['about_me']): ?>
                    <div>
                        <label>📖 About Me</label>
                        <span><?= nl2br(htmlspecialchars($user['about_me'])) ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if ($user['instagram_url']): ?>
                    <div>
                        <label>📷 Instagram</label>
                        <span><a href="<?= htmlspecialchars($user['instagram_url']) ?>" target="_blank" rel="noopener">View Profile</a></span>
                    </div>
                <?php endif; ?>
                
                <?php if ($user['youtube_url']): ?>
                    <div>
                        <label>📺 YouTube</label>
                        <span><a href="<?= htmlspecialchars($user['youtube_url']) ?>" target="_blank" rel="noopener">View Channel</a></span>
                    </div>
                <?php endif; ?>
                
                <?php if ($user['x_url']): ?>
                    <div>
                        <label>🐦 X (Twitter)</label>
                        <span><a href="<?= htmlspecialchars($user['x_url']) ?>" target="_blank" rel="noopener">View Profile</a></span>
                    </div>
                <?php endif; ?>
                
                <?php if ($user['website_url']): ?>
                    <div>
                        <label>🌐 Website</label>
                        <span><a href="<?= htmlspecialchars($user['website_url']) ?>" target="_blank" rel="noopener">Visit Site</a></span>
                    </div>
                <?php endif; ?>

                
                <?php if ($user['bio']): ?>
                    <div>
                        <label>ℹ️ Bio</label>
                        <span><?= nl2br(htmlspecialchars($user['bio'])) ?></span>
                    </div>
                <?php endif; ?>
            </div>
            
            <?php if ($isOwnProfile): ?>
                <div class="edit-form" id="profile-edit">
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= $auth->generateCSRFToken() ?>">
                        <input type="hidden" name="update_profile" value="1">
                        
                        <div class="form-group">
                            <label>Bio</label>
                            <textarea name="bio" class="form-control" maxlength="500"><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Location</label>
                            <input type="text" name="location" class="form-control" maxlength="100" 
                                   value="<?= htmlspecialchars($user['location'] ?? '') ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Date of Birth</label>
                            <input type="date" name="dob" class="form-control" 
                                   value="<?= htmlspecialchars($user['dob'] ?? '') ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Profile Photo URL</label>
                            <input type="url" name="profile_photo" class="form-control" 
                                   value="<?= htmlspecialchars($user['profile_photo'] ?? '') ?>" placeholder="https://example.com/photo.jpg">
                        </div>
                        
                        <div class="form-group">
                            <label>Home Station Code</label>
                            <input type="text" name="home_station_code" class="form-control" maxlength="10" 
                                   value="<?= htmlspecialchars($user['home_station_code'] ?? '') ?>" placeholder="e.g., NDLS">
                        </div>
                        
                        <div class="form-group">
                            <label>Current Station Code</label>
                            <input type="text" name="current_station_code" class="form-control" maxlength="10" 
                                   value="<?= htmlspecialchars($user['current_station_code'] ?? '') ?>" placeholder="e.g., NDLS">
                        </div>
                        
                        <div class="form-group">
                            <label>Favorite Train Number</label>
                            <input type="number" name="fav_train_no" class="form-control" 
                                   value="<?= htmlspecialchars($user['fav_train_no'] ?? '') ?>" placeholder="e.g., 12301">
                        </div>
                        
                        <div class="form-group">
                            <label>About Me</label>
                            <textarea name="about_me" class="form-control" rows="4" maxlength="1000"><?= htmlspecialchars($user['about_me'] ?? '') ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Instagram URL</label>
                            <input type="url" name="instagram_url" class="form-control" 
                                   value="<?= htmlspecialchars($user['instagram_url'] ?? '') ?>" placeholder="https://instagram.com/username">
                        </div>
                        
                        <div class="form-group">
                            <label>YouTube URL</label>
                            <input type="url" name="youtube_url" class="form-control" 
                                   value="<?= htmlspecialchars($user['youtube_url'] ?? '') ?>" placeholder="https://youtube.com/@username">
                        </div>
                        
                        <div class="form-group">
                            <label>X (Twitter) URL</label>
                            <input type="url" name="x_url" class="form-control" 
                                   value="<?= htmlspecialchars($user['x_url'] ?? '') ?>" placeholder="https://x.com/username">
                        </div>
                        
                        <div class="form-group">
                            <label>Website URL</label>
                            <input type="url" name="website_url" class="form-control" 
                                   value="<?= htmlspecialchars($user['website_url'] ?? '') ?>" placeholder="https://example.com">
                        </div>
                        

                        
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                        <button type="button" class="btn btn-secondary" onclick="toggleEdit()">Cancel</button>
                    </form>
                </div>
                
                <button class="edit-profile-btn" onclick="toggleEdit()">Edit Profile</button>
            <?php endif; ?>
            
            <div class="profile-stats">
                <div class="stat-item">
                    <div class="stat-value"><?= $stats['post_count'] ?></div>
                    <div class="stat-label">Posts</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?= $stats['comment_count'] ?></div>
                    <div class="stat-label">Comments</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?= number_format($stats['post_karma']) ?></div>
                    <div class="stat-label">Post Karma</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?= number_format($stats['comment_karma']) ?></div>
                    <div class="stat-label">Comment Karma</div>
                </div>
            </div>
        </div>

        <div class="profile-content">
            <div class="content-tabs">
                <button class="tab-btn active" onclick="showTab('posts')">Posts</button>
                <button class="tab-btn" onclick="showTab('comments')">Comments</button>
            </div>
            
            <div class="tab-content active" id="posts-tab">
                <?php if (empty($posts)): ?>
                    <div class="empty-state">
                        <i class="fas fa-file-alt"></i>
                        <h3>No posts yet</h3>
                        <p><?= $isOwnProfile ? 'Create your first post!' : 'This user hasn\'t posted anything yet.' ?></p>
                    </div>
                <?php else: ?>
                    <?php foreach ($posts as $post): ?>
                        <div class="post-item">
                            <div class="post-meta">
                                <span><?= $post['formatted_date'] ?></span>
                                <span>↑ <?= $post['score'] ?></span>
                                <span>💬 <?= $post['comment_count'] ?></span>
                                <?php if ($post['flair_display']): ?>
                                    <span class="post-flair"><?= htmlspecialchars($post['flair_display']) ?></span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="post-title">
                                <a href="post.php?id=<?= $post['id'] ?>">
                                    <?= htmlspecialchars($post['title']) ?>
                                </a>
                            </div>
                            
                            <?php if ($post['content']): ?>
                                <div class="post-content">
                                    <?= htmlspecialchars(substr($post['content'], 0, 200)) ?>
                                    <?= strlen($post['content']) > 200 ? '...' : '' ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <div class="tab-content" id="comments-tab">
                <?php if (empty($comments)): ?>
                    <div class="empty-state">
                        <i class="fas fa-comment"></i>
                        <h3>No comments yet</h3>
                        <p><?= $isOwnProfile ? 'Start commenting on posts!' : 'This user hasn\'t commented yet.' ?></p>
                    </div>
                <?php else: ?>
                    <?php foreach ($comments as $comment): ?>
                        <div class="comment-item">
                            <div class="comment-context">
                                <a href="post.php?id=<?= $comment['post_id'] ?>#comment-<?= $comment['id'] ?>">
                                    Comment on "<?= htmlspecialchars($comment['post_title']) ?>"
                                </a>
                            </div>
                            
                            <div class="comment-content">
                                <?= nl2br(htmlspecialchars($comment['content'])) ?>
                            </div>
                            
                            <div class="comment-meta">
                                <?= $comment['time_ago'] ?> • ↑ <?= $comment['score'] ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function showTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tabName + '-tab').classList.add('active');
            event.target.classList.add('active');
        }
        
        function toggleEdit() {
            const viewDiv = document.getElementById('profile-view');
            const editDiv = document.getElementById('profile-edit');
            
            if (editDiv.classList.contains('active')) {
                editDiv.classList.remove('active');
                viewDiv.style.display = 'block';
            } else {
                editDiv.classList.add('active');
                viewDiv.style.display = 'none';
            }
        }
    </script>
</body>
</html>