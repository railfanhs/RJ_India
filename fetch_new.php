<?php

declare(strict_types=1);
ini_set('display_errors','0');
ini_set('memory_limit','-1');
ini_set('max_execution_time','0');

header('Content-Type: application/json; charset=utf-8');

$DEBUG = isset($_GET['debug']) && $_GET['debug'] === '1';

function jfail(string $msg, ?string $detail=null, int $code=500, bool $debug=false): void {
  http_response_code($code);
  $out = ['success'=>false,'error'=>$msg];
  if ($debug && $detail) $out['detail'] = $detail;
  echo json_encode($out, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  exit;
}
set_exception_handler(function(Throwable $e) use ($DEBUG){ jfail('Unhandled exception', $e->getMessage(), 500, $DEBUG); });
register_shutdown_function(function() use ($DEBUG){
  $e = error_get_last();
  if ($e && in_array($e['type'], [E_ERROR,E_PARSE,E_CORE_ERROR,E_COMPILE_ERROR], true)) {
    jfail('Fatal error', $e['message'], 500, $DEBUG);
  }
});

// ---------- DB CONFIG ----------
$DB_HOSTS = ['srv1648.hstgr.io','localhost','127.0.0.1'];
$DB_NAME  = 'u975532886_newsportal';
$DB_USER  = 'u975532886_newsportal';
$DB_PASS  = 'Newsportal@123';

// ---------- Cache config ----------
$CACHE_DIR  = __DIR__ . '/cache';
$TM_CACHE   = $CACHE_DIR . '/train_master.json';
const TM_CACHE_VERSION = 3;
$tmTTL      = isset($_GET['tm_ttl']) && is_numeric($_GET['tm_ttl']) ? max(60, (int)$_GET['tm_ttl']) : 86400;

// ---------- Helpers ----------
function norm_train_no(?string $r): ?string {
  if ($r===null) return null;
  $d = preg_replace('/\D+/', '', $r);
  if ($d==='' || strlen($d)<4) return null;
  return str_pad(substr($d,0,5), 5, '0', STR_PAD_LEFT);
}
function unpad_train($t5): string { $t5=(string)$t5; $u=ltrim($t5,'0'); return $u===''?'0':$u; }
function age_minutes(?string $ts): int {
  if (!$ts) return PHP_INT_MAX;
  try { $dt = new DateTimeImmutable($ts, new DateTimeZone('Asia/Kolkata')); } catch(Throwable $e) { return PHP_INT_MAX; }
  $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata'));
  return (int)floor(max(0, $now->getTimestamp()-$dt->getTimestamp())/60);
}
function human_age(?string $ts): ?string {
  $m = age_minutes($ts);
  if ($m === PHP_INT_MAX) return null;
  return ($m<=3)?'just now':($m.' min ago');
}
function tweak_speed_value($v): ?string {
  if ($v === null || $v === '') return null;
  $num = is_numeric($v) ? (float)$v : (float)preg_replace('/[^\d.]+/', '', (string)$v);
  return number_format($num, 2, '.', '');
}
$EVENT_MAP = [
  'L'=>'Passing','D'=>'Departure','A'=>'Arrival','H'=>'Entering','R'=>'Run-through',
  'SI'=>'Shed In','SO'=>'Shed Out','PG'=>'P to G','GP'=>'G to P','DP'=>'Departed','AT'=>'Attached'
];
function chunked_in(array $vals, int $size=800): array {
  $out=[]; $buf=[];
  foreach ($vals as $v) { $buf[]=$v; if (count($buf)>=$size){ $out[]=$buf; $buf=[]; } }
  if ($buf) $out[]=$buf;
  return $out;
}
function qlist(PDO $pdo, array $vals): string {
  if (!$vals) return "''";
  $q=[]; foreach ($vals as $v) { $q[] = $pdo->quote((string)$v); }
  return implode(',', $q);
}
function get_ci(array $row, array $keys): ?string {
  foreach ($keys as $k) {
    if (array_key_exists($k, $row) && $row[$k] !== null && $row[$k] !== '') return (string)$row[$k];
    $lk = strtolower($k); if (array_key_exists($lk, $row) && $row[$lk] !== null && $row[$lk] !== '') return (string)$row[$lk];
    $uk = strtoupper($k); if (array_key_exists($uk, $row) && $row[$uk] !== null && $row[$uk] !== '') return (string)$row[$uk];
  }
  return null;
}
function to_ymd(?string $raw): ?string {
  if ($raw===null) return null;
  $raw = trim((string)$raw);
  if ($raw==='') return null;
  $formats = [
    'Y-m-d','Y/m/d','d-m-Y','d/m/Y','d-M-y','d-M-Y','d M y','d M Y',
    'M d, Y','d-m-y','d/m/y','Y.m.d'
  ];
  foreach ($formats as $fmt) {
    $dt = DateTime::createFromFormat($fmt, $raw);
    $errs = DateTime::getLastErrors();
    $ok = $dt && is_array($errs) && (($errs['warning_count'] ?? 0)===0) && (($errs['error_count'] ?? 0)===0);
    if ($ok) return $dt->format('Y-m-d');
  }
  $ts = strtotime($raw);
  return $ts!==false ? date('Y-m-d', $ts) : null;
}
function to_dd_mmm_yy(?string $raw): ?string {
  if ($raw===null || $raw==='') return null;
  $ymd = to_ymd($raw);
  if (!$ymd) return null;
  $dt = DateTime::createFromFormat('Y-m-d', $ymd);
  return $dt ? $dt->format('d M y') : null;
}
function haversine_km(float $lat1, float $lon1, float $lat2, float $lon2): float {
  $R = 6371.0; // km
  $dLat = deg2rad($lat2 - $lat1);
  $dLon = deg2rad($lon2 - $lon1);
  $a = sin($dLat/2)**2 + cos(deg2rad($lat1))*cos(deg2rad($lat2))*sin($dLon/2)**2;
  $c = 2 * atan2(sqrt($a), sqrt(1-$a));
  return $R * $c;
}

// ---------- Connect ----------
$pdo=null; $lastErr=null;
foreach ($DB_HOSTS as $h) {
  try {
    $pdo = new PDO("mysql:host=$h;dbname=$DB_NAME;charset=utf8mb4",$DB_USER,$DB_PASS,[
      PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC
    ]);
    break;
  } catch (Throwable $e) { $lastErr=$e->getMessage(); }
}
if (!$pdo) jfail('DB connection failed', $lastErr, 500, $DEBUG);

// ---------- Input ----------
$limit=null;
if (isset($_GET['limit']) && is_numeric($_GET['limit'])) $limit=max(1,(int)$_GET['limit']);

// Guardrail threshold (km) — default 25, override with ?wrong_loco_km=NN
$wrongLocoKm = isset($_GET['wrong_loco_km']) && is_numeric($_GET['wrong_loco_km'])
  ? max(1.0, (float)$_GET['wrong_loco_km'])
  : 25.0;

// ---------- loco_current_position (base data) ----------
$sql="SELECT train_no,start_date,loco_no,type,base_shed,owning_rly FROM loco_current_position WHERE train_no IS NOT NULL AND train_no <> ''".($limit ? " LIMIT {$limit}" : "");
$lcpRows = $pdo->query($sql)->fetchAll();
if (!$lcpRows) { echo json_encode(['success'=>true,'total'=>0,'data'=>[]], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }

// Normalize trains/dates + build LCP pair map for later lookup
$trainPadded=[]; $trainUnp=[]; $locoSet=[];
$lcpByPair = []; // key: "t5|ymd" and "tu|ymd"
$datesSet = [];
foreach ($lcpRows as $r) {
  $t5 = norm_train_no($r['train_no']); if (!$t5) continue;
  $tu = unpad_train($t5);
  $ymd = to_ymd((string)$r['start_date']);
  if ($ymd) {
    $lcpByPair[$t5.'|'.$ymd] = $r + ['t5'=>$t5,'tu'=>$tu,'ymd'=>$ymd];
    $lcpByPair[$tu.'|'.$ymd] = $r + ['t5'=>$t5,'tu'=>$tu,'ymd'=>$ymd];
    $datesSet[$ymd] = true;
  }
  $trainPadded[$t5]=true; $trainUnp[$tu]=true;
  $loco = trim((string)$r['loco_no']); if ($loco!=='') $locoSet[$loco]=true;
}
$trainPadded = array_map('strval', array_keys($trainPadded));
$trainUnp    = array_map('strval', array_keys($trainUnp));
$locos       = array_keys($locoSet);

// ---------- Train Master cache ----------
$tmMap = [];
$needRebuild = true;
if (is_file($TM_CACHE) && (time()-filemtime($TM_CACHE) < $tmTTL)) {
  $json = @file_get_contents($TM_CACHE);
  $raw  = @json_decode($json, true);
  if (is_array($raw)) {
    $ver = $raw['_meta']['version'] ?? 0;
    $tmMap = $raw['data'] ?? $raw;
    $sample = reset($tmMap) ?: null;
    $hasFields = $sample && isset($sample['TRAIN_NAME']) &&
                 (isset($sample['TRAIN_SUB_TYPE']) || isset($sample['TRAIN_SUBTYPE'])) &&
                 (isset($sample['SRC_CODE']) || isset($sample['TRAIN_SRC'])) &&
                 (isset($sample['DST_CODE']) || isset($sample['TRAIN_DSTN']));
    $needRebuild = !($ver === TM_CACHE_VERSION && $hasFields);
  }
}
if ($needRebuild) {
  try {
    $rows = $pdo->query("SELECT * FROM train_master")->fetchAll();
    $map = [];
    foreach ($rows as $row) {
      $num = (string)(get_ci($row, ['TRAIN_NUMBER','train_number','Train_Number']) ?? '');
      if ($num==='') continue;
      $unp = ltrim($num,'0');

      $train_name     = get_ci($row, ['TRAIN_NAME','train_name']);
      $train_sub_type = get_ci($row, ['TRAIN_SUB_TYPE','TRAIN_SUBTYPE','train_sub_type','sub_type','train_subtype']);
      $src_code       = strtoupper(trim((string)(get_ci($row, ['TRAIN_SRC','train_src']) ?? '')));
      $dst_code       = strtoupper(trim((string)(get_ci($row, ['TRAIN_DSTN','train_dstn','TRAIN_DEST','train_dest']) ?? '')));

      $entry = [
        'TRAIN_NAME'     => $train_name,
        'TRAIN_SUB_TYPE' => $train_sub_type,
        'SRC_CODE'       => $src_code,
        'DST_CODE'       => $dst_code,
      ];
      $map[$num] = $entry;
      $map[$unp] = $entry;
    }
    if (!is_dir($CACHE_DIR)) @mkdir($CACHE_DIR, 0777, true);
    $toSave = ['_meta'=>['version'=>TM_CACHE_VERSION,'generated_at'=>date('c')],'data'=>$map];
    @file_put_contents($TM_CACHE, json_encode($toSave, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
    $tmMap = $map;
  } catch (Throwable $e) {
    jfail('Train master cache build failed', $e->getMessage(), 500, $DEBUG);
  }
}

// ---------- RTIS latest per loco ----------
$rtisMap = []; $stnCodes = [];
if ($locos) {
  foreach (chunked_in($locos,800) as $chunk) {
    $in = qlist($pdo,$chunk);
    $q = "SELECT r.* FROM rtis_loco_data r
          JOIN (SELECT locoNumber, MAX(recvDatetime) max_recv FROM rtis_loco_data
                WHERE locoNumber IN ($in) GROUP BY locoNumber) m
          ON m.locoNumber=r.locoNumber AND m.max_recv=r.recvDatetime";
    foreach ($pdo->query($q) as $row) {
      if (age_minutes($row['recvDatetime'] ?? null) > 50) continue;
      if (isset($row['speed'])) $row['speed']=tweak_speed_value($row['speed']);
      $rtisMap[(string)$row['locoNumber']]=$row;
      if (!empty($row['locoStationCode'])) $stnCodes[strtoupper(trim($row['locoStationCode']))]=true;
    }
  }
}

// Also include station codes referenced by TM (SRC/DST)
foreach ($trainPadded as $t5){
  $tm=$tmMap[$t5]??($tmMap[unpad_train($t5)]??null);
  if(!$tm) continue;
  if(!empty($tm['SRC_CODE'])) $stnCodes[$tm['SRC_CODE']]=true;
  if(!empty($tm['DST_CODE'])) $stnCodes[$tm['DST_CODE']]=true;
}

// ---------- Station names + GEO (first pass, may be extended after TRD load) ----------
$stnMapName=[];  // CODE -> Name
$stnMapGeo=[];   // CODE -> ['lat'=>..., 'lon'=>...]
if($stnCodes){
  $codes=array_keys($stnCodes);
  foreach(chunked_in($codes,800) as $chunk){
    $in=qlist($pdo,$chunk);
    $loaded=false;
    try {
      $q="SELECT * FROM all_stn WHERE UPPER(Code) IN ($in)";
      foreach($pdo->query($q) as $row){
        $code = strtoupper(trim((string)(get_ci($row, ['Code','code']) ?? '')));
        if ($code==='') continue;
        $name = (string)(get_ci($row, ['Name','name']) ?? '');
        $lat  = get_ci($row, ['Latitude','LATITUDE','Lat','lat']);
        $lon  = get_ci($row, ['Longitude','LONGITUDE','Lon','lon']);
        if ($name!=='') $stnMapName[$code] = $name;
        if ($lat!==null || $lon!==null) $stnMapGeo[$code] = ['lat'=>$lat!==null?(float)$lat:null, 'lon'=>$lon!==null?(float)$lon:null];
      }
      $loaded = true;
    } catch(Throwable $e){}
    if(!$loaded){
      $q="SELECT * FROM all_stn WHERE UPPER(code) IN ($in)";
      foreach($pdo->query($q) as $row){
        $code = strtoupper(trim((string)(get_ci($row, ['Code','code']) ?? '')));
        if ($code==='') continue;
        $name = (string)(get_ci($row, ['Name','name']) ?? '');
        $lat  = get_ci($row, ['Latitude','LATITUDE','Lat','lat']);
        $lon  = get_ci($row, ['Longitude','LONGITUDE','Lon','lon']);
        if ($name!=='') $stnMapName[$code] = $name;
        if ($lat!==null || $lon!==null) $stnMapGeo[$code] = ['lat'=>$lat!==null?(float)$lat:null, 'lon'=>$lon!==null?(float)$lon:null];
      }
    }
  }
}

// ========================
// PRELOAD TRD pairs + location + major_section (for filtering, guardrail, & direction)
// ========================
$trdPairs   = [];     // keys both padded and unpadded: "$t5|$ymd" and "$tu|$ymd"
$trdLocByPair = [];   // "$t5|$ymd" -> LOCATION CODE
$trdMSByPair  = [];   // "$t5|$ymd" -> MAJOR_SECTION
$trdLocCodes  = [];   // set of LOCATION codes seen in TRD

try {
  $rs = $pdo->query("SELECT train_no, start_date, location, major_section FROM train_running_data");
  foreach ($rs as $row) {
    $t5  = norm_train_no((string)($row['train_no'] ?? get_ci($row,['TRAIN_NO','Train_no'])));
    $ymd = to_ymd((string)($row['start_date'] ?? get_ci($row,['START_DATE','Start_date'])));
    $loc = get_ci($row, ['location','Location','LOC','loc']);
    $ms  = get_ci($row, ['major_section','Major_section','MAJOR_SECTION','majorSection']);
    if ($t5 && $ymd) {
      $tu = unpad_train($t5);
      $k1 = $t5.'|'.$ymd; $k2 = $tu.'|'.$ymd;
      $trdPairs[$k1] = true; $trdPairs[$k2] = true;
      if ($loc!==null && $loc!=='') {
        $loc = strtoupper(trim($loc));
        $trdLocByPair[$k1] = $loc; $trdLocByPair[$k2] = $loc;
        $trdLocCodes[$loc] = true;
      }
      if ($ms!==null && $ms!=='') {
        $trdMSByPair[$k1] = $ms; $trdMSByPair[$k2] = $ms;
      }
    }
  }
} catch (Throwable $e) {
  jfail('Failed to load train_running_data set', $e->getMessage(), 500, $DEBUG);
}

// Ensure station maps include TRD location codes for guardrail distance calc
$extraCodes = array_diff(array_keys($trdLocCodes), array_keys($stnMapName));
if ($extraCodes) {
  foreach (chunked_in($extraCodes,800) as $chunk) {
    $in=qlist($pdo,$chunk);
    $loaded=false;
    try {
      $q="SELECT * FROM all_stn WHERE UPPER(Code) IN ($in)";
      foreach($pdo->query($q) as $row){
        $code = strtoupper(trim((string)(get_ci($row, ['Code','code']) ?? '')));
        if ($code==='') continue;
        $name = (string)(get_ci($row, ['Name','name']) ?? '');
        $lat  = get_ci($row, ['Latitude','LATITUDE','Lat','lat']);
        $lon  = get_ci($row, ['Longitude','LONGITUDE','Lon','lon']);
        if ($name!=='') $stnMapName[$code] = $name;
        if ($lat!==null || $lon!==null) $stnMapGeo[$code] = ['lat'=>$lat!==null?(float)$lat:null, 'lon'=>$lon!==null?(float)$lon:null];
      }
      $loaded = true;
    } catch(Throwable $e){}
    if(!$loaded){
      $q="SELECT * FROM all_stn WHERE UPPER(code) IN ($in)";
      foreach($pdo->query($q) as $row){
        $code = strtoupper(trim((string)(get_ci($row, ['Code','code']) ?? '')));
        if ($code==='') continue;
        $name = (string)(get_ci($row, ['Name','name']) ?? '');
        $lat  = get_ci($row, ['Latitude','LATITUDE','Lat','lat']);
        $lon  = get_ci($row, ['Longitude','LONGITUDE','Lon','lon']);
        if ($name!=='') $stnMapName[$code] = $name;
        if ($lat!==null || $lon!==null) $stnMapGeo[$code] = ['lat'=>$lat!==null?(float)$lat:null, 'lon'=>$lon!==null?(float)$lon:null];
      }
    }
  }
}

// ---------- Existing output (FILTERED by TRD presence) ----------
$out=[];
$presentKeySet = [];

// holders for section-based logic
$prevByPair = [];      // "$t5|$ymd" -> ['prev_lat'=>..., 'prev_lan'=>...]
$sectionPrevGeo = [];  // major_section -> ['prev_lat'=>..., 'prev_lan'=>...] (fallback template)
$sectionDeltaSum = []; // major_section -> ['dlat'=>sum, 'dlon'=>sum, 'n'=>count] (for mean direction)

foreach($lcpRows as $lcp){
  $t5=norm_train_no($lcp['train_no']); if(!$t5) continue;
  $tu=unpad_train($t5);
  $loco=trim((string)$lcp['loco_no']);
  $r=$rtisMap[$loco]??null;
  if(!$r) continue;

  $lat=$r['latitude']??($r['lat']??null);
  $lon=$r['longitude']??($r['lon']??null);
  if($lat===null && $lon===null) continue;

  $ymd = to_ymd((string)$lcp['start_date']); if (!$ymd) continue;

  // include this LCP row ONLY if it's present in TRD
  if (!isset($trdPairs[$t5.'|'.$ymd]) && !isset($trdPairs[$tu.'|'.$ymd])) {
    continue;
  }

  $recv=human_age($r['recvDatetime']??null);
  $evtRaw=$r['eventTypeFlag']??($r['Eventtypeflag']??null);
  $evtLabel=$evtRaw?($EVENT_MAP[strtoupper(trim((string)$evtRaw))]??$evtRaw):null;
  $speed=$r['speed']??($r['Speed']??null);
  $prev_lat=$r['prev_lat']??null;
  $prev_lan=$r['prev_lan']??($r['prev_lon']??null);

  $tm=$tmMap[$t5]??($tmMap[$tu]??null);
  $trainName=$tm['TRAIN_NAME']??null;
  $trainType=$tm['TRAIN_SUB_TYPE']??($tm['TRAIN_SUBTYPE']??null);

  $srcCode=$tm['SRC_CODE']??null;
  $dstCode=$tm['DST_CODE']??null;
  $srcName=$srcCode?($stnMapName[$srcCode]??null):null;
  $dstName=$dstCode?($stnMapName[$dstCode]??null):null;

  // Station name (pretty) + raw code (Loco_og)
  $stnName = null;
  $locoOg  = null; // NEW: raw/unconverted code
  if(!empty($r['locoStationCode'])) {
    $code    = strtoupper(trim((string)$r['locoStationCode']));
    $stnName = $stnMapName[$code] ?? 'Unknown';
    $locoOg  = $code; // keep raw code
  }

  // Guardrail: override if RTIS too far from TRD.location (> $wrongLocoKm km)
  $wrongLocoFlag = null;
  $pairKey1 = $t5.'|'.$ymd; $pairKey2 = $tu.'|'.$ymd;
  $locCode = $trdLocByPair[$pairKey1] ?? $trdLocByPair[$pairKey2] ?? null;
  if ($locCode && isset($stnMapGeo[$locCode]) && $lat!==null && $lon!==null) {
    $sGeo = $stnMapGeo[$locCode];
    if ($sGeo && $sGeo['lat']!==null && $sGeo['lon']!==null) {
      $dist = haversine_km((float)$lat, (float)$lon, (float)$sGeo['lat'], (float)$sGeo['lon']);
      if ($dist > $wrongLocoKm) {
        $lat = (float)$sGeo['lat'];
        $lon = (float)$sGeo['lon'];
        $wrongLocoFlag = 'yes';
      }
    }
  }

  // mark present + remember prev coords for this pair (to propagate by section)
  $presentKeySet[$pairKey1]=true; $presentKeySet[$pairKey2]=true;
  if ($prev_lat !== null || $prev_lan !== null) {
    $pv = ['prev_lat'=>$prev_lat, 'prev_lan'=>$prev_lan];
    $prevByPair[$pairKey1] = $pv;
    $prevByPair[$pairKey2] = $pv;
  }

  // Bind to major_section and collect displacement vectors for MEAN direction
  $ms = $trdMSByPair[$pairKey1] ?? $trdMSByPair[$pairKey2] ?? null;
  if ($ms && $lat!==null && $lon!==null && $prev_lat!==null && $prev_lan!==null) {
    if (!isset($sectionDeltaSum[$ms])) $sectionDeltaSum[$ms] = ['dlat'=>0.0,'dlon'=>0.0,'n'=>0];
    $sectionDeltaSum[$ms]['dlat'] += ((float)$lat - (float)$prev_lat);
    $sectionDeltaSum[$ms]['dlon'] += ((float)$lon - (float)$prev_lan);
    $sectionDeltaSum[$ms]['n']++;
    // also store a fallback template prev (first seen) for this section
    if (!isset($sectionPrevGeo[$ms])) $sectionPrevGeo[$ms] = ['prev_lat'=>$prev_lat, 'prev_lan'=>$prev_lan];
  }

  $row = [
    'Train_no'=>$t5,
    'Start_date'=>(string)$lcp['start_date'],
    'LocoNumber'=>$loco,
    'Type'=>$lcp['type']??null,
    'Base_shed'=>$lcp['base_shed']??null,
    'Owning_rly'=>$lcp['owning_rly']??null,
    'TRAIN_NAME'=>$trainName,
    'TRAIN_SUB_TYPE'=>$trainType,
    'Source'=>$srcName,
    'Destination'=>$dstName,
    'latitude'=>$lat,
    'longitude'=>$lon,
    'prev_lat'=>$prev_lat,
    'prev_lan'=>$prev_lan,
    'RecvDatetime'=>$recv,
    'Eventtypeflag'=>$evtLabel,
    'Speed'=>$speed,
    'Locostationname'=>$stnName,
    'Loco_og'=>$locoOg // NEW
  ];
  if ($wrongLocoFlag==='yes') {
    $row['wrong loco'] = 'yes';
  }
  $out[] = $row;
}

// ========================
// APPEND **ALL** TRD ROWS
// ========================

// 1) Get all distinct start_date values from TRD
$distinctDates = [];
try {
  $rs = $pdo->query("SELECT DISTINCT start_date FROM train_running_data");
  foreach ($rs as $row) {
    $d = to_ymd((string)(get_ci($row, ['start_date','START_DATE']) ?? ''));
    if ($d) $distinctDates[$d] = true;
  }
} catch (Throwable $e) {
  jfail('Failed to read train_running_data dates', $e->getMessage(), 500, $DEBUG);
}

$allTrdRows = [];
$allDates = array_keys($distinctDates);

// 2) Pull all TRD rows by date chunks; collect TRD location codes as well
foreach (chunked_in($allDates, 800) as $dateChunk) {
  $inDates = qlist($pdo, $dateChunk);
  $qr = "SELECT * FROM train_running_data WHERE start_date IN ($inDates)";
  foreach ($pdo->query($qr) as $row) {
    $allTrdRows[] = $row;
    $locCode = get_ci($row, ['location','Location','LOC','loc']);
    if ($locCode !== null && $locCode !== '') {
      $stnCodes[strtoupper(trim($locCode))] = true;
    }
  }
}

// 2.5) Build fallback sectionPrevGeo from pairs we already have prev coords for
foreach ($allTrdRows as $trdRow) {
  $rowTrainRaw = (string)(get_ci($trdRow, ['train_no','Train_no','TRAIN_NO']) ?? '');
  $t5  = norm_train_no($rowTrainRaw); if (!$t5) continue;
  $tu  = unpad_train($t5);
  $ymd = to_ymd((string)(get_ci($trdRow, ['start_date','Start_date','START_DATE']) ?? '')); if (!$ymd) continue;

  $ms  = get_ci($trdRow, ['major_section','Major_section','MAJOR_SECTION','majorSection']);
  if ($ms===null || $ms==='') continue;

  $k1 = $t5.'|'.$ymd; $k2 = $tu.'|'.$ymd;
  $pv = $prevByPair[$k1] ?? $prevByPair[$k2] ?? null;
  if ($pv && ($pv['prev_lat'] !== null || $pv['prev_lan'] !== null)) {
    if (!isset($sectionPrevGeo[$ms])) $sectionPrevGeo[$ms] = $pv;
  }
}

// 3) Ensure station names+geo include any new TRD location codes (second pass)
if (!empty($stnCodes)) {
  $codesNeeded = array_diff(array_keys($stnCodes), array_keys($stnMapName));
  if ($codesNeeded) {
    foreach (chunked_in($codesNeeded, 800) as $chunk) {
      $in=qlist($pdo,$chunk);
      $loaded=false;
      try {
        $q="SELECT * FROM all_stn WHERE UPPER(Code) IN ($in)";
        foreach($pdo->query($q) as $row){
          $code = strtoupper(trim((string)(get_ci($row, ['Code','code']) ?? '')));
          if ($code==='') continue;
          $name = (string)(get_ci($row, ['Name','name']) ?? '');
          $lat  = get_ci($row, ['Latitude','LATITUDE','Lat','lat']);
          $lon  = get_ci($row, ['Longitude','LONGITUDE','Lon','lon']);
          if ($name!=='') $stnMapName[$code] = $name;
          if ($lat!==null || $lon!==null) $stnMapGeo[$code] = ['lat'=>$lat!==null?(float)$lat:null, 'lon'=>$lon!==null?(float)$lon:null];
        }
        $loaded = true;
      } catch(Throwable $e){}
      if(!$loaded){
        $q="SELECT * FROM all_stn WHERE UPPER(code) IN ($in)";
        foreach($pdo->query($q) as $row){
          $code = strtoupper(trim((string)(get_ci($row, ['Code','code']) ?? '')));
          if ($code==='') continue;
          $name = (string)(get_ci($row, ['Name','name']) ?? '');
          $lat  = get_ci($row, ['Latitude','LATITUDE','Lat','lat']);
          $lon  = get_ci($row, ['Longitude','LONGITUDE','Lon','lon']);
          if ($name!=='') $stnMapName[$code] = $name;
          if ($lat!==null || $lon!==null) $stnMapGeo[$code] = ['lat'=>$lat!==null?(float)$lat:null, 'lon'=>$lon!==null?(float)$lon:null];
        }
      }
    }
  }
}

// 4) Append TRD pairs not already present in existing output
foreach ($allTrdRows as $trd) {
  $rowTrainRaw = (string)(get_ci($trd, ['train_no','Train_no','TRAIN_NO']) ?? '');
  $t5 = norm_train_no($rowTrainRaw);
  if (!$t5) continue;
  $tu = unpad_train($t5);
  $ymd = to_ymd((string)(get_ci($trd, ['start_date','Start_date','START_DATE']) ?? ''));
  if (!$ymd) continue;

  $k1 = $t5.'|'.$ymd; $k2 = $tu.'|'.$ymd;
  if (isset($presentKeySet[$k1]) || isset($presentKeySet[$k2])) continue; // skip duplicates

  // LCP enrichment (if available)
  $lcpRow = $lcpByPair[$k1] ?? $lcpByPair[$k2] ?? null;

  // train_master metadata
  $tm=$tmMap[$t5]??($tmMap[$tu]??null);
  $trainName=$tm['TRAIN_NAME']??null;
  $trainType=$tm['TRAIN_SUB_TYPE']??($tm['TRAIN_SUBTYPE']??null);

  $srcCode=$tm['SRC_CODE']??null;
  $dstCode=$tm['DST_CODE']??null;
  $srcName=$srcCode?($stnMapName[$srcCode]??null):null;
  $dstName=$dstCode?($stnMapName[$dstCode]??null):null;

  // TRD fields (defensive)
  $trd_loc   = get_ci($trd, ['location','Location','LOC','loc']);
  $trd_time  = get_ci($trd, ['actual_time','Actual_time','actualTime','ACTUAL_TIME','time','Time']); // RecvDatetime source
  $trd_stat  = get_ci($trd, ['status','Status','STATUS']);
  $trd_ms    = get_ci($trd, ['major_section','Major_section','MAJOR_SECTION','majorSection']);

  // Pretty name + raw code for TRD rows
  $locoOg  = $trd_loc ? strtoupper(trim($trd_loc)) : null; // NEW: raw/unconverted code
  $locName = $trd_loc ? ($stnMapName[$locoOg] ?? 'Unknown') : null;
  $recv    = human_age($trd_time);

  // Backfill latitude/longitude from all_stn using TRD.location
  $lat = null; $lon = null;
  if ($trd_loc) {
    $code = strtoupper(trim($trd_loc));
    if (isset($stnMapGeo[$code])) {
      $lat = $stnMapGeo[$code]['lat'];
      $lon = $stnMapGeo[$code]['lon'];
    }
  }

  // prev coords for TRD-only:
  // Prefer MEAN direction from section displacements if available; else fallback template prev coords
  $prev_lat_v = null; $prev_lan_v = null;
  $usedSynthPrev = false;
  if ($trd_ms && $lat!==null && $lon!==null && isset($sectionDeltaSum[$trd_ms]) && ($sectionDeltaSum[$trd_ms]['n'] ?? 0) > 0) {
    $mean_dlat = $sectionDeltaSum[$trd_ms]['dlat'] / $sectionDeltaSum[$trd_ms]['n'];
    $mean_dlon = $sectionDeltaSum[$trd_ms]['dlon'] / $sectionDeltaSum[$trd_ms]['n'];
    $prev_lat_v = (float)$lat - (float)$mean_dlat;
    $prev_lan_v = (float)$lon - (float)$mean_dlon;
    $usedSynthPrev = true;
  } elseif ($trd_ms && isset($sectionPrevGeo[$trd_ms])) {
    $prev_lat_v = $sectionPrevGeo[$trd_ms]['prev_lat'] ?? null;
    $prev_lan_v = $sectionPrevGeo[$trd_ms]['prev_lan'] ?? null;
    if ($prev_lat_v !== null || $prev_lan_v !== null) $usedSynthPrev = true;
  }

  $row = [
    'Train_no'        => $t5,
    'Start_date'      => to_dd_mmm_yy((string)(get_ci($trd, ['start_date','Start_date','START_DATE']) ?? '')),
    'LocoNumber'      => $lcpRow['loco_no']     ?? null,
    'Type'            => $lcpRow['type']        ?? null,
    'Base_shed'       => $lcpRow['base_shed']   ?? null,
    'Owning_rly'      => $lcpRow['owning_rly']  ?? null,
    'TRAIN_NAME'      => $trainName,
    'TRAIN_SUB_TYPE'  => $trainType,
    'Source'          => $srcName,
    'Destination'     => $dstName,
    'latitude'        => $lat,
    'longitude'       => $lon,
    'prev_lat'        => $prev_lat_v,   // derived from mean direction or template
    'prev_lan'        => $prev_lan_v,   // derived from mean direction or template
    'RecvDatetime'    => $recv,          // from TRD actual_time
    'Eventtypeflag'   => $trd_stat,      // from TRD status
    'Speed'           => 'NA',
    'Locostationname' => $locName,
    'Loco_og'         => $locoOg        // NEW
  ];

  // Mark TRD-only rows where prev_* were synthesized by us
  if ($usedSynthPrev) {
    $row['Non-gps'] = 'Yes';
  }

  $out[] = $row;

  $presentKeySet[$k1]=true; $presentKeySet[$k2]=true;
}

echo json_encode(['success'=>true,'total'=>count($out),'data'=>$out], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
