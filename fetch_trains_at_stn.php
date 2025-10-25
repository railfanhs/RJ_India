<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

/* ---------------------- ROBUST PARAM HANDLING ---------------------- */
function pick_param(array $sources, array $keys, $default=null) {
    foreach ($sources as $src) {
        foreach ($keys as $k) {
            if (isset($src[$k]) && trim((string)$src[$k]) !== '') {
                return $src[$k];
            }
        }
    }
    return $default;
}

$rawQS = $_SERVER['QUERY_STRING'] ?? '';
$qs = [];
if ($rawQS !== '') {
    // remove any leading extra '?', then parse
    $cleanQS = ltrim($rawQS, '?');
    parse_str($cleanQS, $qs);
}

$stnRaw = pick_param(
    [$qs, $_GET, $_POST, $_REQUEST],
    ['stn','station','code','s'],
    'NDLS'
);
$stnRaw = strtoupper(trim((string)$stnRaw));
$station_src = 'default';
if ($stnRaw !== 'NDLS') $station_src = 'querystring/params';

// Validate station (A–Z only, length 2–5). If invalid, fall back.
if (!preg_match('/^[A-Z]{2,5}$/', $stnRaw)) {
    $stnRaw = 'NDLS';
    $station_src = 'fallback_invalid_station';
}
$station = $stnRaw;

$nextMinutesRaw = pick_param([$qs, $_GET, $_POST, $_REQUEST], ['nextMinutes','next','mins','m'], '120');
$nextMinutesRaw = trim((string)$nextMinutesRaw);
if (!preg_match('/^\d{1,4}$/', $nextMinutesRaw)) {
    $nextMinutesRaw = '120';
    $nm_src = 'fallback_invalid_minutes';
} else {
    $nm_src = 'querystring/params';
}
$nextMinutes = $nextMinutesRaw;

$debug = isset($qs['debug']) || isset($_GET['debug']) || isset($_POST['debug']) || isset($_REQUEST['debug']);

/* ---------------------- COOKIE FILE CHECK ---------------------- */
$cookieFile = realpath(__DIR__ . '/../locolink/locolink/GPS/cookies.txt');
if (!$cookieFile || !is_readable($cookieFile)) {
    http_response_code(500);
    echo json_encode(["error"=>"cookie_file_not_readable","path"=>$cookieFile?:'(resolve failed)'], JSON_PRETTY_PRINT);
    exit;
}

/* ---------------------- HELPERS ---------------------- */
function isNetscapeCookieJar(string $content): bool {
    if (stripos($content, '# Netscape') !== false) return true;
    foreach (preg_split('/\R/', $content) as $l) {
        $l = trim($l);
        if ($l === '' || $l[0] === '#') continue;
        if (substr_count($l, "\t") >= 6) return true;
    }
    return false;
}
function rawCookieHeader(string $c): string {
    return trim(preg_replace('/[\r\n]+/', '; ', trim($c)), " ;");
}
function tnorm(string $s): string {
    $s = str_replace("\xC2\xA0", ' ', $s);
    return trim(preg_replace('/\s+/u', ' ', $s));
}
function delayToText(string $val): string {
    $val = trim($val);
    if ($val === '' || stripos($val, 'on time') !== false) return 'On Time';
    if (!preg_match('/^(\d{1,2}):(\d{2})$/', $val, $m)) return $val;
    $h = (int)$m[1]; $mm = (int)$m[2];
    $parts = [];
    if ($h > 0) $parts[] = $h . ' hr' . ($h > 1 ? 's' : '');
    if ($mm > 0) $parts[] = $mm . ' min';
    return implode(' ', $parts) . ' late';
}

/* --------------------------------- FETCH --------------------------------- */
$cookieContent = file_get_contents($cookieFile);
$url  = 'https://icms.indianrail.gov.in/reports/NTESReport?action=NTESLiveStation&subAction=show';
$post = http_build_query([
    'gauge'=>'BG','graphD'=>'2d','station'=>$station,
    'nextMinutes'=>$nextMinutes,'goingTo'=>'','language'=>'E'
]);

$ch = curl_init($url);
$headers = [
    'Host: icms.indianrail.gov.in',
    'User-Agent: Mozilla/5.0 (Linux; Android 6.0; Nexus 5) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Mobile Safari/537.36',
    'Content-Type: application/x-www-form-urlencoded',
    'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
    'Origin: https://icms.indianrail.gov.in',
    'Referer: https://icms.indianrail.gov.in/reports/NTESReport?action=NTESLiveStation&subAction=show',
];
$opts = [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $post,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_CONNECTTIMEOUT => 15,
    CURLOPT_TIMEOUT        => 30,
    CURLOPT_ENCODING       => '',     // gzip/deflate/br
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_AUTOREFERER    => true,
];

if (isNetscapeCookieJar($cookieContent)) {
    $opts[CURLOPT_COOKIEFILE] = $cookieFile;
} else {
    $headers[] = 'Cookie: ' . rawCookieHeader($cookieContent);
}
$opts[CURLOPT_HTTPHEADER] = $headers;

