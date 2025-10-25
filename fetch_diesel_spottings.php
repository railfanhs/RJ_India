<?php
/************************************************************
 * LocoComm → JSON with all_stn lat/lon + loco_current_position (FLAT MERGE)
 * - Drops "Nearest Shed"
 * - Flexible match Location → lat/lon from all_stn
 * - Uses "Loco ID" → fetch *full row* from loco_current_position by loco_no
 * - DB fields are merged directly into each row (flat). On key collision,
 *   DB field is added as lcp_<field>.
 ************************************************************/
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

// ===== DB CONFIG =====
$DB_HOSTS = ['srv1648.hstgr.io','localhost','127.0.0.1'];
$DB_NAME  = 'u975532886_newsportal';
$DB_USER  = 'u975532886_newsportal';
$DB_PASS  = 'Newsportal@123';

// ===== INPUTS =====
$DEFAULT_URL = 'http://sads.loconet.in/LocoCommDetails.aspx?a=ALL%7CALL%7CALL%7CALL%7CALL';
$url        = filter_input(INPUT_GET, 'url', FILTER_UNSAFE_RAW) ?: $DEFAULT_URL;
$cacheTTL   = max(0, (int)($_GET['cache_ttl'] ?? 0));
$fuzzyMin   = min(0.95, max(0.50, (float)($_GET['fuzzy_min'] ?? 0.62))); // 0..1

// ===== HELPERS =====
function fail($code,$msg,$extra=[]){ http_response_code($code); echo json_encode(['success'=>false,'error'=>$msg]+$extra,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE); exit; }
function textOf($n){ return $n ? trim(preg_replace('/\s+/u',' ',$n->textContent??'')) : ''; }
function norm_station($s){ $s=mb_strtolower(trim($s)); $s=preg_replace('/[^\p{L}\p{N}\s]/u',' ',$s); $s=preg_replace('/\s+/u',' ',$s); $stop=['jn','jn.','junction','jct','jct.','station','stn','stn.','cantt','cantt.','city','road','town']; $parts=array_filter(explode(' ',$s),fn($w)=>!in_array($w,$stop,true)); return implode(' ',$parts);}
function fuzzy_score($a,$b){ if($a===''||$b==='')return 0.0; similar_text($a,$b,$pct); $pct/=100.0; $max=max(mb_strlen($a),mb_strlen($b)); $lev=levenshtein($a,$b); $levS=$max>0?1.0-($lev/$max):0.0; return max($pct,$levS); }
function fetch_html($url,$ttl){
  $key=null; if($ttl>0){$dir=sys_get_temp_dir().'/table_cache';@mkdir($dir,0777,true);$key=$dir.'/'.md5($url).'.html';
    if(is_file($key)&&(time()-filemtime($key)<$ttl)){ $h=@file_get_contents($key); if($h!==false)return $h; } }
  $ch=curl_init($url);
  curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>1,CURLOPT_FOLLOWLOCATION=>1,CURLOPT_TIMEOUT=>30,CURLOPT_SSL_VERIFYPEER=>0,CURLOPT_SSL_VERIFYHOST=>0]);
  $html=curl_exec($ch); $err=curl_error($ch); $code=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE); curl_close($ch);
  if($html===false||$code>=400) fail(502,'Failed to fetch source',['http_code'=>$code,'err'=>$err]);
  if($ttl>0&&$key) @file_put_contents($key,$html);
  return $html;
}

// ===== CONNECT DB =====
$pdo=null; foreach($DB_HOSTS as $h){ try{
  $pdo=new PDO("mysql:host=$h;dbname=$DB_NAME;charset=utf8mb4",$DB_USER,$DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]); break;
} catch(Throwable $e){} }
if(!$pdo) fail(500,'DB connection failed');

