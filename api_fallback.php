<?php
/****************************************************
 * RailJournal — Train Overview (NO RTIS) + Location API (Secure)
 *
 * What it returns:
 *  - meta (with lcp fields merged): train_no, start_date, locoNumber, type, base_shed, owning_rly
 *  - train_master row for TRAIN_NUMBER
 *  - rail_messages:
 *      * train: includes current train_no and adjacent (odd -> +1, even -> -1)
 *      * loco : exact match for locoNumber (NO adjacent)
 *  - station: lat/lon/Name resolved from train_running_data.location (Y-m-d date)
 *
 * What it SKIPS:
 *  - rtis_loco_data (intentionally omitted)
 *
 * Input:
 *   train_no (pads to 5 digits like 2418 -> 02418)
 *   start_date "DD MMM YY" (e.g., "18 Oct 25")
 *     - used as "DD MMM YY" for loco_current_position
 *     - also converted to "YYYY-MM-DD" for train_running_data
 *
 * Auth:
 *   apikey=railjournal_321 OR header X-API-Key: railjournal_321
 *
 * Example:
 *   /api_location.php?train_no=2418&start_date=18 Oct 25&apikey=railjournal_321
 ****************************************************/
declare(strict_types=1);
ini_set('display_errors','0');
header('Content-Type: application/json; charset=utf-8');

// ---------- SECURITY HEADERS ----------
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none';");
header('Referrer-Policy: no-referrer');
header('Permissions-Policy: interest-cohort=()');

// ---------- CORS ----------
$allowedOrigins = ['https://railjournal.in', 'https://www.railjournal.in'];
if (!empty($_SERVER['HTTP_ORIGIN'])) {
  if (in_array($_SERVER['HTTP_ORIGIN'], $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $_SERVER['HTTP_ORIGIN']);
    header('Vary: Origin');
  } else {
    http_response_code(403);
    echo json_encode(['success'=>false,'error'=>'CORS blocked']);
    exit;
  }
}

// ---------- METHOD CHECK ----------
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
  http_response_code(405);
  echo json_encode(['success'=>false,'error'=>'Method not allowed']);
  exit;
}

// ---------- API KEY ----------
const API_KEY = 'railjournal_321';
$clientKey = $_GET['apikey'] ?? ($_SERVER['HTTP_X_API_KEY'] ?? '');
if (!hash_equals(API_KEY, (string)$clientKey)) {
  http_response_code(401);
  echo json_encode(['success'=>false,'error'=>'Unauthorized']);
  exit;
}

// ---------- DB CONFIG ----------
$DB_HOSTS = ['srv1648.hstgr.io', 'localhost', '127.0.0.1'];
$DB_NAME  = 'u975532886_newsportal';
$DB_USER  = 'u975532886_newsportal';
$DB_PASS  = 'Newsportal@123';

// ---------- HELPERS ----------
function respond(array $arr, int $code = 200): void {
  http_response_code($code);
  echo json_encode($arr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}
function norm_train_no(string $raw): string {
  $digits = preg_replace('/\D+/', '', $raw);
  return str_pad(substr($digits ?: '0', 0, 5), 5, '0', STR_PAD_LEFT);
}
/** Parse "DD MMM YY" -> [ "j M y" , "Y-m-d" ] */
function parse_dates(string $raw): ?array {
  $s = trim(preg_replace('/\s+/', ' ', $raw));
  $p = explode(' ', $s);
  if (count($p) !== 3) return null;
  [$d,$m,$y] = $p;
  $m = ucfirst(strtolower($m));
  $dt = DateTime::createFromFormat('j M y', "$d $m $y")
     ?: DateTime::createFromFormat('d M y', "$d $m $y");
  if (!$dt) return null;
  return [$dt->format('j M y'), $dt->format('Y-m-d')];
}

// ---------- INPUT ----------
$trainNoRaw = $_GET['train_no'] ?? '';
$startRaw   = $_GET['start_date'] ?? '';
if ($trainNoRaw === '' || $startRaw === '') {
  respond(['success'=>false,'error'=>'Missing params: train_no and start_date (DD MMM YY)'], 400);
}
$train_no = norm_train_no($trainNoRaw);
$dates    = parse_dates($startRaw);
if ($dates === null) respond(['success'=>false,'error'=>'Invalid start_date. Use like "18 Oct 25"'], 400);
[$start_txt, $start_ymd] = $dates;  // "18 Oct 25", "2025-10-18"

// ---------- DB CONNECT ----------
$pdo = null; $lastErr = null;
foreach ($DB_HOSTS as $h) {
  try {
    $pdo = new PDO("mysql:host=$h;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
      PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC
    ]);
    break;
  } catch (Throwable $e) { $lastErr = $e; }
}
if (!$pdo) respond(['success'=>false,'error'=>'DB connection failed'], 500);

