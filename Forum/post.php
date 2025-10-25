<?php
require_once 'config.php';
require_once 'Database.php';
require_once 'Auth.php';
require_once 'PostManager.php';

$auth = new Auth();
$postManager = new PostManager();
$db = Database::getInstance();

if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$postId = (int)$_GET['id'];
$currentUser = $auth->getCurrentUser();
$post = $postManager->getPost($postId);

$unreadNotificationCount = 0;
if ($currentUser) {
    $unreadNotificationCount = $postManager->getUnreadNotificationCount($currentUser['id']);
}

if (!$post) {
    header('Location: index.php');
    exit;
}

// Handle comment submission
if ($_POST && isset($_POST['add_comment']) && $currentUser) {
    if ($auth->validateCSRF($_POST['csrf_token'] ?? '')) {
        $parentId = isset($_POST['parent_id']) && $_POST['parent_id'] !== ''
            ? (int)$_POST['parent_id']
            : null;

        $result = $postManager->addComment(
            $currentUser['id'],
            $postId,
            $_POST['comment_content'] ?? '',
            $parentId
        );

        if ($result['success']) {
            header('Location: post.php?id=' . $postId);
            exit;
        } else {
            $error = $result['message'];
        }
    } else {
        $error = 'Invalid CSRF token';
    }
}

