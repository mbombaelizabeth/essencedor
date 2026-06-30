<?php
// api/listings/search.php
require_once __DIR__ . '/../../includes/auth.php';
header('Content-Type: application/json');

$q     = trim($_GET['q']     ?? '');
$limit = min(10, max(1, (int)($_GET['limit'] ?? 6)));

if (strlen($q) < 2) jsonResponse('success','OK',200,['data'=>[]]);

$like  = '%' . $q . '%';
$stmt  = db()->prepare("
    SELECT l.listing_id, l.title, l.price, l.category_id, c.name AS cat_name
    FROM   listings l
    JOIN   categories c ON l.category_id = c.category_id
    WHERE  l.status = 'active'
      AND  (l.title LIKE ? OR l.brand LIKE ? OR l.description LIKE ?)
    ORDER  BY l.is_verified DESC, l.created_at DESC
    LIMIT  ?
");
$stmt->execute([$like, $like, $like, $limit]);
$rows = $stmt->fetchAll();

foreach ($rows as &$r) {
    $r['price_fmt'] = formatZARPlain($r['price']);
}

jsonResponse('success','OK',200,['data'=>$rows]);
