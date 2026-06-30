<?php
// api/auth/register.php
require_once __DIR__ . '/../../includes/auth.php';
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse('error','Method not allowed',405);
if (!verifyCsrf($_POST['csrf_token'] ?? '')) jsonResponse('error','Invalid token',403);

$first    = trim($_POST['first_name'] ?? '');
$last     = trim($_POST['last_name']  ?? '');
$username = trim($_POST['username']   ?? '');
$email    = trim($_POST['email']      ?? '');
$pass     = $_POST['password']        ?? '';
$confirm  = $_POST['password_confirm']?? '';
$roleType = $_POST['role']            ?? 'buyer';

if (!$first||!$last||!$username||!$email||!$pass) jsonResponse('error','All required fields must be completed.',422);
if (!filter_var($email,FILTER_VALIDATE_EMAIL)) jsonResponse('error','Enter a valid email address.',422);
if (!preg_match('/^[a-zA-Z0-9_]{3,60}$/',$username)) jsonResponse('error','Username: 3–60 chars, letters/numbers/underscores only.',422);
if (strlen($pass)<8) jsonResponse('error','Password must be at least 8 characters.',422);
if ($pass !== $confirm) jsonResponse('error','Passwords do not match.',422);

$pdo = db();
$dup = $pdo->prepare('SELECT 1 FROM users WHERE email=? OR username=? LIMIT 1');
$dup->execute([$email,$username]);
if ($dup->fetch()) jsonResponse('error','Email or username is already taken.',409);

$roleId = $roleType === 'seller' ? 4 : 5;
$hash   = password_hash($pass, PASSWORD_BCRYPT, ['cost'=>12]);
$pdo->prepare('INSERT INTO users (role_id,first_name,last_name,username,email,password_hash) VALUES (?,?,?,?,?,?)')
    ->execute([$roleId,$first,$last,$username,$email,$hash]);
$uid = $pdo->lastInsertId();

$_SESSION['user_id']   = $uid;
$_SESSION['role_name'] = $roleType;

jsonResponse('success','Account created successfully.', 200, ['redirect' => SITE_URL . '/index.php']);
