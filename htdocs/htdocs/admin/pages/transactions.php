<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdmin();
$pageTitle = 'Transactions';
$pdo = db();

$status = $_GET['status'] ?? '';
$pg     = max(1,(int)($_GET['page']??1));
$lmt    = 20; $off=($pg-1)*$lmt;

$where  = $status ? "WHERE t.status='" . $pdo->quote($status) . "'" : '';
// safer: use prepared statement approach
$params = [];
if ($status) { $wStr = "WHERE t.status=?"; $params[]=$status; } else { $wStr=''; }

$cS=$pdo->prepare("SELECT COUNT(*) FROM transactions t $wStr");
$cS->execute($params); $total=(int)$cS->fetchColumn();
$pages=max(1,ceil($total/$lmt));

$rows=$pdo->prepare("
    SELECT t.*, l.title, ub.username AS buyer, us.username AS seller
    FROM transactions t
    JOIN listings l  ON t.listing_id=l.listing_id
    JOIN users ub    ON t.buyer_id=ub.user_id
    JOIN users us    ON t.seller_id=us.user_id
    $wStr ORDER BY t.created_at DESC LIMIT $lmt OFFSET $off
");
$rows->execute($params); $txns=$rows->fetchAll();

// Summary stats
$revenue   = (float)$pdo->query("SELECT COALESCE(SUM(commission),0)    FROM transactions WHERE status='released'")->fetchColumn();
$volume    = (float)$pdo->query("SELECT COALESCE(SUM(amount),0)        FROM transactions WHERE status IN ('released','escrow')")->fetchColumn();
$inEscrow  = (float)$pdo->query("SELECT COALESCE(SUM(amount),0)        FROM transactions WHERE status='escrow'")->fetchColumn();
$txnCount  = (int)  $pdo->query("SELECT COUNT(*)                       FROM transactions WHERE status='released'")->fetchColumn();

$counts=[];
foreach (['','pending','escrow','released','refunded','disputed'] as $s){
    $counts[$s]=(int)$pdo->query("SELECT COUNT(*) FROM transactions".($s?" WHERE status='$s'":''))->fetchColumn();
}

include __DIR__ . '/../../includes/admin-header.php';
?>

<div class="page-hrow">
  <div><div class="page-title">Transactions</div><div class="page-sub">PayFast escrow payment records</div></div>
</div>

<div class="stats-row" style="grid-template-columns:repeat(3,1fr);">
  <div class="stat-card g">
    <div class="sc-label">Platform Revenue (Commission)</div>
    <div class="sc-val" style="font-size:1.3rem;"><?= formatZAR($revenue) ?></div>
    <div class="sc-sub"><?= $txnCount ?> completed transaction<?= $txnCount!=1?'s':'' ?></div>
  </div>
  <div class="stat-card b">
    <div class="sc-label">Total Traded Volume</div>
    <div class="sc-val" style="font-size:1.3rem;"><?= formatZAR($volume) ?></div>
    <div class="sc-sub">Released + in escrow</div>
  </div>
  <div class="stat-card <?= $inEscrow>0?'g':'gr' ?>">
    <div class="sc-label">Currently in Escrow</div>
    <div class="sc-val" style="font-size:1.3rem;"><?= formatZAR($inEscrow) ?></div>
    <div class="sc-sub"><?= $counts['escrow'] ?> transaction<?= $counts['escrow']!=1?'s':'' ?> awaiting confirmation</div>
  </div>
</div>

<!-- Status tabs -->
<div style="display:flex;gap:0;border-bottom:1px solid var(--border);margin-bottom:16px;flex-wrap:wrap;">
  <?php
  $tabs=[''=>'All','pending'=>'Pending','escrow'=>'In Escrow','released'=>'Released','refunded'=>'Refunded','disputed'=>'Disputed'];
  foreach ($tabs as $sv=>$sl): ?>
  <a href="?status=<?= $sv ?>"
     style="padding:8px 16px;font-size:0.72rem;font-weight:600;border-bottom:2px solid <?= $status===$sv?'var(--gold)':'transparent' ?>;color:<?= $status===$sv?'var(--gold)':'var(--text-mid)' ?>;white-space:nowrap;">
    <?= $sl ?> <span style="opacity:0.6;">(<?= $counts[$sv] ?>)</span>
  </a>
  <?php endforeach; ?>
</div>

<div class="card">
  <div style="overflow-x:auto;">
  <table class="tbl">
    <thead>
      <tr>
        <th>#</th><th>Listing</th><th>Buyer</th><th>Seller</th>
        <th>Amount</th><th>Commission</th><th>Seller Payout</th>
        <th>Status</th><th>PayFast ID</th><th>Date</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($txns as $t): ?>
      <tr>
        <td style="font-size:0.62rem;color:var(--text-lt);font-family:monospace;">#<?= $t['transaction_id'] ?></td>
        <td style="max-width:160px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
          <a href="<?= SITE_URL ?>/pages/listing.php?id=<?= $t['listing_id'] ?>" target="_blank"
             style="font-size:0.78rem;color:var(--text);font-weight:500;"><?= e($t['title']) ?></a>
        </td>
        <td style="font-size:0.74rem;color:var(--text-mid);">@<?= e($t['buyer']) ?></td>
        <td style="font-size:0.74rem;color:var(--text-mid);">@<?= e($t['seller']) ?></td>
        <td style="font-weight:700;font-size:0.78rem;white-space:nowrap;"><?= formatZAR($t['amount']) ?></td>
        <td style="font-size:0.78rem;white-space:nowrap;color:var(--gold);"><?= formatZAR($t['commission']) ?></td>
        <td style="font-size:0.78rem;white-space:nowrap;"><?= formatZAR($t['seller_payout']) ?></td>
        <td>
          <?php
$txnLabels = [
    'pending'  => 'Awaiting Payment',
    'escrow'   => 'Paid — In Escrow',
    'released' => 'Completed',
    'refunded' => 'Refunded',
    'disputed' => 'Disputed',
];
?>
<?php
$txnLabels = [
    'pending'  => 'Awaiting Payment',
    'escrow'   => 'Paid — In Escrow',
    'released' => 'Completed',
    'refunded' => 'Cancelled',
    'disputed' => 'Disputed',
];
?>
<span class="badge badge-<?= $t['status']==='released'?'active-l':$t['status'] ?>">
    <?= $txnLabels[$t['status']] ?? ucfirst($t['status']) ?>
</span>
<?php if ($t['buyer_confirmed']): ?>
    <div style="font-size:0.6rem;color:var(--success);margin-top:2px;">✓ Buyer confirmed</div>
<?php elseif ($t['status']==='escrow'): ?>
    <div style="font-size:0.6rem;color:var(--warn);margin-top:2px;">⏳ Awaiting buyer confirmation</div>
<?php endif; ?>
          <?php if ($t['buyer_confirmed']): ?>
            <div style="font-size:0.6rem;color:var(--success);margin-top:2px;">Buyer confirmed</div>
          <?php endif; ?>
        </td>
        <td style="font-size:0.62rem;color:var(--text-lt);font-family:monospace;"><?= $t['pf_payment_id'] ? e(substr($t['pf_payment_id'],0,14)).'…' : '—' ?></td>
        <td style="font-size:0.66rem;color:var(--text-lt);white-space:nowrap;"><?= date('d M Y H:i',strtotime($t['created_at'])) ?></td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($txns)): ?>
        <tr><td colspan="10" style="text-align:center;padding:32px;color:var(--text-lt);">No transactions found.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
  </div>
  <?php if ($pages>1): ?>
  <nav class="pg"><?php for($i=1;$i<=$pages;$i++): ?><a href="?status=<?= $status ?>&page=<?= $i ?>" <?= $i===$pg?'class="cur"':'' ?>><?= $i ?></a><?php endfor; ?></nav>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/admin-footer.php'; ?>
