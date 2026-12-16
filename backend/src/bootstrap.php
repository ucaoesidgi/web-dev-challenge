<?php
declare(strict_types=1);
function env_file(string $file): void { if(!is_file($file))return; foreach(file($file,FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) as $line){$line=trim($line);if($line===''||$line[0]==='#'||!str_contains($line,'='))continue;[$k,$v]=explode('=',$line,2);if(getenv(trim($k))===false)putenv(trim($k).'='.trim(trim($v),"\"'"));}}
env_file(dirname(__DIR__).'/.env');
$origin=getenv('FRONTEND_ORIGIN')?:'http://127.0.0.1:5500';
if(($_SERVER['HTTP_ORIGIN']??'')===$origin){header('Access-Control-Allow-Origin: '.$origin);header('Access-Control-Allow-Credentials: true');header('Vary: Origin');}
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');header('Access-Control-Allow-Headers: Content-Type');header('Content-Type: application/json; charset=utf-8');header('X-Content-Type-Options: nosniff');
if($_SERVER['REQUEST_METHOD']==='OPTIONS'){http_response_code(204);exit;}
$secure=filter_var(getenv('SESSION_SECURE')?:'false',FILTER_VALIDATE_BOOLEAN);
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>$secure?'None':'Lax']);
if(session_status()!==PHP_SESSION_ACTIVE)session_start();
function db():PDO{static $pdo=null;if($pdo)return $pdo;$h=getenv('DB_HOST')?:'127.0.0.1';$port=getenv('DB_PORT')?:'3306';$n=getenv('DB_NAME')?:'web_dev_challenge';$u=getenv('DB_USER')?:'root';$p=getenv('DB_PASS')?:'';$pdo=new PDO("mysql:host=$h;port=$port;dbname=$n;charset=utf8mb4",$u,$p,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);return $pdo;}
function input_data():array{$d=json_decode(file_get_contents('php://input')?:'{}',true);return is_array($d)?$d:[];}
function out(array $d,int $code=200):never{http_response_code($code);echo json_encode($d,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
function method_is(string $m):void{if($_SERVER['REQUEST_METHOD']!==$m)out(['success'=>false,'message'=>'Méthode non autorisée.'],405);}
function login_user():?array{return $_SESSION['user']??null;}
function need_user():array{$u=login_user();if(!$u)out(['success'=>false,'message'=>'Connectez-vous pour continuer.'],401);return $u;}
function need_admin():array{$u=need_user();if($u['role']!=='admin')out(['success'=>false,'message'=>'Accès administrateur requis.'],403);return $u;}
function log_action(PDO $p,?int $uid,string $action,array $details=[]):void{$ip=$_SERVER['REMOTE_ADDR']??'';$hash=$ip?hash('sha256',$ip.'wdc-audit-salt'):null;$s=$p->prepare('INSERT INTO audit_logs(user_id,action,details,ip_hash) VALUES(?,?,?,?)');$s->execute([$uid,$action,json_encode($details),$hash]);}
