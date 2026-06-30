<?php
/**
 * Essence d'Or — Master Configuration
 * C2C Perfume & Jewellery Marketplace
 */

// ── Site ────────────────────────────────────────────────────
define('SITE_URL',  'https://essencedor.xo.je');
define('SITE_NAME', "Essence d'Or");

// ── Database ────────────────────────────────────────────────
define('DB_HOST',    'sql109.infinityfree.com');
define('DB_NAME',    'if0_42091097_essencedor2');
define('DB_USER',    'if0_42091097');
define('DB_PASS',    'MY1BYZdXVhwqYOe');
define('DB_CHARSET', 'utf8mb4');

// ── Admin Access ─────────────────────────────────────────────
// Only this email address may access the admin panel.
define('ADMIN_EMAIL', 'mbombaelizabeth@gmail.com');

// ── Business Rules ───────────────────────────────────────────
define('COMMISSION_RATE', 0.03);   // 3 %

// ── PayFast ─────────────────────────────────────────────────
// Sandbox credentials — replace with live credentials before deployment.
define('PF_MERCHANT_ID',  '10000100');
define('PF_MERCHANT_KEY', '46f0cd694581a');
define('PF_PASSPHRASE',   'jt7NOE43FZPn');   // optional but recommended
define('PF_URL',           'https://sandbox.payfast.co.za/eng/process');
define('PF_NOTIFY_URL',    SITE_URL . '/api/transactions/payfast-itn.php');
define('PF_RETURN_URL',    SITE_URL . '/pages/dashboard.php?paid=1');
define('PF_CANCEL_URL',    SITE_URL . '/api/transactions/cancel.php');

// ── Sessions ─────────────────────────────────────────────────
define('SESSION_LIFETIME', 86400 * 30);  // 30 days

// ── Error display (disable in production) ────────────────────
ini_set('display_errors', 1);
error_reporting(E_ALL);

// ── Shipping Rates ───────────────────────────────────────────
define('SHIPPING_RATES', [
    'paxi'       => ['label' => 'Standard Courier (Paxi)',  'price' => 89,  'eta' => '3–5 business days'],
    'express'    => ['label' => 'Express Courier',           'price' => 149, 'eta' => '1–2 business days'],
    'same_day'   => ['label' => 'Same Day Delivery',         'price' => 249, 'eta' => 'Today'],
    'collection' => ['label' => 'Collection in Person',      'price' => 0,   'eta' => 'Arrange with seller'],
]);
