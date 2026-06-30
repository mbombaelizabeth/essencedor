<?php
/**
 * Essence d'Or — Transaction Cancel Handler
 * Called by PayFast when buyer cancels payment.
 */
require_once __DIR__ . '/../../includes/auth.php';

$pdo = db();

// Get the most recent pending transaction for this buyer
// PayFast sends the buyer back here — we find their latest pending txn
$buyerId = null;
if (isLoggedIn()) {
    $u       = currentUser();
    $buyerId = $u['user_id'];
}

if ($buyerId) {
    // Find their latest pending transaction
    $txnStmt = $pdo->prepare("
        SELECT t.transaction_id, t.listing_id
        FROM transactions t
        WHERE t.buyer_id = ? AND t.status = 'pending'
        ORDER BY t.created_at DESC
        LIMIT 1
    ");
    $txnStmt->execute([$buyerId]);
    $txn = $txnStmt->fetch();

    if ($txn) {
        $pdo->beginTransaction();
        try {
            // Mark transaction as cancelled
            $pdo->prepare("
                UPDATE transactions
                SET status = 'refunded', updated_at = NOW()
                WHERE transaction_id = ?
            ")->execute([$txn['transaction_id']]);

            // Re-activate the listing so others can buy it
            $pdo->prepare("
                UPDATE listings
                SET status = 'active'
                WHERE listing_id = ?
            ")->execute([$txn['listing_id']]);

            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('[CANCEL] DB error: ' . $e->getMessage());
        }
    }
}

// Redirect buyer back to browse with a message
redirect(SITE_URL . '/pages/browse.php?cancelled=1');