// Handle AJAX requests
if (isset($_POST['ajax'])) {
    header('Content-Type: application/json');

    if (!$auth->validateCSRF($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }

    if ($_POST['action'] === 'vote' && $currentUser) {
        $result = $postManager->vote(
            $currentUser['id'],
            $_POST['type'],
            (int)$_POST['id'],
            (int)$_POST['vote']
        );
        echo json_encode($result);
        exit;
    }

    if ($_POST['action'] === 'delete_post' && $currentUser) {
        $result = $postManager->deletePost(
            (int)$_POST['post_id'],
            $currentUser['id']
        );
        echo json_encode($result);
        exit;
    }

    if ($_POST['action'] === 'delete_comment') {
        if (!$currentUser) {
            echo json_encode(['success' => false, 'message' => 'Login required.']);
            exit;
        }

        $result = $postManager->deleteComment(
            (int)$_POST['comment_id'],
            $currentUser['id']
        );
        echo json_encode($result);
        exit;
    }
}

$csrfToken = $auth->generateCSRFToken();
$displayCommentCount = isset($post['comment_total']) ? (int)$post['comment_total'] : count($post['comments']);

// Render a comment along with any permitted replies.
function renderComment(array $comment, $currentUser, string $csrfToken, bool $isReply = false, ?int $threadRootId = null): void {
    $commentId = (int)$comment['id'];
    $rootCommentId = $threadRootId ?? $commentId;
    $replies = isset($comment['replies']) && is_array($comment['replies']) ? $comment['replies'] : [];
    $commentClasses = 'comment' . ($isReply ? ' comment-reply' : '');
    $username = isset($comment['username']) ? (string)$comment['username'] : '';
    $replyPrefill = $username !== '' ? 'u/' . $username . ' ' : '';
    $currentUserId = is_array($currentUser) && isset($currentUser['id']) ? (int)$currentUser['id'] : null;
    $currentUserRole = is_array($currentUser) && isset($currentUser['role']) ? strtolower((string)$currentUser['role']) : '';
    $canModerate = in_array($currentUserRole, ['admin', 'moderator', 'god'], true);
    $canDelete = $currentUserId !== null && ((int)$comment['user_id'] === $currentUserId || $canModerate);
    ?>
    <div class="<?= $commentClasses ?>" id="comment-<?= $commentId ?>">
        <div class="comment-header">
            <span class="comment-author">u/<?= htmlspecialchars($comment['username']) ?></span>
            • <?= htmlspecialchars($comment['time_ago']) ?>
            <?php if (!empty($comment['edited_at'])): ?>
                • edited
            <?php endif; ?>
        </div>

        <div class="comment-content">
            <?= nl2br(htmlspecialchars($comment['content'])) ?>
        </div>

        <div class="comment-actions">
            <?php if ($currentUser): ?>
                <div class="vote-buttons">
            <button class="vote-btn upvote <?= (int)$comment['user_vote'] === 1 ? 'active' : '' ?>"
                onclick="vote('comment', <?= $commentId ?>, 1)">
                        <i class="fas fa-arrow-up"></i>
                    </button>
                    <span class="score"><?= (int)$comment['score'] ?></span>
            <button class="vote-btn downvote <?= (int)$comment['user_vote'] === -1 ? 'active' : '' ?>"
                onclick="vote('comment', <?= $commentId ?>, -1)">
                        <i class="fas fa-arrow-down"></i>
                    </button>
                </div>
            <?php endif; ?>

            <?php if ($currentUser && !$isReply): ?>
                <button type="button"
                        class="comment-reply-toggle"
                        data-target="reply-form-<?= $commentId ?>"
                        data-prefill=""
                        aria-controls="reply-form-<?= $commentId ?>"
                        aria-expanded="false">
                    Reply
                </button>
            <?php elseif ($currentUser): ?>
                <button type="button"
                        class="comment-reply-toggle comment-reply-toggle--child"
                        data-target="reply-form-<?= $rootCommentId ?>"
                        data-prefill="<?= htmlspecialchars($replyPrefill, ENT_QUOTES, 'UTF-8') ?>"
                        aria-controls="reply-form-<?= $rootCommentId ?>"
                        aria-expanded="false">
                    Reply
                </button>
            <?php endif; ?>

            <?php if ($currentUser && $canDelete): ?>
                <button type="button"
                        class="comment-delete"
                        onclick="deleteComment(<?= $commentId ?>)">
                    Delete
                </button>
            <?php endif; ?>
        </div>

        <?php if ($currentUser && !$isReply): ?>
            <form method="POST" class="reply-form" id="reply-form-<?= $commentId ?>" hidden>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <input type="hidden" name="add_comment" value="1">
                <input type="hidden" name="parent_id" value="<?= $commentId ?>">
                <textarea name="comment_content" class="form-control" placeholder="Reply to u/<?= htmlspecialchars($comment['username']) ?>..." required></textarea>
                <div class="reply-form-actions">
                    <button type="submit" class="btn btn-primary">Post Reply</button>
                    <button type="button" class="btn btn-secondary reply-cancel" data-target="reply-form-<?= $commentId ?>">Cancel</button>
                </div>
            </form>
        <?php endif; ?>

        <?php if (!empty($replies)): ?>
            <div class="comment-replies">
                <?php foreach ($replies as $reply): ?>
                    <?php renderComment($reply, $currentUser, $csrfToken, true, $rootCommentId); ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($post['title']) ?> - RailJournal</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,300,0,0" rel="stylesheet">
    <style>
        :root {
            --background: linear-gradient(180deg, #f5f7ff 0%, #eef2ff 100%);
            --surface: rgba(255, 255, 255, 0.92);
            --surface-strong: rgba(255, 255, 255, 0.96);
            --stroke: rgba(148, 163, 184, 0.24);
            --text: #0f172a;
            --muted: rgba(71, 85, 105, 0.82);
            --brand: #2563eb;
            --brand-secondary: #1d4ed8;
            --brand-tertiary: #0ea5e9;
            --success: #059669;
            --radius-lg: 22px;
            --radius-md: 14px;
            --shadow: 0 45px 70px -40px rgba(37, 99, 235, 0.38);
            --shadow-soft: 0 32px 54px -36px rgba(15, 23, 42, 0.35);
            --blue: #0f65c9;
            --green: #2e7d32;
            --orange: #ff9800;
            --bg: #ffffff;
            --card-bg: #ffffff;
            --border: #e2e8f0;
            --hover: #f1f5f9;
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--background);
            color: var(--text);
            line-height: 1.6;
            position: relative;
        }

        a {
            color: inherit;
        }

        .bg-glow {
            position: fixed;
            inset: -40vh -40vw 0;
            background: radial-gradient(ellipse at top, rgba(59, 130, 246, 0.18) 0%, rgba(59, 130, 246, 0) 60%),
                        radial-gradient(ellipse at center, rgba(14, 165, 233, 0.16) 0%, rgba(14, 165, 233, 0) 70%);
            filter: blur(30px);
            opacity: 0.85;
            pointer-events: none;
            z-index: 0;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 32px 20px 60px;
            position: relative;
            z-index: 1;
        }

        .header {
            position: sticky;
            top: 0;
            z-index: 100;
            backdrop-filter: blur(20px);
            background: rgba(255, 255, 255, 0.9);
            border-bottom: 1px solid var(--stroke);
            box-shadow: 0 24px 48px -32px rgba(15, 23, 42, 0.45);
        }

        .header-content {
            max-width: 1180px;
            margin: 0 auto;
            padding: 14px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
        }

        .brand-link {
            display: inline-flex;
            align-items: center;
            text-decoration: none;
            font-weight: 700;
            font-size: 18px;
            letter-spacing: 0.02em;
            color: var(--text);
        }

        .brand-link:hover {
            color: var(--brand);
        }

        .topbar-actions {
            display: inline-flex;
            align-items: center;
            gap: 12px;
        }

        .material-symbols-outlined {
            font-variation-settings:
                'FILL' 0,
                'wght' 300,
                'GRAD' 0,
                'opsz' 24;
        }

        .icon-button {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            border: 1px solid rgba(148, 163, 184, 0.28);
            background: rgba(255, 255, 255, 0.7);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--muted);
            padding: 0;
            line-height: 1;
            font-family: inherit;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s ease;
            position: relative;
        }

        .icon-button .material-symbols-outlined {
            font-size: 22px;
        }

        .icon-button:hover,
        .icon-button:focus {
            color: var(--brand);
            border-color: rgba(37, 99, 235, 0.5);
            box-shadow: 0 14px 24px -22px rgba(37, 99, 235, 0.55);
        }

        .icon-button:focus {
            outline: none;
        }

        .icon-button--accent {
            background: linear-gradient(135deg, var(--brand), var(--brand-secondary));
            color: #fff;
            border-color: transparent;
            box-shadow: 0 16px 28px -20px rgba(37, 99, 235, 0.6);
        }

        .icon-button--accent:hover,
        .icon-button--accent:focus {
            box-shadow: 0 20px 34px -24px rgba(37, 99, 235, 0.65);
        }

        .notification-count {
            position: absolute;
            top: -6px;
            right: -4px;
            background: var(--brand-secondary);
            color: #fff;
            font-size: 10px;
            font-weight: 700;
            padding: 2px 5px;
            border-radius: 999px;
            min-width: 18px;
            text-align: center;
        }

        .notification-container {
            position: relative;
        }

        .notification-trigger {
            position: relative;
        }

        .notification-panel {
            position: absolute;
            top: calc(100% + 12px);
            right: 0;
            width: 320px;
            background: var(--surface-strong);
            border: 1px solid var(--stroke);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-soft);
            padding: 16px;
            display: none;
            flex-direction: column;
            gap: 12px;
            z-index: 220;
        }

        .notification-panel[data-open="true"] {
            display: flex;
        }

        .notification-panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-weight: 600;
            color: var(--text);
        }

        .notification-refresh {
            border: none;
            background: transparent;
            color: var(--brand);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            padding: 4px 0;
        }

        .notification-refresh:hover {
            text-decoration: underline;
        }

        .notification-list {
            max-height: 320px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .notification-item {
            display: block;
            text-decoration: none;
            background: rgba(255, 255, 255, 0.7);
            border-radius: 12px;
            padding: 12px;
            border: 1px solid rgba(148, 163, 184, 0.2);
            transition: all 0.2s ease;
            color: var(--text);
        }

        .notification-item.unread {
            border-color: rgba(37, 99, 235, 0.35);
            background: rgba(37, 99, 235, 0.08);
        }

        .notification-item:hover {
            border-color: rgba(37, 99, 235, 0.45);
            box-shadow: 0 12px 24px -18px rgba(37, 99, 235, 0.45);
        }

        .notification-item-title {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 6px;
        }

        .notification-item-message {
            font-size: 13px;
            color: var(--muted);
            margin-bottom: 8px;
        }

        .notification-time {
            font-size: 12px;
            color: rgba(71, 85, 105, 0.85);
        }

        .notification-empty,
        .notification-loading {
            font-size: 13px;
            color: var(--muted);
            text-align: center;
            padding: 16px;
        }

        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        .profile-menu {
            position: relative;
        }

        .profile-dropdown {
            position: absolute;
            top: calc(100% + 10px);
            right: 0;
            background: var(--surface-strong);
            border: 1px solid var(--stroke);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-soft);
            padding: 12px;
            width: 200px;
            display: none;
            flex-direction: column;
            gap: 10px;
            z-index: 210;
        }

        .profile-dropdown[data-open="true"] {
            display: flex;
        }

        .profile-meta {
            display: flex;
            flex-direction: column;
            gap: 4px;
            padding-bottom: 6px;
            border-bottom: 1px solid rgba(148, 163, 184, 0.2);
        }

        .profile-name {
            font-weight: 600;
            font-size: 14px;
            color: var(--text);
        }

        .profile-karma {
            font-size: 12px;
            color: var(--muted);
        }

        .profile-dropdown a {
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            color: var(--brand-secondary);
        }

        .profile-dropdown a:hover {
            color: var(--brand);
        }
        
        .back-link {
            margin-bottom: 20px;
        }
        
        .back-link a {
            color: #007bff;
            text-decoration: none;
            font-size: 14px;
        }
        
        .post-detail {
            background: #fff;
            border-radius: 8px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .post-header {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            color: #666;
        }
        
        .post-meta {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .post-author {
            font-weight: 500;
            color: var(--text);
        }
        
        .post-time {
            color: var(--muted);
        }
        
        .post-flairs {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        
        .post-flair {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
            line-height: 1;
        }
        
        .flair-general {
            background: var(--blue);
            color: white;
        }
        
        .flair-train {
            background: #10b981;
            color: white;
        }
        
        .flair-loco {
            background: #f59e0b;
            color: white;
        }
        
        .flair-station {
            background: #8b5cf6;
            color: white;
        }
        
        .post-title {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 20px;
            color: #333;
        }
        
        .post-content {
            font-size: 16px;
            line-height: 1.7;
            margin-bottom: 20px;
            color: #444;
        }
        
        .post-link {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 6px;
            padding: 15px;
            margin: 20px 0;
        }
        
        .post-link a {
            color: #007bff;
            text-decoration: none;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .post-media {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        
        .post-media img {
            width: 100%;
            border-radius: 8px;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .post-media img:hover {
            transform: scale(1.02);
        }
        
        .post-actions {
            display: flex;
            gap: 20px;
            align-items: center;
            padding-top: 20px;
            border-top: 1px solid #f0f0f0;
        }
        
        .vote-buttons {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .vote-btn {
            background: none;
            border: none;
            color: #666;
            cursor: pointer;
            padding: 8px;
            border-radius: 6px;
            font-size: 18px;
            transition: all 0.2s;
        }
        
        .vote-btn:hover {
            background: #f0f0f0;
        }
        
        .vote-btn.active.upvote {
            color: #ff4500;
            background: #fff5f0;
        }
        
        .vote-btn.active.downvote {
            color: #7193ff;
            background: #f0f4ff;
        }
        
        .score {
            font-weight: 600;
            font-size: 16px;
            min-width: 40px;
            text-align: center;
        }
        
        .comments-section {
            background: #fff;
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .comments-header {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 20px;
            color: #333;
        }
        
        .comment-form {
            margin-bottom: 30px;
            padding-bottom: 30px;
            border-bottom: 1px solid #f0f0f0;
        }

        .comment-form form {
            margin: 0;
        }

        .comment-input-wrapper {
            display: flex;
            align-items: flex-end;
            gap: 12px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px 14px;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .comment-input-wrapper:focus-within {
            border-color: #0f65c9;
            box-shadow: 0 0 0 2px rgba(15, 101, 201, 0.12);
        }

        .comment-textarea {
            flex: 1;
            border: none;
            background: transparent;
            resize: vertical;
            min-height: 48px;
            font-size: 14px;
            font-family: inherit;
            color: #1f2937;
            padding: 0;
        }

        .comment-textarea::placeholder {
            color: #94a3b8;
        }

        .comment-textarea:focus {
            outline: none;
        }

        .comment-submit {
            background: #0f65c9;
            color: #fff;
            border: none;
            border-radius: 999px;
            padding: 10px 18px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.2s ease, transform 0.2s ease;
            flex-shrink: 0;
        }

        .comment-submit:hover {
            background: #0c4da4;
        }

        .comment-submit:active {
            transform: translateY(1px);
        }
        
        .form-control {
            width: 100%;
            padding: 12px;
            border: 2px solid #e1e5e9;
            border-radius: 6px;
            font-size: 14px;
            font-family: inherit;
            resize: vertical;
            min-height: 80px;
        }

        .form-control:focus {
            outline: none;
            border-color: #007bff;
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
            transition: background-color 0.2s;
        }
        
        .btn-primary {
            background: #007bff;
            color: #fff;
        }
        
        .btn-primary:hover {
            background: #0056b3;
        }
        
        .comment {
            padding: 20px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .comment:last-child {
            border-bottom: none;
        }

        .comment-list {
            display: flex;
            flex-direction: column;
        }

        .comment.comment-reply {
            padding: 16px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            margin-bottom: 12px;
            border-bottom: none;
        }

        .comment.comment-reply:last-child {
            margin-bottom: 0;
        }

        .comment-replies {
            margin-top: 16px;
            padding-left: 20px;
            border-left: 2px solid rgba(226, 232, 240, 0.8);
            display: grid;
            gap: 16px;
        }

        .comment-reply-toggle {
            background: none;
            border: none;
            color: #0f65c9;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            padding: 0;
        }

        .comment-reply-toggle:hover,
        .comment-reply-toggle:focus {
            text-decoration: underline;
            outline: none;
        }

        .comment-reply-toggle--child {
            font-size: 12px;
        }

        .comment-delete {
            background: none;
            border: none;
            color: #dc2626;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            padding: 0;
        }

        .comment-delete:hover,
        .comment-delete:focus {
            text-decoration: underline;
            outline: none;
        }

        .reply-form {
            margin-top: 14px;
            padding: 12px;
            background: #f1f5f9;
            border-radius: 8px;
        }

        .reply-form .form-control {
            min-height: 80px;
        }

        .reply-form-actions {
            margin-top: 10px;
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .btn-secondary {
            background: #e2e8f0;
            color: #1f2937;
        }

        .btn-secondary:hover {
            background: #cbd5f5;
        }
        
        .comment-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
            font-size: 14px;
            color: #666;
        }
        
        .comment-author {
            font-weight: 600;
            color: #333;
        }
        
        .comment-content {
            font-size: 15px;
            line-height: 1.6;
            margin-bottom: 10px;
        }
        
        .comment-actions {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        
        .login-prompt {
            text-align: center;
            padding: 30px;
            background: #f8f9fa;
            border-radius: 6px;
            color: #666;
        }
        
        .login-prompt a {
            color: #007bff;
            text-decoration: none;
            font-weight: 500;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }
            
            .post-detail, .comments-section {
                padding: 20px;
            }
            
            .post-title {
                font-size: 24px;
            }
            
            .post-media {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="bg-glow"></div>
    <div class="header">
        <div class="header-content">
            <a href="index.php" class="brand-link">RailJournal</a>
            <?php if ($currentUser): ?>
                <div class="topbar-actions">
                    <a class="icon-button icon-button--accent" href="index.php#post-composer">
                        <span class="material-symbols-outlined" aria-hidden="true">post_add</span>
                        <span class="sr-only">Create a new post</span>
                    </a>
                    <div class="notification-container">
                        <button type="button" class="icon-button notification-trigger" id="notificationToggle" aria-haspopup="true" aria-expanded="false">
                            <span class="material-symbols-outlined" aria-hidden="true">notifications_none</span>
                            <span class="sr-only">Toggle notifications</span>
                            <span class="notification-count" id="notificationCount"<?php if ($unreadNotificationCount === 0): ?> hidden<?php endif; ?>><?= $unreadNotificationCount ?></span>
                        </button>
                        <div class="notification-panel" id="notificationPanel" hidden data-open="false">
                            <div class="notification-panel-header">
                                <span>Notifications</span>
                                <button type="button" class="notification-refresh" id="notificationRefresh">Refresh</button>
                            </div>
                            <div class="notification-list" id="notificationList">
                                <div class="notification-empty">You're all caught up.</div>
                            </div>
                        </div>
                    </div>
                    <div class="profile-menu">
                        <button type="button" class="icon-button profile-button" id="profileToggle" aria-haspopup="true" aria-expanded="false">
                            <span class="material-symbols-outlined" aria-hidden="true">person</span>
                            <span class="sr-only">Open profile menu</span>
                        </button>
                        <div class="profile-dropdown" id="profileDropdown" hidden data-open="false">
                            <div class="profile-meta">
                                <span class="profile-name"><?= htmlspecialchars($currentUser['username']) ?></span>
                                <span class="profile-karma">Karma <?= number_format((int)($currentUser['karma'] ?? 0)) ?></span>
                            </div>
                            <a href="profile.php?u=<?= urlencode($currentUser['username']) ?>">View profile</a>
                            <a href="index.php?logout=1">Logout</a>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="topbar-actions">
                    <a class="icon-button" href="login.php">
                        <span class="material-symbols-outlined" aria-hidden="true">login</span>
                        <span class="sr-only">Log in</span>
                    </a>
                    <a class="icon-button icon-button--accent" href="signup.php">
                        <span class="material-symbols-outlined" aria-hidden="true">person_add</span>
                        <span class="sr-only">Sign up</span>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="container">
        <div class="back-link">
            <a href="index.php">← Back to Feed</a>
        </div>

        <?php if (isset($error)): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="post-detail">
            <div class="post-header">
                <div class="post-meta">
                    <span class="post-author">u/<?= htmlspecialchars($post['username']) ?></span>
                    <span class="post-time">• <?= $post['time_ago'] ?></span>
                </div>
                <div class="post-flairs">
                    <?php if ($post['flair_display']): ?>
                        <span class="post-flair flair-general"><?= htmlspecialchars($post['flair_display']) ?></span>
                    <?php endif; ?>
                    <?php if ($post['flair_trainno']): ?>
                        <span class="post-flair flair-train">🚂 <?= htmlspecialchars($post['flair_trainno']) ?></span>
                    <?php endif; ?>
                    <?php if ($post['flair_locono']): ?>
                        <span class="post-flair flair-loco">🚂 <?= htmlspecialchars($post['flair_locono']) ?></span>
                    <?php endif; ?>
                    <?php if ($post['flair_stationcode']): ?>
                        <span class="post-flair flair-station">🚉 <?= htmlspecialchars($post['flair_stationcode']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
            
            <h1 class="post-title"><?= htmlspecialchars($post['title']) ?></h1>
            
            <?php if ($post['content']): ?>
                <div class="post-content"><?= nl2br(htmlspecialchars($post['content'])) ?></div>
            <?php endif; ?>
            
            <?php
                $linkUrl = $post['link_url'] ?? '';
                $isExternalLink = is_string($linkUrl) && preg_match('/^https?:\/\//i', $linkUrl);
            ?>
            <?php if ($isExternalLink): ?>
                <div class="post-link">
                    <a href="<?= htmlspecialchars($linkUrl) ?>" target="_blank" rel="noopener noreferrer">
                        <i class="fas fa-external-link-alt"></i>
                        <?= htmlspecialchars($linkUrl) ?>
                    </a>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($post['media'])): ?>
                <div class="post-media">
                    <?php foreach ($post['media'] as $media): ?>
                        <img src="<?= htmlspecialchars($media['file_path']) ?>" 
                             alt="<?= htmlspecialchars($media['original_name']) ?>"
                             onclick="openImage('<?= htmlspecialchars($media['file_path']) ?>')">
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <div class="post-actions">
                <?php if ($currentUser): ?>
                    <div class="vote-buttons">
                        <button class="vote-btn upvote <?= $post['user_vote'] == 1 ? 'active' : '' ?>" 
                                onclick="vote('post', <?= $post['id'] ?>, 1)">
                            <i class="fas fa-arrow-up"></i>
                        </button>
                        <span class="score"><?= $post['score'] ?></span>
                        <button class="vote-btn downvote <?= $post['user_vote'] == -1 ? 'active' : '' ?>" 
                                onclick="vote('post', <?= $post['id'] ?>, -1)">
                            <i class="fas fa-arrow-down"></i>
                        </button>
                    </div>
                <?php endif; ?>
                
                <div style="color: #666;">
                    💬 <?= $displayCommentCount ?> comments
                </div>
                
                <?php if ($currentUser && ($post['user_id'] == $currentUser['id'] || in_array($currentUser['role'], ['admin', 'moderator', 'god'], true))): ?>
                    <button class="vote-btn" onclick="deletePost(<?= $post['id'] ?>)" title="Delete post" style="color: #dc3545;">
                        <i class="fas fa-trash"></i>
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <div class="comments-section">
            <div class="comments-header">Comments</div>
            
            <?php if ($currentUser): ?>
                <div class="comment-form">
                    <form method="POST" class="comment-compose">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="hidden" name="add_comment" value="1">
                        <div class="comment-input-wrapper">
                            <textarea name="comment_content" class="comment-textarea"
                                      placeholder="Share your thoughts..." required></textarea>
                            <button type="submit" class="comment-submit">Comment</button>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <div class="login-prompt">
                    <a href="login.php">Login</a> or <a href="signup.php">sign up</a> to comment
                </div>
            <?php endif; ?>

            <?php if (empty($post['comments'])): ?>
                <p style="text-align: center; color: #666; padding: 40px 0;">
                    No comments yet. Be the first to comment!
                </p>
            <?php else: ?>
                <div class="comment-list">
                    <?php foreach ($post['comments'] as $comment): ?>
                        <?php renderComment($comment, $currentUser, $csrfToken); ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        const csrfToken = <?= json_encode($csrfToken) ?>;

        <?php if ($currentUser): ?>
        function vote(type, id, voteType) {
            fetch('post.php?id=<?= $postId ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    ajax: '1',
                    action: 'vote',
                    type: type,
                    id: id,
                    vote: voteType,
                    csrf_token: csrfToken
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message);
                }
            });
        }

        function deletePost(postId) {
            if (!confirm('Are you sure you want to delete this post? This action cannot be undone.')) {
                return;
            }

            fetch('post.php?id=<?= $postId ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    ajax: '1',
                    action: 'delete_post',
                    post_id: postId,
                    csrf_token: csrfToken
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.href = 'index.php';
                } else {
                    alert(data.message);
                }
            });
        }

        function deleteComment(commentId) {
            if (!confirm('Delete this comment? This action cannot be undone.')) {
                return;
            }

            fetch('post.php?id=<?= $postId ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    ajax: '1',
                    action: 'delete_comment',
                    comment_id: commentId,
                    csrf_token: csrfToken
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else if (data.message) {
                    alert(data.message);
                } else {
                    alert('Unable to delete that comment right now.');
                }
            })
            .catch(() => {
                alert('Unable to delete that comment right now.');
            });
        }
        <?php endif; ?>

        document.addEventListener('DOMContentLoaded', function() {
            const notificationToggle = document.getElementById('notificationToggle');
            const notificationPanel = document.getElementById('notificationPanel');
            const notificationList = document.getElementById('notificationList');
            const notificationCountBadge = document.getElementById('notificationCount');
            const notificationRefresh = document.getElementById('notificationRefresh');
            const profileToggle = document.getElementById('profileToggle');
            const profileDropdown = document.getElementById('profileDropdown');
            let notificationsLoading = false;

            function escapeHtml(value) {
                if (typeof value !== 'string') {
                    return '';
                }
                return value.replace(/[&<>"']/g, function(match) {
                    const map = {
                        '&': '&amp;',
                        '<': '&lt;',
                        '>': '&gt;',
                        '"': '&quot;',
                        "'": '&#039;'
                    };
                    return map[match] || match;
                });
            }

            function isSafeExternalLink(url) {
                return typeof url === 'string' && /^https?:\/\//i.test(url);
            }

            function isSafeInternalLink(url) {
                if (typeof url !== 'string') {
                    return false;
                }

                const trimmed = url.trim();
                if (trimmed === '') {
                    return false;
                }

                const lowered = trimmed.toLowerCase();
                if (lowered.startsWith('javascript:') || lowered.startsWith('data:') || lowered.startsWith('vbscript:')) {
                    return false;
                }

                if (/^(?:https?:)?\/\//i.test(trimmed)) {
                    return false;
                }

                try {
                    const parsed = new URL(trimmed, window.location.origin);
                    return parsed.origin === window.location.origin;
                } catch (error) {
                    return false;
                }
            }

            function renderNotifications(items) {
                if (!notificationList) {
                    return;
                }

                if (!items || items.length === 0) {
                    notificationList.innerHTML = '<div class="notification-empty">You\'re all caught up.</div>';
                    return;
                }

                const html = items.map(item => {
                    const isRead = Number(item.is_read) === 1;
                    const linkUrl = typeof item.link_url === 'string' ? item.link_url : '';
                    const externalLink = isSafeExternalLink(linkUrl);
                    const internalLink = !externalLink && isSafeInternalLink(linkUrl);
                    const hasLink = externalLink || internalLink;
                    const baseClass = 'notification-item' + (isRead ? '' : ' unread');
                    const title = escapeHtml(item.title || 'Notification');
                    const message = item.message ? `<div class="notification-item-message">${escapeHtml(item.message)}</div>` : '';
                    const timeAgo = escapeHtml(item.time_ago || '');
                    const inner = `<div class="notification-item-title">${title}</div>${message}<div class="notification-time">${timeAgo}</div>`;

                    if (hasLink) {
                        const url = escapeHtml(linkUrl);
                        const linkAttributes = externalLink ? ' target="_blank" rel="noopener"' : '';
                        return `<a class="${baseClass}" href="${url}"${linkAttributes}>${inner}</a>`;
                    }

                    return `<div class="${baseClass}" tabindex="0">${inner}</div>`;
                }).join('');

                notificationList.innerHTML = html;
            }

            function markNotificationsAsRead() {
                if (!notificationToggle) {
                    return;
                }

                fetch('index.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: new URLSearchParams({
                        ajax: '1',
                        action: 'mark_notifications_read',
                        csrf_token: csrfTokenValue
                    })
                }).catch(() => {
                    // Ignore network errors for now.
                });
            }

            function loadNotifications(markRead = true) {
                if (!notificationPanel || notificationsLoading) {
                    return;
                }

                notificationsLoading = true;
                if (notificationList) {
                    notificationList.innerHTML = '<div class="notification-loading">Loading notifications...</div>';
                }

                fetch('index.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: new URLSearchParams({
                        ajax: '1',
                        action: 'fetch_notifications',
                        limit: 20,
                        csrf_token: csrfTokenValue
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (!data.success) {
                        notificationList.innerHTML = '<div class="notification-empty">Unable to load notifications right now.</div>';
                        return;
                    }

                    renderNotifications(data.notifications || []);

                    if (notificationCountBadge) {
                        const unread = Number(data.unread || 0);
                        if (unread > 0) {
                            if (markRead) {
                                notificationCountBadge.textContent = '0';
                                notificationCountBadge.hidden = true;
                                markNotificationsAsRead();
                            } else {
                                notificationCountBadge.textContent = unread;
                                notificationCountBadge.hidden = false;
                            }
                        } else {
                            notificationCountBadge.textContent = '0';
                            notificationCountBadge.hidden = true;
                        }
                    }
                })
                .catch(() => {
                    if (notificationList) {
                        notificationList.innerHTML = '<div class="notification-empty">Unable to load notifications right now.</div>';
                    }
                })
                .finally(() => {
                    notificationsLoading = false;
                });
            }

            function openNotificationPanel(refresh = true) {
                if (!notificationPanel) {
                    return;
                }

                notificationPanel.hidden = false;
                notificationPanel.dataset.open = 'true';
                if (notificationToggle) {
                    notificationToggle.setAttribute('aria-expanded', 'true');
                }

                if (refresh) {
                    loadNotifications();
                }
            }

            function closeNotificationPanel() {
                if (!notificationPanel) {
                    return;
                }

                notificationPanel.hidden = true;
                notificationPanel.dataset.open = 'false';
                if (notificationToggle) {
                    notificationToggle.setAttribute('aria-expanded', 'false');
                }
            }

            function openProfileDropdown() {
                if (!profileDropdown) {
                    return;
                }

                profileDropdown.hidden = false;
                profileDropdown.dataset.open = 'true';
                if (profileToggle) {
                    profileToggle.setAttribute('aria-expanded', 'true');
                }
            }

            function closeProfileDropdown() {
                if (!profileDropdown) {
                    return;
                }

                profileDropdown.hidden = true;
                profileDropdown.dataset.open = 'false';
                if (profileToggle) {
                    profileToggle.setAttribute('aria-expanded', 'false');
                }
            }

            if (notificationToggle && notificationPanel) {
                notificationToggle.addEventListener('click', function() {
                    const isOpen = notificationPanel.dataset.open === 'true';
                    if (isOpen) {
                        closeNotificationPanel();
                    } else {
                        closeProfileDropdown();
                        openNotificationPanel();
                    }
                });

                if (notificationRefresh) {
                    notificationRefresh.addEventListener('click', function(event) {
                        event.stopPropagation();
                        loadNotifications(false);
                    });
                }

                document.addEventListener('click', function(event) {
                    if (!notificationPanel.contains(event.target) && !notificationToggle.contains(event.target)) {
                        closeNotificationPanel();
                    }
                });

                document.addEventListener('keydown', function(event) {
                    if (event.key === 'Escape') {
                        closeNotificationPanel();
                    }
                });
            }

            if (profileToggle && profileDropdown) {
                profileToggle.addEventListener('click', function(event) {
                    event.stopPropagation();
                    const isOpen = profileDropdown.dataset.open === 'true';
                    if (isOpen) {
                        closeProfileDropdown();
                    } else {
                        closeNotificationPanel();
                        openProfileDropdown();
                    }
                });

                profileDropdown.addEventListener('click', function(event) {
                    event.stopPropagation();
                });

                document.addEventListener('click', function(event) {
                    if (profileDropdown.dataset.open === 'true' && !profileDropdown.contains(event.target) && !profileToggle.contains(event.target)) {
                        closeProfileDropdown();
                    }
                });

                document.addEventListener('keydown', function(event) {
                    if (event.key === 'Escape') {
                        closeProfileDropdown();
                    }
                });
            }

            <?php if ($currentUser): ?>
            const replyForms = Array.from(document.querySelectorAll('.reply-form'));

            function updateToggleState(form, activeButton = null) {
                document.querySelectorAll(`.comment-reply-toggle[data-target="${form.id}"]`).forEach((toggle) => {
                    toggle.setAttribute('aria-expanded', toggle === activeButton ? 'true' : 'false');
                });
            }

            document.querySelectorAll('.comment-reply-toggle').forEach((button) => {
                button.addEventListener('click', () => {
                    const targetId = button.dataset.target;
                    if (!targetId) {
                        return;
                    }

                    const form = document.getElementById(targetId);
                    if (!form) {
                        return;
                    }

                    const willShow = form.hasAttribute('hidden');

                    replyForms.forEach((otherForm) => {
                        if (otherForm !== form) {
                            otherForm.setAttribute('hidden', '');
                            updateToggleState(otherForm);
                            const otherTextarea = otherForm.querySelector('textarea');
                            if (otherTextarea) {
                                otherTextarea.value = '';
                            }
                        }
                    });

                    if (willShow) {
                        form.removeAttribute('hidden');
                        updateToggleState(form, button);
                        const textarea = form.querySelector('textarea');
                        if (textarea) {
                            const prefill = button.dataset.prefill || '';
                            if (prefill && textarea.value.trim() === '') {
                                textarea.value = prefill;
                            }
                            textarea.focus();
                            const cursor = textarea.value.length;
                            if (typeof textarea.setSelectionRange === 'function') {
                                textarea.setSelectionRange(cursor, cursor);
                            }
                        }
                    } else {
                        form.setAttribute('hidden', '');
                        updateToggleState(form);
                        const textarea = form.querySelector('textarea');
                        if (textarea) {
                            textarea.value = '';
                        }
                    }
                });
            });

            document.querySelectorAll('.reply-cancel').forEach((button) => {
                button.addEventListener('click', () => {
                    const targetId = button.dataset.target;
                    if (!targetId) {
                        return;
                    }

                    const form = document.getElementById(targetId);
                    if (!form) {
                        return;
                    }

                    form.setAttribute('hidden', '');
                    updateToggleState(form);
                    const textarea = form.querySelector('textarea');
                    if (textarea) {
                        textarea.value = '';
                    }

                    const primaryToggle = document.querySelector(`.comment-reply-toggle[data-target="${form.id}"]`);
                    if (primaryToggle) {
                        primaryToggle.focus();
                    }
                });
            });
            <?php endif; ?>
        });

        function openImage(src) {
            const modal = document.createElement('div');
            modal.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.9);
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 9999;
                cursor: pointer;
            `;
            
            const img = document.createElement('img');
            img.src = src;
            img.style.cssText = `
                max-width: 90%;
                max-height: 90%;
                border-radius: 8px;
            `;
            
            modal.appendChild(img);
            document.body.appendChild(modal);
            
            modal.onclick = () => modal.remove();
        }
    </script>
</body>
</html>