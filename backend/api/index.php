<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

function out(int $code, array $data): never { http_response_code($code); echo json_encode($data); exit; }
function body(): array { $v = json_decode(file_get_contents('php://input'), true); return is_array($v) ? $v : $_POST; }
function db(): PDO {
 static $pdo = null;
 if (!$pdo) $pdo = new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
 return $pdo;
}
function auth(): array {
 $h = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
 if (!preg_match('/Bearer\s+(\S+)/i', $h, $m)) out(401,['success'=>false,'message'=>'Authentication required']);
 $q=db()->prepare('SELECT u.user_id,u.full_name,u.username,u.role FROM ApiTokens t JOIN Users u ON u.user_id=t.user_id WHERE t.token_hash=? AND t.expires_at>NOW()');
 $q->execute([hash('sha256',$m[1])]); $u=$q->fetch();
 if (!$u) out(401,['success'=>false,'message'=>'Session expired or invalid']); return $u;
}
function require_role(array $u, string $role): void { if ($u['role'] !== $role) out(403,['success'=>false,'message'=>'You are not permitted to perform this action']); }
function job(int $id): array { $q=db()->prepare('SELECT p.*,u.full_name AS requester_name FROM PrintRequests p JOIN Users u ON u.user_id=p.requester_id WHERE p.request_id=?'); $q->execute([$id]); $r=$q->fetch(); if(!$r) out(404,['success'=>false,'message'=>'Job not found']); return $r; }
function safe_job(array $r): array { unset($r['file_path']); $r['display_status']=$r['delete_at']!==null?'cancelled':($r['status']==='ready'?'completed':$r['status']); return $r; }
$action=$_GET['action'] ?? '';
try {
 if ($action==='login' && $_SERVER['REQUEST_METHOD']==='POST') {
  $b=body(); $username=trim((string)($b['username']??'')); $password=(string)($b['password']??'');
  $q=db()->prepare('SELECT user_id,full_name,username,password_hash,role FROM Users WHERE username=?'); $q->execute([$username]); $u=$q->fetch();
  if(!$u || !password_verify($password,$u['password_hash'])) out(401,['success'=>false,'message'=>'Invalid username or password']);
  $token=bin2hex(random_bytes(32)); $ins=db()->prepare('INSERT INTO ApiTokens(user_id,token_hash,expires_at) VALUES(?,?,DATE_ADD(NOW(),INTERVAL '.TOKEN_DAYS.' DAY))'); $ins->execute([$u['user_id'],hash('sha256',$token)]);
  unset($u['password_hash']); out(200,['success'=>true,'token'=>$token,'user'=>$u]);
 }
 $u=auth();
 if($action==='me') out(200,['success'=>true,'user'=>$u]);
 if($action==='logout' && $_SERVER['REQUEST_METHOD']==='POST') { $h=$_SERVER['HTTP_AUTHORIZATION']??''; preg_match('/Bearer\s+(\S+)/i',$h,$m); db()->prepare('DELETE FROM ApiTokens WHERE token_hash=?')->execute([hash('sha256',$m[1])]); out(200,['success'=>true,'message'=>'Signed out']); }
 if($action==='submit' && $_SERVER['REQUEST_METHOD']==='POST') {
  require_role($u,'requester');
  $title=trim((string)($_POST['document_title']??'')); $pages=filter_var($_POST['page_count']??null,FILTER_VALIDATE_INT); $copies=filter_var($_POST['copies']??null,FILTER_VALIDATE_INT); $mode=$_POST['print_mode']??'';
  if($title==='' || mb_strlen($title)>180 || !$pages || $pages<1 || !$copies || $copies<1 || !in_array($mode,['black_white','colour'],true)) out(422,['success'=>false,'message'=>'Enter a title, positive page count and copies, and a valid print mode']);
  if(!isset($_FILES['pdf']) || $_FILES['pdf']['error']!==UPLOAD_ERR_OK) out(422,['success'=>false,'message'=>'Select one PDF file']);
  $f=$_FILES['pdf']; if($f['size']>MAX_PDF_BYTES) out(422,['success'=>false,'message'=>'PDF must be 15 MB or smaller']);
  $fi=new finfo(FILEINFO_MIME_TYPE); if($fi->file($f['tmp_name'])!=='application/pdf' || !str_ends_with(strtolower($f['name']),'.pdf')) out(422,['success'=>false,'message'=>'Only PDF documents are accepted']);
  if(!is_dir(PDF_STORAGE) && !mkdir(PDF_STORAGE,0750,true)) out(500,['success'=>false,'message'=>'File storage is unavailable']);
  $name=bin2hex(random_bytes(20)).'.pdf'; $dest=PDF_STORAGE.$name; if(!move_uploaded_file($f['tmp_name'],$dest)) out(500,['success'=>false,'message'=>'Could not store uploaded PDF']);
  $path='storage/pdfs/'.$name; $q=db()->prepare("INSERT INTO PrintRequests(requester_id,document_title,page_count,copies,print_mode,file_path,status) VALUES(?,?,?,?,?,?,'pending')"); $q->execute([$u['user_id'],$title,$pages,$copies,$mode,$path]);
  out(201,['success'=>true,'message'=>'Print request submitted','request_id'=>(int)db()->lastInsertId()]);
 }
 if($action==='list' && $_SERVER['REQUEST_METHOD']==='GET') {
  $history=($_GET['history']??'0')==='1';
  if($u['role']==='operator') {
   $sql=$history?'SELECT p.*,u.full_name AS requester_name FROM PrintRequests p JOIN Users u ON u.user_id=p.requester_id WHERE p.delete_at IS NOT NULL ORDER BY p.updated_at DESC':'SELECT p.*,u.full_name AS requester_name FROM PrintRequests p JOIN Users u ON u.user_id=p.requester_id WHERE p.delete_at IS NULL ORDER BY FIELD(p.status,"pending","in_progress","ready"),p.created_at ASC';
   $q=db()->query($sql);
  } else {
   if($history) out(403,['success'=>false,'message'=>'History list is for print operators']);
   $q=db()->prepare('SELECT p.*,u.full_name AS requester_name FROM PrintRequests p JOIN Users u ON u.user_id=p.requester_id WHERE p.requester_id=? AND p.delete_at IS NULL ORDER BY p.created_at DESC'); $q->execute([$u['user_id']]);
  }
  out(200,['success'=>true,'jobs'=>array_map('safe_job',$q->fetchAll())]);
 }
 if($action==='edit' && $_SERVER['REQUEST_METHOD']==='POST') {
  require_role($u,'requester'); $b=body(); $id=(int)($b['request_id']??0); $r=job($id);
  if((int)$r['requester_id']!==(int)$u['user_id']) out(403,['success'=>false,'message'=>'You can edit only your own jobs']);
  if($r['delete_at']!==null || $r['status']!=='pending') out(409,['success'=>false,'message'=>'Only pending active jobs can be edited']);
  $title=trim((string)($b['document_title']??$r['document_title'])); $pages=filter_var($b['page_count']??$r['page_count'],FILTER_VALIDATE_INT); $copies=filter_var($b['copies']??$r['copies'],FILTER_VALIDATE_INT); $mode=$b['print_mode']??$r['print_mode'];
  if($title==='' || !$pages || $pages<1 || !$copies || $copies<1 || !in_array($mode,['black_white','colour'],true)) out(422,['success'=>false,'message'=>'Invalid job details']);
  db()->prepare('UPDATE PrintRequests SET document_title=?,page_count=?,copies=?,print_mode=? WHERE request_id=? AND requester_id=? AND status="pending" AND delete_at IS NULL')->execute([$title,$pages,$copies,$mode,$id,$u['user_id']]); out(200,['success'=>true,'message'=>'Job updated']);
 }
 if($action==='cancel' && $_SERVER['REQUEST_METHOD']==='POST') {
  require_role($u,'requester'); $b=body(); $id=(int)($b['request_id']??0); $r=job($id);
  if((int)$r['requester_id']!==(int)$u['user_id']) out(403,['success'=>false,'message'=>'You can cancel only your own jobs']);
  if($r['delete_at']!==null || $r['status']!=='pending') out(409,['success'=>false,'message'=>'Only pending active jobs can be cancelled']);
  db()->prepare('UPDATE PrintRequests SET delete_at=NOW() WHERE request_id=? AND requester_id=? AND delete_at IS NULL')->execute([$id,$u['user_id']]); out(200,['success'=>true,'message'=>'Job cancelled and retained in history']);
 }
 if($action==='status' && $_SERVER['REQUEST_METHOD']==='POST') {
  require_role($u,'operator'); $b=body(); $id=(int)($b['request_id']??0); $next=$b['status']??''; $r=job($id);
  if($r['delete_at']!==null) out(409,['success'=>false,'message'=>'Cancelled jobs cannot be processed']);
  $allowed=['pending'=>'in_progress','in_progress'=>'ready'];
  if(($allowed[$r['status']]??null)!==$next) out(409,['success'=>false,'message'=>'Invalid status transition']);
  db()->prepare('UPDATE PrintRequests SET status=? WHERE request_id=? AND delete_at IS NULL')->execute([$next,$id]); out(200,['success'=>true,'message'=>'Job status updated']);
 }
 if($action==='file' && $_SERVER['REQUEST_METHOD']==='GET') {
  $id=(int)($_GET['request_id']??0); $r=job($id);
  if($u['role']!=='operator' && (int)$r['requester_id']!==(int)$u['user_id']) out(403,['success'=>false,'message'=>'You cannot access this document']);
  $path=realpath(__DIR__.'/../'.$r['file_path']); $base=realpath(PDF_STORAGE); if(!$path || !$base || !str_starts_with($path,$base.DIRECTORY_SEPARATOR) || !is_file($path)) out(404,['success'=>false,'message'=>'PDF not found']);
  header_remove('Content-Type'); header('Content-Type: application/pdf'); header('Content-Disposition: inline; filename="print-job-'.$id.'.pdf"'); header('Content-Length: '.filesize($path)); readfile($path); exit;
 }
 out(404,['success'=>false,'message'=>'Unknown API action']);
} catch(Throwable $e) { error_log((string)$e); out(500,['success'=>false,'message'=>'Server error. Check API configuration and logs.']); }
