<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle  = "Essence d'Or";
$metaDesc   = "Buy and sell authentic perfumes and fine jewellery on South Africa's very own marketplace.";

$pdo = db();

// Featured listings
$featured = $pdo->query("
    SELECT l.*, u.username, c.name AS cat_name,
           (SELECT image_url FROM listing_images WHERE listing_id=l.listing_id AND is_primary=1 LIMIT 1) AS primary_image
    FROM listings l
    JOIN users u ON l.seller_id=u.user_id
    JOIN categories c ON l.category_id=c.category_id
    WHERE l.status='active'
    ORDER BY l.is_verified DESC, l.created_at DESC
    LIMIT 8
")->fetchAll();

// Category counts
$cats = $pdo->query("
    SELECT c.*, COUNT(l.listing_id) AS cnt
    FROM categories c
    LEFT JOIN listings l ON l.category_id=c.category_id AND l.status='active'
    WHERE c.parent_id IS NULL
    GROUP BY c.category_id ORDER BY c.sort_order LIMIT 5
")->fetchAll();

// Platform stats
$stats = [
    'listings' => (int)$pdo->query("SELECT COUNT(*) FROM listings WHERE status='active'")->fetchColumn(),
    'sellers'  => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role_id=4 AND status='active'")->fetchColumn(),
    'volume'   => (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE status IN ('released','escrow')")->fetchColumn(),
];

include __DIR__ . '/includes/header.php';
?>

<!-- ── HERO ── -->
<section class="hero" aria-label="Hero section">
  <div class="hero__bg" aria-hidden="true"></div>
  <div class="hero__grain" aria-hidden="true"></div>
  <div class="hero__vline" aria-hidden="true"></div>

  <div class="container" style="position:relative;z-index:2;">
    <div class="hero__content">
      <p class="eyebrow" style="margin-bottom:22px;">Curated Luxury Marketplace</p>
      <h1 class="hero__title">
        Where <em><i>Scents</i> </em>and <em><i>Jewels</i></em><br>meets <em><i>Opulence</i></em>
      </h1>
      <p class="hero__sub">
        Buy and sell authentic fragrances and fine jewellery. Every lisitng verified. Every piece exceptional.
      </p>
      <div class="hero__ctas">
        <a href="pages/browse.php" class="btn btn-gold">Explore Listings</a>
        <a href="pages/sell.php"   class="hero__ghost">List your Piece</a>
      </div>
    </div>
  </div>

  <!-- Floating panels (decorative) -->
  <div class="hero__panels" aria-hidden="true">
    <div class="hero__panel">
      <div class="hero__panel-cat"
	  style="background-image:url('https://images.unsplash.com/photo-1541643600914-78b084683702?w=400&q=80&fit=crop');
	  background-size:cover; background-position:center; background-repeat:no-repeat;">
	  </div>
      <span class="hero__panel-label">Perfume</span>
      <span class="hero__panel-price">R&nbsp;3,900</span>
    </div>
    <div class="hero__panel">
      <div class="hero__panel-cat"
	  style="background-image:url('https:essence.xo.je/assets/images/gia certified');
              background-size:cover; background-position:center; background-repeat:no-repeat;">
	  </div>
      <span class="hero__panel-label">Fine Jewellery</span>
      <span class="hero__panel-price">R&nbsp;14,500</span>
    </div>
    <div class="hero__panel">
      <div class="hero__panel-cat"
	  style="background-image:url('https://images.unsplash.com/photo-1605100804763-247f67b3557e?w=400&q=80&fit=crop');
              background-size:cover; background-position:center; background-repeat:no-repeat;">
			  </div>
      <span class="hero__panel-label">Gold Ring</span>
      <span class="hero__panel-price">R&nbsp;27,500</span>
    </div>
  </div>
</section>

<!-- ── MARQUEE ── -->
<div class="marquee-strip" aria-hidden="true">
  <div class="marquee-inner">
    <?php
    $items = ['Verified Listings','&middot;','Secure Escrow Payments','&middot;','Buyer Protection','&middot;','3% Commission Only','&middot;','South African Sellers','&middot;','PayFast Secured','&middot;','No Hidden Fees','&middot;'];
    $row   = implode('', array_map(fn($i) => "<span>$i</span>", array_merge($items, $items)));
    echo $row;
    ?>
  </div>
</div>


<!-- ── CATEGORIES ── -->
<section style="background:var(--bg); padding:80px 0;">
  <div class="container">
    <div class="section-header">
      <div>
        <p class="eyebrow" style="margin-bottom:12px;">Discover</p>
        <h2>Shop by <em>Category</em></h2>
      </div>
      <a href="pages/browse.php" class="view-all">All Categories</a>
    </div>

    <div class="cat-grid" role="list">
      <?php 
	  $catBg = [
	  
      ];
	  foreach ($cats as $cat): 
	  $bg = $catBg[$cat['category_id']] ?? '';
	  ?>
      <a href="pages/browse.php?cat=<?= $cat['category_id'] ?>"
         class="cat-card" role="listitem" aria-label="Browse <?= e($cat['name']) ?>">
        <div class="cat-bg" aria-hidden="true"
		style="background-image:url('<?= e($bg) ?>'); background-size:cover; background-position:center; background-repeat:no-repeat;">
		</div>
        <div class="cat-overlay" aria-hidden="true"></div>
        <div class="cat-content">
          <div class="cat-name"><?= e($cat['name']) ?></div>
          <div class="cat-count"><?= number_format($cat['cnt']) ?> listing<?= $cat['cnt'] !== 1 ? 's' : '' ?></div>
          <div class="cat-cta">Browse &rarr;</div>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ── FEATURED LISTINGS ── -->
<section class="section" style="background:var(--bg-2);">
  <div class="container">
    <div class="section-header">
      <div>
        <p class="eyebrow" style="margin-bottom:12px;">Handpicked</p>
        <h2>Featured <em><i>Listings</i></em></h2>
      </div>
      <a href="pages/browse.php" class="view-all">View All</a>
    </div>

    <div class="product-grid" role="list">
      <?php foreach ($featured as $item): ?>
        <?php include __DIR__ . '/includes/listing-card.php'; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ── HOW IT WORKS ── -->
<section style="background:var(--bg); padding:80px 0;">
  <div class="container">
    <div style="text-align:center; margin-bottom:52px;">
      <p class="eyebrow" style="justify-content:center; margin-bottom:14px;">Transparent Process</p>
      <h2>How Essence <em>d&rsquo;Or</em> Works</h2>
      </p>
    </div>

    <div class="steps-grid">
      <?php
      $steps = [
        ['List', '01', 'Submit a Listing',
         'Upload photos and set a price. The team reviews each submission before it goes live. No listing fees — only a 3% commission on successful sales.'],
        ['Pay', '02', 'Buyer Pays via Escrow',
         'Payment is processed securely through PayFast. Funds are held in escrow and not released to the seller until the buyer confirms receipt.'],
        ['Ship', '03', 'Seller Ships the Item',
         'The seller dispatches the item within 3 business days. Tracking details are shared through the platform messaging system.'],
        ['Done', '04', 'Funds Released',
         'Once the buyer confirms delivery and satisfaction, funds are released to the seller. Simple, safe, and transparent from start to finish.'],
      ];
      foreach ($steps as $s): ?>
      <div class="step">
        <div class="step__num" aria-hidden="true"><?= $s[1] ?></div>
        <div class="step__icon" aria-hidden="true">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
            <polyline points="20 6 9 17 4 12"/>
          </svg>
        </div>
        <div class="step__title"><?= $s[2] ?></div>
        <p class="step__desc"><?= $s[3] ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ── TRUST ── -->
<section style="background:var(--bg-2); padding:80px 0; border-top:1px solid var(--border);">
  <div class="container">
    <div class="section-header">
      <div>
        <p class="eyebrow" style="margin-bottom:12px;">Platform Promise</p>
        <h2>Why Choose <em>Essence d&rsquo;Or</em></h2>
      </div>
    </div>
    <div class="trust-grid">
      <?php
      $trusts = [
        ['Buyer Protection', 'PayFast escrow ensures payment is only released to the seller after the buyer confirms receipt of the item in the described condition. Disputes are handled by the platform.'],
        ['Listing Review', 'Every submission passes through a manual review process before going live. Misleading descriptions or counterfeit claims result in immediate removal and account suspension.'],
        ['3% Commission Only', 'Listing on the platform is free. A 3% commission is deducted from the sale price upon a completed transaction — paid by the seller, with no hidden charges for buyers.'],
      ];
      foreach ($trusts as $t): ?>
      <div class="trust-card">
        <div class="trust-icon" aria-hidden="true">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
          </svg>
        </div>
        <h3 class="trust-title"><?= $t[0] ?></h3>
        <p class="trust-desc"><?= $t[1] ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ── SELL BANNER ── -->
<section class="sell-banner">
  <div class="sell-banner__left">
    <p class="eyebrow" style="margin-bottom:18px;">For Sellers</p>
    <h2 style="margin-bottom:16px;">Turn Unused <em><i>Luxury</i></em><br>Into Returns</h2>
    <p style="color:var(--text-mid); font-size:0.84rem; max-width:400px; line-height:1.85; margin-bottom:0;">
      Perfumes no longer worn. Jewellery stored away. List them on Essence d&rsquo;Or and reach a curated audience of serious buyers across South Africa.
    </p>
    <div class="sell-stats">
      <div><span class="sell-stat-num"><?= number_format($stats['listings']) ?></span><span class="sell-stat-label">Active listings</span></div>
      <div><span class="sell-stat-num">3%</span><span class="sell-stat-label">Commission only</span></div>
      <div><span class="sell-stat-num">Free</span><span class="sell-stat-label">To list</span></div>
    </div>
    <a href="pages/sell.php" class="btn btn-gold">Start Selling</a>
  </div>
  <div class="sell-banner__right" aria-hidden="true">
    <div class="sell-banner__art">
      <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="0.8">
        <circle cx="12" cy="12" r="9"/>
        <path d="M12 8v4l3 3"/>
        <circle cx="12" cy="12" r="3"/>
      </svg>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
