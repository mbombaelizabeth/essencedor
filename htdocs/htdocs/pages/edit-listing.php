<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$pageTitle = 'Edit Listing';
$u   = currentUser();
$pdo = db();
$id  = (int)($_GET['id'] ?? 0);
if (!$id) redirect(SITE_URL . '/pages/dashboard.php');

// Fetch listing — must belong to current user (unless admin)
$canEdit = in_array($u['role_name'], ['admin','super_admin','moderator']);
$stmt    = $pdo->prepare('SELECT l.*,c.name AS cat_name FROM listings l JOIN categories c ON l.category_id=c.category_id WHERE l.listing_id=?' . ($canEdit ? '' : ' AND l.seller_id=?'));
$params  = $canEdit ? [$id] : [$id, $u['user_id']];
$stmt->execute($params);
$listing = $stmt->fetch();
if (!$listing) redirect(SITE_URL . '/pages/dashboard.php');

// Cannot edit sold listings
if ($listing['status'] === 'sold') redirect(SITE_URL . '/pages/dashboard.php');

$categories = $pdo->query("SELECT * FROM categories ORDER BY sort_order")->fetchAll();

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token.';
    } else {
        $action = $_POST['action'] ?? 'update';

        if ($action === 'delete') {
            // Check no active transactions
            $txn=$pdo->prepare("SELECT 1 FROM transactions WHERE listing_id=? AND status IN ('pending','escrow') LIMIT 1");
            $txn->execute([$id]);
            if ($txn->fetch()) {
                $error = 'Cannot delete a listing with an active transaction.';
            } else {
                $pdo->prepare('DELETE FROM listings WHERE listing_id=?')->execute([$id]);
                redirect(SITE_URL . '/pages/dashboard.php?msg=deleted');
            }
        } else {
            $title    = trim($_POST['title'] ?? '');
            $brand    = trim($_POST['brand'] ?? '');
            $desc     = trim($_POST['description'] ?? '');
            $price    = filter_var($_POST['price'] ?? 0, FILTER_VALIDATE_FLOAT);
            $catId    = (int)($_POST['category_id'] ?? 0);
            $cond     = $_POST['condition_type'] ?? '';
            $volMl    = filter_var($_POST['volume_ml']    ?? null, FILTER_VALIDATE_INT)   ?: null;
            $fill     = filter_var($_POST['fill_level']   ?? null, FILTER_VALIDATE_INT)   ?: null;
            $material = trim($_POST['material']    ?? '') ?: null;
            $weight   = filter_var($_POST['weight_grams'] ?? null, FILTER_VALIDATE_FLOAT) ?: null;
            $incBox   = !empty($_POST['includes_box']) ? 1 : 0;

            $allowed=['new','like_new','excellent','good','fair'];
            if (!$title)                          $error='Title is required.';
            elseif (!$price || $price<=0)         $error='Valid price is required.';
            elseif (!$catId)                      $error='Category is required.';
            elseif (!in_array($cond,$allowed))    $error='Invalid condition.';
            else {
                $pdo->prepare("
                    UPDATE listings SET
                        category_id=?,title=?,description=?,brand=?,price=?,
                        condition_type=?,fill_level=?,volume_ml=?,material=?,
                        weight_grams=?,includes_box=?,status='pending',updated_at=NOW()
                    WHERE listing_id=?
                ")->execute([
                    $catId,
                    htmlspecialchars($title,ENT_QUOTES,'UTF-8'),
                    htmlspecialchars($desc, ENT_QUOTES,'UTF-8'),
                    $brand    ? htmlspecialchars($brand,ENT_QUOTES,'UTF-8')    : null,
                    $price, $cond, $fill, $volMl,
                    $material ? htmlspecialchars($material,ENT_QUOTES,'UTF-8') : null,
                    $weight, $incBox, $id,
                ]);
                $success='Listing updated. It will be re-reviewed before going live.';
                // Refresh listing data
                $stmt->execute($params); $listing=$stmt->fetch();
            }
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="container">
    <nav class="breadcrumb" style="margin-bottom:14px;">
      <a href="<?= SITE_URL ?>">Home</a> &rsaquo;
      <a href="<?= SITE_URL ?>/pages/dashboard.php">Dashboard</a> &rsaquo;
      <span>Edit Listing</span>
    </nav>
    <p class="eyebrow" style="margin-bottom:12px;">Edit Listing</p>
    <h1><?= e(mb_strimwidth($listing['title'],0,60,'…')) ?></h1>
  </div>
</div>

<section class="sell-page">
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

    <div class="sell-grid">
      <div>
        <form method="POST">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="update">

          <div class="form-group">
            <label class="form-label">Category</label>
            <select name="category_id" id="category_id" class="form-control" required>
              <?php foreach ($categories as $c): ?>
                <option value="<?= $c['category_id'] ?>" <?= $c['category_id']==$listing['category_id']?'selected':'' ?>><?= e($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label">Title</label>
            <input type="text" name="title" class="form-control" required maxlength="255" value="<?= e($listing['title']) ?>">
          </div>

          <div class="form-group">
            <label class="form-label">Brand / Designer</label>
            <input type="text" name="brand" class="form-control" maxlength="100" value="<?= e($listing['brand']??'') ?>">
          </div>

          <div class="form-row">
            <div class="form-group" style="margin-bottom:0;">
              <label class="form-label">Price (ZAR)</label>
              <input type="number" name="price" class="form-control" required min="50" step="0.01" value="<?= $listing['price'] ?>">
            </div>
            <div class="form-group" style="margin-bottom:0;">
              <label class="form-label">Condition</label>
              <select name="condition_type" class="form-control" required>
                <?php foreach (['new'=>'New / Sealed','like_new'=>'Like New','excellent'=>'Excellent','good'=>'Good','fair'=>'Fair'] as $v=>$l): ?>
                  <option value="<?= $v ?>" <?= $listing['condition_type']===$v?'selected':'' ?>><?= $l ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="perfume-fields" style="margin-top:16px;">
            <div class="form-row">
              <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Volume (ml)</label>
                <input type="number" name="volume_ml" class="form-control" min="1" value="<?= $listing['volume_ml']??'' ?>">
              </div>
              <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Fill Level (%)</label>
                <input type="number" name="fill_level" class="form-control" min="1" max="100" value="<?= $listing['fill_level']??'' ?>">
              </div>
            </div>
            <div class="form-group" style="margin-top:14px;">
              <label style="display:flex;align-items:center;gap:10px;font-size:0.82rem;color:var(--text-mid);cursor:pointer;">
                <input type="checkbox" name="includes_box" value="1" <?= $listing['includes_box']?'checked':'' ?> style="accent-color:var(--gold);">
                Original box / packaging included
              </label>
            </div>
          </div>

          <div class="jewellery-fields" style="margin-top:16px;">
            <div class="form-row">
              <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Material / Metal</label>
                <input type="text" name="material" class="form-control" maxlength="120" value="<?= e($listing['material']??'') ?>">
              </div>
              <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Weight (grams)</label>
                <input type="number" name="weight_grams" class="form-control" step="0.1" value="<?= $listing['weight_grams']??'' ?>">
              </div>
            </div>
          </div>

          <div class="form-group" style="margin-top:20px;">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="7" required><?= e($listing['description']) ?></textarea>
          </div>

          <div style="display:flex; gap:12px; flex-wrap:wrap; margin-top:8px;">
            <button type="submit" class="btn btn-gold" style="padding:14px 32px;">Save Changes</button>
            <a href="<?= SITE_URL ?>/pages/listing.php?id=<?= $id ?>" class="btn btn-ghost" style="padding:14px 24px;">View Listing</a>
          </div>
        </form>

        <!-- Delete -->
        <div style="border:1px solid rgba(248,113,113,0.2); padding:22px 24px; margin-top:32px;">
          <h4 style="font-size:0.86rem; font-weight:600; margin-bottom:8px; color:var(--error);">Remove Listing</h4>
          <p style="font-size:0.78rem; color:var(--text-lt); margin-bottom:14px; line-height:1.7;">
            Permanently removes this listing. Cannot be undone if there are no active transactions.
          </p>
          <form method="POST" onsubmit="return confirm('Delete this listing permanently?');">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="delete">
            <button type="submit" class="btn btn-danger btn-sm">Delete Listing</button>
          </form>
        </div>
      </div>

      <!-- Info -->
      <div class="info-sidebar">
        <div class="info-card">
          <h4>Re-review Process</h4>
          <p>Saving changes will re-submit this listing for review. It will be set to <strong>pending</strong> and return to active once approved, usually within 24&ndash;48 hours.</p>
        </div>
        <div class="info-card">
          <h4>Current Status</h4>
          <p>Status: <strong style="color:var(--gold);"><?= ucfirst($listing['status']) ?></strong><br>
          Views: <?= number_format($listing['views']) ?><br>
          Saved by <?= $listing['wishlist_count'] ?> buyer<?= $listing['wishlist_count']!=1?'s':'' ?></p>
        </div>
        <div class="info-card">
          <h4>Pricing Reminder</h4>
          <p>A 3% commission is deducted on completed sales. On a listing price of <?= formatZARPlain($listing['price']) ?>, the payout would be <?= formatZARPlain($listing['price'] * 0.97) ?>.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
