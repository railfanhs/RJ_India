<?php
declare(strict_types=1);

ini_set('display_errors','1');
ini_set('display_startup_errors','1');
error_reporting(E_ALL);
date_default_timezone_set('Asia/Kolkata');
header('Content-Type: application/json; charset=utf-8');

/**
 * ICMS NTES Train Running (1002J) → JSON (robust + regex fallback; read-only cookies)
 * Usage:
 *   fetch_traininfo_.php?trainNo=12417&start_date=22-Oct-25
 * Extras:
 *   &debug=1          pretty JSON + extra details on errors
 *   &dump=1&debug=1   save raw HTML to /tmp/icms_1002j_dump.html
 *   &probe=1          JSON diagnostics of what parser matched
 */

function out($a,int $code=200){ http_response_code($code); echo json_encode($a, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|($GLOBALS['DEBUG']?JSON_PRETTY_PRINT:0)); exit; }
function fail(string $m, ?string $d=null, int $c=500){ $o=['ok'=>false,'error'=>$m]; if($GLOBALS['DEBUG']&&$d){$o['detail']=$d;} out($o,$c); }
$DEBUG = isset($_GET['debug']);
$DUMP  = isset($_GET['dump']);
$PROBE = isset($_GET['probe']);

/* ---- Params ---- */
$trainNo  = isset($_REQUEST['trainNo']) ? trim((string)$_REQUEST['trainNo']) : '';
$rawStart = $_REQUEST['startDate'] ?? ($_REQUEST['start_date'] ?? '');

function normalize_icms_date(string $s): string {
  $s = trim($s);
  foreach (['d-M-y','d-M-Y'] as $fmt) {
    $dt = DateTime::createFromFormat($fmt, $s);
    if ($dt) return strtoupper($dt->format('d-M-Y'));
  }
  $ts = strtotime($s);
  return $ts ? strtoupper(date('d-M-Y',$ts)) : '';
}
$startDate = $rawStart ? normalize_icms_date((string)$rawStart) : '';

if ($trainNo === '' || $startDate === '') {
  fail("Missing required params 'trainNo' and/or 'start_date'. Use dd-MMM-yy or dd-MMM-yyyy.");
}

/* ---- Config ---- */
$icmsUrl    = 'https://icms.indianrail.gov.in/reports/TrainService?action=NTESTrainServiceRunning&subAction=show';
$cookiePath = realpath(__DIR__ . '/../locolink/locolink/GPS/cookies.txt'); // READ ONLY
if (!$cookiePath || !is_readable($cookiePath)) {
  fail('cookies.txt not found or not readable', __DIR__ . '/../locolink/locolink/GPS/cookies.txt');
}

/* ---- HTTP (READ-ONLY cookies) ---- */
function http_post_with_cookies(string $url, array $post, string $cookieFile): string {
  $ch = curl_init();
  curl_setopt_array($ch, [
    CURLOPT_URL            => $url,
    CURLOPT_POST           => 1,
    CURLOPT_POSTFIELDS     => http_build_query(['trainNo'=>$post['trainNo'], 'startDate'=>$post['startDate']]),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_SSL_VERIFYHOST => 2,
    CURLOPT_HTTPHEADER     => [
      'Origin: https://icms.indianrail.gov.in',
      'Referer: https://icms.indianrail.gov.in/reports/',
      'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120 Safari/537.36',
      'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
      'Accept-Language: en-IN,en;q=0.9',
    ],
    CURLOPT_COOKIEFILE     => $cookieFile, // read only
    // DO NOT set CURLOPT_COOKIEJAR → prevents writes
    CURLOPT_TIMEOUT        => 60,
    CURLOPT_ENCODING       => '', // accept gzip/deflate/br
  ]);
  $resp = (string)curl_exec($ch);
  if ($resp === false) { $err = curl_error($ch); curl_close($ch); fail('cURL error while fetching ICMS page', $err); }
  $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
  curl_close($ch);
  if ($status >= 400) fail("ICMS returned HTTP {$status}", "Body length: ".strlen($resp));
  return $resp;
}

$html = http_post_with_cookies($icmsUrl, ['trainNo'=>$trainNo, 'startDate'=>$startDate], $cookiePath);
$lcHtml = strtolower($html);

if ($DUMP && $DEBUG) @file_put_contents('/tmp/icms_1002j_dump.html', $html);

