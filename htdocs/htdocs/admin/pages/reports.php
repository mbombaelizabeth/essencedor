<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdmin();
if (!canDo('can_view_reports')) { http_response_code(403); include __DIR__ . '/../../pages/403.php'; exit; }
$pageTitle = 'Reports';
$pdo = db();

// Date range
$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-t');

// ── Summary within range ───────────────────────────────────
$sumStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS txn_count,
        COALESCE(SUM(amount),0)       AS gross_volume,
        COALESCE(SUM(commission),0)   AS revenue,
        COALESCE(SUM(seller_payout),0) AS paid_out
    FROM transactions
    WHERE status='released'
      AND DATE(created_at) BETWEEN ? AND ?
");
$sumStmt->execute([$from,$to]);
$sum = $sumStmt->fetch();

// New users in range
$newUsers=(int)$pdo->prepare("SELECT COUNT(*) FROM users WHERE DATE(created_at) BETWEEN ? AND ?")->execute([$from,$to]) ?
          (int)$pdo->query("SELECT COUNT(*) FROM users WHERE DATE(created_at) BETWEEN '$from' AND '$to'")->fetchColumn() : 0;

// New listings in range
$newList=(int)$pdo->query("SELECT COUNT(*) FROM listings WHERE DATE(created_at) BETWEEN '$from' AND '$to'")->fetchColumn();

