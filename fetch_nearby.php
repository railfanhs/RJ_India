<?php

declare(strict_types=1);

ini_set('display_errors','1');
ini_set('display_startup_errors','1');
error_reporting(E_ALL);
set_time_limit(300);
date_default_timezone_set('Asia/Kolkata');

header('Content-Type: application/json; charset=utf-8');

/* ---------- DB CONFIG ---------- */
$db_host = 'localhost';
$db_user = 'u975532886_newsportal';
$db_pass = 'Newsportal@123';
$db_name = 'u975532886_newsportal';

/* ================== SHARED HELPERS ================== */
function pad_train_no($raw): string {
    $digits = preg_replace('/\D+/', '', (string)$raw);
    if ($digits === '') $digits = '0';
    return str_pad($digits, 5, '0', STR_PAD_LEFT);
}
function build_dates($rawDate): array {
    if(!$rawDate) return [false, null, null];
    $dt = DateTime::createFromFormat('Y-m-d', (string)$rawDate);
    if(!$dt){
        $ts = strtotime((string)$rawDate);
        if($ts===false) return [false, null, null];
        $dt = (new DateTime())->setTimestamp($ts);
    }
    return [true, $dt->format('Y-m-d'), $dt->format('d-M-Y')];
}
function api_date_from_ymd(string $ymd): ?string {
    $dt = DateTime::createFromFormat('Y-m-d', $ymd);
    return $dt ? $dt->format('d M y') : null; // e.g., "20 Oct 25"
}
function db_connect(string $h, string $u, string $p, string $n): array {
    $m = @new mysqli($h,$u,$p,$n);
    if ($m->connect_errno) return [false, "DB:".$m->connect_error, null];
    $m->set_charset('utf8mb4');
    return [true, null, $m];
}
function time_to_ts($t): int { $ts = strtotime((string)$t); return $ts !== false ? $ts : 0; }

/* Delay → int */
function clean_delay_value($v) {
    if ($v === null) return null;
    if (preg_match('/-?\d+/', (string)$v, $m)) return (int)$m[0];
    return null;
}

/* actual_time → "x min ago" (IST) */
function to_minutes_ago(?string $ts): ?string {
    if (!$ts) return null;
    $t = strtotime($ts);
    if ($t === false) return null;
    $now = time();
    $diff = $now - $t; // seconds
    if ($diff < 0) $diff = 0;
    if ($diff < 60) return 'just now';
    $mins = (int) floor($diff / 60);
    return $mins . ' min ago';
}

/* Freshness guard for RTIS supersede */
function is_recent(?string $ts, int $maxMinutes = 10): bool {
    if (!$ts) return false;
    $t = strtotime($ts);
    if ($t === false) return false;
    return (time() - $t) <= ($maxMinutes * 60);
}

/* ================== ICMS FETCH ================== */
function buildCookieHeader(string $file): string {
    $lines = @file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    $pairs = [];
    foreach ($lines as $l) {
        $l = trim($l);
        if ($l === '' || $l[0] === '#') continue;
        if (substr_count($l, "\t") >= 6) { $p = explode("\t", $l); $pairs[$p[5]] = $p[6] ?? ''; }
        elseif (strpos($l, '=') !== false) { [$k, $v] = explode('=', $l, 2); $pairs[trim($k)] = trim($v); }
    }
    $pairs['sessionLastAccessed'] = (string) round(microtime(true) * 1000);
    return implode('; ', array_map(fn($k,$v)=>"$k=$v", array_keys($pairs), $pairs));
}
function curl_req(string $url, array $opts): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, $opts + [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_CONNECTTIMEOUT => 20,
        CURLOPT_TIMEOUT => 60,
    ]);
    $body = curl_exec($ch);
    $err  = curl_errno($ch) ? curl_error($ch) : null;
    curl_close($ch);
    return [$body, $err];
}

/**
 * Build a 2D grid for a table section (thead/tbody) that respects rowspan/colspan.
 * Returns an array of rows (0-based columns).
 */