/* ---- Fast session/permission heuristics ---- */
if (str_contains($lcHtml, 'session will expire') || str_contains($lcHtml, 'session has been expired')) {
  fail('ICMS session appears expired. Refresh login and update cookies.txt.');
}
if (str_contains($lcHtml, 'please login') || str_contains($lcHtml, 'window.self.location')) {
  fail('ICMS redirected to login or blocked the request. Validate cookies.txt session.');
}

/* ---- Helpers ---- */
function dom_xpath(string $html): array {
  libxml_use_internal_errors(true);
  $dom = new DOMDocument();
  $dom->loadHTML($html);
  libxml_clear_errors();
  return [$dom, new DOMXPath($dom)];
}
function txt(?DOMNode $n): string { return trim(preg_replace('/\s+/u',' ', $n?->textContent ?? '')); }
function cleanVal(string $s): string { return trim(str_replace('*','',$s)); }
function number_or_null($s){ return is_numeric($s)?(float)$s:null; }

/* ---- Parse train-info (header) ---- */
$trainInfo = ['train_name'=>'','train_hindi_name'=>'','source'=>'','destination'=>'','status'=>''];
[$dom,$xp] = dom_xpath($html);

$infoFs = $xp->query("//fieldset[legend//span[contains(translate(., 'abcdefghijklmnopqrstuvwxyz', 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 'TRAIN CURRENT POSITION') or contains(.,'Current Position/Location/Status')]]")->item(0);
if (!$infoFs) $infoFs = $xp->query("//fieldset[.//table//tr/td[contains(.,'Train Name')]]")->item(0);
if ($infoFs) {
  $rows = $xp->query(".//table//tr", $infoFs);
  foreach ($rows as $tr) {
    $tds = $xp->query("./td", $tr);
    if ($tds->length < 3) continue;
    $label = txt($tds->item(1)); $value = cleanVal(txt($tds->item(2)));
    switch (mb_strtolower($label)) {
      case 'train name': $trainInfo['train_name']=$value; break;
      case 'train hindi name': $trainInfo['train_hindi_name']=$value; break;
      case 'train source': $trainInfo['source']=$value; break;
      case 'train destination': $trainInfo['destination']=$value; break;
      case 'train status/last location': $trainInfo['status']=$value; break;
    }
  }
}

/* =========================================================================
   PRIMARY PARSER (XPath) → look for fieldset “Train Full Running…”
   =======================================================================*/
$probe = ['xpath_found'=>false,'regex_found'=>false,'station_count'=>0];

$runFs = $xp->query("//fieldset[legend//span[contains(.,'Train Full Running')]]")->item(0);
$runScope = $runFs ?: $xp->query("//table[.//tr[1]//td[contains(.,'Station Name')] and .//tr[1]//td[contains(.,'Distance')]]")->item(0);
if ($runScope && $runScope->nodeName === 'table') $runScope = $runScope->parentNode;

$stations = [];

