<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdmin();
if (!canDo('can_view_reports')) { http_response_code(403); include __DIR__ . '/../../pages/403.php'; exit; }
$pageTitle = 'Audit Logs';
$pdo = db();

$pg  = max(1,(int)($_GET['page']??1));
$lmt = 25; $off=($pg-1)*$lmt;
$action = $_GET['action'] ?? '';

$where=$action ? "WHERE a.action=?":"";
$params=$action ? [$action] : [];

$total=(int)$pdo->prepare("SELECT COUNT(*) FROM audit_logs a $where")->execute($params)
       ? (int)$pdo->prepare("SELECT COUNT(*) FROM audit_logs a $where")->execute($params) && 0 : 0;
$cS=$pdo->prepare("SELECT COUNT(*) FROM audit_logs a $where"); $cS->execute($params); $total=(int)$cS->fetchColumn();
$pages=max(1,ceil($total/$lmt));

$logs=$pdo->prepare("
    SELECT a.*, u.username, u.first_name, u.last_name
    FROM audit_logs a
    JOIN users u ON a.admin_id=u.user_id
    $where ORDER BY a.created_at DESC LIMIT $lmt OFFSET $off
");
$logs->execute($params); $logs=$logs->fetchAll();

$actions=$pdo->query("SELECT DISTINCT action FROM audit_logs ORDER BY action")->fetchAll(PDO::FETCH_COLUMN);

include __DIR__ . '/../../includes/admin-header.php';
?>

<div class="page-hrow">
  <div><div class="page-title">Audit Logs</div><div class="page-sub">All administrative actions recorded</div></div>
  <form method="GET" style="display:flex;gap:8px;">
    <select name="action" class="form-ctrl" onchange="this.form.submit()">
      <option value="">All Actions</option>
      <?php foreach ($actions as $a): ?>
        <option value="<?= e($a) ?>" <?= $action===$a?'selected':'' ?>><?= e($a) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if ($action): ?><a href="audit.php" class="btn btn-ghost btn-sm">Clear</a><?php endif; ?>
  </form>
</div>

<div class="card">
  <div style="overflow-x:auto;">
  <table class="tbl">
    <thead>
      <tr><th>Time</th><th>Admin</th><th>Action</th><th>Target</th><th>Details</th><th>IP</th></tr>
    </thead>
    <tbody>
      <?php foreach ($logs as $log): ?>
      <tr>
        <td style="font-size:0.66rem;color:var(--text-lt);white-space:nowrap;"><?= date('d M Y H:i:s',strtotime($log['created_at'])) ?></td>
        <td>
          <div style="display:flex;align-items:center;gap:6px;">
            <div class="av av-sm"><?= strtoupper(substr($log['first_name'],0,1).substr($log['last_name'],0,1)) ?></div>
            <span style="font-size:0.74rem;">@<?= e($log['username']) ?></span>
          </div>
        </td>
        <td>
          <?php
          $aColor=['CREATE_USER'=>'#4ADE80','DELETE_USER'=>'#F87171','UPDATE_USER'=>'#60A5FA',
                   'UPDATE_LISTING'=>'#FBBF24','DELETE_LISTING'=>'#F87171','UPDATE_ROLE'=>'#A78BFA',
                   'CREATE_ROLE'=>'#4ADE80'][$log['action']] ?? '#94A3B8';
          ?>
          <span style="font-size:0.68rem;font-weight:700;letter-spacing:0.06em;color:<?= $aColor ?>;"><?= e($log['action']) ?></span>
        </td>
        <td style="font-size:0.72rem;color:var(--text-mid);">
          <?php if ($log['target_type'] && $log['target_id']): ?>
            <?= e(ucfirst($log['target_type'])) ?> #<?= $log['target_id'] ?>
          <?php else: ?>—<?php endif; ?>
        </td>
        <td style="font-size:0.72rem;color:var(--text-mid);max-width:220px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
          <?= $log['details'] ? e($log['details']) : '—' ?>
        </td>
        <td style="font-size:0.66rem;color:var(--text-lt);font-family:monospace;"><?= e($log['ip_address']??'—') ?></td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($logs)): ?>
        <tr><td colspan="6" style="text-align:center;padding:32px;color:var(--text-lt);">No audit records found.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
  </div>
  <?php if ($pages>1): ?>
  <nav class="pg"><?php for($i=1;$i<=$pages;$i++): ?><a href="?action=<?= e($action) ?>&page=<?= $i ?>" <?= $i===$pg?'class="cur"':'' ?>><?= $i ?></a><?php endfor; ?></nav>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/admin-footer.php'; ?>