curl_setopt_array($ch, $opts);
$html = curl_exec($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$cerr = curl_error($ch);
curl_close($ch);

if ($cerr || !$html) {
    echo json_encode(["error"=>"fetch_failed","http_code"=>$http,"curl_error"=>$cerr], JSON_PRETTY_PRINT);
    exit;
}

$html = str_replace("\xC2\xA0", ' ', $html);

/* --------- ISOLATE THE LIVE TABLE BY ID (robust even if DOM is messy) -------- */
$tableChunk = null;
if (preg_match('~<table[^>]*id=["\']dvTableIPIS["\'][\s\S]*?</table>~i', $html, $m)) {
    $tableChunk = $m[0];
} else {
    if (preg_match('~<table[^>]*>[\s\S]*?<thead[\s\S]*?</thead>[\s\S]*?</table>~i', $html, $mAll)) {
        if (stripos($mAll[0], 'Delay(HH:mm)') !== false || stripos($mAll[0], 'Delay') !== false) {
            $tableChunk = $mAll[0];
        }
    }
}

$result = [
    "station"           => $station,
    "station_source"    => $station_src,
    "nextMinutes"       => $nextMinutes,
    "nextMinutes_source"=> $nm_src,
    "cookie_file"       => $cookieFile,
    "http_code"         => $http,
    "live"              => []
];

if (!$tableChunk) {
    if ($debug) {
        $result['debug'] = [
            "note" => "dvTableIPIS not found",
            "html_start" => substr(strip_tags($html), 0, 800),
            "raw_query_string" => $rawQS
        ];
    }
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/* -------------------------- PARSE JUST THE TABLE -------------------------- */
libxml_use_internal_errors(true);
$dom = new DOMDocument();
@$dom->loadHTML('<?xml encoding="utf-8" ?>' . $tableChunk);
$xp = new DOMXPath($dom);

$theadRows = $xp->query('//thead/tr');
$hdrRow = null; $maxCells = -1;
foreach ($theadRows as $tr) {
    $cnt = $xp->query('.//th|.//td', $tr)->length;
    if ($cnt > $maxCells) { $maxCells = $cnt; $hdrRow = $tr; }
}
if (!$hdrRow) {
    foreach ($xp->query('//tr') as $tr) {
        $cnt = $xp->query('.//th|.//td', $tr)->length;
        if ($cnt >= 8) { $hdrRow = $tr; break; }
    }
}

$labels = [];
if ($hdrRow) {
    foreach ($xp->query('.//th|.//td', $hdrRow) as $cell) {
        $labels[] = tnorm($cell->textContent);
    }
}
$labelLower = array_map('strtolower', $labels);

$find = function(array $patterns) use ($labelLower): ?int {
    foreach ($labelLower as $i=>$lab) {
        foreach ($patterns as $p) if (preg_match($p, $lab)) return $i;
    }
    return null;
};

$cTrainNo = $find(['/\btrain\s*no\.?\b/','/\btrain\s*number\b/']);
$cName    = $find(['/\bname\b/']);
$cSrc     = $find(['/\bsource\b/']);
$cDst     = $find(['/\bdestination\b/']);
$cExp     = $find(['/\bexp\.?\s*time\b/','/\bexpected\s*time\b/','/\bexp\s*time\b/']);
$cDelay   = $find(['/\bdelay\b/']);
$cPF      = $find(['/\bpf\b/','/\bplatform\b/']);
$cStatus  = $find(['/\bstatus\b/']);

if ($cTrainNo === null && $cName === null && $cSrc === null && $cDst === null) {
    $cTrainNo = 1; $cName = 2; $cSrc = 3; $cDst = 4; $cExp = 6; $cDelay = 7; $cPF = 8; $cStatus = 9;
}

$rows = [];
$trs = $xp->query('//tbody/tr');
if (!$trs || !$trs->length) $trs = $xp->query('//tr');

foreach ($trs as $tr) {
    if ($hdrRow && $tr->isSameNode($hdrRow)) continue;
    $tds = $xp->query('./td', $tr);
    if (!$tds || $tds->length < 6) continue;

    $cells = [];
    foreach ($tds as $td) $cells[] = tnorm($td->textContent);

    if (count(array_filter($cells, fn($v)=>$v!==''))
        < 3) continue;

    $trainNo = ($cTrainNo !== null && isset($cells[$cTrainNo])) ? $cells[$cTrainNo] : '';
    $name    = ($cName    !== null && isset($cells[$cName]))    ? $cells[$cName]    : '';
    $exp     = ($cExp     !== null && isset($cells[$cExp]))     ? $cells[$cExp]     : '';
    $delay   = ($cDelay   !== null && isset($cells[$cDelay]))   ? $cells[$cDelay]   : '';
    $pf      = ($cPF      !== null && isset($cells[$cPF]))      ? $cells[$cPF]      : '';
    $status  = ($cStatus  !== null && isset($cells[$cStatus]))  ? $cells[$cStatus]  : '';

    if ($trainNo==='' && $name==='') continue;

    $current = ($status !== '') ? $status : delayToText($delay);

    $rows[] = [
        "Train"    => trim($trainNo . ' ' . $name),
        "Expected" => (
            ($exp !== '' && preg_match('/^([0-2]?\d):([0-5]\d)$/', $exp, $m))
                ? date('g:i A', mktime((int)$m[1], (int)$m[2]))
                : $exp
        ),
        "Current"  => $current,
        "PF"       => ($pf !== '' ? 'Platform ' . $pf : ''),
    ];
}

$out = [
    "station"           => $station,
    "station_source"    => $station_src,
    "nextMinutes"       => $nextMinutes,
    "nextMinutes_source"=> $nm_src,
    "cookie_file"       => $cookieFile,
    "http_code"         => $http,
    "live"              => $rows
];

if ($debug && empty($rows)) {
    $out['debug'] = [
        "header_labels"    => $labels,
        "table_excerpt"    => substr(strip_tags($tableChunk), 0, 800),
        "raw_query_string" => $rawQS
    ];
}

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
