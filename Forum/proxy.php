<?php
require_once 'config.php';
require_once 'Database.php';
require_once 'Auth.php';

$auth = new Auth();
$db = Database::getInstance();

if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$isProxyActive = $auth->isProxyActive();
$hasAdminAccess = $auth->hasRole(['admin', 'god']);
$currentUser = $auth->getCurrentUser();

if (!$isProxyActive && !$hasAdminAccess) {
    http_response_code(403);
    echo '<h1>Access denied</h1><p>You do not have permission to view this page.</p>';
    exit;
}

$message = '';
$error = '';

if (isset($_GET['restored']) && $currentUser) {
    $message = 'Proxy session ended. You are now signed in as ' . htmlspecialchars($currentUser['username']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $token = $_POST['csrf_token'] ?? '';

    if (!$auth->validateCSRF($token)) {
        $error = 'Invalid request token. Please try again.';
    } else {
        if ($action === 'proxy' && $hasAdminAccess && !$isProxyActive) {
            $targetId = (int)($_POST['user_id'] ?? 0);
            $result = $auth->proxyLogin($targetId);
            if (!empty($result['success'])) {
                header('Location: index.php?proxied=1');
                exit;
            }
            $error = $result['message'] ?? 'Unable to start proxy session.';
        } elseif ($action === 'restore' && $isProxyActive) {
            $result = $auth->endProxySession();
            if (!empty($result['success'])) {
                header('Location: proxy.php?restored=1');
                exit;
            }
            $error = $result['message'] ?? 'Unable to end proxy session.';
        } else {
            $error = 'Unsupported action.';
        }
    }

    $isProxyActive = $auth->isProxyActive();
    $currentUser = $auth->getCurrentUser();
}

$proxyMeta = $isProxyActive ? $auth->getProxyMeta() : null;
$csrfToken = $auth->generateCSRFToken();

$searchTerm = trim((string)($_GET['q'] ?? ''));
$searchResults = [];

if ($hasAdminAccess && !$isProxyActive && $searchTerm !== '') {
    $conditions = ['username LIKE ?', 'email LIKE ?'];
    $params = ['%' . $searchTerm . '%', '%' . $searchTerm . '%'];

    if (ctype_digit($searchTerm)) {
        $conditions[] = 'id = ?';
        $params[] = (int)$searchTerm;
    }

    $sql = 'SELECT id, username, email, role, karma, last_login, is_banned FROM forum_users WHERE ' . implode(' OR ', $conditions) . ' ORDER BY username ASC LIMIT 25';
    $searchResults = $db->fetchAll($sql, $params);
}

function formatDateTime($value) {
    if (!$value) {
        return '—';
    }
    $timestamp = strtotime($value);
    if ($timestamp === false) {
        return htmlspecialchars($value);
    }
    return date('d M Y · H:i', $timestamp);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proxy Login · RailJournal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #f8fafc;
            --card: #ffffff;
            --border: #e2e8f0;
            --text: #0f172a;
            --muted: #64748b;
            --accent: #2563eb;
            --accent-dark: #1d4ed8;
            --danger: #dc2626;
            --success: #16a34a;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 32px 16px 48px;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--bg);
            color: var(--text);
        }

        .container {
            max-width: 960px;
            margin: 0 auto;
        }

        h1 {
            font-size: 28px;
            margin-bottom: 12px;
        }

        p.lead {
            margin-top: 0;
            margin-bottom: 24px;
            color: var(--muted);
        }

        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 24px;
            margin-bottom: 24px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.05);
        }

        .status {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .status strong {
            font-size: 16px;
        }

        .alert {
            padding: 16px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert.success {
            background: rgba(22, 163, 74, 0.12);
            color: var(--success);
            border: 1px solid rgba(22, 163, 74, 0.25);
        }

        .alert.error {
            background: rgba(220, 38, 38, 0.12);
            color: var(--danger);
            border: 1px solid rgba(220, 38, 38, 0.25);
        }

        form.search {
            display: flex;
            gap: 12px;
            margin-bottom: 16px;
        }

        form.search input[type="search"] {
            flex: 1;
            padding: 14px 16px;
            border: 1px solid var(--border);
            border-radius: 12px;
            font-size: 15px;
        }

        form.search button {
            padding: 14px 20px;
            border: none;
            border-radius: 12px;
            background: var(--accent);
            color: #fff;
            font-weight: 600;
            cursor: pointer;
        }

        form.search button:hover {
            background: var(--accent-dark);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            text-align: left;
            padding: 12px 14px;
            border-bottom: 1px solid var(--border);
            font-size: 14px;
        }

        th {
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--muted);
        }

        td.actions {
            text-align: right;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 10px 16px;
            border-radius: 10px;
            border: none;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-primary {
            background: var(--accent);
            color: #fff;
        }

        .btn-primary:hover {
            background: var(--accent-dark);
        }

        .btn-outline {
            background: transparent;
            border: 1px solid var(--border);
            color: var(--text);
        }

        .btn-outline:hover {
            border-color: var(--accent);
            color: var(--accent);
        }

        .meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px;
            margin-top: 16px;
        }

        .meta div {
            padding: 12px;
            border-radius: 10px;
            background: rgba(148, 163, 184, 0.12);
            font-size: 14px;
        }

        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            background: rgba(37, 99, 235, 0.12);
            color: var(--accent);
        }

        .badge.danger {
            background: rgba(220, 38, 38, 0.12);
            color: var(--danger);
        }

        .table-empty {
            padding: 32px;
            text-align: center;
            color: var(--muted);
            font-size: 15px;
        }

        @media (max-width: 640px) {
            form.search {
                flex-direction: column;
            }

            td, th {
                font-size: 13px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Account Proxy</h1>
        <p class="lead">Temporarily sign in as another user. Only administrators and gods can initiate new proxy sessions.</p>

        <?php if ($message): ?>
            <div class="alert success"><?php echo $message; ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($isProxyActive && $proxyMeta): ?>
            <div class="card">
                <div class="status">
                    <strong>Proxy session is active</strong>
                    <span>You are acting as <span class="badge">@<?php echo htmlspecialchars($proxyMeta['target']['username'] ?? ''); ?></span></span>
                    <span>Original session: <span class="badge">@<?php echo htmlspecialchars($proxyMeta['original']['username'] ?? ''); ?></span></span>
                    <span>Started: <?php echo isset($proxyMeta['started_at']) ? date('d M Y · H:i', (int)$proxyMeta['started_at']) : '—'; ?></span>
                </div>
                <div class="meta">
                    <div>Current role · <strong><?php echo htmlspecialchars($proxyMeta['target']['role'] ?? ''); ?></strong></div>
                    <div>Original role · <strong><?php echo htmlspecialchars($proxyMeta['original']['role'] ?? ''); ?></strong></div>
                </div>
                <form method="post" style="margin-top: 20px;">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                    <input type="hidden" name="action" value="restore">
                    <button type="submit" class="btn btn-outline">Return to original session</button>
                </form>
            </div>
        <?php endif; ?>

        <?php if ($hasAdminAccess && !$isProxyActive): ?>
            <div class="card">
                <form class="search" method="get">
                    <input type="search" name="q" placeholder="Search by username, email or user ID" value="<?php echo htmlspecialchars($searchTerm); ?>" required>
                    <button type="submit">Search</button>
                </form>

                <?php if ($searchTerm === ''): ?>
                    <div class="table-empty">Enter a username, email, or numeric user ID to find an account.</div>
                <?php elseif (empty($searchResults)): ?>
                    <div class="table-empty">No accounts match that search.</div>
                <?php else: ?>
                    <div style="overflow-x: auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Karma</th>
                                    <th>Last Login</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($searchResults as $user): ?>
                                    <tr>
                                        <td>#<?php echo (int)$user['id']; ?></td>
                                        <td>@<?php echo htmlspecialchars($user['username']); ?></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td><?php echo htmlspecialchars($user['role']); ?></td>
                                        <td><?php echo (int)$user['karma']; ?></td>
                                        <td><?php echo formatDateTime($user['last_login'] ?? null); ?></td>
                                        <td>
                                            <?php if (!empty($user['is_banned'])): ?>
                                                <span class="badge danger">Banned</span>
                                            <?php else: ?>
                                                <span class="badge">Active</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="actions">
                                            <?php if ($currentUser && (int)$currentUser['id'] === (int)$user['id']): ?>
                                                <span class="badge">Current user</span>
                                            <?php else: ?>
                                                <form method="post" style="display:inline;">
                                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                                                    <input type="hidden" name="action" value="proxy">
                                                    <input type="hidden" name="user_id" value="<?php echo (int)$user['id']; ?>">
                                                    <button type="submit" class="btn btn-primary">Proxy as</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        <?php elseif (!$isProxyActive): ?>
            <div class="card">
                <p class="table-empty">Only administrators or gods can start new proxy sessions.</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
