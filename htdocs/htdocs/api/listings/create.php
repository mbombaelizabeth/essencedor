<?php
// api/listings/create.php
require_once __DIR__ . '/../../includes/auth.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse('error','Method not allowed',405);
requireLogin();

$u = currentUser();
if (!in_array($u['role_name'], ['seller','admin','super_admin','moderator'])) {
    jsonResponse('error','A seller account is required to create listings.',403);
}
if (!verifyCsrf($_POST['csrf_token'] ?? '')) jsonResponse('error','Invalid token',403);

$title    = trim($_POST['title']       ?? '');
$brand    = trim($_POST['brand']       ?? '');
$desc     = trim($_POST['description'] ?? '');
$price    = filter_var($_POST['price'] ?? 0, FILTER_VALIDATE_FLOAT);
$catId    = filter_var($_POST['category_id'] ?? 0, FILTER_VALIDATE_INT);
$cond     = $_POST['condition_type']   ?? '';
$volMl    = filter_var($_POST['volume_ml']    ?? null, FILTER_VALIDATE_INT)   ?: null;
$fill     = filter_var($_POST['fill_level']   ?? null, FILTER_VALIDATE_INT)   ?: null;
$material = trim($_POST['material']    ?? '') ?: null;
$weight   = filter_var($_POST['weight_grams'] ?? null, FILTER_VALIDATE_FLOAT) ?: null;
$incBox   = !empty($_POST['includes_box']) ? 1 : 0;
$shippingMethods = $_POST['shipping_methods'] ?? ['paxi', 'collection'];
$validShipping   = array_keys(SHIPPING_RATES);
$shippingMethods = array_filter($shippingMethods, fn($s) => in_array($s, $validShipping));
$shippingMethods = !empty($shippingMethods) ? implode(',', $shippingMethods) : 'paxi,collection';

$allowed = ['new','like_new','excellent','good','fair'];

if (!$title)                          jsonResponse('error','Title is required.',422);
if (strlen($title) > 255)             jsonResponse('error','Title is too long.',422);
if (!$desc)                           jsonResponse('error','Description is required.',422);
if (!$price || $price <= 0)           jsonResponse('error','A valid price is required.',422);
if ($price > 500000)                  jsonResponse('error','Price exceeds the maximum allowed amount.',422);
if (!$catId)                          jsonResponse('error','Category is required.',422);
if (!in_array($cond, $allowed, true)) jsonResponse('error','Invalid condition selected.',422);
if ($fill !== null && ($fill < 1 || $fill > 100)) jsonResponse('error','Fill level must be between 1 and 100.',422);

$pdo = db();

// Verify category exists
$catCheck = $pdo->prepare('SELECT 1 FROM categories WHERE category_id=?');
$catCheck->execute([$catId]);
if (!$catCheck->fetch()) jsonResponse('error','Invalid category.',422);

$pdo->prepare("
    INSERT INTO listings
        (seller_id,category_id,title,description,brand,price,condition_type, shipping_methods,
         fill_level,volume_ml,includes_box,material,weight_grams,status)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?, 'pending')
")->execute([
    $u['user_id'], $catId,
    htmlspecialchars($title, ENT_QUOTES,'UTF-8'),
    htmlspecialchars($desc,  ENT_QUOTES,'UTF-8'),
    $brand  ? htmlspecialchars($brand, ENT_QUOTES,'UTF-8') : null,
    $price, $cond,$shippingMethods, $fill, $volMl, $incBox,
    $material ? htmlspecialchars($material, ENT_QUOTES,'UTF-8') : null,
    $weight,
]);

$listingId = (int)$pdo->lastInsertId();

// ── Image uploads ──────────────────────────────────────────
if (!empty($_FILES['images']['name'][0])) {

    $uploadDir   = rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/uploads/listings/';
    $allowedMime = ['image/jpeg', 'image/png', 'image/webp', 'image/avif'];
    $maxBytes    = 20 * 1024 * 1024; // 20MB
    $isPrimary   = 1;
    $sortOrder   = 0;
    $files       = $_FILES['images'];
    $total       = count($files['name']);

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    for ($i = 0; $i < min($total, 8); $i++) {

        if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;
        if ($files['size'][$i]  >  $maxBytes)      continue;

        // Verify real MIME type from file bytes
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $files['tmp_name'][$i]);
        finfo_close($finfo);

        if (!in_array($mime, $allowedMime, true)) continue;

        $ext = match($mime) {
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/avif' => 'avif',
            default      => 'jpg',
        };

        $filename = 'listing_' . $listingId . '_' . uniqid('', true) . '.' . $ext;
        $dest     = $uploadDir . $filename;

        if (move_uploaded_file($files['tmp_name'][$i], $dest)) {
            $imageUrl = SITE_URL . '/uploads/listings/' . $filename;
            $pdo->prepare("
                INSERT INTO listing_images (listing_id, image_url, is_primary, sort_order)
                VALUES (?, ?, ?, ?)
            ")->execute([$listingId, $imageUrl, $isPrimary, $sortOrder]);
            $isPrimary = 0;
            $sortOrder++;
        }
    }
}
// ───────────────────────────────────────────────────────────

jsonResponse('success', 'Listing submitted successfully. The team will review it shortly.', 200,
    ['listing_id' => $listingId]);
