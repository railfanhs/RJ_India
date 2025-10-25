<?php

declare(strict_types=1);
ini_set('display_errors','0');
header('Content-Type: application/json; charset=utf-8');

/* DB CONFIG */
$db_host = 'localhost';
$db_name = 'u975532886_newsportal';
$db_user = 'u975532886_newsportal';
$db_pass = 'Newsportal@123';

/* Helpers */
function out($a,$c=200){ http_response_code($c); echo json_encode($a, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT); exit; }
function fail($m,$d=null,$c=500){ out(['ok'=>false,'error'=>$m,'detail'=>$d],$c); }
function fmtDelay(?float $m): string {
  if ($m===null || $m<=0) return "On time";
  $h = floor($m/60);
  $min = (int)round($m - $h*60);
  if ($h>0 && $min>0) return "{$h} hr {$min} min";
  if ($h>0) return "{$h} hr";
  return "{$min} min";
}

/* Connect */
try{
  $pdo = new PDO(
    "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4",
    $db_user,
    $db_pass,
    [
      PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC
    ]
  );
  $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
  $pdo->exec("SET collation_connection = utf8mb4_unicode_ci");
}catch(Throwable $e){ fail('DB connection failed',$e->getMessage()); }

/* 1) Busiest sections (treat stn1-stn2 and stn2-stn1 as the SAME) */
try{
  // Normalize section code by sorting the two ends lexicographically in SQL
  $sql1 = "
    SELECT
      CONCAT(
        LEAST(TRIM(SUBSTRING_INDEX(major_section,'-',1)), TRIM(SUBSTRING_INDEX(major_section,'-',-1))),
        '-',
        GREATEST(TRIM(SUBSTRING_INDEX(major_section,'-',1)), TRIM(SUBSTRING_INDEX(major_section,'-',-1)))
      ) AS norm_section,
      COUNT(*) AS occurrences
    FROM train_running_data
    WHERE train_no IS NOT NULL AND TRIM(train_no) <> ''
      AND major_section IS NOT NULL AND TRIM(major_section) <> ''
      AND INSTR(major_section,'-') > 0
      AND (
        type_of_train IS NULL OR (
          type_of_train NOT LIKE 'MEMU%' AND
          type_of_train NOT LIKE 'PAS%'  AND
          type_of_train NOT LIKE 'SUB%'  AND
          type_of_train NOT LIKE 'PEXP%'
        )
      )
    GROUP BY norm_section
    ORDER BY occurrences DESC
    LIMIT 10
  ";
  $busiest_raw = $pdo->query($sql1)->fetchAll();
} catch(Throwable $e){ fail('Query failed: busiest_sections',$e->getMessage()); }

/* Map section codes → full names (all_stn) */
$codes = [];
foreach ($busiest_raw as $r) {
  $sec = trim((string)$r['norm_section']);
  if ($sec==='') continue;
  foreach (explode('-', $sec) as $c) {
    $c = trim($c);
    if ($c!=='') $codes[$c]=true;
  }
}
$map = [];
if ($codes) {
  try {
    $ph = implode(',', array_fill(0,count($codes),'?'));
    $st = $pdo->prepare("SELECT Code, Name FROM all_stn WHERE Code IN ($ph)");
    $i=1; foreach(array_keys($codes) as $c) $st->bindValue($i++,$c);
    $st->execute();
    foreach($st->fetchAll() as $row) $map[$row['Code']] = $row['Name'];
  } catch(Throwable $e){ fail('Lookup failed: all_stn',$e->getMessage()); }
}

$busiest = [];
foreach ($busiest_raw as $r) {
  $sec = (string)$r['norm_section'];               // normalized code (e.g., ABC-XYZ where ABC<XYZ)
  [$a,$b] = array_pad(explode('-',$sec,2),2,'');
  $na = $map[$a] ?? $a; $nb = $map[$b] ?? $b;
  $busiest[] = [
    'major_section'      => $nb ? "$na - $nb" : $na, // full names
    'major_section_code' => $sec,                    // normalized original codes
    'occurrences'        => (int)$r['occurrences']
  ];
}

/* 2) Most delayed trains (simple aggregate) */
try{
  $sql2 = "
    SELECT 
      tr.train_no,
      tm.TRAIN_NAME AS train_name,
      tr.start_date,
      AVG(CAST(TRIM(SUBSTRING_INDEX(TRIM(tr.delay),' ',1)) AS DECIMAL(10,2))) AS avg_delay_min,
      MAX(CAST(TRIM(SUBSTRING_INDEX(TRIM(tr.delay),' ',1)) AS DECIMAL(10,2))) AS max_delay_min,
      COUNT(*) AS samples
    FROM train_running_data tr
    LEFT JOIN train_master tm 
      ON LPAD(TRIM(tm.TRAIN_NUMBER),5,'0') COLLATE utf8mb4_unicode_ci
       = LPAD(TRIM(tr.train_no),5,'0') COLLATE utf8mb4_unicode_ci
    WHERE tr.train_no IS NOT NULL AND TRIM(tr.train_no) <> ''
      AND tr.delay IS NOT NULL AND TRIM(tr.delay) <> ''
      AND (
        tr.type_of_train IS NULL OR (
          tr.type_of_train NOT LIKE 'MEMU%' AND
          tr.type_of_train NOT LIKE 'PAS%'  AND
          tr.type_of_train NOT LIKE 'SUB%'  AND
          tr.type_of_train NOT LIKE 'PEXP%'
        )
      )
    GROUP BY tr.train_no, tm.TRAIN_NAME, tr.start_date
    ORDER BY avg_delay_min DESC
    LIMIT 10
  ";
  $rows = $pdo->query($sql2)->fetchAll();
} catch(Throwable $e){ fail('Query failed: most_delayed_trains',$e->getMessage()); }

$delayed = [];
foreach ($rows as $r) {
  $delayed[] = [
    'train_no'   => $r['train_no'],
    'train_name' => $r['train_name'] ? $r['train_name'] : "SPECIAL EXPRESS",
    'start_date' => $r['start_date'],
    'avg_delay'  => fmtDelay((float)$r['avg_delay_min']),
    'max_delay'  => fmtDelay((float)$r['max_delay_min']),
    'samples'    => (int)$r['samples']
  ];
}

/* Output */
out([
  'ok' => true,
  'timestamp' => date('Y-m-d H:i:s'),
  'busiest_sections' => $busiest,
  'most_delayed_trains' => $delayed
]);