// ===== LOAD all_stn =====
$cols=$pdo->query("SHOW COLUMNS FROM all_stn")->fetchAll();
$colNames=array_map(fn($r)=>strtolower($r['Field']??''),$cols);
$nameCol=in_array('name',$colNames,true)?'Name':(in_array('station_name',$colNames,true)?'station_name':(in_array('name_full',$colNames,true)?'name_full':'Name'));
$latCol =in_array('lat',$colNames,true)?'lat':(in_array('latitude',$colNames,true)?'latitude':'lat');
$lonCol =in_array('lon',$colNames,true)?'lon':(in_array('long',$colNames,true)?'`long`':(in_array('longitude',$colNames,true)?'longitude':'lon'));

$stmt=$pdo->query("SELECT {$nameCol} AS n, {$latCol} AS lat, {$lonCol} AS lon FROM all_stn");
$stn=[]; while($r=$stmt->fetch()){ $raw=trim((string)$r['n']); if($raw==='')continue;
  $stn[]=['raw'=>$raw,'norm'=>norm_station($raw),'lat'=>($r['lat']!==null?(float)$r['lat']:null),'lon'=>($r['lon']!==null?(float)$r['lon']:null)];
}

// Flexible station lookup
function find_latlon($loc,$stn,$fmin){
  $locTrim=trim((string)$loc); if($locTrim==='') return ['lat'=>null,'lon'=>null];
  $norm=norm_station($locTrim); $best=['lat'=>null,'lon'=>null]; $bestS=0.0;
  foreach($stn as $s){
    $sc=max(fuzzy_score($norm,$s['norm']),fuzzy_score(mb_strtolower($locTrim),mb_strtolower($s['raw'])));
    if($sc>$bestS){ $bestS=$sc; $best=['lat'=>$s['lat'],'lon'=>$s['lon']]; }
    if($sc>=0.99) return $best;
  }
  return $bestS>=$fmin ? $best : ['lat'=>null,'lon'=>null];
}

// ===== PARSE TABLE =====
libxml_use_internal_errors(true);
$dom=new DOMDocument(); $dom->loadHTML(fetch_html($url,$cacheTTL),LIBXML_NOERROR|LIBXML_NOWARNING);
$xp=new DOMXPath($dom);
$table=$xp->query('//table')->item(0) ?: fail(404,'No table found');
$rows=$xp->query('.//tr',$table);

// Headers
$headers=[]; $first=$rows->item(0);
if($first){ foreach($xp->query('.//th|.//td',$first) as $c) $headers[]=textOf($c); }
$drop='nearest shed';
$keepIdx=[]; $locIdx=-1; $locoIdIdx=-1;
foreach($headers as $i=>$h){
  $low=mb_strtolower(trim($h));
  if($low==='location') $locIdx=$i;
  if($low==='loco id')  $locoIdIdx=$i;
  if($low!==$drop) $keepIdx[]=$i;
}

// ===== MAIN LOOP =====
$data=[];
for($i=1;$i<$rows->length;$i++){
  $tds=$xp->query('.//td',$rows->item($i)); if($tds->length===0) continue;
  $row=[]; $loc=''; $loco='';

  // scrape row (drop Nearest Shed)
  foreach($keepIdx as $idx){
    $key = $headers[$idx] ?? ("col_".($idx+1));
    $val = $tds->item($idx) ? textOf($tds->item($idx)) : '';
    $row[$key] = $val;
    if($idx===$locIdx)  $loc  = $val;
    if($idx===$locoIdIdx)$loco = $val;
  }

  // enrich lat/lon
  $ll=find_latlon($loc,$stn,$fuzzyMin);
  $row['lat']=$ll['lat']; $row['lon']=$ll['lon'];

  // fetch loco_current_position and FLATTEN merge
  if($loco!==''){
    $stmt=$pdo->prepare("SELECT * FROM loco_current_position WHERE loco_no = ? LIMIT 1");
    $stmt->execute([$loco]);
    if($extra=$stmt->fetch()){
      foreach($extra as $k=>$v){
        if(!array_key_exists($k,$row)){
          $row[$k]=$v;
        } else {
          // avoid overwrite: prefix DB field
          $row['lcp_'.$k]=$v;
        }
      }
    }
  }

  $data[]=$row;
}

// Output
echo json_encode([
  'success'=>true,
  'source_url'=>$url,
  'row_count'=>count($data),
  'rows'=>$data
], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
