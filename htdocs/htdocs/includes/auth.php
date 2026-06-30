<?php
/**
 * Essence d'Or — Auth, Session & Helper Functions
 */

require_once __DIR__ . '/../config/db.php';

// ── Session ──────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ── CSRF ──────────────────────────────────────────────────────
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(string $token): bool {
    return !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

// ── Authentication ────────────────────────────────────────────
function isLoggedIn(): bool {
    return !empty($_SESSION['user_id']);
}

function currentUser(): ?array {
    if (!isLoggedIn()) return null;
    static $cache = null;
    if ($cache !== null) return $cache;
    $stmt = db()->prepare('
        SELECT u.*, r.role_name, r.label AS role_label,
               r.can_manage_users, r.can_manage_listings,
               r.can_manage_roles, r.can_view_reports, r.can_manage_settings
        FROM   users u
        JOIN   roles r ON u.role_id = r.role_id
        WHERE  u.user_id = ? AND u.status = "active"
        LIMIT  1
    ');
    $stmt->execute([$_SESSION['user_id']]);
    $cache = $stmt->fetch() ?: null;
    return $cache;
}

function requireLogin(string $redirect = '/pages/login.php'): void {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . $redirect);
        exit;
    }
}

function requireRole(array $roles): void {
    requireLogin();
    $u = currentUser();
    if (!$u || !in_array($u['role_name'], $roles, true)) {
        http_response_code(403);
        include __DIR__ . '/../pages/403.php';
        exit;
    }
}

/**
 * Admin access is restricted to the single email defined in config.
 * Only the super_admin role AND that specific email address is allowed.
 */
function requireSiteOwner(): void {
    requireLogin();
    $u = currentUser();
    if (!$u || $u['email'] !== ADMIN_EMAIL || $u['role_name'] !== 'super_admin') {
        http_response_code(403);
        include __DIR__ . '/../pages/403.php';
        exit;
    }
}

function requireAdmin(): void {
    requireLogin();
    $u = currentUser();
    if (!$u || !in_array($u['role_name'], ['super_admin', 'admin', 'moderator'], true)) {
        http_response_code(403);
        include __DIR__ . '/../pages/403.php';
        exit;
    }
    // Super admin must also match the registered ADMIN_EMAIL
    if ($u['role_name'] === 'super_admin' && $u['email'] !== ADMIN_EMAIL) {
        http_response_code(403);
        include __DIR__ . '/../pages/403.php';
        exit;
    }
}

function canDo(string $perm): bool {
    $u = currentUser();
    return $u && !empty($u[$perm]);
}

// ── Output helpers ────────────────────────────────────────────
function e(mixed $val): string {
    return htmlspecialchars((string)$val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function formatZAR(float $amount): string {
    return 'R&nbsp;' . number_format($amount, 2);
}

function formatZARPlain(float $amount): string {
    return 'R ' . number_format($amount, 2);
}

function timeAgo(string $datetime): string {
    $diff = time() - strtotime($datetime);
    return match(true) {
        $diff < 60      => 'Just now',
        $diff < 3600    => floor($diff / 60)   . ' min ago',
        $diff < 86400   => floor($diff / 3600)  . ' hr ago',
        $diff < 604800  => floor($diff / 86400)  . ' days ago',
        default         => date('d M Y', strtotime($datetime)),
    };
}

function conditionLabel(string $c): string {
    return [
        'new'       => 'New / Sealed',
        'like_new'  => 'Like New',
        'excellent' => 'Excellent',
        'good'      => 'Good',
        'fair'      => 'Fair',
    ][$c] ?? ucfirst($c);
}

function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}

// ── JSON API response ─────────────────────────────────────────
function jsonResponse(string $status, string $message, int $code = 200, array $extra = []): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge(['status' => $status, 'message' => $message], $extra));
    exit;
}

// ── PayFast helpers ───────────────────────────────────────────
function pfSignature(array $data, ?string $passphrase = null): string {
    $pfOutput = '';
    foreach ($data as $key => $val) {
        if ($val !== '') {
            $pfOutput .= $key . '=' . urlencode(trim($val)) . '&';
        }
    }
    $pfOutput = rtrim($pfOutput, '&');
    if ($passphrase !== null) {
        $pfOutput .= '&passphrase=' . urlencode(trim($passphrase));
    }
    return md5($pfOutput);
}

function pfBuildForm(array $data): string {
    $html = '<form id="pfPaymentForm" action="' . PF_URL . '" method="POST">';
    foreach ($data as $k => $v) {
        $html .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    }
    $html .= '</form>';
    return $html;
}
