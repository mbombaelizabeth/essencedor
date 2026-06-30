<?php
// api/wishlist/toggle.php
require_once __DIR__ . '/../../includes/auth.php';
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse('error','Method not allowed',405);
if (!isLoggedIn()) jsonResponse('error','Sign in to save items.',401);

$body = json_decode(file_get_contents('php://input'), true) ?? [];
if (!verifyCsrf($body['csrf_token'] ?? '')) jsonResponse('error','Invalid token',403);
$lid  = (int)($body['listing_id'] ?? 0);
if (!$lid) jsonResponse('error','Invalid listing.',422);

$pdo = db(); $uid = currentUser()['user_id'];
$ex  = $pdo->prepare('SELECT wishlist_id FROM wishlists WHERE user_id=? AND listing_id=?');
$ex->execute([$uid,$lid]); $ex=$ex->fetch();

if ($ex) {
    $pdo->prepare('DELETE FROM wishlists WHERE wishlist_id=?')->execute([$ex['wishlist_id']]);
    $pdo->prepare('UPDATE listings SET wishlist_count=GREATEST(0,wishlist_count-1) WHERE listing_id=?')->execute([$lid]);
    $msg='Removed from wishlist.';
} else {
    $chk=$pdo->prepare("SELECT 1 FROM listings WHERE listing_id=? AND status='active'");
    $chk->execute([$lid]); if (!$chk->fetch()) jsonResponse('error','Listing not found.',404);
    $pdo->prepare('INSERT INTO wishlists (user_id,listing_id) VALUES (?,?)')->execute([$uid,$lid]);
    $pdo->prepare('UPDATE listings SET wishlist_count=wishlist_count+1 WHERE listing_id=?')->execute([$lid]);
    $msg='Added to wishlist.';
}
$cnt=(int)$pdo->query("SELECT COUNT(*) FROM wishlists WHERE user_id=$uid")->fetchColumn();
jsonResponse('success',$msg,200,['count'=>$cnt,'inWishlist'=>!$ex]);