function build_table_section_grid(DOMXPath $xpath, DOMElement $table, string $section = 'tbody'): array {
    $rows = $xpath->query(".//{$section}/tr", $table);
    if (!$rows || $rows->length === 0) return [];

    $grid = [];
    $rowspans = [];
    $rIndex = 0;

    foreach ($rows as $tr) {
        $current = [];
        if (isset($rowspans[$rIndex])) {
            foreach ($rowspans[$rIndex] as $ci => $txt) $current[$ci] = $txt;
            unset($rowspans[$rIndex]);
        }

        $colPointer = 0;
        $cells = [];
        foreach ($tr->childNodes as $n) {
            if ($n->nodeName === 'th' || $n->nodeName === 'td') $cells[] = $n;
        }

        foreach ($cells as $cell) {
            while (isset($current[$colPointer])) $colPointer++;

            $text = trim(preg_replace('/\s+/', ' ', $cell->textContent ?? ''));
            $colspan = max(1, (int)($cell->getAttribute('colspan') ?: 1));
            $rowspan = max(1, (int)($cell->getAttribute('rowspan') ?: 1));

            for ($c = 0; $c < $colspan; $c++) {
                $ci = $colPointer + $c;
                $current[$ci] = $text;
                if ($rowspan > 1) {
                    for ($rr = 1; $rr < $rowspan; $rr++) {
                        $targetRow = $rIndex + $rr;
                        if (!isset($rowspans[$targetRow])) $rowspans[$targetRow] = [];
                        if (!isset($rowspans[$targetRow][$ci])) $rowspans[$targetRow][$ci] = $text;
                    }
                }
            }
            $colPointer += $colspan;
        }

        if (!empty($current)) { ksort($current); }
        $grid[] = $current;
        $rIndex++;
    }
    return $grid;
}

/**
 * Build a robust header map respecting rowspan/colspan.
 */
function build_header_map(DOMXPath $xpath, DOMElement $table): array {
    $rows = $xpath->query('.//thead/tr', $table);
    if (!$rows || $rows->length === 0) {
        $rows = $xpath->query('.//tr[position()=1]', $table);
    }
    $grid = [];
    $rowIndex = 0;
    foreach ($rows as $tr) {
        $colIndex = 0;
        $cells = [];
        foreach ($tr->childNodes as $n) {
            if ($n->nodeName === 'th' || $n->nodeName === 'td') $cells[] = $n;
        }
        foreach ($cells as $cell) {
            while (isset($grid[$rowIndex][$colIndex])) $colIndex++;
            $raw = trim(preg_replace('/\s+/', ' ', $cell->textContent ?? ''));
            $label = strtolower($raw);
            $colspan = (int)($cell->getAttribute('colspan') ?: 1);
            $rowspan = (int)($cell->getAttribute('rowspan') ?: 1);
            for ($r = 0; $r < $rowspan; $r++) {
                $ri = $rowIndex + $r;
                if (!isset($grid[$ri])) $grid[$ri] = [];
                for ($c = 0; $c < $colspan; $c++) {
                    $ci = $colIndex + $c;
                    $grid[$ri][$ci] = $label;
                }
            }
            $colIndex += $colspan;
        }
        $rowIndex++;
    }

    $lastRow = $grid ? $grid[array_key_last($grid)] : [];
    ksort($lastRow);

    $distance_col = $station_col = $sr_col = $wtt_stop_col = null;
    foreach ($lastRow as $i => $label) {
        if ($distance_col === null && preg_match('/\bdistance\b/i', $label)) $distance_col = $i;
        if ($wtt_stop_col === null && preg_match('/\bwtt\s*stop\b/i', $label)) $wtt_stop_col = $i;
        if ($station_col === null && preg_match('/\b(station|code)\b/i', $label)) $station_col = $i;
        if ($sr_col === null && preg_match('/^(sr|s\.?no\.?|serial)\b/i', $label)) $sr_col = $i;
    }
    if ($station_col === null) $station_col = 1;
    if ($sr_col === null) $sr_col = 0;

    return [
        'distance_col' => $distance_col,
        'station_col'  => $station_col,
        'sr_col'       => $sr_col,
        'wtt_stop_col' => $wtt_stop_col,
    ];
}

/**
 * Fetch ICMS table → stations + rows (sr, station, distance, wtt_stop).
 */
