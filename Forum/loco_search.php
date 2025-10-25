<?php
require_once 'config.php';
require_once 'Database.php';

header('Content-Type: application/json');

if (!isset($_GET['q']) || empty(trim($_GET['q']))) {
    echo json_encode([]);
    exit;
}

$rawQuery = trim($_GET['q']);
$db = Database::getInstance();

try {
    $normalizedQuery = preg_replace('/\s+/u', ' ', $rawQuery);
    if (function_exists('mb_substr')) {
        $normalizedQuery = mb_substr($normalizedQuery, 0, 30, 'UTF-8');
    } else {
        $normalizedQuery = substr($normalizedQuery, 0, 30);
    }
    $upperQuery = strtoupper($normalizedQuery);
    $numericQuery = preg_replace('/\D/', '', $upperQuery);
    $numericQuery = substr($numericQuery, 0, 5);

    $likeLoco = $numericQuery !== '' ? $numericQuery . '%' : null;
    $likeType = '%' . $upperQuery . '%';
    $likeShed = '%' . $upperQuery . '%';

    $whereParts = [];
    $params = [];

    if ($likeLoco !== null) {
        $whereParts[] = 'loco_no LIKE ?';
        $params[] = $likeLoco;
    }

    $whereParts[] = 'UPPER(type) LIKE ?';
    $params[] = $likeType;

    $whereParts[] = 'UPPER(base_shed) LIKE ?';
    $params[] = $likeShed;

    $whereClause = implode(' OR ', $whereParts);

    $locos = $db->fetchAll("
        SELECT 
            loco_no,
            MAX(type) AS type,
            MAX(base_shed) AS base_shed
        FROM loco_current_position
        WHERE (" . $whereClause . ")
          AND loco_no REGEXP '^[0-9]{1,5}$'
        GROUP BY loco_no
        ORDER BY 
            (loco_no LIKE ?) DESC,
            (UPPER(type) LIKE ?) DESC,
            (UPPER(base_shed) LIKE ?) DESC,
            loco_no ASC
        LIMIT 10
    ", array_merge($params, [
        $likeLoco ?? '__nomatch__%',
        $likeType,
        $likeShed
    ]));

    $results = [];
    foreach ($locos as $loco) {
        $results[] = [
            'loco_no' => $loco['loco_no'],
            'type' => $loco['type'],
            'base_shed' => $loco['base_shed'],
            'loco_class' => $loco['type'],
            'display' => trim((string)$loco['loco_no'])
        ];
    }

    echo json_encode($results);

} catch (Exception $e) {
    echo json_encode([]);
}
?>