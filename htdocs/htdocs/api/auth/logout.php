<?php
// api/auth/logout.php
require_once __DIR__ . '/../../includes/auth.php';
$_SESSION = []; session_destroy();
header('Location: ' . SITE_URL . '/index.php'); exit;
