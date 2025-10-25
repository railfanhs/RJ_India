<?php
/****************************************************
 * RailJournal — All Selected Major Stations API
 * File: all_stn_api.php
 *
 * Filters:
 * - code IN (your specified list)
 * - lat/lon NOT NULL and NOT 0
 *
 * Response:
 * { "ok": true, "count": N, "rows": [ {...}, ... ] }
 ****************************************************/
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

$DEBUG = isset($_GET['debug']) && $_GET['debug'] == '1';

/* ====== DB CONFIG ====== */
$DB_HOSTS = ['srv1648.hstgr.io','localhost','127.0.0.1'];
$DB_NAME = 'u975532886_newsportal';
$DB_USER = 'u975532886_newsportal';
$DB_PASS = 'Newsportal@123';

/* ====== CONNECT ====== */
$pdo = null; $lastErr = null;
foreach ($DB_HOSTS as $host) {
  try {
    $pdo = new PDO(
      "mysql:host={$host};dbname={$DB_NAME};charset=utf8mb4",
      $DB_USER, $DB_PASS,
      [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
      ]
    );
    break;
  } catch (Throwable $e) { $lastErr = $e; }
}
if (!$pdo) {
  http_response_code(500);
  echo json_encode([
    'ok'=>false,
    'error'=>'DB_CONNECT_FAILED',
    'message'=>'Could not connect to database.',
    'detail'=>$DEBUG?($lastErr?$lastErr->getMessage():null):null
  ]);
  exit;
}

/* ====== ALLOWED CODES ====== */
$codes = [
  'NDLS','HWH','MAS','SC','NZM','LTT','ADI','CSMT','PUNE','ANVT','ST','SBC','PNBE','JP','DLI','MS',
  'GKP','VSKP','BSB','NGP','BZA','KYN','MMCT','BBS','SDAH','JAT','BDTS','TPTY','SMVB','BPL','LKO','CNB',
  'PRYJ','YPR','INDB','BRC','NJP','GHY','CBE','JBP','AII','R','JU','LJN','HW','KCG','ASR','SHM','VGLJ',
  'GWL','KOTA','TVC','TNA','DNR','MFP','RNC','AGC','CDG','DDU','UJN','PURI','TBM','ERS','BSBS','GAYA',
  'LDH','MTJ','DR','MDU','DEE','HYB','UMB','SVDK','DHN','KOAA','TATA','NK','CLT','PNVL','RKMP','NED',
  'KGP','RJT','GZB','DBG','ASN','BSP','TPJ','TCR','KIR','CPR','BGP','SUR','MYS','VAPI','BKN','RJPB',
  'KPD','UDZ','DURG'
];
$placeholders = implode(',', array_fill(0, count($codes), '?'));

/* ====== QUERY ====== */
try {
  $sql = "
    SELECT *
    FROM all_stn
    WHERE code IN ($placeholders)
      AND lat IS NOT NULL
      AND lon IS NOT NULL
      AND lat <> 0
      AND lon <> 0
    ORDER BY code
  ";
  $stmt = $pdo->prepare($sql);
  $stmt->execute($codes);
  $rows = $stmt->fetchAll();

  echo json_encode([
    'ok'    => true,
    'count' => count($rows),
    'rows'  => $rows
  ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode([
    'ok'=>false,
    'error'=>'QUERY_FAILED',
    'message'=>'Failed to fetch stations.',
    'detail'=>$DEBUG?$e->getMessage():null
  ]);
}