// Category breakdown
$catBreak = $pdo->query("
    SELECT c.name, COUNT(l.listing_id) AS cnt, COALESCE(SUM(t.amount),0) AS vol
    FROM categories c
    LEFT JOIN listings l ON l.category_id=c.category_id
    LEFT JOIN transactions t ON t.listing_id=l.listing_id AND t.status='released'
    GROUP BY c.category_id ORDER BY vol DESC
")->fetchAll();

// Top sellers
$topSellers = $pdo->query("
    SELECT u.username, u.first_name, u.last_name, u.total_sales, u.avg_rating,
           COALESCE(SUM(t.seller_payout),0) AS earned
    FROM users u
    LEFT JOIN transactions t ON t.seller_id=u.user_id AND t.status='released'
    WHERE u.role_id=4
    GROUP BY u.user_id ORDER BY earned DESC LIMIT 10
")->fetchAll();

// Daily volume (last 30 days)
$daily = $pdo->query("
    SELECT DATE(created_at) AS day,
           COUNT(*) AS txns,
           COALESCE(SUM(amount),0) AS vol,
           COALESCE(SUM(commission),0) AS rev
    FROM transactions
    WHERE status='released'
      AND created_at >= NOW() - INTERVAL 30 DAY
    GROUP BY DATE(created_at) ORDER BY day ASC
")->fetchAll();

include __DIR__ . '/../../includes/admin-header.php';
?>

<div class="page-hrow">
  <div><div class="page-title">Reports &amp; Analytics</div><div class="page-sub">Platform performance overview</div></div>
  <form method="GET" style="display:flex;gap:8px;align-items:flex-end;">
    <div>
      <div class="form-label" style="margin-bottom:3px;">From</div>
      <input type="date" name="from" value="<?= e($from) ?>" class="form-ctrl" style="width:140px;">
    </div>
    <div>
      <div class="form-label" style="margin-bottom:3px;">To</div>
      <input type="date" name="to" value="<?= e($to) ?>" class="form-ctrl" style="width:140px;">
    </div>
    <button type="submit" class="btn btn-gold btn-sm">Apply</button>
  </form>
</div>

<!-- Summary stats for range -->
<div class="stats-row" style="margin-bottom:20px;">
  <div class="stat-card g">
    <div class="sc-label">Gross Volume</div>
    <div class="sc-val" style="font-size:1.3rem;"><?= formatZAR($sum['gross_volume']) ?></div>
    <div class="sc-sub"><?= $sum['txn_count'] ?> completed sale<?= $sum['txn_count']!=1?'s':'' ?></div>
  </div>
  <div class="stat-card gr">
    <div class="sc-label">Platform Revenue</div>
    <div class="sc-val" style="font-size:1.3rem;"><?= formatZAR($sum['revenue']) ?></div>
    <div class="sc-sub">3% commission earned</div>
  </div>
  <div class="stat-card b">
    <div class="sc-label">New Users</div>
    <div class="sc-val"><?= number_format($newUsers) ?></div>
    <div class="sc-sub">Registered in period</div>
  </div>
  <div class="stat-card b">
    <div class="sc-label">New Listings</div>
    <div class="sc-val"><?= number_format($newList) ?></div>
    <div class="sc-sub">Submitted in period</div>
  </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;">

  <!-- Category breakdown -->
  <div class="card">
    <div class="card-hdr"><span class="card-title">Sales by Category</span></div>
    <div style="overflow-x:auto;">
    <table class="tbl">
      <thead><tr><th>Category</th><th>Listings</th><th>Volume</th></tr></thead>
      <tbody>
        <?php foreach ($catBreak as $c): ?>
        <tr>
          <td style="font-size:0.78rem;font-weight:500;"><?= e($c['name']) ?></td>
          <td style="font-size:0.76rem;text-align:center;"><?= $c['cnt'] ?></td>
          <td style="font-size:0.76rem;font-weight:600;white-space:nowrap;"><?= formatZAR($c['vol']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </div>

  <!-- Top sellers -->
  <div class="card">
    <div class="card-hdr"><span class="card-title">Top Sellers (All Time)</span></div>
    <div style="overflow-x:auto;">
    <table class="tbl">
      <thead><tr><th>Seller</th><th>Sales</th><th>Rating</th><th>Earned</th></tr></thead>
      <tbody>
        <?php foreach ($topSellers as $i=>$s): ?>
        <tr>
          <td>
            <div style="display:flex;align-items:center;gap:8px;">
              <span style="font-size:0.7rem;color:var(--text-lt);width:16px;"><?= $i+1 ?>.</span>
              <div class="av av-sm"><?= strtoupper(substr($s['first_name'],0,1).substr($s['last_name'],0,1)) ?></div>
              <span style="font-size:0.78rem;font-weight:500;">@<?= e($s['username']) ?></span>
            </div>
          </td>
          <td style="font-size:0.76rem;text-align:center;"><?= $s['total_sales'] ?></td>
          <td style="font-size:0.76rem;text-align:center;"><?= $s['avg_rating']>0?number_format($s['avg_rating'],1):'—' ?></td>
          <td style="font-size:0.76rem;font-weight:600;white-space:nowrap;"><?= formatZAR($s['earned']) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($topSellers)): ?>
          <tr><td colspan="4" style="text-align:center;padding:20px;color:var(--text-lt);">No seller data yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>

<!-- Daily volume table (last 30 days) -->
<div class="card">
  <div class="card-hdr"><span class="card-title">Daily Sales — Last 30 Days</span></div>
  <?php if (empty($daily)): ?>
    <div style="padding:32px;text-align:center;color:var(--text-lt);font-size:0.8rem;">No completed transactions in this period.</div>
  <?php else: ?>
  <div style="overflow-x:auto;">
  <table class="tbl">
    <thead><tr><th>Date</th><th>Transactions</th><th>Gross Volume</th><th>Revenue (3%)</th></tr></thead>
    <tbody>
      <?php
      // Totals row at top
      $dTxns=array_sum(array_column($daily,'txns'));
      $dVol =array_sum(array_column($daily,'vol'));
      $dRev =array_sum(array_column($daily,'rev'));
      ?>
      <tr style="background:rgba(201,168,76,0.06);">
        <td style="font-weight:700;font-size:0.78rem;">Total (30 days)</td>
        <td style="font-weight:700;font-size:0.78rem;text-align:center;"><?= $dTxns ?></td>
        <td style="font-weight:700;font-size:0.78rem;white-space:nowrap;"><?= formatZAR($dVol) ?></td>
        <td style="font-weight:700;font-size:0.78rem;white-space:nowrap;color:var(--gold);"><?= formatZAR($dRev) ?></td>
      </tr>
      <?php foreach (array_reverse($daily) as $d): ?>
      <tr>
        <td style="font-size:0.76rem;"><?= date('d M Y',strtotime($d['day'])) ?></td>
        <td style="font-size:0.76rem;text-align:center;"><?= $d['txns'] ?></td>
        <td style="font-size:0.76rem;white-space:nowrap;"><?= formatZAR($d['vol']) ?></td>
        <td style="font-size:0.76rem;white-space:nowrap;"><?= formatZAR($d['rev']) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
