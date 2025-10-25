<?php
/****************************************************
 * RailJournal — Fan Message API
 * FILE: fan_message.php
 * 
 * INPUT (GET/POST JSON):
 *   - train : optional train number
 *   - loco  : optional loco number
 *
 * LOGIC:
 *   - If both train & loco are empty → return "No message available"
 *   - For train: also match adjacent train (odd→+1, even→-1)
 ****************************************************/
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

// ---------- DB CONFIG ----------
$DB_HOSTS = ['srv1648.hstgr.io','localhost','127.0.0.1'];
$DB_NAME = 'u975532886_newsportal';
$DB_USER = 'u975532886_newsportal';
$DB_PASS = 'Newsportal@123';

// ---------- Helper ----------
function jexit($data, int $code=200){ http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }
function pad_train_no($t){ $d=preg_replace('/\D+/','',(string)$t); return $d?str_pad($d,5,'0',STR_PAD_LEFT):''; }

// ---------- INPUT ----------
$input = $_POST ?: $_GET;
if (empty($input)) {
  $raw = file_get_contents('php://input');
  if ($raw) $input = json_decode($raw,true) ?: [];
}
$train = isset($input['train']) ? trim((string)$input['train']) : '';
$loco  = isset($input['loco'])  ? trim((string)$input['loco'])  : '';

if ($train==='' && $loco==='') jexit(['ok'=>false,'message'=>'No message available']);

// ---------- Build fetch list ----------
$trainNos=[]; $locoNos=[];
if ($train!==''){
  $t = pad_train_no($train);
  if ($t!==''){
    $trainNos[]=$t;
    $n=(int)$t;
    if($n>0){
      $trainNos[] = ($n%2===1)
        ? str_pad((string)($n+1),5,'0',STR_PAD_LEFT)
        : str_pad((string)($n-1),5,'0',STR_PAD_LEFT);
    }
  }
}
if ($loco!=='') $locoNos[]=preg_replace('/\s+/','',$loco);

// ---------- Connect DB ----------
$pdo=null;
foreach($DB_HOSTS as $h){
  try{
    $pdo=new PDO("mysql:host=$h;dbname=$DB_NAME;charset=utf8mb4",$DB_USER,$DB_PASS,[
      PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC
    ]);
    break;
  }catch(Throwable $e){ $pdo=null; }
}
if(!$pdo) jexit(['ok'=>false,'error'=>'DB connection failed']);

// ---------- Build SQL ----------
$all=[];
try{
  if(!empty($trainNos)){
    $phs=implode(',',array_fill(0,count($trainNos),'?'));
    $stmt=$pdo->prepare("SELECT message,livery,number,'train' AS entity_type,created_at 
                         FROM rail_messages WHERE entity_type='train' AND number IN ($phs)
                         ORDER BY created_at DESC LIMIT 50");
    $stmt->execute($trainNos);
    $all=array_merge($all,$stmt->fetchAll());
  }
  if(!empty($locoNos)){
    $phs=implode(',',array_fill(0,count($locoNos),'?'));
    $stmt=$pdo->prepare("SELECT message,livery,number,'loco' AS entity_type,created_at 
                         FROM rail_messages WHERE entity_type='loco' AND number IN ($phs)
                         ORDER BY created_at DESC LIMIT 50");
    $stmt->execute($locoNos);
    $all=array_merge($all,$stmt->fetchAll());
  }
}catch(Throwable $e){
  jexit(['ok'=>false,'error'=>'Query failed','detail'=>$e->getMessage()]);
}

// ---------- Response ----------
if(empty($all)) jexit(['ok'=>false,'message'=>'No message available']);
jexit(['ok'=>true,'count'=>count($all),'data'=>$all]);
