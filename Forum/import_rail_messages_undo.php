<?php
require_once 'config.php';
require_once 'Database.php';
require_once 'Auth.php';
require_once 'PostManager.php';

$auth = new Auth();
$currentUser = $auth->getCurrentUser();

if (!$currentUser) {
    header('Location: login.php?redirect=' . urlencode(basename(__FILE__)));
    exit;
}

$db = Database::getInstance();
$postManager = new PostManager();

$csrfToken = $auth->generateCSRFToken();
$resultSummary = null;
$errorMessage = null;

function undoImportedPosts($db, $postManager, $ownerIdFilter, $limit, $offset, $dryRun) {
    $summary = [
        'total' => 0,
        'deleted' => 0,
        'skipped' => 0,
        'dry_run' => $dryRun,
        'rows' => []
    ];

    $query = 'SELECT id, user_id, title FROM forum_posts WHERE link_url LIKE ?';
    $params = ['rail-message://%'];

    if ($ownerIdFilter) {
        $query .= ' AND user_id = ?';
        $params[] = $ownerIdFilter;
    }

    $query .= ' ORDER BY id ASC';

    if ($limit !== null) {
        $query .= ' LIMIT ' . (int)$limit;
        if ($offset > 0) {
            $query .= ' OFFSET ' . (int)$offset;
        }
    } elseif ($offset > 0) {
        $query .= ' LIMIT 18446744073709551615 OFFSET ' . (int)$offset;
    }

    $posts = $db->fetchAll($query, $params);
    if (!$posts) {
        return $summary;
    }

    $summary['total'] = count($posts);

    foreach ($posts as $post) {
        $postId = (int)$post['id'];
        $ownerId = (int)$post['user_id'];

        if ($dryRun) {
            $summary['deleted']++;
            $summary['rows'][] = [
                'post_id' => $postId,
                'status' => 'Dry run only',
                'owner_id' => $ownerId,
                'title' => $post['title']
            ];
            continue;
        }

        $deleteResult = $postManager->forceDeletePost($postId);
        if (!($deleteResult['success'] ?? false)) {
            $summary['skipped']++;
            $summary['rows'][] = [
                'post_id' => $postId,
                'status' => 'Failed: ' . ($deleteResult['message'] ?? 'Unknown error'),
                'owner_id' => $ownerId,
                'title' => $post['title']
            ];
            continue;
        }

        $summary['deleted']++;
        $summary['rows'][] = [
            'post_id' => $postId,
            'status' => 'Deleted',
            'owner_id' => $ownerId,
            'title' => $post['title']
        ];
    }

    return $summary;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['undo_import'])) {
    if (!$auth->validateCSRF($_POST['csrf_token'] ?? '')) {
        $errorMessage = 'Invalid session token. Please refresh the page and try again.';
    } else {
        $ownerId = isset($_POST['owner_id']) && $_POST['owner_id'] !== '' ? max(1, (int)$_POST['owner_id']) : null;
        $limit = isset($_POST['limit']) && $_POST['limit'] !== '' ? max(1, (int)$_POST['limit']) : null;
        $offset = isset($_POST['offset']) && $_POST['offset'] !== '' ? max(0, (int)$_POST['offset']) : 0;
        $dryRun = isset($_POST['dry_run']);

        $resultSummary = undoImportedPosts($db, $postManager, $ownerId, $limit, $offset, $dryRun);
    }
}

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Undo Rail Messages Import</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #fafafa;
            color: #1f2933;
            margin: 0;
            padding: 40px 20px;
        }
        .container {
            max-width: 960px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 16px 40px -24px rgba(15, 23, 42, 0.25);
            padding: 32px;
        }
        h1 {
            margin-top: 0;
            font-size: 28px;
            color: #0f172a;
        }
        form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #475569;
        }
        input[type="number"] {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-size: 15px;
        }
        .actions {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .actions button {
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, #dc2626, #b91c1c);
            color: #ffffff;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 10px 25px -15px rgba(220, 38, 38, 0.6);
        }
        .actions label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
        }
        .message {
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .message.info {
            background: #e0f2fe;
            color: #0369a1;
            border: 1px solid #bae6fd;
        }
        .message.success {
            background: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }
        .message.error {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 14px;
        }
        th, td {
            padding: 10px;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }
        th {
            background: #fef2f2;
            font-weight: 600;
        }
        tbody tr:hover {
            background: #fff7ed;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Undo Rail Messages Import</h1>
        <p>Deletes posts whose <code>link_url</code> starts with <code>rail-message://</code>. Use dry run first to confirm the scope.</p>

        <div class="message info">
            Only use this tool once you are certain you want to remove the imported posts. A dry run will list the posts without deleting them.
        </div>

        <?php if ($errorMessage): ?>
            <div class="message error">
                <?= htmlspecialchars($errorMessage) ?>
            </div>
        <?php endif; ?>

        <?php if ($resultSummary): ?>
            <?php $actionLabel = $resultSummary['dry_run'] ? 'Would delete' : 'Deleted'; ?>
            <div class="message success">
                Processed <?= $resultSummary['total'] ?> posts. <?= $actionLabel ?> <?= $resultSummary['deleted'] ?>, skipped <?= $resultSummary['skipped'] ?>. <?= $resultSummary['dry_run'] ? 'Dry run only.' : '' ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="undo_import" value="1">

            <div>
                <label for="owner_id">Forum User ID (optional)</label>
                <input type="number" id="owner_id" name="owner_id" min="1" placeholder="Any user" value="<?= isset($_POST['owner_id']) ? htmlspecialchars($_POST['owner_id']) : '' ?>">
            </div>

            <div>
                <label for="limit">Limit</label>
                <input type="number" id="limit" name="limit" min="1" placeholder="Leave blank for all" value="<?= isset($_POST['limit']) ? htmlspecialchars($_POST['limit']) : '' ?>">
            </div>

            <div>
                <label for="offset">Offset</label>
                <input type="number" id="offset" name="offset" min="0" value="<?= isset($_POST['offset']) ? htmlspecialchars($_POST['offset']) : '0' ?>">
            </div>

            <div class="actions">
                <button type="submit">Undo Import</button>
                <label>
                    <input type="checkbox" name="dry_run" <?= isset($_POST['dry_run']) ? 'checked' : '' ?>>
                    Dry run
                </label>
            </div>
        </form>

        <?php if ($resultSummary && $resultSummary['rows']): ?>
            <table>
                <thead>
                    <tr>
                        <th>Post ID</th>
                        <th>Status</th>
                        <th>Owner ID</th>
                        <th>Title</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($resultSummary['rows'] as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars((string)($row['post_id'] ?? '')) ?></td>
                            <td><?= htmlspecialchars($row['status'] ?? '') ?></td>
                            <td><?= htmlspecialchars((string)($row['owner_id'] ?? '')) ?></td>
                            <td><?= htmlspecialchars($row['title'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>
