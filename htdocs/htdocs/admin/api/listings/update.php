<?php
// admin/api/listings/update.php
require_once __DIR__ . '/../../../includes/auth.php';
requireAdmin(); header('Content-Type: application/json');
if (!canDo('can_manage_listings')) jsonResponse('error','Permission denied.',403);
if (!verifyCsrf($_POST['csrf_token']??'')) jsonResponse('error','Invalid token.',403);

$id=(int)($_POST['listing_id']??0);
if (!$id) jsonResponse('error','Listing ID required.',422);

$pdo=db(); $admin=currentUser();
$l=$pdo->prepare('SELECT listing_id FROM listings WHERE listing_id=?'); $l->execute([$id]);
if (!$l->fetch()) jsonResponse('error','Listing not found.',404);

$fields=[]; $params=[];
$allowed=['pending','active','sold','rejected','archived','draft'];

if (isset($_POST['status'])){
    if (!in_array($_POST['status'],$allowed)) jsonResponse('error','Invalid status.',422);
    $fields[]='status=?'; $params[]=$_POST['status'];
}
if (isset($_POST['is_verified'])){
    $fields[]='is_verified=?'; $params[]=(int)$_POST['is_verified'];
}
if (empty($fields)) jsonResponse('error','Nothing to update.',422);

$params[]=$id;
$pdo->prepare('UPDATE listings SET '.implode(',',$fields).' WHERE listing_id=?')->execute($params);
$pdo->prepare('INSERT INTO audit_logs (admin_id,action,target_type,target_id,details,ip_address) VALUES (?,?,?,?,?,?)')
    ->execute([$admin['user_id'],'UPDATE_LISTING','listing',$id,
               'status='.($_POST['status']??'n/a'),$_SERVER['REMOTE_ADDR']??'']);

jsonResponse('success','Listing updated.');
