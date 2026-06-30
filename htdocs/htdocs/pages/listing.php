<?php
require_once __DIR__ . '/../includes/auth.php';
$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect(SITE_URL . '/pages/browse.php');

$pdo  = db();
$stmt = $pdo->prepare("
    SELECT l.*, u.user_id AS s_uid, u.username, u.first_name, u.last_name,
           u.avg_rating, u.total_sales, u.location,
           c.name AS cat_name, c.slug AS cat_slug, c.category_id
    FROM listings l
    JOIN users u ON l.seller_id=u.user_id
    JOIN categories c ON l.category_id=c.category_id
    WHERE l.listing_id=? AND l.status='active'
    LIMIT 1
");
$stmt->execute([$id]);
$item = $stmt->fetch();
if (!$item) redirect(SITE_URL . '/pages/browse.php');

// increment views
$pdo->prepare('UPDATE listings SET views=views+1 WHERE listing_id=?')->execute([$id]);

$images = $pdo->prepare('SELECT * FROM listing_images WHERE listing_id=? ORDER BY is_primary DESC, sort_order ASC');
$images->execute([$id]);
$images = $images->fetchAll();

$related = $pdo->prepare("
    SELECT l.*, u.username, c.name AS cat_name,
           (SELECT image_url FROM listing_images WHERE listing_id=l.listing_id AND is_primary=1 LIMIT 1) AS primary_image
    FROM listings l
    JOIN users u ON l.seller_id=u.user_id
    JOIN categories c ON l.category_id=c.category_id
    WHERE l.category_id=? AND l.listing_id!=? AND l.status='active'
    LIMIT 4
");
$related->execute([$item['category_id'], $id]);
$related = $related->fetchAll();

$_cu     = currentUser();
$_inWish = false;
if ($_cu) {
    $_wq = $pdo->prepare('SELECT 1 FROM wishlists WHERE user_id=? AND listing_id=?');
    $_wq->execute([$_cu['user_id'], $id]);
    $_inWish = (bool)$_wq->fetchColumn();
}

// Build PayFast form data
$pfData   = [];
$pfForm   = '';
if ($_cu && $_cu['user_id'] !== $item['s_uid']) {
    // We embed a pre-built form but only process on actual button click via redirect to /api/transactions/initiate.php
    // The form POST to initiate.php which creates the DB transaction then redirects to PayFast.
}

$commission   = round($item['price'] * COMMISSION_RATE, 2);
$sellerPayout = round($item['price'] - $commission, 2);

$pageTitle = $item['title'];
$metaDesc  = strip_tags(mb_strimwidth($item['description'], 0, 155, '…'));
include __DIR__ . '/../includes/header.php';
?>

<div style="padding-top:var(--nav-h);"></div>

<article class="product-page">
  <div class="container">
    <!-- Breadcrumb -->
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <a href="<?= SITE_URL ?>">Home</a>
      <span aria-hidden="true">&rsaquo;</span>
      <a href="<?= SITE_URL ?>/pages/browse.php">Browse</a>
      <span aria-hidden="true">&rsaquo;</span>
      <a href="<?= SITE_URL ?>/pages/browse.php?cat=<?= $item['category_id'] ?>"><?= e($item['cat_name']) ?></a>
      <span aria-hidden="true">&rsaquo;</span>
      <span><?= e(mb_strimwidth($item['title'], 0, 48, '…')) ?></span>
    </nav>

    <div class="product-grid-2col">
      <!-- ── Gallery ── -->
      <div>
        <div class="gallery__main" id="galleryMain">
          <?php if ($images): ?>
            <img src="<?= e($images[0]['image_url']) ?>"
                 alt="<?= e($item['title']) ?>"
                 id="mainGalleryImg" loading="eager">
          <?php else: ?>
            <div class="gallery__placeholder">No image provided</div>
          <?php endif; ?>
        </div>
        <?php if (count($images) > 1): ?>
        <div class="gallery__thumbs" role="list" aria-label="Image thumbnails">
          <?php foreach ($images as $gi => $img): ?>
          <button class="thumb <?= $gi===0?'active':'' ?>"
                  data-src="<?= e($img['image_url']) ?>"
                  aria-label="View image <?= $gi+1 ?>">
            <img src="<?= e($img['image_url']) ?>" alt="" loading="lazy">
          </button>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>

      <!-- ── Detail ── -->
      <div>
        <p class="detail-cat">
          <?= $item['is_verified'] ? 'Verified Listing &middot; ' : '' ?>
          <?= e($item['cat_name']) ?>
        </p>
        <h1 style="font-size:clamp(1.6rem,3vw,2.2rem); margin-bottom:8px;"><?= e($item['title']) ?></h1>
        <p class="detail-seller">
          Sold by&nbsp;
          <a href="<?= SITE_URL ?>/pages/seller.php?id=<?= $item['s_uid'] ?>"
             style="color:var(--gold);">@<?= e($item['username']) ?></a>
          <?php if ($item['avg_rating'] > 0): ?>
            &nbsp;&middot; <?= number_format($item['avg_rating'],1) ?> / 5
          <?php endif; ?>
          &nbsp;&middot; <?= $item['total_sales'] ?> sale<?= $item['total_sales']!==1?'s':'' ?>
          <?php if ($item['location']): ?>&nbsp;&middot; <?= e($item['location']) ?><?php endif; ?>
        </p>

        <div class="detail-price"><?= formatZAR($item['price']) ?></div>

        <!-- Specs -->
        <div class="specs">
          <div class="spec-box">
            <span class="spec-label">Condition</span>
            <span class="spec-val"><?= e(conditionLabel($item['condition_type'])) ?></span>
          </div>
          <?php if ($item['volume_ml']): ?>
          <div class="spec-box">
            <span class="spec-label">Volume</span>
            <span class="spec-val"><?= $item['volume_ml'] ?>ml</span>
          </div>
          <?php endif; ?>
          <?php if ($item['fill_level']): ?>
          <div class="spec-box">
            <span class="spec-label">Fill Level</span>
            <span class="spec-val"><?= $item['fill_level'] ?>%</span>
          </div>
          <?php endif; ?>
          <?php if ($item['material']): ?>
          <div class="spec-box">
            <span class="spec-label">Material</span>
            <span class="spec-val"><?= e($item['material']) ?></span>
          </div>
          <?php endif; ?>
          <div class="spec-box">
            <span class="spec-label">Box Included</span>
            <span class="spec-val"><?= $item['includes_box'] ? 'Yes' : 'No' ?></span>
          </div>
        </div>

        <p class="detail-desc"><?= nl2br(e($item['description'])) ?></p>

        <!-- Escrow notice -->
        <div class="escrow-notice">
          <div class="escrow-notice__title">PayFast Secured Escrow</div>
          <div class="escrow-notice__body">
            Payment is held securely in escrow after checkout.
            Funds are released to the seller only after receipt is confirmed.
            Buyers receive a full refund if the item is not delivered as described.
          </div>
        </div>

        <!-- Price breakdown -->
        <div style="border:1px solid var(--border-2); padding:16px 18px; margin-bottom:18px; display:grid; grid-template-columns:1fr 1fr; gap:8px; font-size:0.8rem; color:var(--text-mid);">
          <span>Item price</span>
          <span style="text-align:right; color:var(--text);"><?= formatZAR($item['price']) ?></span>
          <span>Platform commission (3%)</span>
          <span style="text-align:right;">&minus; <?= formatZAR($commission) ?></span>
          <span style="font-weight:500; color:var(--text);">Seller receives</span>
          <span style="text-align:right; color:var(--gold); font-family:var(--font-serif); font-size:1rem;"><?= formatZAR($sellerPayout) ?></span>
        </div>

        <!-- Actions -->
        <div class="detail-actions">
          <?php if ($_cu && $_cu['user_id'] !== $item['s_uid']): ?>
           <?php
// Parse seller's available shipping methods
$availableShipping = array_filter(
    explode(',', $item['shipping_methods'] ?? 'paxi,collection'),
    fn($s) => isset(SHIPPING_RATES[$s])
);
$firstShipping = array_key_first(array_flip($availableShipping)) ?? 'paxi';
?>
<form method="POST" action="<?= SITE_URL ?>/api/transactions/initiate.php" id="checkoutForm">
  <?= csrfField() ?>
  <input type="hidden" name="listing_id" value="<?= $id ?>">

  <!-- Shipping selector -->
  <div style="margin-bottom:16px;">
    <label class="form-label" style="margin-bottom:10px; display:block;">Select Shipping Method</label>
    <div style="display:flex; flex-direction:column; gap:6px;" id="shippingOptions">
      <?php foreach ($availableShipping as $key): ?>
      <?php $rate = SHIPPING_RATES[$key]; ?>
      <label style="display:flex; align-items:center; gap:12px; padding:12px 14px;
                    border:1px solid var(--border-2); cursor:pointer; font-size:0.82rem;
                    transition:border-color var(--trans);"
             class="shipping-opt">
        <input type="radio" name="shipping_method" value="<?= $key ?>"
               data-price="<?= $rate['price'] ?>"
               style="accent-color:var(--gold);"
               <?= $key === array_key_first(array_flip($availableShipping)) ? 'checked' : '' ?>>
        <div style="flex:1;">
          <span style="color:var(--text); font-weight:500;"><?= $rate['label'] ?></span>
          <span style="color:var(--text-lt); font-size:0.72rem; margin-left:6px;"><?= $rate['eta'] ?></span>
        </div>
        <span style="color:var(--gold); font-weight:600; font-family:var(--font-serif);">
          <?= $rate['price'] > 0 ? 'R' . number_format($rate['price']) : 'Free' ?>
        </span>
      </label>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Dynamic total -->
  <div style="border:1px solid var(--border-2); padding:12px 16px; margin-bottom:14px; font-size:0.8rem; color:var(--text-mid);">
    <div style="display:flex; justify-content:space-between; margin-bottom:4px;">
      <span>Item price</span>
      <span style="color:var(--text);"><?= formatZAR($item['price']) ?></span>
    </div>
    <div style="display:flex; justify-content:space-between; margin-bottom:4px;">
      <span>Shipping</span>
      <span id="shippingCostDisplay" style="color:var(--text);">R89</span>
    </div>
    <div style="display:flex; justify-content:space-between; font-weight:700; border-top:1px solid var(--border-2); padding-top:8px; margin-top:8px;">
      <span style="color:var(--text);">Total</span>
      <span id="totalDisplay" style="color:var(--gold); font-family:var(--font-serif); font-size:1rem;">
        <?= formatZAR($item['price'] + 89) ?>
      </span>
    </div>
  </div>

  <button type="submit" class="btn btn-gold btn-full" style="padding:16px;" id="checkoutBtn">
    Buy Now via PayFast &mdash; <span id="checkoutTotal"><?= formatZARPlain($item['price'] + 89) ?></span>
  </button>
</form>

<script>
(function () {
  const itemPrice = <?= $item['price'] ?>;
  const opts = document.querySelectorAll('input[name="shipping_method"]');

  function updateTotal() {
    const selected = document.querySelector('input[name="shipping_method"]:checked');
    if (!selected) return;
    const ship = parseFloat(selected.dataset.price);
    const total = itemPrice + ship;
    document.getElementById('shippingCostDisplay').textContent = ship > 0 ? 'R' + ship.toFixed(2) : 'Free';
    document.getElementById('totalDisplay').textContent = 'R\u00a0' + total.toLocaleString('en-ZA', {minimumFractionDigits:2});
    document.getElementById('checkoutTotal').textContent = 'R\u00a0' + total.toLocaleString('en-ZA', {minimumFractionDigits:2});

    // Highlight selected option
    document.querySelectorAll('.shipping-opt').forEach(l => l.style.borderColor = 'var(--border-2)');
    selected.closest('.shipping-opt').style.borderColor = 'var(--gold)';
  }

  opts.forEach(o => o.addEventListener('change', updateTotal));
  updateTotal(); // run on load
})();
</script> 
            <button class="btn btn-outline btn-full" data-modal="messageModal">
              Send Message to Seller
            </button>
            <button class="btn btn-ghost btn-full js-wish <?= $_inWish?'active':'' ?>"
                    data-id="<?= $id ?>" style="font-size:0.72rem; letter-spacing:0.16em; text-transform:uppercase;">
              <?= $_inWish ? '&#9829; Saved to Wishlist' : '&#9825; Save to Wishlist' ?>
            </button>
          <?php elseif (!$_cu): ?>
            <a href="<?= SITE_URL ?>/pages/login.php" class="btn btn-gold btn-full" style="padding:16px;">
              Sign In to Purchase
            </a>
          <?php else: ?>
            <div class="alert alert-info" style="margin:0;">This is one of your own listings.</div>
            <a href="<?= SITE_URL ?>/pages/edit-listing.php?id=<?= $id ?>" class="btn btn-ghost btn-full">Edit Listing</a>
          <?php endif; ?>
        </div>

        <!-- Seller card -->
        <div class="seller-card" style="margin-top:28px;">
          <div class="seller-av">
            <?= strtoupper(substr($item['first_name'],0,1).substr($item['last_name'],0,1)) ?>
          </div>
          <div style="flex:1; min-width:0;">
            <div class="seller-name">@<?= e($item['username']) ?></div>
            <div class="seller-meta">
              <?php if ($item['avg_rating'] > 0): ?>
                <?= number_format($item['avg_rating'],1) ?> / 5 rating &middot;
              <?php endif; ?>
              <?= $item['total_sales'] ?> completed sale<?= $item['total_sales']!==1?'s':'' ?>
              <?php if ($item['location']): ?>&nbsp;&middot; <?= e($item['location']) ?><?php endif; ?>
            </div>
          </div>
          <a href="<?= SITE_URL ?>/pages/seller.php?id=<?= $item['s_uid'] ?>" class="btn btn-ghost btn-sm">View Profile</a>
        </div>
      </div>
    </div>

    <!-- Related -->
    <?php if ($related): ?>
    <div style="margin-top:72px;">
      <div class="section-header">
        <div>
          <p class="eyebrow" style="margin-bottom:10px;">More Like This</p>
          <h2>Similar <em>Listings</em></h2>
        </div>
      </div>
      <div class="product-grid" role="list">
        <?php foreach ($related as $item): ?>
          <?php include __DIR__ . '/../includes/listing-card.php'; ?>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</article>

<!-- Message Modal -->
<?php if ($_cu && $_cu['user_id'] !== $item['s_uid']): ?>
<div class="modal-backdrop" id="messageModal" role="dialog" aria-modal="true" aria-label="Contact seller">
  <div class="modal">
    <button class="modal__close" onclick="closeModal('messageModal')" aria-label="Close">&times;</button>
    <p class="eyebrow" style="margin-bottom:12px;">Contact Seller</p>
    <p class="modal__sub">Send a message to @<?= e($item['username']) ?> about this listing.</p>
    <form id="messageForm">
      <?= csrfField() ?>
      <input type="hidden" name="receiver_id" value="<?= $item['s_uid'] ?>">
      <input type="hidden" name="listing_id"  value="<?= $id ?>">
      <div class="form-group">
        <label class="form-label" for="msgBody">Message</label>
        <textarea id="msgBody" name="body" class="form-control" rows="5"
                  placeholder="Questions about the item — fill level, provenance, condition details..." required minlength="5"></textarea>
      </div>
      <button type="submit" class="btn btn-gold btn-full">Send Message</button>
    </form>
  </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
