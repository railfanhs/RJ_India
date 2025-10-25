<?php
/**
 * CLI utility to import legacy rail_messages records into forum_posts.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/PostManager.php';

// Provide portable stdout/stderr handles (not all SAPIs define STDOUT/STDERR).
$stdout = defined('STDOUT') ? STDOUT : fopen('php://output', 'w');
$stderr = defined('STDERR') ? STDERR : fopen('php://stderr', 'w');

if (PHP_SAPI !== 'cli') {
    if (!headers_sent()) {
        header('Content-Type: text/plain; charset=utf-8');
    }
    fwrite($stdout, "This script must be run from the command line.\n");
    exit(1);
}

$argvCopy = $argv;
array_shift($argvCopy);

if (count($argvCopy) < 1) {
    fwrite($stderr, "Usage: php import_rail_messages.php <user_id> [--limit=<n>] [--offset=<n>] [--dry-run]\n");
    exit(1);
}

$userId = (int)array_shift($argvCopy);
if ($userId <= 0) {
    fwrite($stderr, "Invalid user_id provided.\n");
    exit(1);
}

$options = getopt('', ['limit::', 'offset::', 'dry-run']);
$limit = isset($options['limit']) ? max(1, (int)$options['limit']) : null;
$offset = isset($options['offset']) ? max(0, (int)$options['offset']) : 0;
$dryRun = isset($options['dry-run']);

$db = Database::getInstance();
$postManager = new PostManager();

$columnCheck = $db->fetch('SELECT id FROM forum_users WHERE id = ?', [$userId]);
if (!$columnCheck) {
    fwrite($stderr, "User with id {$userId} does not exist.\n");
    exit(1);
}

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
    fwrite($stdout, "No rail_messages rows found for the provided criteria.\n");
    exit(0);
}

$total = count($messages);
$imported = 0;
$skipped = 0;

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
        $skipped++;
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
            $skipped++;
            continue;
        }
    }

    if ($dryRun) {
        fwrite($stdout, sprintf(
            "[DRY-RUN] Would import message #%d as post (flair=%s, number=%s)\n",
            $id,
            $flairType ?: 'none',
            $number ?: 'n/a'
        ));
        $imported++;
        continue;
    }

    $result = $postManager->createPost(
        $userId,
        $title,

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
        $body,
        $linkUrl,
        $flairType,
        [],
        $flairTrainNo,
        $flairLocoNo,
        null
    );

    if (!($result['success'] ?? false)) {
        fwrite($stderr, sprintf(
            "Failed to import rail_message #%d: %s\n",
            $id,
            $result['message'] ?? 'Unknown error'
        ));
        continue;
    }

    $imported++;
}

fwrite($stdout, sprintf(
    "Completed. Imported %d posts, skipped %d (out of %d).%s\n",
    $imported,
    $skipped,
    $total,
    $dryRun ? ' (dry-run)' : ''
));

exit(0);
