<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';
require_once 'Database.php';
require_once 'Auth.php';
require_once 'PostManager.php';

$auth = new Auth();
$postManager = new PostManager();
$currentUser = $auth->getCurrentUser();

// Get posts
$page = 1;
$sort = 'new';
$posts = $postManager->getFeed($page, $sort);

// Debug: Check what we got
echo "<!-- DEBUG: Got " . count($posts) . " posts -->\n";
if (!empty($posts)) {
    echo "<!-- DEBUG: First post ID: " . $posts[0]['id'] . " -->\n";
    echo "<!-- DEBUG: First post has media: " . (empty($posts[0]['media']) ? 'NO' : 'YES - ' . count($posts[0]['media'])) . " -->\n";
    if (!empty($posts[0]['media'])) {
        echo "<!-- DEBUG: First media path: " . $posts[0]['media'][0]['path'] . " -->\n";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RailJournal Forum</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: #f5f7ff;
            padding: 20px;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
        }
        .header {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .post-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .post-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 10px;
            color: #0f172a;
        }
        .post-meta {
            font-size: 13px;
            color: #64748b;
            margin-bottom: 10px;
        }
        .post-content {
            color: #334155;
            margin-bottom: 10px;
        }
        .post-media img {
            max-width: 100%;
            border-radius: 8px;
            margin-top: 10px;
        }
        .error {
            background: #fee;
            border: 1px solid #fcc;
            padding: 15px;
            border-radius: 8px;
            color: #c00;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🚂 RailJournal Forum</h1>
            <?php if ($currentUser): ?>
                <p>Welcome, <?= htmlspecialchars($currentUser['username']) ?>!</p>
            <?php else: ?>
                <p><a href="login.php">Login</a> | <a href="signup.php">Sign Up</a></p>
            <?php endif; ?>
        </div>

        <h2 style="margin-bottom: 15px;">Recent Posts (<?= count($posts) ?>)</h2>

        <?php if (empty($posts)): ?>
            <div class="post-card">
                <p>No posts found.</p>
            </div>
        <?php else: ?>
            <?php foreach ($posts as $post): ?>
                <div class="post-card">
                    <div class="post-title">
                        <a href="post.php?id=<?= $post['id'] ?>" style="text-decoration: none; color: inherit;">
                            <?= htmlspecialchars($post['title']) ?>
                        </a>
                    </div>
                    <div class="post-meta">
                        By u/<?= htmlspecialchars($post['username']) ?> 
                        • <?= isset($post['time_ago']) ? $post['time_ago'] : $post['created_at'] ?>
                    </div>
                    <?php if (!empty($post['content'])): ?>
                        <div class="post-content">
                            <?= nl2br(htmlspecialchars(substr($post['content'], 0, 200))) ?>
                            <?php if (strlen($post['content']) > 200): ?>...<?php endif; ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Media Section -->
                    <?php if (!empty($post['media'])): ?>
                        <div class="post-media">
                            <strong>Media (<?= count($post['media']) ?>):</strong>
                            <?php foreach ($post['media'] as $media): ?>
                                <img src="<?= htmlspecialchars($media['path'] ?? $media['file_path']) ?>" 
                                     alt="<?= htmlspecialchars($media['name'] ?? $media['original_name']) ?>">
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p style="color: #999; font-size: 12px;">No media</p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>
