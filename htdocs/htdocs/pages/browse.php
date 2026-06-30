<?php
require_once __DIR__ . '/../includes/auth.php';
$pageTitle = 'Browse Listings';

$pdo     = db();
$catId   = (int)($_GET['cat']  ?? 0);
$sort    = $_GET['sort']  ?? 'newest';
$q       = trim($_GET['q'] ?? '');
$minP    = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$maxP    = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 0;
$pg      = max(1,(int)($_GET['page'] ?? 1));
$lmt     = 12;
$offset  = ($pg - 1) * $lmt;

$where   = ["l.status='active'"];
$params  = [];

if ($catId)    { $where[]='l.category_id=?'; $params[]=$catId; }
if ($q)        { $where[]='(l.title LIKE ? OR l.brand LIKE ? OR l.description LIKE ?)'; $like="%$q%"; $params=array_merge($params,[$like,$like,$like]); }
if ($minP > 0) { $where[]='l.price>=?'; $params[]=$minP; }
if ($maxP > 0) { $where[]='l.price<=?'; $params[]=$maxP; }

$ws  = 'WHERE ' . implode(' AND ', $where);
$ord = match($sort) {
    'price_asc'  => 'l.price ASC',
    'price_desc' => 'l.price DESC',
    'popular'    => 'l.views DESC',
    default      => 'l.created_at DESC',
};

$cStmt = $pdo->prepare("SELECT COUNT(*) FROM listings l $ws");
$cStmt->execute($params);
$total  = (int)$cStmt->fetchColumn();
$pages  = max(1, ceil($total / $lmt));

$stmt = $pdo->prepare("
    SELECT l.*, u.username, c.name AS cat_name,
           (SELECT image_url FROM listing_images WHERE listing_id=l.listing_id AND is_primary=1 LIMIT 1) AS primary_image
    FROM listings l
    JOIN users u ON l.seller_id=u.user_id
    JOIN categories c ON l.category_id=c.category_id
    $ws ORDER BY $ord LIMIT $lmt OFFSET $offset
");
$stmt->execute($params);
$listings = $stmt->fetchAll();

$categories = $pdo->query("SELECT * FROM categories WHERE parent_id IS NULL ORDER BY sort_order")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<?php if (!empty($_GET['cancelled'])): ?>
<div class="container" style="padding-top:16px;">
  <div class="alert alert-warn">
    Your payment was cancelled. The listing is still available if you change your mind.
  </div>
</div>
<?php endif; ?>

<div class="search-hero">
  <div class="container">
    <p class="eyebrow" style="justify-content:center; margin-bottom:14px;"><?= number_format($total) ?> listings available</p>
    <h2 style="text-align:center; margin-bottom:26px;">Find your Next <em><i>Treasure</i></em></h2>
    <form method="GET" action="">
      <?php if ($catId): ?><input type="hidden" name="cat" value="<?= $catId ?>"><?php endif; ?>
      <div class="search-bar" style="max-width:580px; margin:0 auto;">
        <input type="text" name="q" id="browseSearch" value="<?= e($q) ?>" placeholder="Brand, type, or seller name..." autocomplete="off">
        <button type="submit">Search</button>
      </div>
      <div id="searchDropdown" style="display:none; max-width:580px; margin:0 auto; border:1px solid var(--border); border-top:none; background:var(--surface);"></div>
    </form>
  </div>
</div>

<!-- Filter row -->
<div style="background:var(--bg-2); border-bottom:1px solid var(--border); padding:0;">
  <div class="container">
    <div class="filter-row">
      <a href="<?= SITE_URL ?>/pages/browse.php<?= $q?'?q='.urlencode($q):'' ?>"
         class="chip <?= !$catId?'active':'' ?>">All</a>
      <?php foreach ($categories as $cat): ?>
        <a href="<?= SITE_URL ?>/pages/browse.php?cat=<?= $cat['category_id'] ?><?= $q?'&q='.urlencode($q):'' ?>"
           class="chip <?= $catId===(int)$cat['category_id']?'active':'' ?>">
          <?= e($cat['name']) ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<section class="section" style="padding-top:44px;">
  <div class="container">
    <div class="sort-bar">
      <span class="sort-count">
        <?= number_format($total) ?> listing<?= $total !== 1 ? 's' : '' ?>
        <?php if ($q): ?> &mdash; <span style="color:var(--gold);">&ldquo;<?= e($q) ?>&rdquo;</span><?php endif; ?>
      </span>
      <form method="GET" style="display:flex; align-items:center; gap:10px;">
        <?php if ($catId): ?><input type="hidden" name="cat" value="<?= $catId ?>"><?php endif; ?>
        <?php if ($q): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
        <label style="font-size:0.66rem; letter-spacing:0.14em; text-transform:uppercase; color:var(--text-lt);">Sort</label>
        <select name="sort" class="form-control" onchange="this.form.submit()" style="width:auto; padding:8px 30px 8px 12px; font-size:0.76rem;">
          <option value="newest"     <?= $sort==='newest'?'selected':'' ?>>Newest</option>
          <option value="price_asc"  <?= $sort==='price_asc'?'selected':'' ?>>Price: Low to High</option>
          <option value="price_desc" <?= $sort==='price_desc'?'selected':'' ?>>Price: High to Low</option>
          <option value="popular"    <?= $sort==='popular'?'selected':'' ?>>Most Viewed</option>
        </select>
      </form>
    </div>

    <?php if (empty($listings)): ?>
    <div class="empty">
      <div class="empty__icon" aria-hidden="true">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
      </div>
      <h3>No listings found</h3>
      <p>Try adjusting filters or <a href="browse.php" style="color:var(--gold);">browse all categories</a>.</p>
    </div>
    <?php else: ?>
    <div class="product-grid" role="list">
      <?php foreach ($listings as $item): ?>
        <?php include __DIR__ . '/../includes/listing-card.php'; ?>
      <?php endforeach; ?>
    </div>

    <?php if ($pages > 1): ?>
    <nav class="pagination" aria-label="Pagination">
      <?php for ($i = 1; $i <= $pages; $i++): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"
           class="page-btn <?= $i === $pg ? 'active' : '' ?>"
           aria-label="Page <?= $i ?>"
           <?= $i === $pg ? 'aria-current="page"' : '' ?>><?= $i ?></a>
      <?php endfor; ?>
    </nav>
    <?php endif; ?>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
