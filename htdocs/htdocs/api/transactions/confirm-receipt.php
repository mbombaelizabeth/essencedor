<?php
require_once __DIR__ . '/../../includes/auth.php';
header('Content-Type: application/json');
requireLogin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse('error','Method not allowed',405);

$csrf  = $_POST['csrf_token'] ?? '';
if (!verifyCsrf($csrf)) jsonResponse('error','Invalid token',403);

$txnId = (int)($_POST['transaction_id'] ?? 0);
if (!$txnId) jsonResponse('error','Transaction ID required',422);

$buyer = currentUser();
$pdo   = db();

$txn = $pdo->prepare('SELECT * FROM transactions WHERE transaction_id=? AND buyer_id=? AND status="escrow" LIMIT 1');
$txn->execute([$txnId, $buyer['user_id']]);
$txn = $txn->fetch();

if (!$txn) jsonResponse('error','Transaction not found or not in escrow.',404);

$pdo->beginTransaction();
try {
    // Release escrow → seller
    $pdo->prepare("
        UPDATE transactions
        SET status='released', buyer_confirmed=1, escrow_released_at=NOW(), updated_at=NOW()
        WHERE transaction_id=?
    ")->execute([$txnId]);

    // Update seller stats
    $pdo->prepare("UPDATE users SET total_sales=total_sales+1 WHERE user_id=?")->execute([$txn['seller_id']]);

    $pdo->commit();
    jsonResponse('success','Receipt confirmed. Payment released to seller.', 200, ['txn_id' => $txnId]);
} catch (Exception $e) {
    $pdo->rollBack();
    error_log('[CONFIRM] Failed: ' . $e->getMessage());
    jsonResponse('error','An error occurred. Please contact support.',500);
}
