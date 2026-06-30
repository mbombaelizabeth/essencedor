<?php
/**
 * Essence d'Or — Transaction Initiation
 * Creates DB record then redirects buyer to PayFast.
 */
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(SITE_URL . '/pages/browse.php');

$csrf = $_POST['csrf_token'] ?? '';
if (!verifyCsrf($csrf)) redirect(SITE_URL . '/pages/browse.php');

$listingId = (int)($_POST['listing_id'] ?? 0);
if (!$listingId) redirect(SITE_URL . '/pages/browse.php');

$pdo   = db();
$buyer = currentUser();

// Fetch listing + seller username in one query
$lStmt = $pdo->prepare("
    SELECT l.*, u.username AS seller_username
    FROM listings l
    JOIN users u ON l.seller_id = u.user_id
    WHERE l.listing_id = ? AND l.status = 'active'
    LIMIT 1
");
$lStmt->execute([$listingId]);
$listing = $lStmt->fetch();

if (!$listing) redirect(SITE_URL . '/pages/browse.php');
if ($listing['seller_id'] === $buyer['user_id']) redirect(SITE_URL . '/pages/listing.php?id=' . $listingId);

// Prevent duplicate pending transactions
$dupStmt = $pdo->prepare("
    SELECT transaction_id FROM transactions
    WHERE buyer_id = ? AND listing_id = ? AND status = 'escrow'
    LIMIT 1
");
$dupStmt->execute([$buyer['user_id'], $listingId]);
if ($dupStmt->fetch()) redirect(SITE_URL . '/pages/dashboard.php?dup=1');

// Shipping
$shippingMethod   = $_POST['shipping_method'] ?? 'collection';
$availableMethods = explode(',', $listing['shipping_methods'] ?? 'paxi,collection');
if (!in_array($shippingMethod, $availableMethods) || !isset(SHIPPING_RATES[$shippingMethod])) {
    $shippingMethod = $availableMethods[0] ?? 'collection';
}
$shippingCost  = (float)SHIPPING_RATES[$shippingMethod]['price'];
$shippingLabel = SHIPPING_RATES[$shippingMethod]['label'];

// Financials — commission on item price only, shipping passed through to seller
$commission   = round($listing['price'] * COMMISSION_RATE, 2);
$sellerPayout = round($listing['price'] - $commission + $shippingCost, 2);
$totalAmount  = round($listing['price'] + $shippingCost, 2);

// Create transaction + auto-messages
$pdo->beginTransaction();
try {
    // 1. Create transaction record
    $pdo->prepare("
        INSERT INTO transactions
            (buyer_id, seller_id, listing_id, amount, commission, seller_payout, shipping_method, shipping_cost, status, pf_item_name)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)
    ")->execute([
        $buyer['user_id'],
        $listing['seller_id'],
        $listingId,
        $listing['price'],
        $commission,
        $sellerPayout,
        $shippingMethod,
        $shippingCost,
        mb_substr($listing['title'], 0, 100),
    ]);
    $txnId = (int)$pdo->lastInsertId();

    // 2. Mark listing as sold
    

    // 3. Auto-message to SELLER (from buyer's account)
    $sellerMsg = "A purchase has been made for your listing (Action Required!!!): \"{$listing['title']}\".\n\n"
        . "Buyer: @{$buyer['username']}\n"
        . "Amount: " . formatZARPlain($listing['price']) . "\n"
        . "Shipping: {$shippingLabel} (" . ($shippingCost > 0 ? 'R' . number_format($shippingCost, 2) : 'Free'). ")\n"
        . "Your payout: " . formatZARPlain($sellerPayout) . "\n\n"
        . "Payment is held in escrow. Please dispatch the item within 3 business days and share the tracking number "
        . "details here. Payment will be released once the buyer confirms receipt.";

    $pdo->prepare("
        INSERT INTO messages (sender_id, receiver_id, listing_id, body)
        VALUES (?, ?, ?, ?)
    ")->execute([$buyer['user_id'], $listing['seller_id'], $listingId, $sellerMsg]);

    // 4. Auto-message to BUYER confirming purchase
    $buyerMsg = "Your purchase of \"{$listing['title']}\" is confirmed.\n\n"
        . "Seller: @{$listing['seller_username']}\n"
        . "Amount paid: " . formatZARPlain($listing['price']) . "\n"
        . "Transaction ID: #{$txnId}\n\n"
        . "Payment is held in escrow. Once you receive the item, go to your dashboard "
        . "and click \"Confirm Receipt\" to release payment to the seller. "
        . "Reply to this message if you have any questions for the seller.";

    $pdo->prepare("
        INSERT INTO messages (sender_id, receiver_id, listing_id, body)
        VALUES (?, ?, ?, ?)
    ")->execute([$listing['seller_id'], $buyer['user_id'], $listingId, $buyerMsg]);

    $pdo->commit();

} catch (Exception $e) {
    $pdo->rollBack();
    error_log('[TXN] Create failed: ' . $e->getMessage());
    redirect(SITE_URL . '/pages/listing.php?id=' . $listingId . '&error=txn');
}

// ── Build PayFast form ────────────────────────────────────────
$pfData = [
    'merchant_id'      => PF_MERCHANT_ID,
    'merchant_key'     => PF_MERCHANT_KEY,
    'return_url'       => PF_RETURN_URL,
    'cancel_url'       => PF_CANCEL_URL,
    'notify_url'       => PF_NOTIFY_URL,
    'name_first'       => $buyer['first_name'],
    'name_last'        => $buyer['last_name'],
    'email_address'    => $buyer['email'],
    'm_payment_id'     => (string)$txnId,
    'amount'           => number_format($totalAmount, 2, '.', ''),
    'item_name'        => mb_substr($listing['title'], 0, 100),
    'item_description' => "Essence d'Or Marketplace — Listing #" . $listingId,
    'custom_int1'      => (string)$txnId,
    'custom_int2'      => (string)$listingId,
    'custom_str1'      => (string)$buyer['user_id'],
];

if (PF_PASSPHRASE !== '') {
    $pfData['signature'] = pfSignature($pfData, PF_PASSPHRASE);
} else {
    $pfData['signature'] = pfSignature($pfData);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Redirecting to PayFast&hellip;</title>
  <meta name="robots" content="noindex">
  <style>
    body {
      background:#0C0A06; color:#9A8A6A;
      font-family:sans-serif;
      display:flex; align-items:center; justify-content:center;
      min-height:100vh;
    }
  </style>
</head>
<body>
<div style="text-align:center;">
  <p style="font-size:.85rem; letter-spacing:.1em; margin-bottom:16px;">
    Redirecting to secure payment&hellip;
  </p>
  <p style="font-size:.72rem; color:#5A4E38;">Powered by PayFast</p>
</div>
<form id="pfForm" action="<?= PF_URL ?>" method="POST">
  <?php foreach ($pfData as $k => $v): ?>
    <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
  <?php endforeach; ?>
</form>
<script>document.getElementById('pfForm').submit();</script>
</body>
</html>