function get_stations_from_icms_with_raw(string $trainNo5, string $apiDate, string $cookieFile): array {
    $cookiePath = realpath($cookieFile);
    if (!$cookiePath || !is_readable($cookieFile)) return [false, 'Cookie file not found or unreadable', null, null];

    $base = 'https://icms.indianrail.gov.in';
    $ua   = 'Mozilla/5.0';
    $cookieHeader = buildCookieHeader($cookiePath);

    curl_req("$base/reports/", [ CURLOPT_HTTPHEADER => ["User-Agent: $ua", "Cookie: $cookieHeader"] ]);

    $postData = http_build_query([
        'gauge'=>'BG','graphD'=>'2d','trainNo'=>$trainNo5,'startDate'=>$apiDate,
        'currentDateSTD'=>$apiDate,'prevDateSTD'=>$apiDate,'caseType'=>'F',
        'stoppageType'=>'ALL','goToReportType'=>''
    ]);
    [$html,$err] = curl_req("$base/reports/TrainService?action=TrainRunningPosition&subAction=show",[
        CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>$postData,
        CURLOPT_HTTPHEADER=>["User-Agent: $ua","Content-Type: application/x-www-form-urlencoded","Cookie: $cookieHeader"]
    ]);
    if($err) return [false,"cURL:$err",null,null];

    libxml_use_internal_errors(true);
    $dom=new DOMDocument(); @$dom->loadHTML($html);
    $xpath=new DOMXPath($dom);
    $tables=$xpath->query('//table');

    $stations=[]; 
    $api1_rows=[];

    foreach($tables as $table){
        $txt=strtolower($table->textContent??'');
        if(strpos($txt,'station')===false||strpos($txt,'code')===false) continue;

        $hdr = build_header_map($xpath, $table);
        $stationCol  = $hdr['station_col'] ?? 1;
        $srCol       = $hdr['sr_col'] ?? 0;
        $distanceCol = $hdr['distance_col'];
        $wttCol      = $hdr['wtt_stop_col'];

        $bodyGrid = build_table_section_grid($xpath, $table, 'tbody');

        $seenSr = [];
        foreach ($bodyGrid as $row) {
            $srText = $row[$srCol]      ?? '';
            $stn    = $row[$stationCol] ?? '';
            if ($srText === '' || $stn === '') continue;
            if (!preg_match('/^\d+$/', $srText)) continue;

            $srNum = (int)$srText;
            if (isset($seenSr[$srNum])) continue;
            $seenSr[$srNum] = true;

            $distance = null;
            if ($distanceCol !== null && isset($row[$distanceCol])) {
                $dRaw = $row[$distanceCol];
                if (preg_match('/(\d+(?:\.\d+)?)/', $dRaw, $m)) $distance = $m[1];
            }

            $wttStop = null;
            if ($wttCol !== null && isset($row[$wttCol])) {
                $wRaw = strtoupper(trim($row[$wttCol]));
                if ($wRaw !== '') $wttStop = $wRaw[0];
            }

            $stations[] = strtoupper($stn);
            $api1_rows[] = [
                'sr'       => $srNum,
                'station'  => strtoupper($stn),
                'distance' => $distance,
                'wtt_stop' => $wttStop,
            ];
        }
        if ($stations) break;
    }

    if(empty($stations)) return [false,'No Station/Code table found',null,null];
    return [true,null,$stations,$api1_rows];
}

/* ================== HELPERS ================== */
function fetch_station_name_map(mysqli $m,array $codes):array{
    if(empty($codes))return[];
    $codes=array_values(array_unique(array_map(fn($x)=>strtoupper(trim($x)),$codes)));
    $ph=implode(',',array_fill(0,count($codes),'?'));
    $sql="SELECT Code,Name FROM all_stn WHERE UPPER(TRIM(Code)) IN ($ph)";
    $st=$m->prepare($sql);
    if(!$st)return[];
    $types=str_repeat('s',count($codes));
    $st->bind_param($types,...$codes);
    $st->execute();
    $res=$st->get_result();
    $map=[];
    while($r=$res->fetch_assoc())$map[strtoupper(trim($r['Code']))]=$r['Name'];
    $st->close();
    return$map;
}

function fetch_station_row_ci(mysqli $m, string $code): ?array {
    $sql = "SELECT * FROM all_stn WHERE LOWER(Code)=LOWER(?) LIMIT 1";
    $st  = $m->prepare($sql);
    if(!$st) return null;
    $st->bind_param('s', $code);
    $st->execute();
    $row = $st->get_result()->fetch_assoc() ?: null;
    $st->close();
    return $row;
}

