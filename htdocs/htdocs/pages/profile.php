<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$pageTitle = 'Profile Settings';
$u   = currentUser();
$pdo = db();

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token.';
    } else {
        $first    = trim($_POST['first_name'] ?? '');
        $last     = trim($_POST['last_name']  ?? '');
        $location = trim($_POST['location']   ?? '');
        $bio      = trim($_POST['bio']        ?? '');
        $phone    = trim($_POST['phone']      ?? '');

        if (!$first || !$last) {
            $error = 'First and last name are required.';
        } else {
            $pdo->prepare('UPDATE users SET first_name=?,last_name=?,location=?,bio=?,phone=?,updated_at=NOW() WHERE user_id=?')
                ->execute([
                    htmlspecialchars($first,  ENT_QUOTES,'UTF-8'),
                    htmlspecialchars($last,   ENT_QUOTES,'UTF-8'),
                    htmlspecialchars($location,ENT_QUOTES,'UTF-8') ?: null,
                    htmlspecialchars($bio,    ENT_QUOTES,'UTF-8') ?: null,
                    htmlspecialchars($phone,  ENT_QUOTES,'UTF-8') ?: null,
                    $u['user_id'],
                ]);
            $success = 'Profile updated successfully.';
            // refresh user data
            $u = currentUser();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token.';
    } else {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password']     ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $dbUser = $pdo->prepare('SELECT password_hash FROM users WHERE user_id=?');
        $dbUser->execute([$u['user_id']]);
        $dbUser = $dbUser->fetch();

        if (!password_verify($current, $dbUser['password_hash'])) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($new) < 8) {
            $error = 'New password must be at least 8 characters.';
        } elseif ($new !== $confirm) {
            $error = 'New passwords do not match.';
        } else {
            $hash = password_hash($new, PASSWORD_BCRYPT, ['cost'=>12]);
            $pdo->prepare('UPDATE users SET password_hash=? WHERE user_id=?')->execute([$hash, $u['user_id']]);
            $success = 'Password changed successfully.';
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="container">
    <p class="eyebrow" style="margin-bottom:12px;">Account</p>
    <h1>Profile <em>Settings</em></h1>
  </div>
</div>

<section class="section" style="padding-top:56px;">
  <div class="container">
    <?php if ($success): ?>
      <div class="alert alert-success" style="margin-bottom:24px;">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><polyline points="20 6 9 17 4 12"/></svg>
        <?= e($success) ?>
      </div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert alert-error" style="margin-bottom:24px;">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <?= e($error) ?>
      </div>
    <?php endif; ?>

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:40px; align-items:start;">

      <!-- Profile info -->
      <div>
        <h3 style="font-size:1.4rem; margin-bottom:24px;">Personal <em>Information</em></h3>
        <form method="POST">
          <?= csrfField() ?>
          <input type="hidden" name="update_profile" value="1">
          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="fn">First Name</label>
              <input type="text" id="fn" name="first_name" class="form-control" value="<?= e($u['first_name']) ?>" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="ln">Last Name</label>
              <input type="text" id="ln" name="last_name" class="form-control" value="<?= e($u['last_name']) ?>" required>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Email Address</label>
            <input type="email" class="form-control" value="<?= e($u['email']) ?>" disabled style="opacity:0.5; cursor:not-allowed;">
            <span class="form-hint">Email address cannot be changed. Contact support if required.</span>
          </div>
          <div class="form-group">
            <label class="form-label" for="uname">Username</label>
            <input type="text" id="uname" class="form-control" value="@<?= e($u['username']) ?>" disabled style="opacity:0.5; cursor:not-allowed;">
          </div>
          <div class="form-group">
            <label class="form-label" for="phone">Phone Number</label>
            <input type="tel" id="phone" name="phone" class="form-control" value="<?= e($u['phone']??'') ?>" placeholder="+27 00 000 0000">
          </div>
          <div class="form-group">
            <label class="form-label" for="location">Location</label>
            <input type="text" id="location" name="location" class="form-control" value="<?= e($u['location']??'') ?>" placeholder="City, Province">
          </div>
          <div class="form-group">
            <label class="form-label" for="bio">Short Bio <span class="form-hint" style="display:inline;">(visible on seller profile)</span></label>
            <textarea id="bio" name="bio" class="form-control" rows="4" maxlength="500" placeholder="A brief description for buyers to read&hellip;"><?= e($u['bio']??'') ?></textarea>
          </div>
          <button type="submit" class="btn btn-gold" style="padding:13px 32px;">Save Changes</button>
        </form>
      </div>

      <!-- Password + account info -->
      <div style="display:flex; flex-direction:column; gap:32px;">

        <!-- Change password -->
        <div>
          <h3 style="font-size:1.4rem; margin-bottom:24px;">Change <em>Password</em></h3>
          <form method="POST">
            <?= csrfField() ?>
            <input type="hidden" name="change_password" value="1">
            <div class="form-group">
              <label class="form-label" for="cur_pass">Current Password</label>
              <input type="password" id="cur_pass" name="current_password" class="form-control" required autocomplete="current-password">
            </div>
            <div class="form-group">
              <label class="form-label" for="new_pass">New Password</label>
              <input type="password" id="new_pass" name="new_password" class="form-control" required minlength="8" autocomplete="new-password">
              <span class="form-hint">Minimum 8 characters.</span>
            </div>
            <div class="form-group">
              <label class="form-label" for="conf_pass">Confirm New Password</label>
              <input type="password" id="conf_pass" name="confirm_password" class="form-control" required autocomplete="new-password">
            </div>
            <button type="submit" class="btn btn-outline" style="padding:13px 32px;">Update Password</button>
          </form>
        </div>

        <!-- Account summary -->
        <div style="border:1px solid var(--border-2); padding:24px;">
          <h4 style="font-size:0.86rem; font-weight:600; margin-bottom:16px; color:var(--text);">Account Summary</h4>
          <div style="display:flex; flex-direction:column; gap:1px; background:var(--border-2);">
            <?php
            $rows=[
                ['Account Type',  ucfirst($u['role_name'])],
                ['Member Since',  date('d F Y',strtotime($u['created_at']))],
                ['Total Sales',   $u['total_sales'].' completed'],
                ['Average Rating',$u['avg_rating']>0?number_format($u['avg_rating'],1).' / 5':'No reviews yet'],
                ['Status',        ucfirst($u['status'])],
            ];
            foreach ($rows as $r): ?>
            <div style="background:var(--surface); padding:10px 14px; display:flex; justify-content:space-between;">
              <span style="font-size:0.72rem; color:var(--text-lt); text-transform:uppercase; letter-spacing:0.1em;"><?= $r[0] ?></span>
              <span style="font-size:0.8rem; font-weight:500; color:var(--text);"><?= e($r[1]) ?></span>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Danger zone -->
        <div style="border:1px solid rgba(248,113,113,0.2); padding:24px;">
          <h4 style="font-size:0.86rem; font-weight:600; margin-bottom:8px; color:var(--error);">Account Deletion</h4>
          <p style="font-size:0.78rem; color:var(--text-lt); margin-bottom:16px; line-height:1.7;">
            Account deletion is permanent. All listings, messages, and transaction history will be removed. However, active transactions must be resolved before deletion.
          </p>
          <a href="mailto:<?= ADMIN_EMAIL ?>?subject=Account%20Deletion%20Request&body=Username:%20<?= urlencode('@'.$u['username']) ?>"
             class="btn btn-danger btn-sm">Delete Account</a>
        </div>

      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
