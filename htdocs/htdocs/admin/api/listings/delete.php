<?php
// admin/api/listings/delete.php
require_once __DIR__ . '/../../../includes/auth.php';
requireAdmin(); header('Content-Type: application/json');
if (!canDo('can_manage_listings')) jsonResponse('error','Permission denied.',403);
if (!verifyCsrf($_POST['csrf_token']??'')) jsonResponse('error','Invalid token.',403);

$id=(int)($_POST['listing_id']??0);
if (!$id) jsonResponse('error','Listing ID required.',422);

$pdo=db(); $admin=currentUser();
$l=$pdo->prepare('SELECT title FROM listings WHERE listing_id=?'); $l->execute([$id]); $l=$l->fetch();
if (!$l) jsonResponse('error','Listing not found.',404);

// Cannot delete listing that has an active/escrow transaction
$txn=$pdo->prepare("SELECT 1 FROM transactions WHERE listing_id=? AND status IN ('pending','escrow') LIMIT 1");
$txn->execute([$id]);
if ($txn->fetch()) jsonResponse('error','Cannot delete a listing with an active transaction.',400);

$pdo->prepare('DELETE FROM listings WHERE listing_id=?')->execute([$id]);
$pdo->prepare('INSERT INTO audit_logs (admin_id,action,target_type,target_id,details,ip_address) VALUES (?,?,?,?,?,?)')
    ->execute([$admin['user_id'],'DELETE_LISTING','listing',$id,
               'Deleted: '.$l['title'],$_SERVER['REMOTE_ADDR']??'']);

jsonResponse('success','Listing deleted.');
