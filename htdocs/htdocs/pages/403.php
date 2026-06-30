<?php
// pages/403.php
require_once __DIR__ . '/../includes/auth.php';
$pageTitle = 'Access Denied';
http_response_code(403);
include __DIR__ . '/../includes/header.php';
?>
<div style="min-height:70vh; display:flex; align-items:center; justify-content:center; text-align:center; padding:40px;">
  <div>
    <div style="font-family:var(--font-serif); font-size:6rem; color:var(--gold); line-height:1; margin-bottom:24px; opacity:0.4;">403</div>
    <h1 style="font-size:2rem; margin-bottom:14px;">Access <em>Denied</em></h1>
    <p style="color:var(--text-mid); max-width:400px; margin:0 auto 28px;">
      The requested page requires elevated permissions or a specific account to access.
    </p>
    <a href="<?= SITE_URL ?>" class="btn btn-gold">Return to Homepage</a>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
