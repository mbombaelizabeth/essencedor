<?php
require_once __DIR__ . '/../includes/auth.php';
$sid = (int)($_GET['id'] ?? 0);
if (!$sid) redirect(SITE_URL . '/pages/browse.php');

$pdo = db();
$seller = $pdo->prepare("
    SELECT u.user_id, u.username, u.first_name, u.last_name,
           u.bio, u.location, u.avg_rating, u.total_sales,
           u.created_at, r.role_name
    FROM users u JOIN roles r ON u.role_id=r.role_id
    WHERE u.user_id=? AND u.status='active' LIMIT 1
");
$seller->execute([$sid]);
$seller = $seller->fetch();
if (!$seller) redirect(SITE_URL . '/pages/browse.php');

$listings = $pdo->query("
    SELECT l.*, c.name AS cat_name,
           (SELECT image_url FROM listing_images WHERE listing_id=l.listing_id AND is_primary=1 LIMIT 1) AS primary_image
    FROM listings l JOIN categories c ON l.category_id=c.category_id
    WHERE l.seller_id=$sid AND l.status='active'
    ORDER BY l.created_at DESC LIMIT 12
")->fetchAll();

$reviewCount = (int)$pdo->query("SELECT COUNT(*) FROM reviews WHERE seller_id=$sid")->fetchColumn();

$reviews = $pdo->query("
    SELECT rv.*, u.username AS reviewer
    FROM reviews rv JOIN users u ON rv.reviewer_id=u.user_id
    WHERE rv.seller_id=$sid AND rv.is_flagged=0
    ORDER BY rv.created_at DESC LIMIT 5
")->fetchAll();

$pageTitle = '@' . $seller['username'];
$metaDesc  = "View listings and reviews for {$seller['first_name']} {$seller['last_name']} on Essence d'Or.";

include __DIR__ . '/../includes/header.php';
?>

<div style="background:var(--bg-2); border-bottom:1px solid var(--border); padding:calc(var(--nav-h) + 48px) 0 52px;">
  <div class="container">
    <div style="display:flex; align-items:center; gap:28px; flex-wrap:wrap;">
      <!-- Avatar -->
      <div style="width:80px; height:80px; border-radius:50%; border:2px solid var(--border); background:var(--bg-3); display:flex; align-items:center; justify-content:center; font-size:1.7rem; font-weight:600; color:var(--gold); flex-shrink:0;">
        <?= strtoupper(substr($seller['first_name'],0,1).substr($seller['last_name'],0,1)) ?>
      </div>
      <!-- Info -->
      <div style="flex:1; min-width:0;">
        <h1 style="font-size:clamp(1.6rem,3vw,2.2rem); margin-bottom:5px;">
          <?= e($seller['first_name'] . ' ' . $seller['last_name']) ?>
        </h1>
        <div style="font-size:0.72rem; letter-spacing:0.16em; color:var(--gold); margin-bottom:12px;">
          @<?= e($seller['username']) ?>
          <?php if ($seller['location']): ?>&nbsp;&middot;&nbsp;<?= e($seller['location']) ?><?php endif; ?>
        </div>
        <?php if ($seller['bio']): ?>
          <p style="font-size:0.82rem; color:var(--text-mid); max-width:540px; line-height:1.78;"><?= e($seller['bio']) ?></p>
        <?php endif; ?>
        <div style="display:flex; gap:28px; margin-top:16px; flex-wrap:wrap;">
          <div>
            <span style="font-family:var(--font-serif); font-size:1.7rem; color:var(--gold); display:block;"><?= count($listings) ?></span>
            <span style="font-size:0.58rem; letter-spacing:0.16em; text-transform:uppercase; color:var(--text-lt);">Active Listings</span>
          </div>
          <div>
            <span style="font-family:var(--font-serif); font-size:1.7rem; color:var(--gold); display:block;"><?= $seller['total_sales'] ?></span>
            <span style="font-size:0.58rem; letter-spacing:0.16em; text-transform:uppercase; color:var(--text-lt);">Completed Sales</span>
          </div>
          <?php if ($seller['avg_rating'] > 0): ?>
          <div>
            <span style="font-family:var(--font-serif); font-size:1.7rem; color:var(--gold); display:block;"><?= number_format($seller['avg_rating'],1) ?></span>
            <span style="font-size:0.58rem; letter-spacing:0.16em; text-transform:uppercase; color:var(--text-lt);">Average Rating</span>
          </div>
          <?php endif; ?>
          <div>
            <span style="font-family:var(--font-serif); font-size:1.7rem; color:var(--gold); display:block;"><?= date('Y',strtotime($seller['created_at'])) ?></span>
            <span style="font-size:0.58rem; letter-spacing:0.16em; text-transform:uppercase; color:var(--text-lt);">Member Since</span>
          </div>
        </div>
      </div>
      <!-- CTA -->
      <?php $cu=currentUser(); if ($cu && $cu['user_id'] !== $sid): ?>
      <a href="<?= SITE_URL ?>/pages/messages.php?with=<?= $sid ?>" class="btn btn-outline">Send Message</a>
      <?php endif; ?>
    </div>
  </div>
</div>

<section class="section" style="padding-top:56px;">
  <div class="container">

    <!-- Listings -->
    <div class="section-header">
      <div>
        <p class="eyebrow" style="margin-bottom:10px;">For Sale</p>
        <h2>Active <em>Listings</em></h2>
      </div>
    </div>

    <?php if (empty($listings)): ?>
    <div class="empty" style="border:1px solid var(--border-2);">
      <div class="empty__icon" aria-hidden="true">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/></svg>
      </div>
      <h3>No active listings</h3>
      <p>This seller has no items for sale at the moment.</p>
    </div>
    <?php else: ?>
    <div class="product-grid" role="list">
      <?php foreach ($listings as $item): ?>
        <?php include __DIR__ . '/../includes/listing-card.php'; ?>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Reviews -->
    <?php if ($reviewCount > 0): ?>
    <div style="margin-top:72px;">
      <div class="section-header">
        <div>
          <p class="eyebrow" style="margin-bottom:10px;">Buyer Feedback</p>
          <h2>Reviews <span style="font-family:var(--font-sans); font-size:1rem; font-weight:400; color:var(--text-mid);">(<?= $reviewCount ?>)</span></h2>
        </div>
      </div>
      <div style="display:flex; flex-direction:column; gap:2px; background:var(--border-2);">
        <?php foreach ($reviews as $rv): ?>
        <div style="background:var(--surface); padding:20px 24px;">
          <div style="display:flex; align-items:center; gap:10px; margin-bottom:10px;">
            <div style="font-size:0.78rem; font-weight:600; color:var(--text);">@<?= e($rv['reviewer']) ?></div>
            <div style="display:flex; gap:2px;">
              <?php for ($i=1;$i<=5;$i++): ?>
                <span style="font-size:0.78rem; color:<?= $i<=$rv['rating']?'var(--gold)':'var(--border)' ?>;">&#9733;</span>
              <?php endfor; ?>
            </div>
            <div style="font-size:0.66rem; color:var(--text-lt); margin-left:auto;"><?= timeAgo($rv['created_at']) ?></div>
          </div>
          <?php if ($rv['comment']): ?>
            <p style="font-size:0.8rem; color:var(--text-mid); line-height:1.75;"><?= e($rv['comment']) ?></p>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

  </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
