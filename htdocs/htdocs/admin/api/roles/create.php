<?php
// admin/api/roles/create.php
require_once __DIR__ . '/../../../includes/auth.php';
requireRole(['super_admin']); header('Content-Type: application/json');
if (!verifyCsrf($_POST['csrf_token']??'')) jsonResponse('error','Invalid token.',403);

$name  = strtolower(trim($_POST['role_name'] ?? ''));
$label = trim($_POST['label']       ?? '');
$desc  = trim($_POST['description'] ?? '');

if (!$name || !preg_match('/^[a-z_]{2,50}$/', $name)) jsonResponse('error','Invalid role name (lowercase letters and underscores, 2–50 chars).',422);
if (!$label) jsonResponse('error','Label is required.',422);

$pdo=db(); $admin=currentUser();
$ex=$pdo->prepare('SELECT 1 FROM roles WHERE role_name=?'); $ex->execute([$name]);
if ($ex->fetch()) jsonResponse('error','A role with that name already exists.',409);

$mu=isset($_POST['can_manage_users'])    ? 1 : 0;
$ml=isset($_POST['can_manage_listings']) ? 1 : 0;
$mr=isset($_POST['can_manage_roles'])    ? 1 : 0;
$vr=isset($_POST['can_view_reports'])    ? 1 : 0;
$ms=isset($_POST['can_manage_settings']) ? 1 : 0;

$pdo->prepare('INSERT INTO roles (role_name,label,description,can_manage_users,can_manage_listings,can_manage_roles,can_view_reports,can_manage_settings) VALUES (?,?,?,?,?,?,?,?)')
    ->execute([$name,$label,$desc ?: null,$mu,$ml,$mr,$vr,$ms]);
$newId=$pdo->lastInsertId();

$pdo->prepare('INSERT INTO audit_logs (admin_id,action,target_type,target_id,details,ip_address) VALUES (?,?,?,?,?,?)')
    ->execute([$admin['user_id'],'CREATE_ROLE','role',$newId,
               "Created role: $name",$_SERVER['REMOTE_ADDR']??'']);

jsonResponse('success',"Role \"$label\" created."  ,200,['role_id'=>$newId]);
