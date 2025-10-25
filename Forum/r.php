<?php
require_once 'config.php';
require_once 'Database.php';
require_once 'Auth.php';
require_once 'PostManager.php';

$auth = new Auth();
$postManager = new PostManager();
$db = Database::getInstance();
$currentUser = $auth->getCurrentUser();

// Get username from URL parameter
$username = $_GET['u'] ?? '';
if (empty($username)) {
    header('Location: index.php');
    exit;
}

// Get user profile
$profileUser = $db->fetch(
    "SELECT * FROM forum_users WHERE username = ? AND is_banned = 0",
    [$username]
);

if (!$profileUser) {
    header('Location: index.php');
    exit;
}

// Get user's posts
$userPosts = $db->fetchAll(
    "SELECT p.*, u.username, u.karma, 
     (SELECT COUNT(*) FROM forum_votes WHERE post_id = p.id AND vote_type = 'up') - 
     (SELECT COUNT(*) FROM forum_votes WHERE post_id = p.id AND vote_type = 'down') as score,
     (SELECT COUNT(*) FROM forum_comments WHERE post_id = p.id) as comment_count
     FROM forum_posts p 
     JOIN forum_users u ON p.user_id = u.id 
     WHERE p.user_id = ? 
     ORDER BY p.created_at DESC LIMIT 10",
    [$profileUser['id']]
);

