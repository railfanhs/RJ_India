<?php
/**
 * Train Loco History (JSON API)
 * - Fetches ICMS "LocoRunWithTrainService" data
 * - Enriches loco_no with {type, base_shed, owning_rly} from loco_current_position table
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);
date_default_timezone_set('Asia/Kolkata');
header('Content-Type: application/json; charset=utf-8');

/* -------------------- DB CONFIG -------------------- */
$db_host = 'localhost';
$db_user = 'u975532886_newsportal';
$db_pass = 'Newsportal@123';
$db_name = 'u975532886_newsportal';

/* -------------------- Helpers -------------------- */
function jout(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}
function jerr(string $message, int $code = 400, array $extra = []): void {
    jout(array_merge(['ok' => false, 'error' => $message], $extra), $code);
}

/* -------------------- DB Connection -------------------- */
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    jerr('Database connection failed', 500, ['detail' => $conn->connect_error]);
}

/* -------------------- Referer Guard -------------------- */
$allowedReferer = 'railjournal.in';
$referer = $_SERVER['HTTP_REFERER'] ?? '';
$trainNo = isset($_GET['trainNo']) ? (int)$_GET['trainNo'] : 0;

if (!empty($referer) && strpos($referer, $allowedReferer) === false) {
    jerr("Access Denied. Only accessible from railjournal.in.", 403, ['referer' => $referer]);
}
if (empty($referer) && $trainNo <= 0) {
    jerr("Access Denied. Please provide ?trainNo=<number>.", 403);
}

/* -------------------- Params & Dates -------------------- */
$currentDate = $_GET['date'] ?? $_POST['currentDate'] ?? date("Y-m-d");
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $currentDate)) {
    jerr("Invalid currentDate. Use YYYY-MM-DD.", 400, ['received' => $currentDate]);
}
$currentDateSTD = date("d-M-Y", strtotime($currentDate));
$prevDateSTD    = date("d-M-Y", strtotime("$currentDate -10 days"));

/* -------------------- Fetch ICMS HTML -------------------- */
$url = 'https://icms.indianrail.gov.in/reports/TrainService?action=LocoRunWithTrainService&subAction=show&trainNo=' . $trainNo;

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
        'User-Agent: Mozilla/5.0'
    ]
]);

$cookieFilePath = '../locolink/locolink/GPS/cookies.txt';
if (file_exists($cookieFilePath)) {
    $cookieData = trim(file_get_contents($cookieFilePath));
    curl_setopt($ch, CURLOPT_COOKIE, $cookieData);
}

curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'gauge'          => 'BG',
    'graphD'         => '2d',
    'trainNo'        => $trainNo,
    'startDate'      => $currentDateSTD,
    'currentDateSTD' => $currentDateSTD,
    'prevDateSTD'    => $prevDateSTD
]));

$response = curl_exec($ch);
$curlErr  = curl_error($ch);
$httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($response === false) jerr("Failed to fetch ICMS page.", 502, ['cURL_error' => $curlErr]);
if ($httpCode >= 400) jerr("ICMS returned HTTP $httpCode.", $httpCode);

/* -------------------- Parse HTML Table -------------------- */
$dom = new DOMDocument();
@$dom->loadHTML($response);
$xpath = new DOMXPath($dom);
$tables = $xpath->query('//table');

$target_table = null;
foreach ($tables as $table) {
    if (preg_match('/\bAT\b/i', $table->textContent)) {
        $target_table = $table;
        break;
    }
}

$rowsOut = [];
if ($target_table) {
    $rows = $xpath->query('.//tr', $target_table);
    $rowIndex = 0;

    foreach ($rows as $row) {
        if ($rowIndex++ === 0) continue;
        $cells = $xpath->query('.//td', $row);
        if ($cells->length === 0) continue;

        $vals = [];
        foreach ($cells as $i => $cell) $vals[$i] = trim($cell->textContent);

        $loco_no = $vals[1] ?? null;
        if (!$loco_no) continue;

        // Default structure
        $outRow = [
            'spotting_no'      => $vals[0] ?? null,
            'loco_no'          => $loco_no,
            'spotting_time'    => $vals[4] ?? null,
            'spotting_station' => $vals[5] ?? null,
            'spotting_div'     => $vals[6] ?? null,
            'spotting_zone'    => $vals[7] ?? null,
            'type'             => null,
            'base_shed'        => null,
            'owning_rly'       => null
        ];

        // Fetch loco details from loco_current_position
        $stmt = $conn->prepare("SELECT type, base_shed, owning_rly FROM loco_current_position WHERE loco_no = ?");
        $stmt->bind_param("s", $loco_no);
        if ($stmt->execute()) {
            $res = $stmt->get_result();
            if ($res && $row2 = $res->fetch_assoc()) {
                $outRow['type'] = $row2['type'] ?? null;
                $outRow['base_shed'] = $row2['base_shed'] ?? null;
                $outRow['owning_rly'] = $row2['owning_rly'] ?? null;
            }
        }
        $stmt->close();

        $rowsOut[] = $outRow;
    }
}

/* -------------------- Output JSON -------------------- */
jout([
    'ok' => true,
    'trainNo' => $trainNo,
    'params' => [
        'currentDate' => $currentDate,
        'currentDateSTD' => $currentDateSTD,
        'prevDateSTD' => $prevDateSTD
    ],
    'meta' => [
        'source' => 'ICMS + loco_current_position',
        'fetched_at_ist' => date('Y-m-d H:i:s')
    ],
    'rows' => $rowsOut
]);
?>
