<?php
// api/messages/send.php
require_once __DIR__ . '/../../includes/auth.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse('error','Method not allowed',405);
requireLogin();
if (!verifyCsrf($_POST['csrf_token'] ?? '')) jsonResponse('error','Invalid token',403);

$sender     = currentUser();
$receiverId = (int)($_POST['receiver_id'] ?? 0);
$listingId  = (int)($_POST['listing_id']  ?? 0) ?: null;
$body       = trim($_POST['body'] ?? '');

if (!$receiverId)          jsonResponse('error','Recipient is required.',422);
if (strlen($body) < 3)    jsonResponse('error','Message is too short.',422);
if (strlen($body) > 2000) jsonResponse('error','Message exceeds 2000 characters.',422);
if ($receiverId === $sender['user_id']) jsonResponse('error','Cannot send a message to yourself.',422);

$pdo = db();
$rx  = $pdo->prepare("SELECT 1 FROM users WHERE user_id=? AND status='active' LIMIT 1");
$rx->execute([$receiverId]);
if (!$rx->fetch()) jsonResponse('error','Recipient not found.',404);

$pdo->prepare('INSERT INTO messages (sender_id,receiver_id,listing_id,body) VALUES (?,?,?,?)')
    ->execute([
        $sender['user_id'], $receiverId, $listingId,
        htmlspecialchars($body, ENT_QUOTES, 'UTF-8'),
    ]);

jsonResponse('success','Message sent.');