/* Bulk train_master lookup */
function fetch_train_master_map(mysqli $m, array $trainNos): array {
    $norm = [];
    foreach ($trainNos as $t) {
        if ($t === null || $t === '') continue;
        $norm[] = pad_train_no($t);
    }
    $norm = array_values(array_unique($norm));
    if (empty($norm)) return [];

    $ph = implode(',', array_fill(0, count($norm), '?'));
    $sql = "SELECT TRAIN_NUMBER, TRAIN_NAME, TRAIN_SUB_TYPE FROM train_master WHERE TRAIN_NUMBER IN ($ph)";
    $st = $m->prepare($sql);
    if (!$st) return [];
    $types = str_repeat('s', count($norm));
    $st->bind_param($types, ...$norm);
    $st->execute();
    $res = $st->get_result();

    $map = [];
    while ($row = $res->fetch_assoc()) {
        $k = pad_train_no($row['TRAIN_NUMBER']);
        $map[$k] = [
            'train_name'     => $row['TRAIN_NAME'],
            'train_sub_type' => $row['TRAIN_SUB_TYPE'],
        ];
    }
    $st->close();
    return $map;
}
function enrich_rows_with_master(array $rows, array $masterMap): array {
    foreach ($rows as &$r) {
        $k = pad_train_no($r['train_no'] ?? '');
        $info = $masterMap[$k] ?? null;
        $r['train_name']     = $info['train_name']     ?? null;
        $r['train_sub_type'] = $info['train_sub_type'] ?? null;
    }
    unset($r);
    return $rows;
}

function build_station_index(array $seq):array{
    $out=[]; foreach($seq as$i=>$s)$out[strtoupper(trim($s))]=$i; return$out;
}
function parse_minor_pair(?string$m):?array{
    if(!$m)return null; $m=strtoupper(trim($m)); if(!str_contains($m,'-'))return null;
    [$a,$b]=array_map('trim',explode('-',$m,2)); if(!$a||!$b)return null; return[$a,$b];
}
function direction_sign_from_minor(?string$minor,array$idx):int{
    $p=parse_minor_pair($minor); if(!$p)return 0;[$a,$b]=$p;
    if(!isset($idx[$a])||!isset($idx[$b]))return 0;
    return($idx[$b]>$idx[$a])?1:(($idx[$b]<$idx[$a])?-1:0);
}
function fetch_seed_row(mysqli$m,string$t,string$d):?array{
    $st=$m->prepare("SELECT * FROM train_running_data WHERE train_no=? AND start_date=? LIMIT 1");
    $st->bind_param('ss',$t,$d); $st->execute(); $r=$st->get_result()->fetch_assoc(); $st->close(); return$r?:null;
}
function fetch_trains_in_locations(mysqli$m,array$locs,string$t):array{
    if(empty($locs))return[];
    $ph=implode(',',array_fill(0,count($locs),'?'));
    $sql="SELECT train_no,start_date,location,status,delay,minor_section,actual_time FROM train_running_data WHERE train_no<>? AND location IN ($ph)";
    $st=$m->prepare($sql);
    $types='s'.str_repeat('s',count($locs));
    $params=array_merge([$t],$locs);
    $st->bind_param($types,...$params);
    $st->execute();$res=$st->get_result();$rows=[];
    while($r=$res->fetch_assoc())$rows[]=$r;
    $st->close();return$rows;
}
function classify_train(array$r,array$aSet,array$bSet,array$idx,int$seed):string{
    $loc=strtoupper(trim($r['location']??'')); $dir=direction_sign_from_minor($r['minor_section']??null,$idx);
    if(isset($aSet[$loc])) return $dir===-1?'crossing':'ahead';
    if(isset($bSet[$loc])) return $dir===1?'crossing':'behind';
    $pos=$idx[$loc]??$seed; return($pos>$seed)?'ahead':(($pos<$seed)?'behind':'crossing');
}
function cmp_same_loc(array$a,array$b):int{
    $aA=(strtoupper($a['status']??'')==='A'); $bA=(strtoupper($b['status']??'')==='A');
    if($aA!==$bA)return$aA<=>$bA;
    $ta=time_to_ts($a['actual_time']??''); $tb=time_to_ts($b['actual_time']??'');
    return$ta<=>$tb;
}
function cmp_bucket(array$idx,int$seed):callable{
    return function($a,$b)use($idx,$seed){$la=strtoupper($a['location']??'');$lb=strtoupper($b['location']??'');
        $ia=$idx[$la]??PHP_INT_MAX;$ib=$idx[$lb]??PHP_INT_MAX;
        $da=abs($ia-$seed);$db=abs($ib-$seed);
        if($da!==$db)return$da<=>$db;
        if($ia===$ib){$c=cmp_same_loc($a,$b);if($c!==0)return$c;}
        return strcmp(($a['train_no']??'').($a['start_date']??''),($b['train_no']??'').($b['start_date']??''));
    };
}
function format_rows_for_output(array $rows): array {
    foreach ($rows as &$r) {
        if (array_key_exists('delay', $r)) $r['delay'] = clean_delay_value($r['delay']);
        if (array_key_exists('actual_time', $r)) $r['actual_time'] = to_minutes_ago($r['actual_time']);
    } unset($r);
    return $rows;
}

