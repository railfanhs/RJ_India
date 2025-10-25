<?php
require_once 'config.php';
require_once 'Database.php';
require_once 'Auth.php';

$auth = new Auth();
$db = Database::getInstance()->getConnection();
$currentUser = $auth->getCurrentUser();

// Handle AJAX search requests
if (isset($_POST['ajax']) && $_POST['ajax'] === '1') {
    header('Content-Type: application/json');
    
    if (!$auth->validateCSRF($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }
    
    $query = trim($_POST['q'] ?? '');
    
    if (empty($query) || strlen($query) < 2) {
        echo json_encode(['success' => true, 'results' => []]);
        exit;
    }
    
    $results = performSearch($query, 'all', 'relevance', $currentUser, 10); // Limit to 10 results for nav search
    echo json_encode(['success' => true, 'results' => $results]);
    exit;
}

$searchResults = [];
$query = '';
$searchType = 'all';
$sortBy = 'relevance';

if (isset($_GET['q'])) {
    $query = trim($_GET['q']);
    $searchType = $_GET['type'] ?? 'all';
    $sortBy = $_GET['sort'] ?? 'relevance';
    
    if (!empty($query)) {
        $searchResults = performSearch($query, $searchType, $sortBy, $currentUser, 50);
    }
}

function performSearch($query, $type, $sort, $user, $limit = 50) {
    global $db;
    
    $results = [];
    $userId = $user ? $user['id'] : null;
    
    if ($type === 'all' || $type === 'posts') {
        // Search posts
        $orderBy = match($sort) {
            'newest' => 'p.created_at DESC',
            'oldest' => 'p.created_at ASC',
            'score' => 'p.score DESC',
            default => 'relevance DESC'
        };
        
        $sql = "
            SELECT 
                p.*,
                u.username,
                u.karma as user_karma,
                CASE 
                    WHEN p.title LIKE ? THEN 100
                    WHEN p.title LIKE ? THEN 90
                    WHEN p.title LIKE ? THEN 80
                    WHEN p.content LIKE ? THEN 70
                    WHEN p.flair_display LIKE ? THEN 60
                    ELSE 50
                END as relevance,
                DATE_FORMAT(p.created_at, '%M %d, %Y at %h:%i %p') as formatted_date,
                TIMESTAMPDIFF(MINUTE, p.created_at, NOW()) as minutes_ago,
                TIMESTAMPDIFF(HOUR, p.created_at, NOW()) as hours_ago,
                TIMESTAMPDIFF(DAY, p.created_at, NOW()) as days_ago,
                (SELECT COUNT(*) FROM forum_comments c WHERE c.post_id = p.id) as comment_count
        ";
        
        $params = [];
        $queryPattern = '%' . $query . '%';
        $queryExact = $query;
        $queryStart = $query . '%';
        
        // Parameters for relevance calculation
        $params[] = $queryExact;   // title exact
        $params[] = $queryStart;   // title start
        $params[] = $queryPattern; // title any
        $params[] = $queryPattern; // content any
        $params[] = $queryPattern; // flair any
        
        if ($userId) {
            $sql .= ", (SELECT vote_type FROM forum_votes v WHERE v.user_id = ? AND v.content_type = 'post' AND v.content_id = p.id) as user_vote";
            $params[] = $userId;
        }
        
        $sql .= "
            FROM forum_posts p
            JOIN forum_users u ON p.user_id = u.id
            WHERE (p.title LIKE ? OR p.content LIKE ? OR p.flair_display LIKE ?)
              AND p.is_deleted = 0
            ORDER BY $orderBy
            LIMIT ?
        ";
        
        // Parameters for WHERE clause
        $params[] = $queryPattern; // title search
        $params[] = $queryPattern; // content search
        $params[] = $queryPattern; // flair search
        $params[] = (int)$limit; // limit parameter
        
        $stmt = $db->prepare($sql);
        
        $stmt->execute($params);
        $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($posts as $post) {
            $post['type'] = 'post';
            $post['time_ago'] = formatTimeAgo($post['minutes_ago'], $post['hours_ago'], $post['days_ago']);
            $results[] = $post;
        }
    }
    
    if ($type === 'all' || $type === 'users') {
        // Search users
        $sql = "
            SELECT 
                u.*,
                'user' as type,
                CASE 
                    WHEN u.username LIKE ? THEN 100
                    WHEN u.username LIKE ? THEN 90
                    WHEN u.username LIKE ? THEN 80
                    WHEN u.bio LIKE ? THEN 70
                    ELSE 50
                END as relevance,
                DATE_FORMAT(u.created_at, '%M %d, %Y') as join_date,
                (SELECT COUNT(*) FROM forum_posts p WHERE p.user_id = u.id AND p.is_deleted = 0) as post_count
            FROM forum_users u
            WHERE (u.username LIKE ? OR u.bio LIKE ?)
              AND u.is_active = 1
            ORDER BY relevance DESC, u.karma DESC
            LIMIT ?
        ";
        
        $userParams = [
            $queryExact,   // username exact
            $queryStart,   // username start
            $queryPattern, // username any
            $queryPattern, // bio any
            $queryPattern, // username search
            $queryPattern, // bio search
            (int)$limit    // limit parameter
        ];
        
        $stmt = $db->prepare($sql);
        $stmt->execute($userParams);
        
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $results = array_merge($results, $users);
    }
    
    if ($type === 'all' || $type === 'comments') {
        // Search comments
        $sql = "
            SELECT 
                c.*,
                u.username,
                p.title as post_title,
                p.id as post_id,
                'comment' as type,
                CASE 
                    WHEN c.content LIKE ? THEN 100
                    WHEN c.content LIKE ? THEN 90
                    WHEN c.content LIKE ? THEN 80
                    ELSE 50
                END as relevance,
                TIMESTAMPDIFF(MINUTE, c.created_at, NOW()) as minutes_ago,
                TIMESTAMPDIFF(HOUR, c.created_at, NOW()) as hours_ago,
                TIMESTAMPDIFF(DAY, c.created_at, NOW()) as days_ago
            FROM forum_comments c
            JOIN forum_users u ON c.user_id = u.id
            JOIN forum_posts p ON c.post_id = p.id
            WHERE c.content LIKE ?
              AND c.is_deleted = 0
              AND p.is_deleted = 0
            ORDER BY relevance DESC, c.score DESC
            LIMIT ?
        ";
        
        $commentParams = [
            $queryExact,   // content exact
            $queryStart,   // content start
            $queryPattern, // content any
            $queryPattern, // content search
            (int)$limit    // limit parameter
        ];
        
        $stmt = $db->prepare($sql);
        $stmt->execute($commentParams);
        
        $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($comments as $comment) {
            $comment['time_ago'] = formatTimeAgo($comment['minutes_ago'], $comment['hours_ago'], $comment['days_ago']);
            $results[] = $comment;
        }
    }
    
    // Sort results by relevance for 'all' searches
    if ($type === 'all' && $sort === 'relevance') {
        usort($results, function($a, $b) {
            return $b['relevance'] - $a['relevance'];
        });
    }
    
    return $results;
}

function formatTimeAgo($minutes, $hours, $days) {
    if ($minutes < 1) return 'just now';
    if ($minutes < 60) return $minutes . 'm ago';
    if ($hours < 24) return $hours . 'h ago';
    if ($days < 30) return $days . 'd ago';
    return date('M d, Y', strtotime('-' . $days . ' days'));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search - RailJournal</title>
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
        }
        
        .search-header {
            background: #fff;
            padding: 30px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .search-form {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .search-input {
            flex: 1;
            padding: 12px 16px;
            border: 2px solid #e1e5e9;
            border-radius: 6px;
            font-size: 16px;
        }
        
        .search-input:focus {
            outline: none;
            border-color: #007bff;
        }
        
        .search-btn {
            padding: 12px 24px;
            background: #007bff;
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 500;
        }
        
        .search-btn:hover {
            background: #0056b3;
        }
        
        .search-filters {
            display: flex;
            gap: 20px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .filter-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .filter-group label {
            font-weight: 500;
            color: #666;
        }
        
        select {
            padding: 8px 12px;
            border: 1px solid #e1e5e9;
            border-radius: 4px;
            background: #fff;
            font-size: 14px;
        }
        
        .search-stats {
            margin-top: 20px;
            color: #666;
            font-size: 14px;
        }
        
        .search-results {
            background: #fff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .no-results {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        
        .no-results i {
            font-size: 48px;
            margin-bottom: 20px;
            color: #ccc;
        }
        
        .result-item {
            padding: 20px;
            border-bottom: 1px solid #f0f0f0;
            transition: background-color 0.2s;
        }
        
        .result-item:last-child {
            border-bottom: none;
        }
        
        .result-item:hover {
            background: #f8f9fa;
        }
        
        .result-type {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
            margin-bottom: 8px;
        }
        
        .result-type.post {
            background: #e3f2fd;
            color: #1976d2;
        }
        
        .result-type.comment {
            background: #f3e5f5;
            color: #7b1fa2;
        }
        
        .result-type.user {
            background: #e8f5e8;
            color: #388e3c;
        }
        
        .result-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .result-title a {
            color: #007bff;
            text-decoration: none;
        }
        
        .result-title a:hover {
            text-decoration: underline;
        }
        
        .result-content {
            color: #666;
            margin-bottom: 12px;
            line-height: 1.5;
        }
        
        .result-meta {
            display: flex;
            gap: 15px;
            align-items: center;
            font-size: 14px;
            color: #888;
        }
        
        .result-meta .score {
            color: #007bff;
            font-weight: 500;
        }
        
        .user-result {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #007bff;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: bold;
            font-size: 18px;
        }
        
        .user-info h3 {
            margin-bottom: 4px;
        }
        
        .user-info a {
            color: #007bff;
            text-decoration: none;
            font-weight: 500;
        }
        
        .user-stats {
            display: flex;
            gap: 15px;
            margin-top: 8px;
        }
        
        .highlight {
            background: #fff3cd;
            padding: 2px 4px;
            border-radius: 3px;
        }
        
        .search-suggestions {
            margin-top: 20px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 6px;
        }
        
        .search-suggestions h4 {
            margin-bottom: 10px;
            color: #666;
        }
        
        .search-suggestions ul {
            list-style: none;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .search-suggestions a {
            padding: 6px 12px;
            background: #fff;
            border: 1px solid #e1e5e9;
            border-radius: 4px;
            text-decoration: none;
            color: #666;
            font-size: 14px;
        }
        
        .search-suggestions a:hover {
            color: #007bff;
            border-color: #007bff;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }
            
            .search-header {
                padding: 20px;
            }
            
            .search-form {
                flex-direction: column;
            }
            
            .search-filters {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .result-meta {
                flex-direction: column;
                align-items: flex-start;
                gap: 5px;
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
        <div class="search-header">
            <form method="GET" class="search-form">
                <input type="text" name="q" class="search-input" 
                       placeholder="Search posts, comments, users..." 
                       value="<?= htmlspecialchars($query) ?>" autofocus>
                <button type="submit" class="search-btn">
                    <i class="fas fa-search"></i> Search
                </button>
            </form>
            
            <div class="search-filters">
                <div class="filter-group">
                    <label>Type:</label>
                    <select name="type" onchange="this.form.submit()">
                        <option value="all" <?= $searchType === 'all' ? 'selected' : '' ?>>All</option>
                        <option value="posts" <?= $searchType === 'posts' ? 'selected' : '' ?>>Posts</option>
                        <option value="comments" <?= $searchType === 'comments' ? 'selected' : '' ?>>Comments</option>
                        <option value="users" <?= $searchType === 'users' ? 'selected' : '' ?>>Users</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label>Sort by:</label>
                    <select name="sort" onchange="this.form.submit()">
                        <option value="relevance" <?= $sortBy === 'relevance' ? 'selected' : '' ?>>Relevance</option>
                        <option value="newest" <?= $sortBy === 'newest' ? 'selected' : '' ?>>Newest</option>
                        <option value="oldest" <?= $sortBy === 'oldest' ? 'selected' : '' ?>>Oldest</option>
                        <option value="score" <?= $sortBy === 'score' ? 'selected' : '' ?>>Top Rated</option>
                    </select>
                </div>
            </div>
            
            <?php if (!empty($query)): ?>
                <div class="search-stats">
                    Found <?= count($searchResults) ?> results for "<?= htmlspecialchars($query) ?>"
                </div>
            <?php endif; ?>
        </div>

        <div class="search-results">
            <?php if (empty($query)): ?>
                <div class="no-results">
                    <i class="fas fa-search"></i>
                    <h3>Search RailJournal</h3>
                    <p>Find posts, comments, and users across the community</p>
                    
                    <div class="search-suggestions">
                        <h4>Popular searches:</h4>
                        <ul>
                            <li><a href="?q=locomotive">locomotive</a></li>
                            <li><a href="?q=steam+engine">steam engine</a></li>
                            <li><a href="?q=railway+station">railway station</a></li>
                            <li><a href="?q=train+spotting">train spotting</a></li>
                            <li><a href="?q=diesel">diesel</a></li>
                            <li><a href="?q=electric+train">electric train</a></li>
                        </ul>
                    </div>
                </div>
            <?php elseif (empty($searchResults)): ?>
                <div class="no-results">
                    <i class="fas fa-search"></i>
                    <h3>No results found</h3>
                    <p>Try different keywords or check your spelling</p>
                    
                    <div class="search-suggestions">
                        <h4>Search tips:</h4>
                        <ul>
                            <li>Use fewer keywords</li>
                            <li>Check spelling</li>
                            <li>Try synonyms</li>
                            <li>Search for broader terms</li>
                        </ul>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($searchResults as $result): ?>
                    <div class="result-item">
                        <div class="result-type <?= $result['type'] ?>">
                            <?= ucfirst($result['type']) ?>
                        </div>
                        
                        <?php if ($result['type'] === 'post'): ?>
                            <div class="result-title">
                                <a href="post.php?id=<?= $result['id'] ?>">
                                    <?= htmlspecialchars($result['title']) ?>
                                </a>
                            </div>
                            
                            <?php if ($result['content']): ?>
                                <div class="result-content">
                                    <?= htmlspecialchars(substr($result['content'], 0, 200)) ?>
                                    <?= strlen($result['content']) > 200 ? '...' : '' ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="result-meta">
                                <span>by u/<?= htmlspecialchars($result['username']) ?></span>
                                <span><?= $result['time_ago'] ?></span>
                                <span class="score">↑ <?= $result['score'] ?></span>
                                <span>💬 <?= $result['comment_count'] ?></span>
                                <?php if ($result['flair_display']): ?>
                                    <span>🏷️ <?= htmlspecialchars($result['flair_display']) ?></span>
                                <?php endif; ?>
                            </div>
                            
                        <?php elseif ($result['type'] === 'comment'): ?>
                            <div class="result-title">
                                <a href="post.php?id=<?= $result['post_id'] ?>#comment-<?= $result['id'] ?>">
                                    Comment on "<?= htmlspecialchars($result['post_title']) ?>"
                                </a>
                            </div>
                            
                            <div class="result-content">
                                <?= htmlspecialchars(substr($result['content'], 0, 300)) ?>
                                <?= strlen($result['content']) > 300 ? '...' : '' ?>
                            </div>
                            
                            <div class="result-meta">
                                <span>by u/<?= htmlspecialchars($result['username']) ?></span>
                                <span><?= $result['time_ago'] ?></span>
                                <span class="score">↑ <?= $result['score'] ?></span>
                            </div>
                            
                        <?php elseif ($result['type'] === 'user'): ?>
                            <div class="user-result">
                                <div class="user-avatar">
                                    <?= strtoupper(substr($result['username'], 0, 1)) ?>
                                </div>
                                
                                <div class="user-info">
                                    <h3>
                                        <a href="profile.php?u=<?= $result['username'] ?>">
                                            u/<?= htmlspecialchars($result['username']) ?>
                                        </a>
                                    </h3>
                                    
                                    <?php if ($result['bio']): ?>
                                        <div class="result-content">
                                            <?= htmlspecialchars(substr($result['bio'], 0, 150)) ?>
                                            <?= strlen($result['bio']) > 150 ? '...' : '' ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="user-stats">
                                        <span><?= number_format($result['karma']) ?> karma</span>
                                        <span><?= $result['post_count'] ?> posts</span>
                                        <span>joined <?= $result['join_date'] ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Auto-submit form when filters change
        document.querySelectorAll('select').forEach(select => {
            select.addEventListener('change', function() {
                this.form.submit();
            });
        });
        
        // Highlight search terms in results
        <?php if (!empty($query)): ?>
        function highlightSearchTerms() {
            const query = <?= json_encode($query) ?>;
            const terms = query.toLowerCase().split(' ');
            
            document.querySelectorAll('.result-content, .result-title').forEach(element => {
                let html = element.innerHTML;
                
                terms.forEach(term => {
                    if (term.length > 2) {
                        const regex = new RegExp(`(${term})`, 'gi');
                        html = html.replace(regex, '<span class="highlight">$1</span>');
                    }
                });
                
                element.innerHTML = html;
            });
        }
        
        document.addEventListener('DOMContentLoaded', highlightSearchTerms);
        <?php endif; ?>
    </script>
</body>
</html>