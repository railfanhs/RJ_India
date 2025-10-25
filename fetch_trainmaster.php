<?php
declare(strict_types=1);

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('Asia/Kolkata');

/* ---------- DB CONFIG ---------- */
$db_host = 'localhost';
$db_user = 'u975532886_newsportal';
$db_pass = 'Newsportal@123';
$db_name = 'u975532886_newsportal';

/* ---------- Connect to DB ---------- */
$mysqli = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($mysqli->connect_error) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Database connection failed', 'detail' => $mysqli->connect_error]);
    exit;
}

/* ---------- Get Parameters ---------- */
$train_no = $_GET['train_no'] ?? '';
$train_no = trim($train_no);

if ($train_no === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => "Missing parameter 'train_no'"]);
    exit;
}

/* ---------- Prepare Query ---------- */
$stmt = $mysqli->prepare("SELECT * FROM train_master WHERE TRAIN_NUMBER = ?");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Query preparation failed', 'detail' => $mysqli->error]);
    exit;
}

$stmt->bind_param("s", $train_no);
$stmt->execute();
$result = $stmt->get_result();

/* ---------- Build Response ---------- */
$rows = [];
while ($row = $result->fetch_assoc()) {
    // Convert TRAIN_SRC and TRAIN_DSTN using all_stn table
    $srcCode = $row['TRAIN_SRC'] ?? null;
    $dstCode = $row['TRAIN_DSTN'] ?? null;

    if ($srcCode) {
        $srcStmt = $mysqli->prepare("SELECT Name FROM all_stn WHERE LOWER(Code) = LOWER(?) LIMIT 1");
        $srcStmt->bind_param("s", $srcCode);
        $srcStmt->execute();
        $srcRes = $srcStmt->get_result();
        $srcRow = $srcRes->fetch_assoc();
        $row['TRAIN_SRC_NAME'] = $srcRow['Name'] ?? $srcCode;
        $srcStmt->close();
    } else {
        $row['TRAIN_SRC_NAME'] = null;
    }

    if ($dstCode) {
        $dstStmt = $mysqli->prepare("SELECT Name FROM all_stn WHERE LOWER(Code) = LOWER(?) LIMIT 1");
        $dstStmt->bind_param("s", $dstCode);
        $dstStmt->execute();
        $dstRes = $dstStmt->get_result();
        $dstRow = $dstRes->fetch_assoc();
        $row['TRAIN_DSTN_NAME'] = $dstRow['Name'] ?? $dstCode;
        $dstStmt->close();
    } else {
        $row['TRAIN_DSTN_NAME'] = null;
    }

    $rows[] = $row;
}

$stmt->close();
$mysqli->close();

/* ---------- Output ---------- */
if (empty($rows)) {
    echo json_encode(['ok' => true, 'train_no' => $train_no, 'count' => 0, 'data' => []], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} else {
    echo json_encode(['ok' => true, 'train_no' => $train_no, 'count' => count($rows), 'data' => $rows], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}
?>
