<?php
// admin/api/users/delete.php
require_once __DIR__ . '/../../../includes/auth.php';
requireAdmin(); header('Content-Type: application/json');
if(!canDo('can_manage_users')) jsonResponse('error','Permission denied.',403);
if(!verifyCsrf($_POST['csrf_token']??'')) jsonResponse('error','Invalid token.',403);

$uid=(int)($_POST['user_id']??0);
$admin=currentUser(); $pdo=db();
if($uid===$admin['user_id']) jsonResponse('error','Cannot delete own account.',400);

$u=$pdo->prepare('SELECT u.*,r.role_name FROM users u JOIN roles r ON u.role_id=r.role_id WHERE u.user_id=?');
$u->execute([$uid]); $u=$u->fetch();
if(!$u) jsonResponse('error','User not found.',404);
if($u['role_name']==='super_admin') jsonResponse('error','Cannot delete this account.',403);

$pdo->prepare('DELETE FROM users WHERE user_id=?')->execute([$uid]);
$pdo->prepare('INSERT INTO audit_logs (admin_id,action,target_type,target_id,details,ip_address) VALUES (?,?,?,?,?,?)')->execute([$admin['user_id'],'DELETE_USER','user',$uid,"Deleted: {$u['email']}",$_SERVER['REMOTE_ADDR']??'']);
jsonResponse('success','User removed.');