// Calculate profile completion
$profileFields = ['first_name', 'last_name', 'gender', 'dob', 'bio', 'home_station_code', 'current_station_code', 'fav_train_no'];
$filledFields = 0;
foreach ($profileFields as $field) {
    if (!empty($profileUser[$field])) {
        $filledFields++;
    }
}
$completionPercentage = round(($filledFields / count($profileFields)) * 100);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($profileUser['username']) ?> - RailJournal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --blue: #0f65c9;
            --green: #2e7d32;
            --orange: #ff9800;
            --text: #0f172a;
            --muted: #64748b;
            --bg: #ffffff;
            --card-bg: #ffffff;
            --border: #e2e8f0;
            --hover: #f1f5f9;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.6;
        }
        
        .bg-glow {
            position: fixed;
            inset: -20vmax;
            z-index: -2;
            filter: blur(60px);
            background:
                radial-gradient(40vmax 35vmax at 20% 25%, rgba(15,101,201,.06), transparent 60%),
                radial-gradient(40vmax 35vmax at 75% 80%, rgba(46,125,50,.04), transparent 60%);
            animation: bgFloat 20s ease-in-out infinite alternate;
        }
        
        @keyframes bgFloat {
            from { transform: translate(-0.5%, -0.5%); }
            to { transform: translate(0.5%, 0.5%); }
        }
        
        .header {
            background: #fff;
            padding: 20px 0;
            border-bottom: 1px solid var(--border);
            margin-bottom: 30px;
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
            font-size: 28px;
            font-weight: 700;
            color: var(--blue);
            text-decoration: none;
            letter-spacing: -0.02em;
        }
        
        .nav {
            display: flex;
            gap: 25px;
            align-items: center;
        }
        
        .nav a {
            text-decoration: none;
            color: var(--muted);
            font-weight: 500;
            padding: 8px 16px;
            border-radius: 8px;
            transition: all 0.2s ease;
        }
        
        .nav a:hover {
            color: var(--blue);
            background: var(--hover);
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: grid;
            grid-template-columns: 350px 1fr;
            gap: 30px;
        }
        
        .profile-card {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border: 1px solid var(--border);
            height: fit-content;
            position: sticky;
            top: 20px;
        }
        
        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--blue), var(--green));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            color: white;
            margin: 0 auto 20px;
            font-weight: 700;
        }
        
        .profile-name {
            text-align: center;
            margin-bottom: 20px;
        }
        
        .profile-username {
            font-size: 24px;
            font-weight: 700;
            color: var(--text);
            margin-bottom: 5px;
        }
        
        .profile-karma {
            background: linear-gradient(135deg, var(--green), #1b5e20);
            color: white;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            display: inline-block;
        }
        
        .profile-completion {
            margin: 20px 0;
            text-align: center;
        }
        
        .completion-bar {
            background: var(--border);
            height: 8px;
            border-radius: 4px;
            overflow: hidden;
            margin: 10px 0;
        }
        
        .completion-fill {
            background: linear-gradient(135deg, var(--blue), var(--green));
            height: 100%;
            transition: width 0.3s ease;
        }
        
        .profile-details {
            margin-top: 20px;
        }
        
        .detail-item {
            display: flex;
            align-items: center;
            margin-bottom: 12px;
            padding: 8px 0;
        }
        
        .detail-icon {
            width: 20px;
            margin-right: 12px;
            color: var(--blue);
        }
        
        .social-links {
            margin-top: 20px;
            display: flex;
            gap: 10px;
            justify-content: center;
        }
        
        .social-link {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            background: var(--hover);
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            color: var(--muted);
            transition: all 0.2s ease;
        }
        
        .social-link:hover {
            background: var(--blue);
            color: white;
            transform: translateY(-2px);
        }
        
        .posts-section {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border: 1px solid var(--border);
        }
        
        .section-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--text);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .post-item {
            border-bottom: 1px solid var(--border);
            padding: 20px 0;
        }
        
        .post-item:last-child {
            border-bottom: none;
        }
        
        .post-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--text);
            margin-bottom: 8px;
        }
        
        .post-title a {
            color: inherit;
            text-decoration: none;
        }
        
        .post-title a:hover {
            color: var(--blue);
        }
        
        .post-meta {
            display: flex;
            gap: 15px;
            color: var(--muted);
            font-size: 14px;
        }
        
        .btn {
            background: var(--blue);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.2s ease;
            font-size: 14px;
            text-align: center;
            width: 100%;
        }
        
        .btn:hover {
            background: #0b4ea2;
            transform: translateY(-1px);
        }
        
        @media (max-width: 768px) {
            .container {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .profile-card {
                position: static;
            }
        }
    </style>
</head>
<body>
    <div class="bg-glow"></div>
    
    <div class="header">
        <div class="header-content">
            <a href="index.php" class="logo">🚂 RailJournal</a>
            <div class="nav">
                <a href="index.php">Home</a>
                <a href="search.php">Search</a>
                <?php if ($currentUser): ?>
                    <a href="profile.php?u=<?= $currentUser['username'] ?>">My Profile</a>
                    <a href="?logout=1">Logout</a>
                <?php else: ?>
                    <a href="login.php">Login</a>
                    <a href="signup.php">Sign Up</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="profile-card">
            <div class="profile-avatar">
                <?= strtoupper(substr($profileUser['username'], 0, 2)) ?>
            </div>
            
            <div class="profile-name">
                <div class="profile-username">
                    <?php if (!empty($profileUser['first_name']) || !empty($profileUser['last_name'])): ?>
                        <?= htmlspecialchars(trim($profileUser['first_name'] . ' ' . $profileUser['last_name'])) ?>
                        <div style="font-size: 16px; color: var(--muted); font-weight: 500; margin-top: 5px;">
                            @<?= htmlspecialchars($profileUser['username']) ?>
                        </div>
                    <?php else: ?>
                        @<?= htmlspecialchars($profileUser['username']) ?>
                    <?php endif; ?>
                </div>
                <div class="profile-karma"><i class="fas fa-fire"></i> <?= number_format($profileUser['karma']) ?></div>
            </div>
            
            <div class="profile-completion">
                <div style="font-size: 14px; color: var(--muted); margin-bottom: 5px;">
                    Profile Completion
                </div>
                <div class="completion-bar">
                    <div class="completion-fill" style="width: <?= $completionPercentage ?>%"></div>
                </div>
                <div style="font-size: 12px; color: var(--muted);"><?= $completionPercentage ?>% complete</div>
            </div>
            
            <?php if (!empty($profileUser['bio'])): ?>
                <div style="text-align: center; color: var(--muted); font-style: italic; margin: 20px 0; padding: 15px; background: var(--hover); border-radius: 8px;">
                    "<?= htmlspecialchars($profileUser['bio']) ?>"
                </div>
            <?php endif; ?>
            
            <div class="profile-details">
                <?php if (!empty($profileUser['home_station_code'])): ?>
                    <div class="detail-item">
                        <div class="detail-icon">🏠</div>
                        <div>Home: <strong><?= htmlspecialchars($profileUser['home_station_code']) ?></strong></div>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($profileUser['current_station_code'])): ?>
                    <div class="detail-item">
                        <div class="detail-icon">📍</div>
                        <div>Current: <strong><?= htmlspecialchars($profileUser['current_station_code']) ?></strong></div>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($profileUser['fav_train_no'])): ?>
                    <div class="detail-item">
                        <div class="detail-icon">🚆</div>
                        <div>Favorite Train: <strong><?= htmlspecialchars($profileUser['fav_train_no']) ?></strong></div>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($profileUser['dob'])): ?>
                    <div class="detail-item">
                        <div class="detail-icon">🎂</div>
                        <div>Born: <strong><?= date('M d, Y', strtotime($profileUser['dob'])) ?></strong></div>
                    </div>
                <?php endif; ?>
                
                <div class="detail-item">
                    <div class="detail-icon">📅</div>
                    <div>Joined: <strong><?= date('M Y', strtotime($profileUser['created_at'])) ?></strong></div>
                </div>
            </div>
            
            <?php if (!empty($profileUser['instagram_url']) || !empty($profileUser['youtube_url']) || !empty($profileUser['x_url']) || !empty($profileUser['website_url'])): ?>
                <div class="social-links">
                    <?php if (!empty($profileUser['instagram_url'])): ?>
                        <a href="<?= htmlspecialchars($profileUser['instagram_url']) ?>" class="social-link" target="_blank">📷</a>
                    <?php endif; ?>
                    <?php if (!empty($profileUser['youtube_url'])): ?>
                        <a href="<?= htmlspecialchars($profileUser['youtube_url']) ?>" class="social-link" target="_blank">🎥</a>
                    <?php endif; ?>
                    <?php if (!empty($profileUser['x_url'])): ?>
                        <a href="<?= htmlspecialchars($profileUser['x_url']) ?>" class="social-link" target="_blank">🐦</a>
                    <?php endif; ?>
                    <?php if (!empty($profileUser['website_url'])): ?>
                        <a href="<?= htmlspecialchars($profileUser['website_url']) ?>" class="social-link" target="_blank">🌐</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($currentUser && $currentUser['id'] == $profileUser['id']): ?>
                <a href="edit-profile.php" class="btn" style="margin-top: 20px;">✏️ Edit Profile</a>
            <?php endif; ?>
        </div>
        
        <div class="posts-section">
            <div class="section-title">
                📝 Recent Posts
                <span style="font-size: 14px; font-weight: 500; color: var(--muted);">(<?= count($userPosts) ?>)</span>
            </div>
            
            <?php if (!empty($profileUser['about_me'])): ?>
                <div style="background: var(--hover); padding: 20px; border-radius: 8px; margin-bottom: 25px;">
                    <h3 style="color: var(--blue); margin-bottom: 10px; font-size: 16px;">About Me</h3>
                    <p style="color: var(--text); white-space: pre-line;"><?= htmlspecialchars($profileUser['about_me']) ?></p>
                </div>
            <?php endif; ?>
            
            <?php if (empty($userPosts)): ?>
                <div style="text-align: center; padding: 40px; color: var(--muted);">
                    <div style="font-size: 48px; margin-bottom: 15px;">📝</div>
                    <h3>No posts yet</h3>
                    <p>This user hasn't shared any posts yet.</p>
                </div>
            <?php else: ?>
                <?php foreach ($userPosts as $post): ?>
                    <div class="post-item">
                        <div class="post-title">
                            <a href="post.php?id=<?= $post['id'] ?>"><?= htmlspecialchars($post['title']) ?></a>
                        </div>
                        <div class="post-meta">
                            <span>🔥 <?= $post['score'] ?> points</span>
                            <span>💬 <?= $post['comment_count'] ?> comments</span>
                            <span>📅 <?= date('M d, Y', strtotime($post['created_at'])) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>