if ($runScope) {
  $probe['xpath_found'] = true;
  $rows = $xp->query(".//table[contains(@class,'tableBorder800')]/tbody/tr", $runScope);
  for ($i=0; $i<$rows->length; $i++) {
    $tr = $rows->item($i);
    $class = strtolower($tr->attributes?->getNamedItem('class')?->nodeValue ?? '');
    $tds = $xp->query("./td", $tr);

    $isStationRow = ($class !== '' && str_contains($class,'basic') && str_contains($class,'rowbackcolor'));
    if (!$isStationRow && $tds->length >= 16) {
      $codeGuess = cleanVal(txt($tds->item(2) ?? null));
      $nameGuess = cleanVal(txt($tds->item(3) ?? null));
      $isStationRow = ($codeGuess !== '' && $nameGuess !== '' && !preg_match('/^\d+$/', $nameGuess));
    }
    if (!$isStationRow) continue;

    if ($tds->length < 16) continue;
    $sr  = (int)filter_var(txt($tds->item(1)), FILTER_SANITIZE_NUMBER_INT);
    $code= cleanVal(txt($tds->item(2)));
    $name= cleanVal(txt($tds->item(3)));
    $dist= number_or_null(cleanVal(txt($tds->item(4))));
    $STA = cleanVal(txt($tds->item(5)));
    $ETA = cleanVal(txt($tds->item(6)));
    $arrCancel  = cleanVal(txt($tds->item(7)));
    $hasArrived = cleanVal(txt($tds->item(8)));
    $delayArr   = cleanVal(txt($tds->item(9)));
    $STD = cleanVal(txt($tds->item(10)));
    $ETD = cleanVal(txt($tds->item(11)));
    $depCancel  = cleanVal(txt($tds->item(12)));
    $hasDeparted= cleanVal(txt($tds->item(13)));
    $delayDep   = cleanVal(txt($tds->item(14)));
    $pf  = cleanVal(txt($tds->item(15)));
    $rev = cleanVal(txt($tds->item(16)));

    // coach from next hidden row, if present
    $coach = [];
    if ($i+1 < $rows->length) {
      $hidden = $rows->item($i+1);
      $hasId  = $hidden->attributes?->getNamedItem('id')?->nodeValue ?? '';
      if ($hasId !== '') {
        $coachTbl = $xp->query(".//table[contains(@class,'tableBorder800')]", $hidden)->item(0);
        if ($coachTbl) {
          $innersTr = $xp->query(".//tr", $coachTbl);
          $dataRows = [];
          foreach ($innersTr as $r) { $cells = $xp->query("./td", $r); if ($cells->length >= 3) $dataRows[] = $r; }
          $n = count($dataRows);
          if ($n >= 3) {
            $numsRow   = $dataRows[$n-3];
            $labelsRow = $dataRows[$n-2];
            $typesRow  = $dataRows[$n-1];
            $nums=[]; $labels=[]; $types=[];
            foreach ($xp->query("./td",$numsRow) as $td)   $nums[] = trim(txt($td));
            foreach ($xp->query("./td",$labelsRow) as $td) $labels[] = trim(txt($td));
            foreach ($xp->query("./td",$typesRow) as $td)  $types[] = trim(txt($td));
            $max = max(count($labels), count($types));
            for ($j=0; $j<$max; $j++) {
              $coach[] = [
                'pos'   => (isset($nums[$j]) && is_numeric($nums[$j])) ? (int)$nums[$j] : $j,
                'label' => $labels[$j] ?? '',
                'type'  => $types[$j]  ?? '',
              ];
            }
          }
        }
        $i++; // skip hidden row
      }
    }

    $stations[] = [
      'sr'=>$sr,'code'=>$code,'name'=>$name,'distance_km'=>$dist,
      'times'=>['sta'=>$STA,'eta'=>$ETA,'std'=>$STD,'etd'=>$ETD],
      'flags'=>[
        'arr_cancel'=>$arrCancel,'has_arrived'=>$hasArrived,'delay_arrival'=>$delayArr,
        'dep_cancel'=>$depCancel,'has_departed'=>$hasDeparted,'delay_departure'=>$delayDep,
        'pf'=>$pf,'rake_reversal'=>$rev
      ],
      'coach_composition'=>$coach,
    ];
  }
}

/* =========================================================================
   FALLBACK PARSER (REGEX) → scan by row class names + hidden rows
   =======================================================================*/
