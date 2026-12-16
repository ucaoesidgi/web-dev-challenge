<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/src/bootstrap.php';
try{$a=$_GET['action']??'';$p=db();
switch($a){
case 'me':method_is('GET');out(['success'=>true,'user'=>login_user()]);
case 'register':
 method_is('POST');$d=input_data();$name=trim((string)($d['name']??''));$email=strtolower(trim((string)($d['email']??'')));$pw=(string)($d['password']??'');
 if(mb_strlen($name)<2||mb_strlen($name)>100||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($pw)<8||strlen($pw)>200)out(['success'=>false,'message'=>'Nom, e-mail ou mot de passe invalide (8 caractères minimum).'],422);
 try{$s=$p->prepare('INSERT INTO users(name,email,password_hash) VALUES(?,?,?)');$s->execute([$name,$email,password_hash($pw,PASSWORD_DEFAULT)]);}catch(PDOException $e){if($e->getCode()==='23000')out(['success'=>false,'message'=>'Cette adresse e-mail est déjà utilisée.'],409);throw $e;}
 $u=['id'=>(int)$p->lastInsertId(),'name'=>$name,'email'=>$email,'role'=>'voter'];session_regenerate_id(true);$_SESSION['user']=$u;log_action($p,$u['id'],'register');out(['success'=>true,'message'=>'Compte créé.','user'=>$u],201);
case 'login':
 method_is('POST');$d=input_data();$email=strtolower(trim((string)($d['email']??'')));$pw=(string)($d['password']??'');$s=$p->prepare('SELECT id,name,email,password_hash,role,is_active FROM users WHERE email=?');$s->execute([$email]);$r=$s->fetch();
 if(!$r||!password_verify($pw,$r['password_hash'])||!(int)$r['is_active'])out(['success'=>false,'message'=>'Identifiants incorrects ou compte désactivé.'],401);
 session_regenerate_id(true);$u=['id'=>(int)$r['id'],'name'=>$r['name'],'email'=>$r['email'],'role'=>$r['role']];$_SESSION['user']=$u;log_action($p,$u['id'],'login');out(['success'=>true,'message'=>'Connexion réussie.','user'=>$u]);
case 'logout':method_is('POST');$_SESSION=[];if(ini_get('session.use_cookies')){$c=session_get_cookie_params();setcookie(session_name(),'',time()-42000,$c['path'],$c['domain']??'',$c['secure'],$c['httponly']);}session_destroy();out(['success'=>true,'message'=>'Déconnexion effectuée.']);
case 'weeks':method_is('GET');out(['success'=>true,'weeks'=>$p->query('SELECT id,week_number,title,starts_at,ends_at,status FROM weeks ORDER BY week_number')->fetchAll()]);
case 'projects':
 method_is('GET');$sql="SELECT p.id,p.title,p.description,p.technologies,p.image_url,p.demo_url,p.github_url,p.group_id,g.name group_name,p.week_id,w.week_number,IF(w.status='closed',1,0) results_visible,IF(w.status='closed',(SELECT COUNT(*) FROM votes v WHERE v.project_id=p.id),NULL) vote_count FROM projects p JOIN groups g ON g.id=p.group_id JOIN weeks w ON w.id=p.week_id WHERE p.status='published' ORDER BY w.week_number,p.group_id";out(['success'=>true,'projects'=>$p->query($sql)->fetchAll()]);
case 'vote':
 method_is('POST');$u=need_user();$d=input_data();$pid=(int)($d['project_id']??0);$p->beginTransaction();$s=$p->prepare("SELECT p.id,p.week_id,w.status FROM projects p JOIN weeks w ON w.id=p.week_id WHERE p.id=? AND p.status='published' FOR UPDATE");$s->execute([$pid]);$pr=$s->fetch();
 if(!$pr){$p->rollBack();out(['success'=>false,'message'=>'Projet indisponible.'],404);}if($pr['status']!=='open'){$p->rollBack();out(['success'=>false,'message'=>'Les votes ne sont pas ouverts pour cette semaine.'],409);}
 try{$s=$p->prepare('INSERT INTO votes(user_id,project_id,week_id) VALUES(?,?,?)');$s->execute([$u['id'],$pid,$pr['week_id']]);}catch(PDOException $e){$p->rollBack();if($e->getCode()==='23000')out(['success'=>false,'message'=>'Vous avez déjà voté cette semaine.'],409);throw $e;}
 log_action($p,$u['id'],'vote',['project_id'=>$pid,'week_id'=>$pr['week_id']]);$p->commit();out(['success'=>true,'message'=>'Votre vote a été enregistré. Merci !'],201);
case 'results':
 method_is('GET');$sql="SELECT w.id week_id,w.week_number,p.id project_id,p.title project_title,g.name group_name,COUNT(v.id) votes FROM weeks w JOIN projects p ON p.week_id=w.id AND p.status='published' JOIN groups g ON g.id=p.group_id LEFT JOIN votes v ON v.project_id=p.id WHERE w.status='closed' GROUP BY w.id,w.week_number,p.id,p.title,g.name ORDER BY w.week_number,votes DESC";out(['success'=>true,'results'=>$p->query($sql)->fetchAll()]);
case 'overall':
 method_is('GET');$sql="SELECT g.id group_id,g.name group_name,COUNT(v.id) votes FROM groups g JOIN projects pr ON pr.group_id=g.id AND pr.status='published' JOIN weeks w ON w.id=pr.week_id AND w.status='closed' LEFT JOIN votes v ON v.project_id=pr.id GROUP BY g.id,g.name ORDER BY votes DESC";out(['success'=>true,'results'=>$p->query($sql)->fetchAll()]);
case 'admin_create_project':
 method_is('POST');$u=need_admin();$d=input_data();$g=(int)($d['group_id']??0);$w=(int)($d['week_id']??0);$t=trim((string)($d['title']??''));$desc=trim((string)($d['description']??''));if($g<1||$g>10||$w<1||$w>11||mb_strlen($t)<3||mb_strlen($t)>150||mb_strlen($desc)<10)out(['success'=>false,'message'=>'Vérifiez groupe, semaine, titre et description.'],422);
 foreach(['image_url','demo_url','github_url'] as $f){$v=trim((string)($d[$f]??''));if($v!==''&&(!filter_var($v,FILTER_VALIDATE_URL)||!in_array(parse_url($v,PHP_URL_SCHEME),['http','https'],true)))out(['success'=>false,'message'=>'URL invalide. Utilisez HTTP ou HTTPS.'],422);}
 try{$s=$p->prepare("INSERT INTO projects(group_id,week_id,title,description,technologies,image_url,demo_url,github_url,status) VALUES(?,?,?,?,?,?,?,?, 'published')");$s->execute([$g,$w,$t,$desc,$d['technologies']??'HTML, CSS, JavaScript',$d['image_url']?:null,$d['demo_url']?:null,$d['github_url']?:null]);}catch(PDOException $e){if($e->getCode()==='23000')out(['success'=>false,'message'=>'Ce groupe a déjà un projet pour cette semaine.'],409);throw $e;}
 log_action($p,$u['id'],'project_created');out(['success'=>true,'message'=>'Projet publié.'],201);
case 'admin_set_week':
 method_is('POST');$u=need_admin();$d=input_data();$w=(int)($d['week_id']??0);$st=(string)($d['status']??'');if($w<1||$w>11||!in_array($st,['scheduled','open','closed'],true))out(['success'=>false,'message'=>'Paramètres invalides.'],422);
 if($st==='open'){$s=$p->prepare("SELECT COUNT(*) FROM weeks WHERE status='open' AND id<>?");$s->execute([$w]);if((int)$s->fetchColumn())out(['success'=>false,'message'=>'Fermez la semaine actuellement ouverte avant d’en ouvrir une autre.'],409);}
 $s=$p->prepare('UPDATE weeks SET status=? WHERE id=?');$s->execute([$st,$w]);log_action($p,$u['id'],'week_status',['week'=>$w,'status'=>$st]);out(['success'=>true,'message'=>'Statut de la semaine mis à jour.']);
default:out(['success'=>false,'message'=>'Action API inconnue.'],404);
}}catch(Throwable $e){error_log((string)$e);$debug=(getenv('APP_DEBUG')?:'false')==='true';out(['success'=>false,'message'=>$debug?$e->getMessage():'Erreur serveur. Vérifiez la configuration PHP/MySQL.'],500);}