/* Convert code->name for buckets and add full_location (bulk map) */
function apply_full_location(array $rows, array $codeToName): array {
    foreach ($rows as &$r) {
        $code = strtoupper(trim((string)($r['location'] ?? '')));
        if ($code === '') { $r['full_location'] = null; continue; }
        $name = $codeToName[$code] ?? null;
        if ($name) { $r['full_location'] = $name . ' (' . $code . ')'; $r['location'] = $name; }
        else { $r['full_location'] = $code; }
    }
    unset($r);
    return $rows;
}

/* ===== Loco-based helpers ===== */
function get_seed_loco_no(mysqli $m, string $trainNo5, string $startYmd): ?string {
    $apiDate = api_date_from_ymd($startYmd); // DD Mmm YY
    if (!$apiDate) return null;
    $st = $m->prepare("SELECT loco_no FROM loco_current_position WHERE train_no = ? AND start_date = ? LIMIT 1");
    if (!$st) return null;
    $st->bind_param('ss', $trainNo5, $apiDate);
    $st->execute();
    $res = $st->get_result()->fetch_assoc();
    $st->close();
    $loco = $res['loco_no'] ?? null;
    $loco = $loco !== null ? trim((string)$loco) : null;
    return $loco !== '' ? $loco : null;
}
function get_loco_station_code(mysqli $m, string $locoNo): ?string {
    $st = $m->prepare("SELECT locoStationCode FROM rtis_loco_data WHERE locoNumber = ? ORDER BY recvDatetime DESC LIMIT 1");
    if (!$st) return null;
    $st->bind_param('s', $locoNo);
    $st->execute();
    $res = $st->get_result()->fetch_assoc();
    $st->close();
    $code = $res['locoStationCode'] ?? null;
    $code = $code !== null ? strtoupper(trim((string)$code)) : null;
    return $code !== '' ? $code : null;
}
function get_loco_recvdatetime(mysqli $m, string $locoNo): ?string {
    $st = $m->prepare("SELECT recvDatetime FROM rtis_loco_data WHERE locoNumber = ? ORDER BY recvDatetime DESC LIMIT 1");
    if (!$st) return null;
    $st->bind_param('s', $locoNo);
    $st->execute();
    $res = $st->get_result()->fetch_assoc();
    $st->close();
    $dt = $res['recvDatetime'] ?? null;
    $dt = $dt !== null ? trim((string)$dt) : null;
    return $dt !== '' ? $dt : null;
}
function get_seed_loco_speed_from_rtis(mysqli $m, string $locoNo): ?float {
    if ($locoNo === '' || $locoNo === null) return null;
    $st = $m->prepare("SELECT speed FROM rtis_loco_data WHERE locoNumber = ? ORDER BY recvDatetime DESC LIMIT 1");
    if (!$st) return null;
    $st->bind_param('s', $locoNo);
    $st->execute();
    $res = $st->get_result()->fetch_assoc();
    $st->close();
    $val = $res['speed'] ?? null;
    if ($val === null || $val === '') return null;
    if (is_numeric($val)) return (float)$val;
    if (preg_match('/-?\d+(?:\.\d+)?/', (string)$val, $mch)) return (float)$mch[0];
    return null;
}

