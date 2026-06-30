<?php
session_start();
require_once __DIR__ . '/../includes/auth.php';
if (isLoggedIn()) redirect(SITE_URL . '/index.php');
$pageTitle = 'Sign In';

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf" content="<?= e(csrfToken()) ?>">
<meta name="base-url" content="<?= SITE_URL ?>">
<title>Sign In &mdash; <?= SITE_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;1,300;1,400&family=Jost:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/main.css">
</head>
<body>

<div class="auth-wrap">
  <!-- Form side -->
  <div class="auth-form-side">
    <div class="auth-form-inner">
      <a href="<?= SITE_URL ?>" class="auth-brand">Essence <em>d&rsquo;Or</em></a>

      <h2 class="auth-title">Welcome <em>Back</em></h2>
      <p class="auth-sub">Sign in to browse, buy, and manage listings on South Africa&rsquo;s curated luxury marketplace.</p>

      <div class="form-err"></div>

      <form id="loginForm" novalidate>
        <?= csrfField() ?>
        <div class="form-group">
          <label class="form-label" for="email">Email Address</label>
          <input type="email" id="email" name="email" class="form-control"
                 placeholder="your@email.com" required autocomplete="email">
        </div>
        <div class="form-group">
          <label class="form-label" for="password">Password</label>
          <input type="password" id="password" name="password" class="form-control"
                 placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;" required autocomplete="current-password">
        </div>
        <div style="margin-bottom:24px; display:flex; justify-content:space-between; align-items:center;">
          <label style="display:flex; align-items:center; gap:8px; font-size:0.78rem; color:var(--text-mid); cursor:pointer;">
            <input type="checkbox" name="remember"> Remember me
          </label>
          <a href="<?= SITE_URL ?>/pages/forgot-password.php" style="font-size:0.76rem; color:var(--gold);">Forgot password?</a>
        </div>
        <button type="submit" class="btn btn-gold btn-full" style="padding:15px;">Sign In</button>
      </form>

      <div class="auth-divider"><span>or</span></div>

      

      <p class="auth-link">No account? <a href="<?= SITE_URL ?>/pages/register.php">Create one free &rarr;</a></p>
    </div>
  </div>

  <!-- Visual side -->
  <div class="auth-visual">
    <blockquote class="auth-quote">&ldquo;Luxury is in each detail.&rdquo;</blockquote>
    <cite class="auth-attr">&mdash; Hubert de Givenchy</cite>
    <div style="margin-top:40px; display:flex; flex-direction:column; gap:10px; width:100%; max-width:280px; position:relative; z-index:2;">
      <?php
      $previews = [
          ['Chanel Coco Mademoiselle EDP', 'R 2,350'],
          ['18K Rose Gold Tennis Bracelet', 'R 14,500'],
          ['GIA Certified Solitaire Ring', 'R 27,500'],
      ];
      foreach ($previews as $p): ?>
      <div style="background:rgba(26,22,13,0.8); border:1px solid var(--border); padding:12px 16px; display:flex; justify-content:space-between; align-items:center;">
        <span style="font-size:0.76rem; color:var(--text-mid);"><?= $p[0] ?></span>
        <span style="font-family:var(--font-serif); font-size:1rem; color:var(--gold);"><?= $p[1] ?></span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="toast-wrap"></div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>


