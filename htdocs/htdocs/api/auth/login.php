<?php
// api/auth/login.php
require_once __DIR__ . '/../../includes/auth.php';
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse('error','Method not allowed',405);
if (!verifyCsrf($_POST['csrf_token'] ?? '')) jsonResponse('error','Invalid security token',403);

$email = trim($_POST['email'] ?? '');
$pass  = $_POST['password'] ?? '';
if (!$email || !$pass) jsonResponse('error','Email and password are required.',422);

$stmt = db()->prepare("SELECT u.*,r.role_name,r.label AS role_label FROM users u JOIN roles r ON u.role_id=r.role_id WHERE u.email=? LIMIT 1");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($pass, $user['password_hash'])) jsonResponse('error','Incorrect email or password.',401);
if ($user['status'] !== 'active') jsonResponse('error','Account is suspended. Contact support.',403);

$_SESSION['user_id']   = $user['user_id'];
$_SESSION['role_name'] = $user['role_name'];

// Redirect: owner goes to admin; others go to index
$isAdmin = in_array($user['role_name'], ['super_admin','admin','moderator']);
$redir   = ($isAdmin && $user['email'] === ADMIN_EMAIL) || ($isAdmin && $user['role_name'] !== 'super_admin')
           ? SITE_URL . '/admin/index.php'
           : SITE_URL . '/index.php';

jsonResponse('success','Welcome back.', 200, ['redirect' => $redir]);
