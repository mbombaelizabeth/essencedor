<?php
require_once __DIR__ . '/../includes/auth.php';
if (isLoggedIn()) redirect(SITE_URL . '/index.php');
$pageTitle = 'Create Account';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf" content="<?= e(csrfToken()) ?>">
<meta name="base-url" content="<?= SITE_URL ?>">
<title>Create Account &mdash; <?= SITE_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;1,300;1,400&family=Jost:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/main.css">
</head>
<body>

<div class="auth-wrap">
  <div class="auth-form-side" style="overflow-y:auto;">
    <div class="auth-form-inner" style="max-width:460px;">
      <a href="<?= SITE_URL ?>" class="auth-brand">essence <em>d&rsquo;or</em></a>

      <h2 class="auth-title">Join <em>Free</em></h2>
      <p class="auth-sub">Create an account to buy or sell authentic perfumes and fine jewellery.</p>

      <div class="form-err"></div>

      <form id="registerForm" novalidate>
        <?= csrfField() ?>

        <div class="form-row">
          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label" for="first_name">First Name</label>
            <input type="text" id="first_name" name="first_name" class="form-control"
                   placeholder="Naledi" required autocomplete="given-name">
          </div>
          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label" for="last_name">Last Name</label>
            <input type="text" id="last_name" name="last_name" class="form-control"
                   placeholder="Dlamini" required autocomplete="family-name">
          </div>
        </div>

        <div class="form-group" style="margin-top:16px;">
          <label class="form-label" for="username">Username</label>
          <input type="text" id="username" name="username" class="form-control"
                 placeholder="naledi_luxe" required pattern="[a-zA-Z0-9_]{3,60}"
                 autocomplete="username">
          <span class="form-hint">3&ndash;60 characters. Letters, numbers and underscores only.</span>
        </div>

        <div class="form-group">
          <label class="form-label" for="reg_email">Email Address</label>
          <input type="email" id="reg_email" name="email" class="form-control"
                 placeholder="your@email.com" required autocomplete="email">
        </div>

        <div class="form-group">
          <label class="form-label">Account Type</label>
          <select name="role" class="form-control">
            <option value="buyer">Buyer &mdash; browse and purchase listings</option>
            <option value="seller">Seller &mdash; list and sell items</option>
          </select>
          <span class="form-hint">Account type can be upgraded later from your dashboard.</span>
        </div>

        <div class="form-row">
          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label" for="reg_pass">Password</label>
            <input type="password" id="reg_pass" name="password" class="form-control"
                   placeholder="Min. 8 characters" required minlength="8" autocomplete="new-password">
          </div>
          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label" for="reg_pass2">Confirm Password</label>
            <input type="password" id="reg_pass2" name="password_confirm" class="form-control"
                   placeholder="Repeat password" required autocomplete="new-password">
          </div>
        </div>

        <div style="margin:20px 0;">
          <label style="display:flex; align-items:flex-start; gap:10px; font-size:0.78rem; color:var(--text-mid); cursor:pointer; line-height:1.6;">
            <input type="checkbox" name="terms" required style="margin-top:3px; flex-shrink:0; accent-color:var(--gold);">
            Acceptance of the <a href="<?= SITE_URL ?>/pages/about.php" style="color:var(--gold);">Terms of Service</a> and <a href="<?= SITE_URL ?>/pages/about.php" style="color:var(--gold);">Privacy Policy</a> is required.
          </label>
        </div>

        <button type="submit" class="btn btn-gold btn-full" style="padding:15px;">Create Account</button>
      </form>

      <p class="auth-link">Already a member? <a href="<?= SITE_URL ?>/pages/login.php">Sign in &rarr;</a></p>
    </div>
  </div>

  <div class="auth-visual">
    <blockquote class="auth-quote">&ldquo;Elegance is not about being noticed, it is about being remembered.&rdquo;</blockquote>
    <cite class="auth-attr">&mdash; Giorgio Armani</cite>
    <div style="margin-top:40px; position:relative; z-index:2; text-align:center;">
      <p style="font-size:0.6rem; letter-spacing:0.3em; text-transform:uppercase; color:var(--gold); margin-bottom:18px;">Why join Essence d&rsquo;Or?</p>
      <?php
      $perks = ['Free to list items','3% commission on successful sales only','Secure PayFast escrow payments','Buyer protection on every purchase','Curated community of SA collectors'];
      foreach ($perks as $p): ?>
        <p style="color:var(--gold-lt); font-size:0.82rem; margin-bottom:10px;">&check; <?= $p ?></p>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="toast-wrap"></div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>
