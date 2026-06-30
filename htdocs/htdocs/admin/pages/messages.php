<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdmin();
$pageTitle = 'Messages';
$pdo = db();

$pg  = max(1,(int)($_GET['page']??1));
$lmt = 20; $off=($pg-1)*$lmt;

$total=(int)$pdo->query("SELECT COUNT(*) FROM messages")->fetchColumn();
$pages=max(1,ceil($total/$lmt));

$msgs=$pdo->query("
    SELECT m.*, us.username AS sender, ur.username AS receiver,
           l.title AS listing_title
    FROM messages m
    JOIN users us ON m.sender_id=us.user_id
    JOIN users ur ON m.receiver_id=ur.user_id
    LEFT JOIN listings l ON m.listing_id=l.listing_id
    ORDER BY m.sent_at DESC LIMIT $lmt OFFSET $off
")->fetchAll();

include __DIR__ . '/../../includes/admin-header.php';
?>

<div class="page-hrow">
  <div><div class="page-title">Messages</div><div class="page-sub"><?= number_format($total) ?> total messages</div></div>
</div>

<div class="card">
  <div style="overflow-x:auto;">
  <table class="tbl">
    <thead><tr><th>Date</th><th>From</th><th>To</th><th>Re: Listing</th><th>Preview</th><th>Read</th></tr></thead>
    <tbody>
      <?php foreach ($msgs as $m): ?>
      <tr>
        <td style="font-size:0.66rem;color:var(--text-lt);white-space:nowrap;"><?= date('d M Y H:i',strtotime($m['sent_at'])) ?></td>
        <td style="font-size:0.76rem;">@<?= e($m['sender']) ?></td>
        <td style="font-size:0.76rem;">@<?= e($m['receiver']) ?></td>
        <td style="font-size:0.72rem;color:var(--text-mid);">
          <?= $m['listing_title'] ? e(mb_strimwidth($m['listing_title'],0,40,'…')) : '—' ?>
        </td>
        <td style="font-size:0.72rem;color:var(--text-mid);max-width:240px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
          <?= e(mb_strimwidth(strip_tags($m['body']),0,80,'…')) ?>
        </td>
        <td>
          <?php if ($m['is_read']): ?>
            <span style="font-size:0.68rem;color:var(--success);">Read</span>
          <?php else: ?>
            <span style="font-size:0.68rem;color:var(--warn);">Unread</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($msgs)): ?>
        <tr><td colspan="6" style="text-align:center;padding:32px;color:var(--text-lt);">No messages on record.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
  </div>
  <?php if ($pages>1): ?>
  <nav class="pg"><?php for($i=1;$i<=$pages;$i++): ?><a href="?page=<?= $i ?>" <?= $i===$pg?'class="cur"':'' ?>><?= $i ?></a><?php endfor; ?></nav>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/admin-footer.php'; ?>
