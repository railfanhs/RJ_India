<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('Asia/Kolkata');

/* ---------- DB CONFIG ---------- */
$db_host = 'localhost';
$db_user = 'u975532886_newsportal';
$db_pass = 'Newsportal@123';
$db_name = 'u975532886_newsportal';

/* ---------- URLs ---------- */
$tokenUrl = 'https://railjournal.in/locolink/locolink/GPS/token.txt';
$apiUrl   = 'https://rtis.indianrail.gov.in/RTISDashboard/TrainSpeedProfile';

/* ---------- Parameters ---------- */
$trainNo   = $_GET['train_no'] ?? '12398';
$startDate = $_GET['start_date'] ?? date('Y-m-d');
$debug     = isset($_GET['debug']);

/* ---------- Token Fetch ---------- */
$token = @file_get_contents($tokenUrl);
if (!$token) {
    http_response_code(502);
    echo json_encode(['ok'=>false,'error'=>'token_fetch_failed','hint'=>'Check token.txt reachability']);
    exit;
}
$token = trim($token);

/* ---------- Payload ---------- */
$payload = [
    "sqlFromDate"  => "",
    "fromDate"     => $startDate,
    "locoNumber"   => $trainNo,
    "eventType"    => "undefined",
    "deviceOrLoco" => "undefined",
    "stationFrom"  => "NOT_SET",
    "stationUpto"  => "NOT_SET"
];

/* ---------- Call API ---------- */
$ch = curl_init($apiUrl);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_SLASHES),
    CURLOPT_HTTPHEADER     => [
        'Accept: application/json',
        'Content-Type: application/json',
        'Authorization: Bearer ' . $token,
        'Origin: https://rtis.indianrail.gov.in',
        'Referer: https://rtis.indianrail.gov.in/RTISDashboardUI/shed/trainSpeedProfile',
        'User-Agent: Mozilla/5.0 (Linux; Android 6.0; Nexus 5) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Mobile Safari/537.36'
    ],
    CURLOPT_TIMEOUT        => 55,
]);
$response = curl_exec($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err  = curl_error($ch);
curl_close($ch);

if ($http !== 200 || !$response) {
    http_response_code(502);
    echo json_encode(['ok'=>false,'error'=>'rtis_api_failed','http_code'=>$http,'curl_error'=>$err]);
    exit;
}

/* ---------- Parse Response ---------- */
$json = json_decode($response, true);
if (!isset($json['data']) || !is_array($json['data'])) {
    echo json_encode(['ok'=>false,'error'=>'invalid_response','raw'=>substr($response,0,500)]);
    exit;
}
$rows = $json['data'];

/* ---------- Group by stationCode ---------- */
$byStation = [];
foreach ($rows as $r) {
    $stn = $r['stationCode'] ?? null;
    if (!$stn) continue;

    $etype = $r['eventType'] ?? '';
    $speed = (float)($r['locoSpeed'] ?? 0);
    $recv  = $r['recvDatetime'] ?? '';
    $lat   = (float)($r['latitude'] ?? 0);
    $lon   = (float)($r['longitude'] ?? 0);

    $entry = [
        'locoSpeed'    => $speed,
        'stationCode'  => $stn,
        'recvDatetime' => $recv,
        'eventType'    => $etype,
        'latitude'     => $lat,
        'longitude'    => $lon
    ];
    $byStation[$stn][] = $entry;
}

/* ---------- Best Entry Selector ---------- */
function pick_best(array $list): array {
    foreach ($list as $r) if ($r['eventType'] === 'R') return $r;
    foreach ($list as $r) if ($r['eventType'] === 'A') return $r;
    usort($list, function($a,$b){
        $s = $b['locoSpeed'] <=> $a['locoSpeed'];
        return $s !== 0 ? $s : strtotime($b['recvDatetime']) <=> strtotime($a['recvDatetime']);
    });
    return $list[0];
}

$out = [];
foreach ($byStation as $stn => $list) $out[] = pick_best($list);

/* ---------- Replace stationCode with Name from all_stn ---------- */
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    echo json_encode(['ok'=>false,'error'=>'db_connect_failed','detail'=>$conn->connect_error]);
    exit;
}

$stnCodes = array_map(fn($x) => $conn->real_escape_string($x['stationCode']), $out);
if (count($stnCodes) > 0) {
    $codesList = "'" . implode("','", $stnCodes) . "'";
    $query = "SELECT Code, Name FROM all_stn WHERE Code IN ($codesList)";
    $map = [];
    if ($res = $conn->query($query)) {
        while ($row = $res->fetch_assoc()) {
            $map[$row['Code']] = $row['Name'];
        }
        $res->free();
    }
    foreach ($out as &$r) {
        if (isset($map[$r['stationCode']])) {
            $r['stationCode'] = $map[$r['stationCode']]; // Replace with station name
        }
    }
}
$conn->close();

/* ---------- Sort & Output ---------- */
usort($out, fn($a,$b)=>strtotime($b['recvDatetime'])<=>strtotime($a['recvDatetime']));
echo json_encode([
    'ok'=>true,
    'train_no'=>$trainNo,
    'start_date'=>$startDate,
    'count'=>count($out),
    'data'=>$out
], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT);
