<?php
require_once __DIR__ . '/../includes/auth.php';
$pageTitle = 'Dashboard';
$pdo = db();

$totalUsers      = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$activeListings  = (int)$pdo->query("SELECT COUNT(*) FROM listings WHERE status='active'")->fetchColumn();
$pendingListings = (int)$pdo->query("SELECT COUNT(*) FROM listings WHERE status='pending'")->fetchColumn();
$inEscrow        = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE status='escrow'")->fetchColumn();
$revenue         = (float)$pdo->query("SELECT COALESCE(SUM(commission),0) FROM transactions WHERE status='released'")->fetchColumn();
$newToday        = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE DATE(created_at)=CURDATE()")->fetchColumn();

$recentUsers = $pdo->query("
    SELECT u.*, r.role_name FROM users u
    JOIN roles r ON u.role_id=r.role_id
    ORDER BY u.created_at DESC LIMIT 8
")->fetchAll();

$pendingItems = $pdo->query("
    SELECT l.*, u.username, c.name AS cat_name
    FROM listings l
    JOIN users u ON l.seller_id=u.user_id
    JOIN categories c ON l.category_id=c.category_id
    WHERE l.status='pending'
    ORDER BY l.created_at ASC LIMIT 6
")->fetchAll();

$recentTxns = $pdo->query("
    SELECT t.*, l.title, ub.username AS buyer, us.username AS seller
    FROM transactions t
    JOIN listings l ON t.listing_id=l.listing_id
    JOIN users ub ON t.buyer_id=ub.user_id
    JOIN users us ON t.seller_id=us.user_id
    ORDER BY t.created_at DESC LIMIT 6
")->fetchAll();

include __DIR__ . '/../includes/admin-header.php';
?>

<div class="page-hrow">
  <div><div class="page-title">Dashboard Overview</div><div class="page-sub">All platform metrics at a glance</div></div>
</div>

<!-- Stats -->
<div class="stats-row">
  <div class="stat-card b">
    <div class="sc-label">Total Users</div>
    <div class="sc-val"><?= number_format($totalUsers) ?></div>
    <div class="sc-sub up">+<?= $newToday ?> today</div>
  </div>
  <div class="stat-card gr">
    <div class="sc-label">Active Listings</div>
    <div class="sc-val"><?= number_format($activeListings) ?></div>
    <div class="sc-sub <?= $pendingListings > 0 ? 'dn' : '' ?>"><?= $pendingListings ?> pending review</div>
  </div>
  <div class="stat-card g">
    <div class="sc-label">Platform Revenue</div>
    <div class="sc-val" style="font-size:1.3rem;"><?= formatZAR($revenue) ?></div>
    <div class="sc-sub">Commissions released</div>
  </div>
  <div class="stat-card <?= $inEscrow > 0 ? 'g' : 'gr' ?>">
    <div class="sc-label">Held in Escrow</div>
    <div class="sc-val" style="font-size:1.3rem;"><?= formatZAR($inEscrow) ?></div>
    <div class="sc-sub">Awaiting buyer confirmation</div>
  </div>
</div>

<div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:16px;">

  <!-- Recent users -->
  <div class="card">
    <div class="card-hdr">
      <span class="card-title">Recent Users</span>
      <a href="<?= SITE_URL ?>/admin/pages/users.php" class="btn btn-outline btn-sm">View All</a>
    </div>
    <div style="overflow-x:auto;">
    <table class="tbl">
      <thead><tr><th>User</th><th>Role</th><th>Status</th><th>Joined</th></tr></thead>
      <tbody>
        <?php foreach ($recentUsers as $u):
          $rc = ['super_admin'=>'super','admin'=>'admin','moderator'=>'mod','seller'=>'seller','buyer'=>'buyer'][$u['role_name']] ?? 'buyer';
        ?>
        <tr id="urow-<?= $u['user_id'] ?>">
          <td>
            <div style="display:flex;align-items:center;gap:8px;">
              <div class="av av-sm"><?= strtoupper(substr($u['first_name'],0,1).substr($u['last_name'],0,1)) ?></div>
              <div>
                <div style="font-weight:600;font-size:0.78rem;"><?= e($u['first_name'].' '.$u['last_name']) ?></div>
                <div style="font-size:0.66rem;color:var(--text-lt);">@<?= e($u['username']) ?></div>
              </div>
            </div>
          </td>
          <td><span class="badge badge-<?= $rc ?>"><?= $u['role_name'] ?></span></td>
          <td><span class="badge badge-<?= $u['status'] ?>"><?= $u['status'] ?></span></td>
          <td style="font-size:0.68rem;color:var(--text-lt);"><?= timeAgo($u['created_at']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </div>

  <!-- Pending listings -->
  <div class="card">
    <div class="card-hdr">
      <span class="card-title">
        Pending Review
        <?php if ($pendingListings > 0): ?>
          <span style="background:rgba(248,113,113,0.15);color:var(--error);font-size:0.6rem;padding:1px 7px;border-radius:99px;margin-left:6px;"><?= $pendingListings ?></span>
        <?php endif; ?>
      </span>
      <a href="<?= SITE_URL ?>/admin/pages/listings.php?status=pending" class="btn btn-outline btn-sm">View All</a>
    </div>
    <?php if (empty($pendingItems)): ?>
      <div style="padding:32px;text-align:center;color:var(--text-lt);font-size:0.8rem;">All listings reviewed.</div>
    <?php else: ?>
    <div style="overflow-x:auto;">
    <table class="tbl">
      <thead><tr><th>Listing</th><th>Seller</th><th>Price</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($pendingItems as $l): ?>
        <tr id="lrow-<?= $l['listing_id'] ?>">
          <td>
            <div style="font-weight:600;font-size:0.78rem;max-width:160px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($l['title']) ?></div>
            <div style="font-size:0.64rem;color:var(--text-lt);"><?= e($l['cat_name']) ?></div>
          </td>
          <td style="font-size:0.74rem;">@<?= e($l['username']) ?></td>
          <td style="font-weight:600;font-size:0.78rem;white-space:nowrap;"><?= formatZAR($l['price']) ?></td>
          <td>
            <div style="display:flex;gap:4px;">
              <button class="btn btn-success btn-xs js-approve" data-id="<?= $l['listing_id'] ?>">Approve</button>
              <button class="btn btn-danger  btn-xs js-reject"  data-id="<?= $l['listing_id'] ?>">Reject</button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- Recent transactions -->
<div class="card">
  <div class="card-hdr">
    <span class="card-title">Recent Transactions</span>
    <a href="<?= SITE_URL ?>/admin/pages/transactions.php" class="btn btn-outline btn-sm">View All</a>
  </div>
  <div style="overflow-x:auto;">
  <table class="tbl">
    <thead><tr><th>#</th><th>Listing</th><th>Buyer</th><th>Seller</th><th>Amount</th><th>Commission</th><th>Status</th><th>Date</th></tr></thead>
    <tbody>
      <?php foreach ($recentTxns as $t): ?>
      <tr>
        <td style="font-size:0.64rem;color:var(--text-lt);font-family:monospace;">#<?= $t['transaction_id'] ?></td>
        <td style="max-width:160px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-size:0.78rem;"><?= e($t['title']) ?></td>
        <td style="font-size:0.74rem;color:var(--text-mid);">@<?= e($t['buyer']) ?></td>
        <td style="font-size:0.74rem;color:var(--text-mid);">@<?= e($t['seller']) ?></td>
        <td style="font-weight:600;font-size:0.78rem;white-space:nowrap;"><?= formatZAR($t['amount']) ?></td>
        <td style="font-size:0.78rem;white-space:nowrap;"><?= formatZAR($t['commission']) ?></td>
        <td><span class="badge badge-<?= $t['status'] ?>"><?= $t['status'] ?></span></td>
        <td style="font-size:0.66rem;color:var(--text-lt);"><?= timeAgo($t['created_at']) ?></td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($recentTxns)): ?>
        <tr><td colspan="8" style="text-align:center;padding:28px;color:var(--text-lt);">No transactions yet.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>



