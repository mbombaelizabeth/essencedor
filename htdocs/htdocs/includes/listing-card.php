<?php
/**
 * Listing Card Partial
 * Expects: $item array with listing data
 */
$_cu    = currentUser();
$_inWish = false;
if ($_cu) {
    $_wq = db()->prepare('SELECT 1 FROM wishlists WHERE user_id=? AND listing_id=?');
    $_wq->execute([$_cu['user_id'], $item['listing_id']]);
    $_inWish = (bool)$_wq->fetchColumn();
}
?>
<article class="listing-card" aria-label="<?= e($item['title']) ?>">
  <div class="listing-card__img-wrap">
    <?php if (!empty($item['primary_image'])): ?>
      <img src="<?= e($item['primary_image']) ?>"
           alt="<?= e($item['title']) ?>"
           class="listing-card__img"
           loading="lazy"
           width="400" height="300">
		   
		   <?php else: ?>
  <?php
  $catName = strtolower($item['cat_name'] ?? '');
  $placeholders = [
    'perfume'   => 'https://essencedor.xo.je/assets/images/',
    'fragrance' => 'https://essencedor.xo.je/assets/images/',
    'cologne'   => 'https://essencedor.xo.je/assets/images/',
    'ring'      => 'https://essencedor.xo.je/assets/images/gia-certified.webp',
    'necklace'  => 'https://essencedor.xo.je/assets/images/',
    'bracelet'  => 'https://essencedor.xo.je/assets/images/',
    'earring'   => 'https://essencedor.xo.je/assets/images/',
    'watch'     => 'https://essencedor.xo.je/assets/images/',
    'jewellery' => 'https://essencedor.xo.je/assets/images/',
    'jewelry'   => 'https://essencedor.xo.je/assets/images/',
  ];
  $fallbackImg = 'https://images.unsplash.com/photo-1541643600914-78b084683702?w=400&q=80&fit=crop';
  foreach ($placeholders as $k => $url) {
    if (str_contains($catName, $k)) { $fallbackImg = $url; break; }
  }
  ?>
  <img src="<?= $fallbackImg ?>"
       alt="<?= e($item['title']) ?>"
       class="listing-card__img"
       loading="lazy"
       width="400" height="300"
       style="opacity:0.55; filter:grayscale(15%);">
<?php endif; ?>

    <?php if ($item['is_verified']): ?>
      <span class="listing-card__badge">Verified</span>
    <?php endif; ?>

    <?php if ($_cu): ?>
      <button class="listing-card__wish js-wish <?= $_inWish ? 'active' : '' ?>"
              data-id="<?= (int)$item['listing_id'] ?>"
              aria-label="<?= $_inWish ? 'Remove from wishlist' : 'Add to wishlist' ?>"
              aria-pressed="<?= $_inWish ? 'true' : 'false' ?>">
        <?= $_inWish ? '&#9829;' : '&#9825;' ?>
      </button>
    <?php endif; ?>
  </div>

  <div class="listing-card__body">
    <div class="listing-card__seller">
      <span class="listing-card__dot"></span>
      @<?= e($item['username']) ?>
    </div>
    <h3 class="listing-card__title">
      <a href="<?= SITE_URL ?>/pages/listing.php?id=<?= (int)$item['listing_id'] ?>">
        <?= e($item['title']) ?>
      </a>
    </h3>
    <p class="listing-card__meta">
      <?= e(conditionLabel($item['condition_type'])) ?>
      <?php if (!empty($item['volume_ml'])): ?>&nbsp;&middot; <?= (int)$item['volume_ml'] ?>ml<?php endif; ?>
      <?php if (!empty($item['fill_level'])): ?>&nbsp;&middot; <?= (int)$item['fill_level'] ?>% full<?php endif; ?>
    </p>
    <div class="listing-card__footer">
      <span class="listing-card__price"><?= formatZAR($item['price']) ?></span>
      <a href="<?= SITE_URL ?>/pages/listing.php?id=<?= (int)$item['listing_id'] ?>"
         class="btn btn-outline btn-sm" aria-label="View <?= e($item['title']) ?>">View</a>
    </div>
  </div>
</article>
