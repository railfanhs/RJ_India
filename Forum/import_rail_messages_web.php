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
$importSummary = null;
$errorMessage = null;

function runRailMessageImport($db, $postManager, $userId, $limit, $offset, $dryRun) {
    $summary = [
        'total' => 0,
        'imported' => 0,
        'skipped' => 0,
        'dry_run' => $dryRun,
        'rows' => []
    ];

    $sql = 'SELECT id, entity_type, number, message, livery FROM rail_messages ORDER BY id ASC';
    if ($limit !== null) {
        $sql .= ' LIMIT ' . (int)$limit;
        if ($offset > 0) {
            $sql .= ' OFFSET ' . (int)$offset;
        }
    } elseif ($offset > 0) {
        $sql .= ' LIMIT 18446744073709551615 OFFSET ' . (int)$offset;
    }

    $messages = $db->fetchAll($sql);
    if (!$messages) {
        return $summary;
    }

    $summary['total'] = count($messages);

    foreach ($messages as $row) {
        $id = (int)($row['id'] ?? 0);
        $entityRaw = strtolower(trim((string)($row['entity_type'] ?? '')));
        $entity = in_array($entityRaw, ['locomotive', 'loco']) ? 'loco' : ($entityRaw === 'train' ? 'train' : $entityRaw);
        $number = sanitizeRailField($row['number'] ?? '', true);
        $title = sanitizeRailField($row['message'] ?? '');
        $body = sanitizeRailField($row['livery'] ?? '', false);

        if ($title === '' && $body !== '') {
            $title = $body;
            $body = '';
        }

        if ($title === '') {
            $summary['skipped']++;
            $summary['rows'][] = [
                'id' => $id,
                'status' => 'Skipped: empty title/body'
            ];
            continue;
        }

        $flairType = null;
        $flairTrainNo = null;
        $flairLocoNo = null;

        if ($entity === 'train' && $number !== '') {
            $flairType = 'train';
            $flairTrainNo = $number;
        } elseif ($entity === 'loco' && $number !== '') {
            $flairType = 'loco';
            $flairLocoNo = $number;
        }

        $linkUrl = $id > 0 ? 'rail-message://' . $id : null;
        if ($linkUrl) {
            $existing = $db->fetch('SELECT id FROM forum_posts WHERE link_url = ?', [$linkUrl]);
            if ($existing) {
                $summary['skipped']++;
                $summary['rows'][] = [
                    'id' => $id,
                    'status' => 'Skipped: already imported'
                ];
                continue;
            }
        }

        if ($dryRun) {
            $summary['imported']++;
            $summary['rows'][] = [
                'id' => $id,
                'status' => 'Dry run only',
                'flair' => $flairType,
                'number' => $number
            ];
            continue;
        }

        $result = $postManager->createPost(
            $userId,
            $title,
            $body,
            $linkUrl,
            $flairType,
            [],
            $flairTrainNo,
            $flairLocoNo,
            null
        );

        if (!($result['success'] ?? false)) {
            $summary['skipped']++;
            $summary['rows'][] = [
                'id' => $id,
                'status' => 'Failed: ' . ($result['message'] ?? 'Unknown error')
            ];
            continue;
        }

        $summary['imported']++;
        $summary['rows'][] = [
            'id' => $id,
            'status' => 'Imported',
            'post_id' => $result['post_id'] ?? null,
            'flair' => $flairType,
            'number' => $number
        ];
    }

    return $summary;
}

function sanitizeRailField($value, $collapseWhitespace = false) {
    $flags = ENT_QUOTES;
    if (defined('ENT_HTML5')) {
        $flags |= ENT_HTML5;
    }
    $decoded = html_entity_decode((string)$value, $flags, 'UTF-8');
    if ($collapseWhitespace) {
        $decoded = preg_replace('/\s+/u', ' ', $decoded);
    }
    return trim($decoded);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['import_messages'])) {
    if (!$auth->validateCSRF($_POST['csrf_token'] ?? '')) {
        $errorMessage = 'Invalid session token. Please refresh the page and try again.';
    } else {
        $targetUserId = (int)($_POST['user_id'] ?? 0);
        $limit = isset($_POST['limit']) && $_POST['limit'] !== '' ? max(1, (int)$_POST['limit']) : null;
        $offset = isset($_POST['offset']) && $_POST['offset'] !== '' ? max(0, (int)$_POST['offset']) : 0;
        $dryRun = isset($_POST['dry_run']);

        if ($targetUserId <= 0) {
            $errorMessage = 'Please provide a valid forum user ID.';
        } else {
            $userExists = $db->fetch('SELECT id FROM forum_users WHERE id = ?', [$targetUserId]);
            if (!$userExists) {
                $errorMessage = 'No forum user found with the provided ID.';
            } else {
                $importSummary = runRailMessageImport($db, $postManager, $targetUserId, $limit, $offset, $dryRun);
            }
        }
    }
}

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Rail Messages Importer</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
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
        input[type="number"],
        input[type="text"] {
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
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: #ffffff;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 10px 25px -15px rgba(37, 99, 235, 0.6);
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
        .message.error {
            background: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }
        .message.success {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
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
            background: #f1f5f9;
            font-weight: 600;
        }
        tbody tr:hover {
            background: #f8fafc;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Rail Messages Importer</h1>
        <p>Import legacy <code>rail_messages</code> rows into forum posts. Choose a target forum user and optionally run a dry run before committing.</p>

        <?php if ($errorMessage): ?>
            <div class="message error"><?= htmlspecialchars($errorMessage) ?></div>
        <?php endif; ?>

        <?php if ($importSummary && !$errorMessage): ?>
            <div class="message success">
                Imported <?= $importSummary['imported'] ?> of <?= $importSummary['total'] ?> rows.
                Skipped <?= $importSummary['skipped'] ?>. <?= $importSummary['dry_run'] ? 'Dry run only.' : '' ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="import_messages" value="1">

            <div>
                <label for="user_id">Forum User ID</label>
                <input type="number" id="user_id" name="user_id" min="1" value="<?= isset($_POST['user_id']) ? (int)$_POST['user_id'] : (int)$currentUser['id'] ?>" required>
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
                <button type="submit">Run Import</button>
                <label>
                    <input type="checkbox" name="dry_run" <?= isset($_POST['dry_run']) ? 'checked' : '' ?>>
                    Dry run
                </label>
            </div>
        </form>

        <?php if ($importSummary && $importSummary['rows']): ?>
            <table>
                <thead>
                    <tr>
                        <th>Rail Message ID</th>
                        <th>Status</th>
                        <th>Post ID</th>
                        <th>Flair</th>
                        <th>Number</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($importSummary['rows'] as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars((string)($row['id'] ?? '')) ?></td>
                            <td><?= htmlspecialchars($row['status'] ?? '') ?></td>
                            <td><?= htmlspecialchars((string)($row['post_id'] ?? '')) ?></td>
                            <td><?= htmlspecialchars($row['flair'] ?? '') ?></td>
                            <td><?= htmlspecialchars($row['number'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>
