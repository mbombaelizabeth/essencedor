<?php
/**
 * Essence d'Or — Admin Header
 * Access strictly limited to ADMIN_EMAIL + super_admin role.
 */
requireAdmin();
$adminUser = currentUser();
$pdo       = db();

$pendingCount = (int)$pdo->query("SELECT COUNT(*) FROM listings WHERE status='pending'")->fetchColumn();
$escrowCount  = (int)$pdo->query("SELECT COUNT(*) FROM transactions WHERE status='escrow'")->fetchColumn();

$cur = basename($_SERVER['PHP_SELF']);
function adActive(string $f, string $cur): string { return $f === $cur ? ' active' : ''; }
function adIcon(string $path): string {
    static $m = [
        'M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z',
        'M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2 M23 21v-2a4 4 0 0 0-3-3.87 M16 3.13a4 4 0 0 1 0 7.75',
        'M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z',
        'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z',
        'M1 6s0-2 3-2 4 2 7 2 4-2 7-2 3 2 3 2v14s0-2-3-2-4 2-7 2-4-2-7-2-3 2-3 2z M1 10h18',
        'M9 19v-6a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2zm0 0V9a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v10m14 0V5a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v14',
    ];
    return $m[0]; // simplified — each link uses inline SVG
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf" content="<?= e(csrfToken()) ?>">
<meta name="base-url" content="<?= SITE_URL ?>">
<meta name="robots" content="noindex,nofollow">
<title><?= isset($pageTitle) ? e($pageTitle) . ' &mdash; Admin' : 'Admin Panel' ?> | <?= SITE_NAME ?></title>
<link rel="stylesheet" href="<?= SITE_URL ?>/admin/assets/admin.css">
</head>
<body>

<div class="admin-wrap">

<!-- ── SIDEBAR ── -->
<aside class="sidebar" id="sidebar">
  <div class="sb-logo">
    <div class="sb-logo-name">Essence d&rsquo;Or</div>
    <div class="sb-logo-tag">Admin Panel</div>
  </div>

  <div class="sb-section">Main</div>
  <a class="sb-link<?= adActive('index.php',$cur) ?>" href="<?= SITE_URL ?>/admin/index.php">
    <span class="sb-icon"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg></span>
    Dashboard
  </a>

  <div class="sb-section">Management</div>
  <a class="sb-link<?= adActive('users.php',$cur) ?>" href="<?= SITE_URL ?>/admin/pages/users.php">
    <span class="sb-icon"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>
    Users
  </a>
  <a class="sb-link<?= adActive('listings.php',$cur) ?>" href="<?= SITE_URL ?>/admin/pages/listings.php">
    <span class="sb-icon"><svg viewBox="0 0 24 24"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg></span>
    Listings
    <?php if ($pendingCount > 0): ?>
      <span class="sb-badge"><?= $pendingCount ?></span>
    <?php endif; ?>
  </a>
  <a class="sb-link<?= adActive('transactions.php',$cur) ?>" href="<?= SITE_URL ?>/admin/pages/transactions.php">
    <span class="sb-icon"><svg viewBox="0 0 24 24"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg></span>
    Transactions
    <?php if ($escrowCount > 0): ?>
      <span class="sb-badge"><?= $escrowCount ?></span>
    <?php endif; ?>
  </a>
  <a class="sb-link<?= adActive('messages.php',$cur) ?>" href="<?= SITE_URL ?>/admin/pages/messages.php">
    <span class="sb-icon"><svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></span>
    Messages
  </a>

  <?php if (canDo('can_manage_roles')): ?>
  <div class="sb-section">Access Control</div>
  <a class="sb-link<?= adActive('roles.php',$cur) ?>" href="<?= SITE_URL ?>/admin/pages/roles.php">
    <span class="sb-icon"><svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></span>
    Roles &amp; RBAC
  </a>
  <?php endif; ?>

  <?php if (canDo('can_view_reports')): ?>
  <div class="sb-section">Analytics</div>
  <a class="sb-link<?= adActive('reports.php',$cur) ?>" href="<?= SITE_URL ?>/admin/pages/reports.php">
    <span class="sb-icon"><svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg></span>
    Reports
  </a>
  <a class="sb-link<?= adActive('audit.php',$cur) ?>" href="<?= SITE_URL ?>/admin/pages/audit.php">
    <span class="sb-icon"><svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg></span>
    Audit Logs
  </a>
  <?php endif; ?>

  <div class="sb-section">Site</div>
  <a class="sb-link" href="<?= SITE_URL ?>/index.php" target="_blank">
    <span class="sb-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg></span>
    View Site
  </a>

  <div class="sb-bottom">
    <div class="sb-user">
      <div class="sb-av"><?= strtoupper(substr($adminUser['first_name'],0,1).substr($adminUser['last_name'],0,1)) ?></div>
      <div style="flex:1; min-width:0;">
        <div class="sb-uname"><?= e($adminUser['first_name'].' '.$adminUser['last_name']) ?></div>
        <div class="sb-urole"><?= e($adminUser['role_name']) ?></div>
      </div>
    </div>
    <a href="<?= SITE_URL ?>/api/auth/logout.php" class="sb-link" style="color:var(--error); margin-top:6px; margin-left:0;">
      <span class="sb-icon"><svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg></span>
      Sign Out
    </a>
  </div>
</aside>

<!-- ── MAIN ── -->
<div class="admin-main">
<header class="topbar">
  <div style="display:flex; align-items:center; gap:12px;">
    <button onclick="document.getElementById('sidebar').classList.toggle('open')" class="tb-btn">
      <svg viewBox="0 0 24 24"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
    </button>
    <span class="topbar-title"><?= isset($pageTitle) ? e($pageTitle) : 'Dashboard' ?></span>
  </div>
  <div class="topbar-right">
    <div class="topbar-search">
      <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
      <input type="text" id="adminQ" placeholder="Quick search&hellip;">
    </div>
    <button class="tb-btn" onclick="window.location='<?= SITE_URL ?>/admin/pages/listings.php?status=pending'" title="Pending listings">
      <svg viewBox="0 0 24 24"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
      <?php if ($pendingCount > 0): ?><span class="tb-badge"><?= $pendingCount ?></span><?php endif; ?>
    </button>
  </div>
</header>

<div class="page-body">
<nav class="breadcrumb">
  <a href="<?= SITE_URL ?>/admin/index.php">Admin</a>
  <?php if (isset($pageTitle) && $pageTitle !== 'Dashboard'): ?>
    &rsaquo; <span><?= e($pageTitle) ?></span>
  <?php endif; ?>
</nav>