if (!$stations) {
  $probe['regex_found'] = true;

  // Normalize whitespace for easier regex matching
  $htmlNorm = preg_replace('/\s+/', ' ', $html);

  // Extract the big table that has headers like “Station Name” and “Distance”.
  // If not found, parse globally by row pattern.
  $tableHtml = '';
  if (preg_match('#(<table[^>]*>[^<]*<tr[^>]*>[^<]*<td[^>]*>[^<]*Station[^<]*</td>.*?Distance.*?</tr>.*?</table>)#i', $htmlNorm, $m)) {
    $tableHtml = $m[1];
  } else {
    $tableHtml = $htmlNorm; // fallback to whole page search
  }

  // Match visible station rows by their class (as in your sample).
  preg_match_all('#<tr[^>]*class="[^"]*\bbasic\b[^"]*\browbackcolor\b[^"]*"[^>]*>(.*?)</tr>#i', $tableHtml, $rows, PREG_SET_ORDER);

  $index = -1;
  foreach ($rows as $row) {
    $index++;
    $rowHtml = $row[1];

    // Split TDs (non-greedy)
    preg_match_all('#<td\b[^>]*>(.*?)</td>#i', $rowHtml, $tdm);
    $cells = array_map(static function($s){
      $s = preg_replace('#<[^>]+>#','', $s); // strip tags
      return cleanVal(html_entity_decode(trim($s), ENT_QUOTES|ENT_HTML5, 'UTF-8'));
    }, $tdm[1] ?? []);

    if (count($cells) < 16) continue;

    // Map cells: [0]=arrow, [1]=Sr, [2]=Station code, [3]=Station name, [4]=Distance, etc.
    $sr   = (int)filter_var($cells[1], FILTER_SANITIZE_NUMBER_INT);
    $code = $cells[2] ?? '';
    $name = $cells[3] ?? '';
    if ($code === '' || $name === '') continue;

    $dist = number_or_null($cells[4] ?? null);

    $STA = $cells[5]  ?? '';
    $ETA = $cells[6]  ?? '';
    $arrCancel  = $cells[7]  ?? '';
    $hasArrived = $cells[8]  ?? '';
    $delayArr   = $cells[9]  ?? '';
    $STD = $cells[10] ?? '';
    $ETD = $cells[11] ?? '';
    $depCancel  = $cells[12] ?? '';
    $hasDeparted= $cells[13] ?? '';
    $delayDep   = $cells[14] ?? '';
    $pf  = $cells[15] ?? '';
    $rev = $cells[16] ?? '';

    // Find the hidden coach row right after this station row: id="arrDepRow{$index}"
    // We search globally to be safe (index use is consistent in ICMS output).
    $coach = [];
    if (preg_match('#<tr[^>]*id=["\']arrDepRow'.$index.'["\'][^>]*>(.*?)</tr>#i', $htmlNorm, $hid)) {
      $hiddenHtml = $hid[1];

      // Find inner table (last 3 rows contain numbers/labels/types)
      if (preg_match('#<table[^>]*>(.*?)</table>#i', $hiddenHtml, $inn)) {
        $coachTable = $inn[1];
        preg_match_all('#<tr[^>]*>(.*?)</tr>#i', $coachTable, $trc);

        // Collect only data rows with multiple <td>
        $dataRows = [];
        foreach ($trc[1] as $body) {
          preg_match_all('#<td\b[^>]*>(.*?)</td>#i', $body, $tdc);
          if (count($tdc[1]) >= 3) $dataRows[] = $tdc[1];
        }
        $n = count($dataRows);
        if ($n >= 3) {
          $nums   = $dataRows[$n-3];
          $labels = $dataRows[$n-2];
          $types  = $dataRows[$n-1];

          // Normalize text
          $nums   = array_map(fn($s)=>cleanVal(strip_tags(html_entity_decode($s, ENT_QUOTES|ENT_HTML5,'UTF-8'))), $nums);
          $labels = array_map(fn($s)=>cleanVal(strip_tags(html_entity_decode($s, ENT_QUOTES|ENT_HTML5,'UTF-8'))), $labels);
          $types  = array_map(fn($s)=>cleanVal(strip_tags(html_entity_decode($s, ENT_QUOTES|ENT_HTML5,'UTF-8'))), $types);

          $max = max(count($labels), count($types));
          for ($j=0; $j<$max; $j++) {
            $num = $nums[$j] ?? '';
            $coach[] = [
              'pos'   => is_numeric($num) ? (int)$num : $j,
              'label' => $labels[$j] ?? '',
              'type'  => $types[$j]  ?? '',
            ];
          }
        }
      }
    }

    $stations[] = [
      'sr'=>$sr,'code'=>$code,'name'=>$name,'distance_km'=>$dist,
      'times'=>['sta'=>$STA,'eta'=>$ETA,'std'=>$STD,'etd'=>$ETD],
      'flags'=>[
        'arr_cancel'=>$arrCancel,'has_arrived'=>$hasArrived,'delay_arrival'=>$delayArr,
        'dep_cancel'=>$depCancel,'has_departed'=>$hasDeparted,'delay_departure'=>$delayDep,
        'pf'=>$pf,'rake_reversal'=>$rev
      ],
      'coach_composition'=>$coach,
    ];
  }
}

/* ---- Probe mode ---- */
if ($PROBE) {
  $probe['station_count'] = count($stations);
  $probe['has_train_info']= (bool)array_filter($trainInfo);
  out(['ok'=>true,'probe'=>$probe], 200);
}

/* ---- Final ---- */
if (!$stations) {
  $hint = 'Parser could not find station rows. Causes: (1) expired/invalid cookies, (2) ICMS returned a different page (e.g., “View Running” vs “NTES Train Running”), (3) table markup changed. Try &debug=1&dump=1 and inspect /tmp/icms_1002j_dump.html.';
  fail('Could not locate the full running table in the HTML. The session may not be valid or page structure changed.', $hint);
}

out([
  'ok'=>true,
  'meta'=>[
    'trainNo'=>$trainNo,
    'startDate'=>$startDate,
    'fetchedAt'=>date('Y-m-d H:i:s'),
    'sourceUrl'=>$icmsUrl
  ],
  'train_info'=>$trainInfo,
  'stations'=>$stations,
], 200);