/* =========================== MAIN =========================== */
try{
    $train_no=$_GET['train_no']??''; $date=$_GET['date']??'';
    if(!$train_no||!$date){http_response_code(400);echo json_encode(['ok'=>false,'error'=>'Missing train_no/date']);exit;}
    $t5=pad_train_no($train_no); [$ok,$dbDate,$apiDate]=build_dates($date);
    if(!$ok){echo json_encode(['ok'=>false,'error'=>'Bad date']);exit;}

    $cookie=__DIR__.'/../locolink/locolink/GPS/cookies.txt';
    [$ok1,$msg,$stations,$rawAll]=get_stations_from_icms_with_raw($t5,$apiDate,$cookie);
    if(!$ok1){echo json_encode(['ok'=>false,'error'=>$msg]);exit;}

    [$okdb,$msgdb,$m]=db_connect($db_host,$db_user,$db_pass,$db_name);
    if(!$okdb){echo json_encode(['ok'=>false,'error'=>$msgdb]);exit;}

    $seed=fetch_seed_row($m,$t5,$dbDate);
    if(!$seed){echo json_encode(['ok'=>false,'error'=>'No seed']);exit;}

    // Train master for seed and buckets
    $seed_tm_map = fetch_train_master_map($m, [$t5]);
    $seed_tm = $seed_tm_map[pad_train_no($t5)] ?? ['train_name'=>null,'train_sub_type'=>null];

    $currentCode = strtoupper($seed['location']);
    $idx=build_station_index($stations);
    if(!isset($idx[$currentCode])){echo json_encode(['ok'=>false,'error'=>'Current station not in ICMS']);exit;}
    $seedIdx=$idx[$currentCode];

    // Seed location output (seed-only CI lookup)
    $seed_row = fetch_station_row_ci($m, $currentCode);
    if ($seed_row) {
        $seed_location_name = $seed_row['Name'] ?? $currentCode;
        $seed_full_location = ($seed_row['Name'] ?? $currentCode) . ' (' . $currentCode . ')';
    } else {
        $seed_location_name = $currentCode;
        $seed_full_location = $currentCode;
    }

    $seed_location_updated = 'No';
    // Default rejected_location so it's NEVER null
    $seed_rejected_location = $currentCode . ' (ntes)';
    $seed_current_code = $currentCode;

    // Loco (for speed, recvDatetime, supersede)
    $seed_loco_no = get_seed_loco_no($m, $t5, $dbDate);
    $seed_loco_recv_dt  = $seed_loco_no ? get_loco_recvdatetime($m, $seed_loco_no) : null;
    $seed_loco_recv_ago = $seed_loco_recv_dt ? to_minutes_ago($seed_loco_recv_dt) : null;
    $seed_speed = $seed_loco_no ? get_seed_loco_speed_from_rtis($m, $seed_loco_no) : null;

    // RTIS compare + supersede (fresh & loco at/after DB). Also supersede when equal.
    if ($seed_loco_no) {
        $locoCode     = get_loco_station_code($m, $seed_loco_no);
        $fresh_enough = is_recent($seed_loco_recv_dt, 10);

        if ($locoCode && isset($idx[$locoCode])) {
            $locoIdx = $idx[$locoCode];

            // Always set rejected_location per rules (even if equal):
            if ($locoIdx > $seedIdx) {
                // DB behind → reject NTES
                $seed_rejected_location = $currentCode . ' (ntes)';
            } elseif ($locoIdx < $seedIdx) {
                // RTIS behind → reject RTIS
                $seed_rejected_location = $locoCode . ' (usergps)';
            } else {
                // equal → still reject NTES
                $seed_rejected_location = $currentCode . ' (ntes)';
            }

            // Supersede if fresh and loco at/after DB (>= includes equal)
            if ($fresh_enough && $locoIdx >= $seedIdx) {
                $seed_location_updated = 'Yes';

                $loco_row = fetch_station_row_ci($m, $locoCode);
                if ($loco_row) {
                    $seed_location_name = $loco_row['Name'] ?? $locoCode;
                    $seed_full_location = ($loco_row['Name'] ?? $locoCode) . ' (' . $locoCode . ')';
                } else {
                    $seed_location_name = $locoCode;
                    $seed_full_location = $locoCode;
                }

                $seedIdx = $locoIdx;
                $seed_current_code = strtoupper($locoCode);
            }
        } elseif ($locoCode) {
            // RTIS code not in ICMS → mark as rejected RTIS side
            $seed_rejected_location = $locoCode . ' (usergps)';
        }
    }

    // ---------- Enrich ICMS rows & mark is_current at FINAL seedIdx ----------
    $raw = $rawAll; // copy
    $codesForName = array_map(fn($r)=>$r['station'],$raw);
    $nameMap = fetch_station_name_map($m,$codesForName);

    $currentSet = false;
    foreach($raw as &$r){
        $code = strtoupper($r['station'] ?? '');
        $r['station_name'] = $nameMap[$code] ?? null;

        if (!$currentSet && $code !== '' && isset($idx[$code]) && $idx[$code] === $seedIdx) {
            $r['is_current'] = 'Yes';
            $currentSet = true;
        } else {
            $r['is_current'] = 'No';
        }
    } unset($r);

    // Window: 10 before + current + 10 after
    $rawStart=max(0,$seedIdx-10);
    $rawEnd=min(count($raw)-1,$seedIdx+10);
    $rawWindow=array_slice($raw,$rawStart,$rawEnd-$rawStart+1);

    // ---------- Anchor for distance calc ----------
    $anchorIdx = $seedIdx; // use final current (possibly superseded)
    $yesIdxFromWindow = null;
    foreach ($rawWindow as $rw) {
        if (($rw['is_current'] ?? 'No') === 'Yes') {
            $codeYes = strtoupper($rw['station'] ?? '');
            if ($codeYes !== '' && isset($idx[$codeYes])) $yesIdxFromWindow = $idx[$codeYes];
            break;
        }
    }
    if ($yesIdxFromWindow !== null && $yesIdxFromWindow > $anchorIdx) $anchorIdx = $yesIdxFromWindow;

    // ---------- Compute distance_to_next (RAW) and next station ----------
    $distance_to_next_raw = null; // km before any reduction
    $distance_to_next     = null; // km after potential reduction
    $distance_reduced_by  = null; // km reduced since last RTIS sample
    $reduction_elapsed_sec= null; // seconds elapsed since RTIS sample

    $currDist = null;
    $nextStopDist = null;
    $next_station_code = null;
    $next_station_sr   = null;
    $next_station_idx  = null;

    for ($i = 0; $i < count($rawAll); $i++) {
        $code = strtoupper($rawAll[$i]['station'] ?? '');
        if ($code === '') continue;
        if (!isset($idx[$code])) continue;

        $pos = $idx[$code];

        if ($pos === $anchorIdx && $currDist === null) {
            if (isset($rawAll[$i]['distance']) && $rawAll[$i]['distance'] !== null && $rawAll[$i]['distance'] !== '') {
                $currDist = (float)$rawAll[$i]['distance'];
            }
        }

        if ($pos > $anchorIdx) {
            $isWttY = isset($rawAll[$i]['wtt_stop']) && strtoupper((string)$rawAll[$i]['wtt_stop']) === 'Y';
            $hasDist = isset($rawAll[$i]['distance']) && $rawAll[$i]['distance'] !== null && $rawAll[$i]['distance'] !== '';
            if ($isWttY && $hasDist) {
                $nextStopDist     = (float)$rawAll[$i]['distance'];
                $next_station_code= $code;
                $next_station_sr  = $rawAll[$i]['sr'] ?? null;
                $next_station_idx = $pos;
                break;
            }
        }
    }

    if ($currDist !== null && $nextStopDist !== null) {
        $distance_to_next_raw = $nextStopDist - $currDist; // km
        $distance_to_next = $distance_to_next_raw; // default before reduction
    }

    $next_station_name = $next_station_code ? ($nameMap[$next_station_code] ?? null) : null;

    // ---------- Reduce distance_to_next using RTIS (ONLY if superseded) ----------
    if ($seed_location_updated === 'Yes'
        && $distance_to_next_raw !== null
        && $seed_speed !== null
        && $seed_speed > 0
        && $seed_loco_recv_dt) {

        $recvTs = strtotime($seed_loco_recv_dt); // IST
        $nowTs  = time();
        if ($recvTs !== false && $nowTs >= $recvTs) {
            $reduction_elapsed_sec = $nowTs - $recvTs;
            $elapsed_hours = $reduction_elapsed_sec / 3600.0;

            // speed is km/h
            $distance_reduced_by = $seed_speed * $elapsed_hours;

            // apply & clamp
            $distance_to_next = max(0.0, $distance_to_next_raw - $distance_reduced_by);

            // round for neatness
            $distance_to_next      = round($distance_to_next, 2);
            $distance_reduced_by   = round($distance_reduced_by, 2);
            $distance_to_next_raw  = round($distance_to_next_raw, 2);
        }
    }

    // ---------- Buckets ----------
    $aheadCodes=array_slice($stations,$seedIdx+1,10);
    $behindCodes=array_slice(array_reverse(array_slice($stations,0,$seedIdx)),0,10);
    $aheadSet=array_change_key_case(array_flip($aheadCodes),CASE_UPPER);
    $behindSet=array_change_key_case(array_flip($behindCodes),CASE_UPPER);

    $cands=fetch_trains_in_locations($m,array_merge($aheadCodes,$behindCodes),$t5);

    $ahead=$behind=$cross=[];
    foreach($cands as$r){
        $b=classify_train($r,$aheadSet,$behindSet,$idx,$seedIdx);
        if($b==='ahead')$ahead[]=$r; elseif($b==='behind')$behind[]=$r; else $cross[]=$r;
    }

    $cmp=cmp_bucket($idx,$seedIdx);
    usort($ahead,$cmp); usort($behind,$cmp); usort($cross,$cmp);

    $allNos = [];
    foreach ([$ahead,$behind,$cross] as $bucket) {
        foreach ($bucket as $row) {
            if (!empty($row['train_no'])) $allNos[] = $row['train_no'];
        }
    }
    $tm_map = fetch_train_master_map($m, $allNos);
    $ahead  = enrich_rows_with_master($ahead,  $tm_map);
    $behind = enrich_rows_with_master($behind, $tm_map);
    $cross  = enrich_rows_with_master($cross,  $tm_map);

    $locCodes = [$seed_current_code];
    foreach ([$ahead,$behind,$cross] as $bucket) {
        foreach ($bucket as $row) {
            if (!empty($row['location'])) $locCodes[] = $row['location'];
        }
    }
    $locNameMap = fetch_station_name_map($m, $locCodes);

    $ahead  = apply_full_location($ahead,  $locNameMap);
    $behind = apply_full_location($behind, $locNameMap);
    $cross  = apply_full_location($cross,  $locNameMap);

    $ahead  = format_rows_for_output($ahead);
    $behind = format_rows_for_output($behind);
    $cross  = format_rows_for_output($cross);

    // ---------- Build full_route (entire ICMS path with distances & WTT stop) ----------
    $codesForNameAll = array_map(fn($r) => strtoupper($r['station'] ?? ''), $rawAll);
    $codesForNameAll = array_values(array_unique(array_filter($codesForNameAll)));
    $fullNameMap = fetch_station_name_map($m, $codesForNameAll);

    $full_route = [];
    foreach ($rawAll as $rr) {
        $code = strtoupper($rr['station'] ?? '');
        if ($code === '') continue;
        $full_route[] = [
            'sr'            => isset($rr['sr']) ? (int)$rr['sr'] : null,
            'station'       => $code,
            'station_name'  => $fullNameMap[$code] ?? null,
            'distance'      => isset($rr['distance']) && $rr['distance'] !== '' && $rr['distance'] !== null ? (float)$rr['distance'] : null,
            'wtt_stop'      => $rr['wtt_stop'] ?? null,
        ];
    }

    $m->close();
    echo json_encode([
        'ok'=>true,
        'api1'=>[
            'ok'=>true,
            'train_no'=>$t5,
            'api_date'=>$apiDate,
            'raw'=>$rawWindow
        ],
        'seed'=>[
            'train_no'=>$t5,
            'db_date'=>$dbDate,
            'api_date'=>$apiDate,
            'location'=>$seed_location_name,
            'full_location'=>$seed_full_location,
            'current_code'=>$seed_current_code,
            'index'=>$seedIdx,
            'train_name'=>$seed_tm['train_name'] ?? null,
            'train_sub_type'=>$seed_tm['train_sub_type'] ?? null,
            'location_updated'=>$seed_location_updated,
            'rejected_location'=>$seed_rejected_location,

            // Next stop flags
            'next_station'          => $next_station_code,
            'next_station_name'     => $next_station_name,

            // Distances
            'distance_to_next_raw'  => $distance_to_next_raw,
            'distance_to_next'      => $distance_to_next,
            'distance_reduced_by'   => $distance_reduced_by,
            'reduction_elapsed_sec' => $reduction_elapsed_sec,

            // Optional debug
            'anchor_icms_idx'       => $anchorIdx,
            'current_distance'      => $currDist,
            'next_station_sr'       => $next_station_sr,
            'next_station_icms_idx' => $next_station_idx,

            // Loco fields
            'loco_no'               => $seed_loco_no,
            'speed'                 => $seed_speed,
            'loco_recvdatetime'     => $seed_loco_recv_dt,
            'loco_recv_ago'         => $seed_loco_recv_ago
        ],
        'crossings'=>$cross,
        'same_major'=>['ahead'=>$ahead,'behind'=>$behind],
        'full_route'=>$full_route
    ],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);

}catch(Throwable$e){echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);}
