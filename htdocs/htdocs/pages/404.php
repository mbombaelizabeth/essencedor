<?php
// pages/404.php
require_once __DIR__ . '/../includes/auth.php';
$pageTitle = 'Page Not Found';
http_response_code(404);
include __DIR__ . '/../includes/header.php';
?>
<div style="min-height:70vh;display:flex;align-items:center;justify-content:center;text-align:center;padding:40px;">
  <div>
    <div style="font-family:var(--font-serif);font-size:6rem;color:var(--gold);line-height:1;margin-bottom:24px;opacity:0.3;">404</div>
    <h1 style="font-size:2rem;margin-bottom:14px;">Page <em>Not Found</em></h1>
    <p style="color:var(--text-mid);max-width:380px;margin:0 auto 28px;font-size:0.86rem;">
      The requested page does not exist or has been moved.
    </p>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
      <a href="<?= SITE_URL ?>" class="btn btn-gold">Return Home</a>
      <a href="<?= SITE_URL ?>/pages/browse.php" class="btn btn-outline">Browse Listings</a>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
