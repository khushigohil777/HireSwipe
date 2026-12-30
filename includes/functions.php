<?php
declare(strict_types=1);
function e(?string $v): string { return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8'); }
function redirect(string $to): never { header('Location: ' . BASE_URL . $to); exit; }
function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_check(): void { if ($_SERVER['REQUEST_METHOD']==='POST' && !hash_equals($_SESSION['csrf']??'',$_POST['csrf']??'')) { http_response_code(419); exit('Invalid request token. Refresh and try again.'); } }
function current_user(): ?array { return $_SESSION['user'] ?? null; }
function require_login(): void { if (!current_user()) redirect('/login.php'); }
function flash(string $msg): void { $_SESSION['flash']=$msg; }
function take_flash(): ?string { $m=$_SESSION['flash']??null; unset($_SESSION['flash']); return $m; }
function active_role(): string { return $_SESSION['role']??'employee'; }
function require_role(string $role): void { require_login(); if(active_role()!==$role) redirect('/switch-role.php'); }
function notify(PDO $pdo,int $uid,string $title,string $body): void { $q=$pdo->prepare('INSERT INTO notifications(user_id,title,body) VALUES(?,?,?)');$q->execute([$uid,$title,$body]); }
function profile_row(PDO $pdo,string $table,int $uid): ?array { if(!in_array($table,['employee_profiles','employer_profiles'],true)) throw new InvalidArgumentException('Invalid profile table');$q=$pdo->prepare("SELECT * FROM $table WHERE user_id=?");$q->execute([$uid]);return $q->fetch()?:null; }
function upload_file(string $field,string $prefix,array $allowed,int $maxBytes=5242880): ?string {
 if(empty($_FILES[$field])||$_FILES[$field]['error']===UPLOAD_ERR_NO_FILE)return null;
 $f=$_FILES[$field]; if($f['error']!==UPLOAD_ERR_OK||$f['size']>$maxBytes)throw new RuntimeException('Upload failed or file is too large.');
 $ext=strtolower(pathinfo($f['name'],PATHINFO_EXTENSION));if(!in_array($ext,$allowed,true))throw new RuntimeException('Unsupported file format.');$mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);$valid=['jpg'=>['image/jpeg'],'jpeg'=>['image/jpeg'],'png'=>['image/png'],'webp'=>['image/webp'],'pdf'=>['application/pdf'],'doc'=>['application/msword','application/vnd.ms-word'],'docx'=>['application/vnd.openxmlformats-officedocument.wordprocessingml.document','application/zip']];if(!in_array($mime,$valid[$ext]??[],true))throw new RuntimeException('The uploaded file content does not match its extension.');
 if(!is_dir(UPLOAD_DIR)&&!mkdir(UPLOAD_DIR,0755,true))throw new RuntimeException('Upload folder is unavailable.');
 $name=$prefix.'_'.bin2hex(random_bytes(12)).'.'.$ext;$dest=UPLOAD_DIR.'/'.$name;
 if(!move_uploaded_file($f['tmp_name'],$dest))throw new RuntimeException('Could not save uploaded file.');return $name;
}
function notify_pref(PDO $pdo,int $uid,string $key): bool { $q=$pdo->prepare('SELECT '.$key.' FROM notification_preferences WHERE user_id=?');$q->execute([$uid]);$v=$q->fetchColumn();return $v===false?true:(bool)$v; }
