<?php
// admin/api/roles/update.php
require_once __DIR__ . '/../../../includes/auth.php';
requireRole(['super_admin']); header('Content-Type: application/json');
if (!verifyCsrf($_POST['csrf_token']??'')) jsonResponse('error','Invalid token.',403);

$rid=(int)($_POST['role_id']??0);
if (!$rid) jsonResponse('error','Role ID required.',422);

$pdo=db(); $admin=currentUser();
$r=$pdo->prepare('SELECT * FROM roles WHERE role_id=?'); $r->execute([$rid]); $r=$r->fetch();
if (!$r) jsonResponse('error','Role not found.',404);
if ($r['role_name']==='super_admin') jsonResponse('error','Super Admin permissions cannot be modified.',403);

$mu=isset($_POST['can_manage_users'])    ? 1 : 0;
$ml=isset($_POST['can_manage_listings']) ? 1 : 0;
$mr=isset($_POST['can_manage_roles'])    ? 1 : 0;
$vr=isset($_POST['can_view_reports'])    ? 1 : 0;
$ms=isset($_POST['can_manage_settings']) ? 1 : 0;

$pdo->prepare('UPDATE roles SET can_manage_users=?,can_manage_listings=?,can_manage_roles=?,can_view_reports=?,can_manage_settings=? WHERE role_id=?')
    ->execute([$mu,$ml,$mr,$vr,$ms,$rid]);
$pdo->prepare('INSERT INTO audit_logs (admin_id,action,target_type,target_id,details,ip_address) VALUES (?,?,?,?,?,?)')
    ->execute([$admin['user_id'],'UPDATE_ROLE','role',$rid,
               "Updated permissions for: {$r['role_name']}",$_SERVER['REMOTE_ADDR']??'']);

jsonResponse('success','Role permissions updated.');
