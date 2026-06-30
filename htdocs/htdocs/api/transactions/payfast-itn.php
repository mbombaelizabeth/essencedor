<?php
/**
 * Essence d'Or — PayFast ITN Handler
 * Receives payment confirmation from PayFast servers.
 * https://developers.payfast.co.za/docs#step_4_notify_url
 */

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';

// ── 1. Only accept POST from PayFast IPs ──────────────────────
$pfValidIPs = [
    '197.97.145.144', '197.97.145.145', '197.97.145.146', '197.97.145.147',
    '196.33.227.224', '196.33.227.225', '196.33.227.226', '196.33.227.227',
    // Sandbox
    '127.0.0.1',
];
$remoteIp = $_SERVER['REMOTE_ADDR'] ?? '';

// In production, strictly validate. In sandbox we allow local.
$isSandbox = (PF_URL === 'https://sandbox.payfast.co.za/eng/process');
if (!$isSandbox && !in_array($remoteIp, $pfValidIPs, true)) {
    http_response_code(403);
    error_log('[ITN] Invalid IP: ' . $remoteIp);
    exit;
}

// ── 2. Read raw POST ──────────────────────────────────────────
$rawPost = file_get_contents('php://input');
parse_str($rawPost, $pfPost);

// Log ITN
$pdo = db();
$pdo->prepare("
    INSERT INTO payfast_itn_log (pf_payment_id, payment_status, amount_gross, raw_post, ip_address)
    VALUES (?, ?, ?, ?, ?)
")->execute([
    $pfPost['pf_payment_id']  ?? null,
    $pfPost['payment_status'] ?? null,
    (float)($pfPost['amount_gross'] ?? 0),
    $rawPost,
    $remoteIp,
]);

// ── 3. Validate signature ─────────────────────────────────────
$received  = $pfPost['signature'] ?? '';
$toSign    = $pfPost;
unset($toSign['signature']);
$expected  = pfSignature($toSign, PF_PASSPHRASE !== '' ? PF_PASSPHRASE : null);

if (!hash_equals($expected, $received)) {
    error_log('[ITN] Signature mismatch.');
    http_response_code(200); // PayFast requires 200 even on rejection
    exit;
}

// ── 4. Confirm with PayFast server ────────────────────────────
$pfHost  = $isSandbox ? 'sandbox.payfast.co.za' : 'www.payfast.co.za';
$pfQuery = http_build_query($pfPost);

$ctx = stream_context_create([
    'http' => [
        'method'  => 'POST',
        'header'  => "Content-Type: application/x-www-form-urlencoded\r\nContent-Length: " . strlen($pfQuery) . "\r\n",
        'content' => $pfQuery,
        'timeout' => 10,
    ],
]);
$resp = @file_get_contents("https://$pfHost/eng/query/validate", false, $ctx);
if (trim($resp) !== 'VALID') {
    error_log('[ITN] PayFast validation failed: ' . $resp);
    http_response_code(200);
    exit;
}

// ── 5. Process payment ────────────────────────────────────────
$txnId         = (int)($pfPost['custom_int1']   ?? 0);
$listingId     = (int)($pfPost['custom_int2']   ?? 0);
$paymentStatus = $pfPost['payment_status'] ?? '';
$amountGross   = (float)($pfPost['amount_gross'] ?? 0);
$pfPaymentId   = $pfPost['pf_payment_id'] ?? '';

if (!$txnId || !$listingId) {
    error_log('[ITN] Missing custom fields.');
    http_response_code(200);
    exit;
}

// Fetch transaction
$txnStmt = $pdo->prepare('SELECT * FROM transactions WHERE transaction_id=? LIMIT 1');
$txnStmt->execute([$txnId]);
$txn = $txnStmt->fetch();

if (!$txn) {
    error_log('[ITN] Transaction not found: ' . $txnId);
    http_response_code(200);
    exit;
}

// Verify amount matches (within 1 cent tolerance)
if (abs($amountGross - (float)$txn['amount']) > 0.01) {
    error_log("[ITN] Amount mismatch. Expected {$txn['amount']}, got $amountGross");
    http_response_code(200);
    exit;
}

if ($paymentStatus === 'COMPLETE' && $txn['status'] === 'pending') {
    $pdo->beginTransaction();
    try {
        // Move transaction to escrow
        $pdo->prepare("
            UPDATE transactions
            SET status='escrow', pf_payment_id=?, updated_at=NOW()
            WHERE transaction_id=?
        ")->execute([$pfPaymentId, $txnId]);

        // Mark listing as sold
        $pdo->prepare("UPDATE listings SET status='sold' WHERE listing_id=?")->execute([$listingId]);

        // Update itn log with transaction id
        $pdo->prepare("UPDATE payfast_itn_log SET transaction_id=? WHERE pf_payment_id=?")
            ->execute([$txnId, $pfPaymentId]);

        $pdo->commit();
        error_log("[ITN] Transaction $txnId moved to escrow. Listing $listingId marked sold.");
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log('[ITN] DB error: ' . $e->getMessage());
    }
} elseif (in_array($paymentStatus, ['FAILED', 'CANCELLED'], true) && $txn['status'] === 'pending') {
    $pdo->prepare("UPDATE transactions SET status='refunded', updated_at=NOW() WHERE transaction_id=?")->execute([$txnId]);
}

http_response_code(200);
echo 'OK';
