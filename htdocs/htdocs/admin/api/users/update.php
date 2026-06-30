<?php
// admin/api/users/update.php
require_once __DIR__ . '/../../../includes/auth.php';
requireAdmin(); header('Content-Type: application/json');
if (!verifyCsrf($_POST['csrf_token']??'')) jsonResponse('error','Invalid token.',403);

$uid=(int)($_POST['user_id']??0);
if(!$uid) jsonResponse('error','User ID required.',422);

$admin=$adminUser=currentUser(); $pdo=db();
$target=$pdo->prepare('SELECT u.*,r.role_name FROM users u JOIN roles r ON u.role_id=r.role_id WHERE u.user_id=?');
$target->execute([$uid]); $target=$target->fetch();
if(!$target) jsonResponse('error','User not found.',404);
if($target['role_name']==='super_admin' && $admin['role_name']!=='super_admin') jsonResponse('error','Cannot modify this account.',403);

$fields=[]; $params=[];
if(isset($_POST['status']) && canDo('can_manage_users')){
    $allowed=['active','suspended','banned'];
    if(!in_array($_POST['status'],$allowed)) jsonResponse('error','Invalid status.',422);
    $fields[]='status=?'; $params[]=$_POST['status'];
}
if(isset($_POST['role_id']) && canDo('can_manage_roles')){
    $rid=(int)$_POST['role_id'];
    if(!$pdo->query("SELECT 1 FROM roles WHERE role_id=$rid")->fetch()) jsonResponse('error','Invalid role.',422);
    $fields[]='role_id=?'; $params[]=$rid;
}
if(!empty($_POST['first_name']) && canDo('can_manage_users')){ $fields[]='first_name=?'; $params[]=trim($_POST['first_name']); }
if(!empty($_POST['last_name'])  && canDo('can_manage_users')){ $fields[]='last_name=?';  $params[]=trim($_POST['last_name']); }
if(!empty($_POST['email'])      && canDo('can_manage_users')){
    if(!filter_var($_POST['email'],FILTER_VALIDATE_EMAIL)) jsonResponse('error','Invalid email.',422);
    $fields[]='email=?'; $params[]=$_POST['email'];
}
if(!empty($_POST['location'])){ $fields[]='location=?'; $params[]=trim($_POST['location']); }
if(!empty($_POST['new_password']) && canDo('can_manage_users')){
    if(strlen($_POST['new_password'])<8) jsonResponse('error','Password min 8 chars.',422);
    $fields[]='password_hash=?'; $params[]=password_hash($_POST['new_password'],PASSWORD_BCRYPT,['cost'=>12]);
}
if(empty($fields)) jsonResponse('error','Nothing to update.',422);

$params[]=$uid;
$pdo->prepare('UPDATE users SET '.implode(',',$fields).' WHERE user_id=?')->execute($params);
$pdo->prepare('INSERT INTO audit_logs (admin_id,action,target_type,target_id,ip_address) VALUES (?,?,?,?,?)')->execute([$admin['user_id'],'UPDATE_USER','user',$uid,$_SERVER['REMOTE_ADDR']??'']);

jsonResponse('success','User updated.');