// ---------- 1) loco_current_position → loco_no + meta fields ----------
try {
  $stmt = $pdo->prepare("
    SELECT loco_no, type, base_shed, owning_rly
    FROM loco_current_position
    WHERE train_no = :t AND start_date = :d
    LIMIT 1
  ");
  $stmt->execute([':t'=>$train_no, ':d'=>$start_txt]); // DD MMM YY for LCP
  $lcp = $stmt->fetch();
  if (!$lcp || empty($lcp['loco_no'])) {
    respond([
      'success'=>false,
      'error'=>'No loco_current_position found',
      'meta'=>['train_no'=>$train_no,'start_date'=>$start_txt]
    ], 404);
  }
  $loco_no = (string)$lcp['loco_no'];
} catch (Throwable $e) {
  respond(['success'=>false,'error'=>'Error fetching loco_current_position'], 500);
}

// ---------- 2) train_master by TRAIN_NUMBER ----------
$train_master = null;
try {
  $q2 = $pdo->prepare("SELECT * FROM train_master WHERE TRAIN_NUMBER = :t LIMIT 1");
  $q2->execute([':t'=>$train_no]);
  $train_master = $q2->fetch();
} catch (Throwable $e) {
  respond(['success'=>false,'error'=>'Error fetching train_master'], 500);
}

// ---------- 3) rail_messages (train with adjacent rule, loco exact) ----------
$messages_train = [];
$messages_loco  = [];
try {
  // Adjacent train rule: odd -> +1, even -> -1
  $trainInt = (int)$train_no;  // leading zeros dropped for parity check
  $adjInt   = ($trainInt % 2 === 1) ? $trainInt + 1 : max(0, $trainInt - 1);
  $adjTrainNo = norm_train_no((string)$adjInt);

  if ($adjTrainNo !== $train_no) {
    $qt = $pdo->prepare("
      SELECT message, livery
      FROM rail_messages
      WHERE entity_type='train' AND number IN (:n1, :n2)
    ");
    $qt->execute([':n1'=>$train_no, ':n2'=>$adjTrainNo]);
  } else {
    $qt = $pdo->prepare("
      SELECT message, livery
      FROM rail_messages
      WHERE entity_type='train' AND number = :n1
    ");
    $qt->execute([':n1'=>$train_no]);
  }
  $messages_train = $qt->fetchAll() ?: [];

  $ql = $pdo->prepare("
    SELECT message, livery
    FROM rail_messages
    WHERE entity_type='loco' AND number = :n
  ");
  $ql->execute([':n'=>$loco_no]);
  $messages_loco = $ql->fetchAll() ?: [];
} catch (Throwable $e) {
  // keep going even if messages fail
  $messages_train = $messages_train ?: [];
  $messages_loco  = $messages_loco  ?: [];
}

// ---------- 4) train_running_data → location (Y-m-d) ----------
$location = null;
try {
  $q = $pdo->prepare("
    SELECT location
    FROM train_running_data
    WHERE train_no = :t AND start_date = :d
    LIMIT 1
  ");
  $q->execute([':t'=>$train_no, ':d'=>$start_ymd]); // YYYY-MM-DD for TRD
  $location = $q->fetchColumn();
} catch (Throwable $e) {
  respond(['success'=>false,'error'=>'Error fetching location from train_running_data'], 500);
}

// ---------- 5) all_stn → lat/lon/Name for location code ----------
$station = null;
if ($location) {
  try {
    $st = $pdo->prepare("SELECT Name, lat, lon FROM all_stn WHERE Code = :c LIMIT 1");
    $st->execute([':c'=>$location]);
    $row = $st->fetch();
    if ($row) {
      $station = [
        'name' => $row['Name'] ?? null,
        'lat'  => isset($row['lat']) ? (float)$row['lat'] : null,
        'lon'  => isset($row['lon']) ? (float)$row['lon'] : null
      ];
    } else {
      $station = ['name'=>null,'lat'=>null,'lon'=>null];
    }
  } catch (Throwable $e) {
    respond(['success'=>false,'error'=>'Error resolving station from all_stn'], 500);
  }
}

// ---------- FINAL OUTPUT (NO rtis_data) ----------
if (!$train_master && !$location) {
  respond(['success'=>false,'error'=>'No data found for given train/date'], 404);
}

respond([
  'success' => true,
  'meta' => [
    'train_no'         => $train_no,
    'start_date'       => $start_txt, // "DD MMM YY" as used in LCP
    'start_date_ymd'   => $start_ymd, // "YYYY-MM-DD" as used in TRD
    'locoNumber'       => $loco_no,
    'sorted_by'        => 'recvDatetime DESC (skipped in this API)', // kept for consistency
    'type'             => $lcp['type']       ?? null,
    'base_shed'        => $lcp['base_shed']  ?? null,
    'owning_rly'       => $lcp['owning_rly'] ?? null,
    'location_code'    => $location ?: null
  ],
  'train_master'  => $train_master ?: null,
  'station'       => $station,      // lat/lon/name if location found
  'rail_messages' => [
    'train' => $messages_train,
    'loco'  => $messages_loco
  ]
]);
