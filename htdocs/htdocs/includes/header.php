<?php
/**
 * Essence d'Or — Shared Header
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/auth.php';

$_u        = currentUser();
$wishCount = 0;
$msgCount  = 0;
if ($_u) {
    $wishCount = (int) db()->prepare('SELECT COUNT(*) FROM wishlists WHERE user_id=?')->execute([$_u['user_id']]) ?
                 (int) db()->query("SELECT COUNT(*) FROM wishlists WHERE user_id={$_u['user_id']}")->fetchColumn() : 0;
    $msgCount  = (int) db()->query("SELECT COUNT(*) FROM messages WHERE receiver_id={$_u['user_id']} AND is_read=0")->fetchColumn();
}
$activePage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf" content="<?= e(csrfToken()) ?>">
<meta name="base-url" content="<?= SITE_URL ?>">
<title><?= isset($pageTitle) ? e($pageTitle) . ' — ' . SITE_NAME : SITE_NAME ?></title>
<meta name="description" content="<?= isset($metaDesc) ? e($metaDesc) : "South Africa's curated marketplace for luxury perfumes and fine jewellery." ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;1,300;1,400;1,500&family=Jost:wght@200;300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/main.css">
<?= $extraHead ?? '' ?>
</head>
<body>

<!-- ── NAVBAR ── -->
<nav class="navbar" role="navigation" aria-label="Main navigation">
  <div class="container">
    <a href="<?= SITE_URL ?>/index.php" class="nav-logo" aria-label="<?= SITE_NAME ?> home">
      Essence <em>d&rsquo;Or</em>
    </a>

    <ul class="nav-links" role="list">
      <li><a href="<?= SITE_URL ?>/index.php"         <?= $activePage==='index.php'?'class="active"':'' ?>>Home</a></li>
      <li><a href="<?= SITE_URL ?>/pages/browse.php"  <?= $activePage==='browse.php'?'class="active"':'' ?>>Browse</a></li>
      <li><a href="<?= SITE_URL ?>/pages/sell.php"    <?= $activePage==='sell.php'?'class="active"':'' ?>>Sell</a></li>
      <li><a href="<?= SITE_URL ?>/pages/about.php"   <?= $activePage==='about.php'?'class="active"':'' ?>>About</a></li>
    </ul>

    <div class="nav-actions">
      <button class="nav-btn" onclick="openModal('searchModal')" aria-label="Search">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
      </button>

      <?php if ($_u): ?>
        <a href="<?= SITE_URL ?>/pages/wishlist.php" class="nav-btn" aria-label="Wishlist" style="position:relative;">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
          <?php if ($wishCount > 0): ?>
            <span class="nav-badge wish-count"><?= $wishCount ?></span>
          <?php endif; ?>
        </a>

        <a href="<?= SITE_URL ?>/pages/messages.php" class="nav-btn" aria-label="Messages" style="position:relative;">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
          <?php if ($msgCount > 0): ?>
            <span class="nav-badge"><?= $msgCount ?></span>
          <?php endif; ?>
        </a>

        <div class="nav-user">
          <button class="nav-avatar" aria-label="Account menu" aria-expanded="false">
            <?= strtoupper(substr($_u['first_name'],0,1).substr($_u['last_name'],0,1)) ?>
          </button>
          <div class="nav-dropdown" role="menu">
            <div class="nav-dd-item" style="color:var(--gold-lt); font-size:0.72rem; pointer-events:none;">
              <?= e($_u['first_name'] . ' ' . $_u['last_name']) ?>
            </div>
            <div class="nav-dd-item" style="font-size:0.65rem; color:var(--text-lt); pointer-events:none; padding-top:0;">
              <?= e($_u['role_label']) ?>
            </div>
            <div class="nav-dd-divider"></div>
            <a href="<?= SITE_URL ?>/pages/dashboard.php" class="nav-dd-item" role="menuitem">
              <span class="nav-dd-icon"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg></span> Dashboard
            </a>
            <a href="<?= SITE_URL ?>/pages/sell.php" class="nav-dd-item" role="menuitem">
              <span class="nav-dd-icon"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg></span> New Listing
            </a>
            <a href="<?= SITE_URL ?>/pages/wishlist.php" class="nav-dd-item" role="menuitem">
              <span class="nav-dd-icon"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78L12 21.23l7.78-7.78a5.5 5.5 0 0 0 0-7.78z"/></svg></span> Wishlist
            </a>
            <a href="<?= SITE_URL ?>/pages/profile.php" class="nav-dd-item" role="menuitem">
              <span class="nav-dd-icon"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg></span> Profile Settings
            </a>
            <?php if (in_array($_u['role_name'], ['super_admin','admin','moderator'])): ?>
              <div class="nav-dd-divider"></div>
              <a href="<?= SITE_URL ?>/admin/index.php" class="nav-dd-item" style="color:var(--gold);" role="menuitem">
                <span class="nav-dd-icon"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></span> Admin Panel
              </a>
            <?php endif; ?>
            <div class="nav-dd-divider"></div>
            <a href="<?= SITE_URL ?>/api/auth/logout.php" class="nav-dd-item" style="color:var(--error);" role="menuitem">
              <span class="nav-dd-icon"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg></span> Sign Out
            </a>
          </div>
        </div>

      <?php else: ?>
        <a href="<?= SITE_URL ?>/pages/login.php"    class="btn btn-ghost btn-sm">Sign In</a>
        <a href="<?= SITE_URL ?>/pages/register.php" class="btn btn-gold  btn-sm">Join</a>
      <?php endif; ?>

      <button class="hamburger nav-btn" aria-label="Open menu">
        <span></span><span></span><span></span>
      </button>
    </div>
  </div>
</nav>

<!-- ── MOBILE NAV ── -->
<nav class="mobile-nav" aria-label="Mobile navigation">
  <a href="<?= SITE_URL ?>/index.php">Home</a>
  <a href="<?= SITE_URL ?>/pages/browse.php">Browse</a>
  <a href="<?= SITE_URL ?>/pages/sell.php">Sell</a>
  <a href="<?= SITE_URL ?>/pages/about.php">About</a>
  <?php if ($_u): ?>
    <a href="<?= SITE_URL ?>/pages/dashboard.php">Dashboard</a>
    <a href="<?= SITE_URL ?>/api/auth/logout.php" style="color:var(--error);">Sign Out</a>
  <?php else: ?>
    <a href="<?= SITE_URL ?>/pages/login.php">Sign In</a>
    <a href="<?= SITE_URL ?>/pages/register.php">Join Free</a>
  <?php endif; ?>
</nav>

<!-- ── SEARCH MODAL ── -->
<div class="modal-backdrop" id="searchModal" role="dialog" aria-modal="true" aria-label="Search">
  <div class="modal" style="max-width:600px;">
    <button class="modal__close" onclick="closeModal('searchModal')" aria-label="Close">&times;</button>
    <p class="eyebrow" style="margin-bottom:18px;">Search Listings</p>
    <div class="search-bar" style="max-width:100%; border:1px solid var(--border);">
      <input type="text" id="heroSearch" placeholder="Perfume brand, jewellery type, seller..." autocomplete="off">
      <button type="button" onclick="window.location='<?= SITE_URL ?>/pages/browse.php?q='+encodeURIComponent($('#heroSearch').val())">Search</button>
    </div>
    <div id="searchDropdown" style="display:none; border:1px solid var(--border); border-top:none; background:var(--surface); max-height:280px; overflow-y:auto;"></div>
  </div>
</div>

<!-- ── CONFIRM MODAL ── -->
<div class="modal-backdrop" id="confirmModal" role="dialog" aria-modal="true">
  <div class="modal" style="max-width:400px; text-align:center;">
    <button class="modal__close" onclick="closeModal('confirmModal')">&times;</button>
    <div style="width:48px;height:48px;border:1px solid var(--border);display:flex;align-items:center;justify-content:center;margin:0 auto 18px;">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--warn)" stroke-width="1.8"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
    </div>
    <div class="modal__title" id="confirmTitle">Are you sure?</div>
    <p class="modal__sub" id="confirmMsg"></p>
    <div style="display:flex;gap:10px;justify-content:center;margin-top:22px;">
      <button class="btn btn-ghost btn-sm" onclick="closeModal('confirmModal')">Cancel</button>
      <button class="btn btn-danger btn-sm" id="confirmOk">Confirm</button>
    </div>
  </div>
</div>

<!-- ── TOAST CONTAINER ── -->
<div class="toast-wrap" role="status" aria-live="polite"></div>

<style>
.sd-item{display:block;padding:12px 16px;border-bottom:1px solid var(--border-2);color:var(--text);transition:background var(--trans);}
.sd-item:hover{background:var(--bg-3);}
.sd-title{font-size:.84rem;font-weight:400;margin-bottom:2px;}
.sd-price{font-family:var(--font-serif);font-size:.9rem;color:var(--gold);}
.sd-empty{padding:16px;font-size:.8rem;color:var(--text-lt);text-align:center;}
.status-badge{display:inline-block;padding:3px 10px;border-radius:2px;font-size:.62rem;font-weight:600;letter-spacing:.06em;text-transform:uppercase;}
.status-badge.active{background:rgba(74,222,128,.1);color:#4ADE80;}
.status-badge.pending{background:rgba(251,191,36,.1);color:#FBBF24;}
.status-badge.rejected{background:rgba(248,113,113,.1);color:#F87171;}
.status-badge.sold{background:rgba(96,165,250,.1);color:#60A5FA;}
.status-badge.escrow{background:rgba(167,139,250,.1);color:#A78BFA;}
.status-badge.released{background:rgba(74,222,128,.1);color:#4ADE80;}
</style>
