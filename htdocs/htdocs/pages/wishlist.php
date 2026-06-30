<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$pageTitle = 'Wishlist';
$uid = currentUser()['user_id'];

$items = db()->prepare("
    SELECT l.*, u.username, c.name AS cat_name,
           (SELECT image_url FROM listing_images WHERE listing_id=l.listing_id AND is_primary=1 LIMIT 1) AS primary_image
    FROM wishlists w
    JOIN listings l ON w.listing_id=l.listing_id
    JOIN users u ON l.seller_id=u.user_id
    JOIN categories c ON l.category_id=c.category_id
    WHERE w.user_id=? AND l.status='active'
    ORDER BY w.added_at DESC
");
$items->execute([$uid]);
$items = $items->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
  <div class="container">
    <p class="eyebrow" style="margin-bottom:14px;">Saved Items</p>
    <h1>Wish<em>list</em></h1>
  </div>
</div>
<section class="section">
  <div class="container">
    <?php if (empty($items)): ?>
    <div class="empty">
      <div class="empty__icon" aria-hidden="true">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78L12 21.23l7.78-7.78a5.5 5.5 0 0 0 0-7.78z"/></svg>
      </div>
      <h3>Wishlist is empty</h3>
      <p>Save items while browsing to find them here.</p>
      <a href="<?= SITE_URL ?>/pages/browse.php" class="btn btn-gold" style="margin-top:20px;">Browse Listings</a>
    </div>
    <?php else: ?>
    <div class="product-grid" role="list">
      <?php foreach ($items as $item): ?>
        <?php include __DIR__ . '/../includes/listing-card.php'; ?>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
