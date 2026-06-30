<?php
// admin/pages/listings.php
require_once __DIR__ . '/../../includes/auth.php';
requireAdmin();
$pageTitle = 'Listings Management';
$pdo = db();

$status = $_GET['status'] ?? '';
$catId  = (int)($_GET['cat'] ?? 0);
$q      = trim($_GET['q'] ?? '');
$pg     = max(1,(int)($_GET['page']??1));
$lmt    = 15; $off=($pg-1)*$lmt;

$where=['1=1']; $params=[];
if ($status) { $where[]="l.status=?"; $params[]=$status; }
if ($catId)  { $where[]="l.category_id=?"; $params[]=$catId; }
if ($q)      { $where[]="(l.title LIKE ? OR l.brand LIKE ? OR u.username LIKE ?)"; $lk="%$q%"; $params=array_merge($params,[$lk,$lk,$lk]); }
$ws=implode(' AND ',$where);

$cS=$pdo->prepare("SELECT COUNT(*) FROM listings l JOIN users u ON l.seller_id=u.user_id WHERE $ws");
$cS->execute($params); $total=(int)$cS->fetchColumn();
$pages=max(1,ceil($total/$lmt));

$rows=$pdo->prepare("SELECT l.*,u.username,c.name AS cat_name FROM listings l JOIN users u ON l.seller_id=u.user_id JOIN categories c ON l.category_id=c.category_id WHERE $ws ORDER BY l.created_at DESC LIMIT $lmt OFFSET $off");
$rows->execute($params); $listings=$rows->fetchAll();

$cats=$pdo->query("SELECT * FROM categories ORDER BY sort_order")->fetchAll();

// Status counts
$counts=[];
foreach(['','pending','active','sold','rejected', 'archived'] as $s){
    $cs=$pdo->query("SELECT COUNT(*) FROM listings".($s?" WHERE status='$s'":''))->fetchColumn();
    $counts[$s]=$cs;
}

include __DIR__ . '/../../includes/admin-header.php';
?>
<div class="page-hrow">
  <div><div class="page-title">Listings Management</div><div class="page-sub"><?= number_format($total) ?> listings</div></div>
</div>

<!-- Status tabs -->
<div style="display:flex;gap:0;border-bottom:1px solid var(--border);margin-bottom:16px;flex-wrap:wrap;">
  <?php foreach([''=>'All','pending'=>'Pending Review','active'=>'Active','sold'=>'Sold','rejected'=>'Rejected'] as $sv=>$sl): ?>
  <a href="?status=<?= $sv ?>&cat=<?= $catId ?>&q=<?= urlencode($q) ?>"
     style="padding:8px 16px;font-size:0.72rem;font-weight:600;border-bottom:2px solid <?= $status===$sv?'var(--gold)':'transparent' ?>;color:<?= $status===$sv?'var(--gold)':'var(--text-mid)' ?>;white-space:nowrap;">
    <?= $sl ?> <span style="opacity:0.6;">(<?= $counts[$sv] ?>)</span>
  </a>
  <?php endforeach; ?>
</div>

<!-- Filters -->
<form method="GET" class="filter-bar">
  <input type="hidden" name="status" value="<?= e($status) ?>">
  <input type="text" name="q" value="<?= e($q) ?>" class="form-ctrl" placeholder="Search title, brand, seller&hellip;" style="width:200px;">
  <select name="cat" class="form-ctrl">
    <option value="">All Categories</option>
    <?php foreach($cats as $c): ?>
      <option value="<?= $c['category_id'] ?>" <?= $catId==(int)$c['category_id']?'selected':'' ?>><?= e($c['name']) ?></option>
    <?php endforeach; ?>
  </select>
  <button type="submit" class="btn btn-gold btn-sm">Filter</button>
  <a href="?status=<?= e($status) ?>" class="btn btn-ghost btn-sm">Clear</a>
</form>

<div class="card">
  <div style="overflow-x:auto;">
  <table class="tbl">
    <thead><tr><th>Listing</th><th>Seller</th><th>Category</th><th>Price</th><th>Condition</th><th>Verified</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach($listings as $l): ?>
      <tr id="lrow-<?= $l['listing_id'] ?>">
        <td style="max-width:180px;">
          <div style="font-weight:600;font-size:0.78rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($l['title']) ?></div>
          <?php if($l['brand']): ?><div style="font-size:0.64rem;color:var(--text-lt);"><?= e($l['brand']) ?></div><?php endif; ?>
        </td>
        <td style="font-size:0.74rem;">@<?= e($l['username']) ?></td>
        <td style="font-size:0.74rem;color:var(--text-mid);"><?= e($l['cat_name']) ?></td>
        <td style="font-weight:600;font-size:0.78rem;white-space:nowrap;"><?= formatZAR($l['price']) ?></td>
        <td style="font-size:0.72rem;color:var(--text-mid);"><?= conditionLabel($l['condition_type']) ?></td>
        <td><?= $l['is_verified'] ? '<span style="color:var(--success);font-size:0.8rem;font-weight:600;">Yes</span>' : '<span style="color:var(--text-lt);font-size:0.8rem;">No</span>' ?></td>
        <td>
          <?php if(canDo('can_manage_listings')): ?>
          <select class="inline-sel js-listing-sel" data-id="<?= $l['listing_id'] ?>">
            <?php foreach(['pending','active','rejected','sold','archived'] as $s): ?>
              <option value="<?= $s ?>" <?= $l['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
          </select>
          <?php else: ?>
           <?php
$statusLabels = [
    'pending'  => 'Pending Review',
    'active'   => 'Active',
    'sold'     => 'Sold',
    'rejected' => 'Rejected',
    'archived' => 'Archived',
];
?>
<span class="badge badge-<?= $l['status'] ?>">
    <?= $statusLabels[$l['status']] ?? ucfirst($l['status']) ?>
</span>
          <?php endif; ?>
        </td>
        <td style="font-size:0.66rem;color:var(--text-lt);"><?= date('d M Y',strtotime($l['created_at'])) ?></td>
        <td>
          <div style="display:flex;gap:4px;">
            <?php if($l['status']==='pending' && canDo('can_manage_listings')): ?>
            <button class="btn btn-success btn-xs js-approve" data-id="<?= $l['listing_id'] ?>">Approve</button>
            <button class="btn btn-danger  btn-xs js-reject"  data-id="<?= $l['listing_id'] ?>">Reject</button>
            <?php endif; ?>
            <a href="<?= SITE_URL ?>/pages/listing.php?id=<?= $l['listing_id'] ?>" target="_blank" class="btn btn-ghost btn-xs">View</a>
            <?php if(canDo('can_manage_listings')): ?>
            <button class="btn btn-danger btn-xs js-del-listing" data-id="<?= $l['listing_id'] ?>" data-title="<?= e($l['title']) ?>">Del</button>
            <?php endif; ?>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if(empty($listings)): ?>
        <tr><td colspan="9" style="text-align:center;padding:32px;color:var(--text-lt);">No listings found.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
  </div>
  <?php if($pages>1): ?>
  <nav class="pg"><?php for($i=1;$i<=$pages;$i++): ?><a href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>" <?= $i===$pg?'class="cur"':'' ?>><?= $i ?></a><?php endfor; ?></nav>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
