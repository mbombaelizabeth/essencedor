<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$pageTitle = 'Dashboard';
$u   = currentUser();
$pdo = db();
$uid = $u['user_id'];

// Stats
$listCount  = (int)$pdo->query("SELECT COUNT(*) FROM listings WHERE seller_id=$uid")->fetchColumn();
$soldCount  = (int)$pdo->query("SELECT COUNT(*) FROM listings WHERE seller_id=$uid AND status='sold'")->fetchColumn();
$earnings   = (float)$pdo->query("SELECT COALESCE(SUM(seller_payout),0) FROM transactions WHERE seller_id=$uid AND status='released'")->fetchColumn();
$wishCount  = (int)$pdo->query("SELECT COUNT(*) FROM wishlists WHERE user_id=$uid")->fetchColumn();
$inEscrow   = (float)$pdo->query("SELECT COALESCE(SUM(seller_payout),0) FROM transactions WHERE seller_id=$uid AND status='escrow'")->fetchColumn();

// My listings
$myListings = $pdo->query("
    SELECT l.*, c.name AS cat_name,
           (SELECT image_url FROM listing_images WHERE listing_id=l.listing_id AND is_primary=1 LIMIT 1) AS primary_image
    FROM listings l JOIN categories c ON l.category_id=c.category_id
    WHERE l.seller_id=$uid ORDER BY l.created_at DESC LIMIT 8
")->fetchAll();

// Incoming sales (user is seller)
$incomingSales = $pdo->query("
    SELECT t.*, l.title, l.listing_id, u.username AS buyer_name,
           u.first_name AS buyer_first, u.last_name AS buyer_last
    FROM transactions t
    JOIN listings l ON t.listing_id = l.listing_id
    JOIN users u ON t.buyer_id = u.user_id
    WHERE t.seller_id = $uid AND t.status IN ('pending','escrow')
    ORDER BY t.created_at DESC
")->fetchAll();

// Active purchases (in escrow — awaiting receipt confirmation)
$pendingPurchases = $pdo->query("
    SELECT t.*, l.title, l.listing_id, u.username AS seller_name, u.user_id AS seller_id
    FROM transactions t
    JOIN listings l ON t.listing_id=l.listing_id
    JOIN users u ON t.seller_id=u.user_id
    WHERE t.buyer_id=$uid AND t.status='escrow'
    ORDER BY t.created_at DESC
")->fetchAll();

// Purchase history
$purchases = $pdo->query("
    SELECT t.*, l.title, l.listing_id, u.username AS seller_name
    FROM transactions t
    JOIN listings l ON t.listing_id=l.listing_id
    JOIN users u ON t.seller_id=u.user_id
    WHERE t.buyer_id=$uid
    ORDER BY t.created_at DESC LIMIT 10
")->fetchAll();

include __DIR__ . '/../includes/header.php';

// Flash messages
if (!empty($_GET['paid'])): ?>
<div class="alert <?= $_GET['paid']==='1' ? 'alert-success' : 'alert-error' ?>" style="border-radius:0; margin:0; border-left:none; border-right:none;">
  <?= $_GET['paid']==='1' ? 'Payment processed. The item is now held in escrow pending delivery confirmation.' : 'Payment was cancelled or failed. No charge was made.' ?>
</div>
<?php endif; ?>

<!-- Profile header -->
<div class="dash-header">
  <div class="container">
    <div class="profile-row">
      <div class="profile-av" aria-hidden="true">
        <?= strtoupper(substr($u['first_name'],0,1) . substr($u['last_name'],0,1)) ?>
      </div>
      <div style="flex:1; min-width:0;">
        <h1 class="profile-name"><?= e($u['first_name'] . ' ' . $u['last_name']) ?></h1>
        <div class="profile-handle">@<?= e($u['username']) ?> &middot; <?= e($u['role_label']) ?></div>
        <div class="profile-stats">
          <div><span class="pstat-num"><?= $listCount ?></span><span class="pstat-lbl">Listings</span></div>
          <div><span class="pstat-num"><?= $soldCount ?></span><span class="pstat-lbl">Sold</span></div>
          <?php if ($u['avg_rating'] > 0): ?>
          <div><span class="pstat-num"><?= number_format($u['avg_rating'],1) ?></span><span class="pstat-lbl">Rating</span></div>
          <?php endif; ?>
          <div><span class="pstat-num"><?= formatZAR($earnings) ?></span><span class="pstat-lbl">Earned</span></div>
          <?php if ($inEscrow > 0): ?>
          <div>
            <span class="pstat-num" style="color:var(--warn);"><?= formatZAR($inEscrow) ?></span>
            <span class="pstat-lbl">In Escrow</span>
          </div>
          <?php endif; ?>
        </div>
      </div>
      <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <a href="<?= SITE_URL ?>/pages/sell.php" class="btn btn-gold btn-sm">New Listing</a>
        <a href="<?= SITE_URL ?>/pages/profile.php" class="btn btn-ghost btn-sm">Edit Profile</a>
      </div>
    </div>
  </div>
</div>

<section class="dash-page" style="padding-top:0;">
  <div class="container">

    <!-- ── Pending Purchases (escrow) ── -->
    <?php if ($pendingPurchases): ?>
    <div style="margin-bottom:56px;">
      <div class="section-header">
        <div>
          <p class="eyebrow" style="margin-bottom:10px;">Action Required</p>
          <h2>Awaiting <em>Confirmation</em></h2>
        </div>
      </div>

      <div style="display:flex; flex-direction:column; gap:2px; background:var(--border-2);">
        <?php foreach ($pendingPurchases as $p): ?>
        <div style="background:var(--surface); padding:20px 22px; display:grid; grid-template-columns:1fr auto auto; gap:20px; align-items:center;">
          <div>
            <div style="font-family:var(--font-serif); font-size:1.05rem; color:var(--text); margin-bottom:4px;"><?= e($p['title']) ?></div>
            <div style="font-size:0.74rem; color:var(--text-lt);">
              From @<?= e($p['seller_name']) ?> &middot; Purchased <?= timeAgo($p['created_at']) ?>
            </div>
            <div style="font-size:0.72rem; color:var(--warn); margin-top:4px;">
              Payment is held in escrow. Confirm receipt once the item has been received and inspected.
            </div>
          </div>
          <span style="font-family:var(--font-serif); font-size:1.2rem; color:var(--gold);"><?= formatZAR($p['amount']) ?></span>
        <div style="display:flex; flex-direction:column; gap:6px; align-items:flex-end;">
    <button class="btn btn-gold btn-sm js-confirm-receipt"
            data-txn="<?= $p['transaction_id'] ?>">
        ✓ Confirm Receipt
    </button>
    <a href="<?= SITE_URL ?>/pages/messages.php?with=<?= $p['seller_id'] ?>"
       class="btn btn-ghost btn-sm" style="font-size:0.68rem;">
        Message Seller
    </a>
</div>  
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
      
     <!-- ── Incoming Sales (seller view) ── -->
<?php if ($incomingSales): ?>
<div style="margin-bottom:56px;">
  <div class="section-header">
    <div>
      <p class="eyebrow" style="margin-bottom:10px;">Seller Action Required</p>
      <h2>Incoming <em>Sales</em></h2>
    </div>
    <a href="<?= SITE_URL ?>/pages/messages.php" class="btn btn-gold btn-sm">View Messages</a>
  </div>

  <div style="display:flex; flex-direction:column; gap:2px; background:var(--border-2);">
    <?php foreach ($incomingSales as $s): ?>
    <div style="background:var(--surface); padding:20px 22px; display:grid; grid-template-columns:1fr auto auto; gap:20px; align-items:center;">
      <div>
        <div style="font-family:var(--font-serif); font-size:1.05rem; color:var(--text); margin-bottom:4px;">
          <?= e($s['title']) ?>
        </div>
        <div style="font-size:0.74rem; color:var(--text-lt); margin-bottom:4px;">
          Buyer: @<?= e($s['buyer_name']) ?> &middot; <?= timeAgo($s['created_at']) ?>
        </div>
        <?php if ($s['shipping_method']): ?>
        <?php $sr = SHIPPING_RATES[$s['shipping_method']] ?? null; ?>
        <div style="font-size:0.72rem; color:var(--text-mid);">
          Shipping: <?= $sr ? e($sr['label']) : e($s['shipping_method']) ?>
          <?= $s['shipping_cost'] > 0 ? '(R' . number_format($s['shipping_cost'], 2) . ')' : '(Free)' ?>
        </div>
        <?php endif; ?>
        <div style="font-size:0.72rem; margin-top:6px;">
          <?php if ($s['status'] === 'escrow'): ?>
            <span style="color:var(--gold);">✓ Payment confirmed — dispatch the item and share tracking via messages.</span>
          <?php else: ?>
            <span style="color:var(--warn);">⏳ Awaiting payment confirmation from PayFast.</span>
          <?php endif; ?>
        </div>
      </div>
      <div style="text-align:right;">
        <div style="font-family:var(--font-serif); font-size:1.2rem; color:var(--gold);"><?= formatZAR($s['seller_payout']) ?></div>
        <div style="font-size:0.66rem; color:var(--text-lt); margin-top:2px;">your payout</div>
      </div>
      <a href="<?= SITE_URL ?>/pages/messages.php?with=<?= $s['buyer_id'] ?>"
         class="btn btn-gold btn-sm">
        Message Buyer
      </a>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?> 

    <!-- ── My Listings ── -->
    <div style="margin-bottom:56px;">
      <div class="section-header">
        <div>
          <p class="eyebrow" style="margin-bottom:10px;">Active Store</p>
          <h2>My <em>Listings</em></h2>
        </div>
        <a href="<?= SITE_URL ?>/pages/sell.php" class="btn btn-gold btn-sm">Add Listing</a>
      </div>

      <?php if (empty($myListings)): ?>
      <div class="empty" style="border:1px solid var(--border-2);">
        <div class="empty__icon" aria-hidden="true">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/></svg>
        </div>
        <h3>No listings yet</h3>
        <p>Submit the first listing to start selling.</p>
        <a href="<?= SITE_URL ?>/pages/sell.php" class="btn btn-gold" style="margin-top:20px;">Create First Listing</a>
      </div>
      <?php else: ?>
      <div class="product-grid" role="list">
        <?php foreach ($myListings as $item): ?>
        <article class="listing-card" role="listitem">
          <div class="listing-card__img-wrap">
            <?php if (!empty($item['primary_image'])): ?>
              <img src="<?= e($item['primary_image']) ?>" alt="" class="listing-card__img" loading="lazy">
            <?php else: ?>
              <div class="listing-card__placeholder">No image</div>
            <?php endif; ?>
            <span class="listing-card__badge status-badge <?= $item['status'] ?>"><?= ucfirst($item['status']) ?></span>
          </div>
          <div class="listing-card__body">
            <div class="listing-card__title" style="font-size:0.95rem;"><?= e($item['title']) ?></div>
            <div class="listing-card__meta"><?= $item['views'] ?> views &middot; <?= $item['wishlist_count'] ?> saved</div>
            <div class="listing-card__footer" style="margin-top:10px;">
              <span class="listing-card__price" style="font-size:1.1rem;"><?= formatZAR($item['price']) ?></span>
              <div style="display:flex; gap:6px;">
                <a href="<?= SITE_URL ?>/pages/listing.php?id=<?= $item['listing_id'] ?>" class="btn btn-outline btn-sm">View</a>
                <a href="<?= SITE_URL ?>/pages/edit-listing.php?id=<?= $item['listing_id'] ?>" class="btn btn-ghost btn-sm">Edit</a>
              </div>
            </div>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <!-- ── Purchase History ── -->
    <div>
      <div class="section-header">
        <div>
          <p class="eyebrow" style="margin-bottom:10px;">Transaction History</p>
          <h2>Purchases <em>Made</em></h2>
        </div>
      </div>

      <?php if (empty($purchases)): ?>
      <div class="empty" style="border:1px solid var(--border-2);">
        <div class="empty__icon" aria-hidden="true">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
        </div>
        <h3>No purchases yet</h3>
        <a href="<?= SITE_URL ?>/pages/browse.php" class="btn btn-gold" style="margin-top:20px;">Browse Listings</a>
      </div>
      <?php else: ?>
      <div style="display:flex; flex-direction:column; gap:2px; background:var(--border-2);">
        <?php foreach ($purchases as $p): ?>
        <div style="background:var(--surface); padding:18px 22px; display:grid; grid-template-columns:1fr auto auto; gap:16px; align-items:center;">
          <div>
            <a href="<?= SITE_URL ?>/pages/listing.php?id=<?= $p['listing_id'] ?>"
               style="font-family:var(--font-serif); font-size:1.05rem; color:var(--text); display:block; margin-bottom:4px; transition:color var(--trans);"
               onmouseover="this.style.color='var(--gold)'" onmouseout="this.style.color='var(--text)'">
              <?= e($p['title']) ?>
            </a>
            <div style="font-size:0.74rem; color:var(--text-lt);">
              From @<?= e($p['seller_name']) ?> &middot; <?= timeAgo($p['created_at']) ?>
            </div>
          </div>
          <span style="font-family:var(--font-serif); font-size:1.15rem; color:var(--gold);"><?= formatZAR($p['amount']) ?></span>
          <span class="status-badge <?= $p['status'] ?>"><?= $p['status'] ?></span>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

  </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
