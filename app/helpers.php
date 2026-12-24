<?php
declare(strict_types=1);

function e(mixed $value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function url(string $path = ''): string {
    $base = rtrim((string)config('app_url', ''), '/');
    if ($base === '') $base = '';
    return $base . '/' . ltrim($path, '/');
}
function redirect(string $path): never {
    header('Location: ' . (preg_match('~^https?://~i', $path) ? $path : url($path)));
    exit;
}
function csrfField(): string {
    return '<input type="hidden" name="_csrf" value="' . e($_SESSION['_csrf'] ?? '') . '">';
}
function rotateCsrfToken(): void {
    $_SESSION['_csrf'] = bin2hex(random_bytes(32));
}
function verifyCsrf(): void {
    $token = (string)($_POST['_csrf'] ?? '');
    if (!hash_equals((string)($_SESSION['_csrf'] ?? ''), $token)) {
        http_response_code(419);
        exit('درخواست معتبر نیست. صفحه را تازه‌سازی کنید.');
    }
}
function flash(string $type, string $message): void {
    $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
}
function pullFlash(): ?array {
    $value = $_SESSION['_flash'] ?? null;
    unset($_SESSION['_flash']);
    return is_array($value) ? $value : null;
}
function money(int|float|string|null $amount): string {
    return number_format((int)$amount) . ' تومان';
}

/** Normalize a human-entered Toman amount into an integer, or null when invalid. */
function parseMoneyInput(string $value): ?int {
    $value = digitsEn(trim($value));
    if ($value === '') return null;

    // Accept either plain digits or correctly grouped thousands (Latin/Persian/Arabic separators).
    $hasLatinGroup = str_contains($value, ',');
    $hasArabicGroup = str_contains($value, "\u{066C}");
    $hasSpaceGroup = preg_match('/[ \x{00A0}\x{202F}]/u', $value) === 1;
    if (($hasLatinGroup && ($hasArabicGroup || $hasSpaceGroup)) || ($hasArabicGroup && $hasSpaceGroup)) return null;

    if ($hasLatinGroup && !preg_match('/^\d{1,3}(?:,\d{3})+$/D', $value)) return null;
    if ($hasArabicGroup && !preg_match('/^\d{1,3}(?:\x{066C}\d{3})+$/uD', $value)) return null;
    if ($hasSpaceGroup && !preg_match('/^\d{1,3}(?:[ \x{00A0}\x{202F}]\d{3})+$/uD', $value)) return null;
    if (!$hasLatinGroup && !$hasArabicGroup && !$hasSpaceGroup && !preg_match('/^\d+$/D', $value)) return null;

    $value = str_replace([',', "\u{066C}", "\u{00A0}", "\u{202F}", ' '], '', $value);
    $value = ltrim($value, '0');
    if ($value === '') return 0;
    // Keep values within JavaScript's safe integer range and the MySQL BIGINT range.
    if (strlen($value) > 15) return null;
    return (int)$value;
}

function formatIntegerInput(int|string|null $value): string {
    if ($value === null || $value === '') return '';
    $parsed = parseMoneyInput((string)$value);
    return $parsed === null ? '' : number_format($parsed, 0, '.', ',');
}

/** Parse a percentage from 0.01 to 100 with up to two decimal places. */
function parsePercentInput(string $value): ?string {
    $value = digitsEn(trim($value));
    $value = str_replace(["\u{066B}", ','], '.', $value);
    if ($value === '' || !preg_match('/^(\d{1,3})(?:\.(\d{1,2}))?$/D', $value, $matches)) return null;
    $whole = (int)$matches[1];
    $fraction = isset($matches[2]) ? (int)str_pad($matches[2], 2, '0') : 0;
    $hundredths = ($whole * 100) + $fraction;
    if ($hundredths < 1 || $hundredths > 10000) return null;
    return number_format($hundredths / 100, 2, '.', '');
}

/** Compute a coupon discount consistently in cart previews and order creation. */
function calculateCouponDiscount(array $coupon, int $subtotal): int {
    if ($subtotal <= 0) return 0;
    if (($coupon['discount_type'] ?? '') === 'percent') {
        $percent = max(0.0, min(100.0, (float)($coupon['discount_value'] ?? 0)));
        $discount = (int)floor($subtotal * $percent / 100);
    } else {
        $discount = (int)($coupon['discount_value'] ?? 0);
    }
    return max(0, min($subtotal, $discount));
}

/** Render the Taranom Poost emblem inline so the mark does not depend on an external SVG request. */
function brandMarkSvg(string $class = 'brand-mark'): string {
    $safeClass = trim(preg_replace('/[^a-zA-Z0-9 _-]/', '', $class) ?? '');
    $classAttr = $safeClass !== '' ? ' class="' . e($safeClass) . '"' : '';
    return '<svg' . $classAttr . ' viewBox="0 0 74 82" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg"><path d="M37 8C23 25 13 35 13 49a24 24 0 0 0 48 0C61 35 51 25 37 8Z"/><path d="M25 55c4-13 13-22 25-29M25 55c11 3 20-1 26-11"/><path d="M37 36c-3-8-2-14 4-20 7 8 7 15 1 22"/></svg>';
}

/** Render one of the locally defined, accessible Lucide-style outline icons. */
function uiIcon(string $name, string $class = ''): string {
    static $icons = [
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'user-round' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'heart' => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/>',
        'shopping-bag' => '<path d="M5 8h14l1 13H4L5 8Z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/>',
        'arrow-left' => '<path d="M19 12H5"/><path d="m12 19-7-7 7-7"/>',
        'arrow-right' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
        'chevron-left' => '<path d="m15 18-6-6 6-6"/>',
        'chevron-right' => '<path d="m9 18 6-6-6-6"/>',
        'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
        'droplet' => '<path d="M12 22a7 7 0 0 0 7-7c0-4-7-13-7-13S5 11 5 15a7 7 0 0 0 7 7Z"/>',
        'sparkles' => '<path d="m12 3 1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3Z"/><path d="m19 14 1.2 2.8L23 18l-2.8 1.2L19 22l-1.2-2.8L15 18l2.8-1.2L19 14Z"/><path d="m5 2 .8 2.2L8 5l-2.2.8L5 8l-.8-2.2L2 5l2.2-.8L5 2Z"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/>',
        'moon' => '<path d="M20.8 13.1A8.8 8.8 0 0 1 10.9 3.2 8.9 8.9 0 1 0 20.8 13.1Z"/>',
        'leaf' => '<path d="M20 4c-8 0-14 3-14 10a6 6 0 0 0 6 6c7 0 10-6 8-16Z"/><path d="M4 21c3-5 7-8 12-11"/>',
        'flower' => '<path d="M12 12c-3-2-3-6 0-8 3 2 3 6 0 8Zm0 0c2-3 6-3 8 0-2 3-6 3-8 0Zm0 0c3 2 3 6 0 8-3-2-3-6 0-8Zm0 0c-2 3-6 3-8 0 2-3 6-3 8 0Z"/><circle cx="12" cy="12" r="2"/>',
        'shield-check' => '<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/>',
        'truck' => '<path d="M3 6h11v12H3zM14 10h4l3 3v5h-7"/><circle cx="7.5" cy="19" r="1.8"/><circle cx="17.5" cy="19" r="1.8"/>',
        'credit-card' => '<rect x="2.5" y="5" width="19" height="14" rx="2"/><path d="M2.5 10h19M7 15h3"/>',
        'headset' => '<path d="M3 13v-2a9 9 0 0 1 18 0v2"/><rect x="3" y="12" width="4" height="7" rx="2"/><rect x="17" y="12" width="4" height="7" rx="2"/><path d="M17 19a5 5 0 0 1-5 3h-1"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'layout-dashboard' => '<rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="5" rx="1.5"/><rect x="13" y="10" width="8" height="11" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/>',
        'package' => '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="M3 8v8l9 5 9-5V8M12 13v8M7.5 5.5l9 5"/>',
        'image' => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/>',
        'image-plus' => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21M12 8v5m-2.5-2.5h5"/>',
        'tags' => '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8Z"/><circle cx="7.5" cy="7.5" r="1.2"/>',
        'clipboard-list' => '<rect x="5" y="4" width="14" height="18" rx="2"/><path d="M9 4.5h6V2H9zM9 11h6M9 15h6M9 19h3"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'tag' => '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8Z"/><circle cx="7.5" cy="7.5" r="1.2"/>',
        'message-square' => '<path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8A8.5 8.5 0 0 1 8.7 3.9a8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.6a8 8 0 0 1-1.5.9l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.5-.9l-1.7.6-1.4-2.4 1.4-1.2a7 7 0 0 1 0-1.8l-1.4-1.2 1.4-2.4 1.7.6a8 8 0 0 1 1.5-.9l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.5.9l1.7-.6 1.4 2.4-1.4 1.2a7 7 0 0 1 0 1.8Z"/>',
        'log-out' => '<path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>',
        'star' => '<path d="m12 3 2.7 5.5 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1-4.4-4.3 6.1-.9L12 3Z"/>',
        'eye' => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        'pencil' => '<path d="m15 5 4 4M4 20l4-.8L19 8a2.8 2.8 0 0 0-4-4L4 15l0 5Z"/>',
        'trash' => '<path d="M3 6h18M8 6V4h8v2m3 0-1 15H6L5 6m4 4v7m6-7v7"/>',
        'home' => '<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-6v-7h-4v7H4a1 1 0 0 1-1-1V10Z"/>',
    ];
    if (!isset($icons[$name])) return '';
    $safeClass = trim(preg_replace('/[^a-zA-Z0-9 _-]/', '', $class) ?? '');
    $classAttr = 'ui-icon' . ($safeClass !== '' ? ' ' . $safeClass : '');
    return '<svg class="' . e($classAttr) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">' . $icons[$name] . '</svg>';
}

function digitsEn(string $value): string {
    return strtr($value, ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9','٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']);
}
function normalizeEmail(string $email): string {
    $email = trim($email);
    if (function_exists('mb_strtolower')) return mb_strtolower($email, 'UTF-8');
    return strtolower($email);
}
function normalizePhone(string $phone): string {
    $phone = preg_replace('/[^0-9+]/', '', digitsEn($phone)) ?? '';
    if (str_starts_with($phone, '+98')) $phone = '0' . substr($phone, 3);
    if (str_starts_with($phone, '0098')) $phone = '0' . substr($phone, 4);
    if (preg_match('/^9\d{9}$/', $phone)) $phone = '0' . $phone;
    return $phone;
}
/** Build a safe tel: URL only when a complete, dialable phone number is configured. */
function contactPhoneHref(string $phone): string {
    $phone = trim($phone);
    if ($phone === '' || str_contains($phone, '*')) return '';
    $normalized = normalizePhone($phone);
    $digits = preg_replace('/\D+/', '', $normalized) ?? '';
    if (strlen($digits) < 7 || strlen($digits) > 15) return '';
    return 'tel:' . $normalized;
}

/** Accept an Instagram username or a profile URL from the official Instagram host only. */
function instagramProfileUrl(string $value): string {
    $value = trim($value);
    if ($value === '') return '';
    if (preg_match('~^(?:https?://)?(?:www\.)?instagram\.com/~i', $value)) {
        $candidate = preg_match('~^https?://~i', $value) ? $value : 'https://' . $value;
        $parts = parse_url($candidate);
        $host = strtolower((string)($parts['host'] ?? ''));
        $path = trim((string)($parts['path'] ?? ''), '/');
        if (!in_array($host, ['instagram.com', 'www.instagram.com'], true)) return '';
        if (!preg_match('~^[A-Za-z0-9._]{1,30}/?$~', $path)) return '';
        return 'https://www.instagram.com/' . rawurlencode($path) . '/';
    }
    $username = ltrim($value, '@');
    if (!preg_match('/^[A-Za-z0-9._]{1,30}$/', $username) || str_ends_with($username, '.') || str_contains($username, '..')) return '';
    return 'https://www.instagram.com/' . rawurlencode($username) . '/';
}

/** Build a Bale profile/channel URL from a username, invite path, or ble.ir URL. */
function baleProfileUrl(string $value): string {
    $value = trim($value);
    if ($value === '') return '';
    if (preg_match('~^(?:https?://)?(?:www\.)?ble\.ir/~i', $value)) {
        $candidate = preg_match('~^https?://~i', $value) ? $value : 'https://' . $value;
        $parts = parse_url($candidate);
        $host = strtolower((string)($parts['host'] ?? ''));
        $path = trim((string)($parts['path'] ?? ''), '/');
        if (!in_array($host, ['ble.ir', 'www.ble.ir'], true)) return '';
    } else {
        $path = ltrim($value, '/');
    }
    if ($path === '' || !preg_match('~^[A-Za-z0-9._@/-]{1,120}$~', $path) || str_contains($path, '..') || str_contains($path, '//')) return '';
    return 'https://ble.ir/' . $path;
}

function instagramDisplayLabel(string $value): string {
    $value = trim($value);
    if ($value === '') return '';
    if (preg_match('~^(?:https?://)?(?:www\.)?instagram\.com/~i', $value)) {
        $candidate = preg_match('~^https?://~i', $value) ? $value : 'https://' . $value;
        $path = trim((string)(parse_url($candidate, PHP_URL_PATH) ?? ''), '/');
        return $path !== '' ? '@' . $path : 'اینستاگرام';
    }
    return '@' . ltrim($value, '@');
}

function baleDisplayLabel(string $value): string {
    $value = trim($value);
    if ($value === '') return '';
    if (preg_match('~^(?:https?://)?(?:www\.)?ble\.ir/~i', $value)) {
        $candidate = preg_match('~^https?://~i', $value) ? $value : 'https://' . $value;
        $path = trim((string)(parse_url($candidate, PHP_URL_PATH) ?? ''), '/');
        return $path !== '' && !str_starts_with($path, 'join/') ? '@' . $path : 'مشاهده در بله';
    }
    return str_starts_with($value, 'join/') ? 'مشاهده در بله' : '@' . ltrim($value, '@');
}
function slugify(string $value): string {
    $value = trim(mbSafeLower($value));
    $value = preg_replace('/[^\p{L}\p{N}]+/u', '-', $value) ?? '';
    $value = trim($value, '-');
    return $value !== '' ? $value : 'item-' . bin2hex(random_bytes(3));
}
function mbSafeLower(string $value): string {
    return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
}
function currentUser(): ?array {
    static $user = false;
    if ($user !== false) return $user;
    $id = (int)($_SESSION['user_id'] ?? 0);
    if (!$id) return $user = null;
    $stmt = db()->prepare('SELECT id, username, phone, email, name, role, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        unset($_SESSION['user_id'], $_SESSION['customer_email']);
        return $user = null;
    }
    if (($row['role'] ?? '') === 'customer') {
        $dbEmail = normalizeEmail((string)($row['email'] ?? ''));
        $sessionEmail = normalizeEmail((string)($_SESSION['customer_email'] ?? ''));
        if ($dbEmail === '' || ($sessionEmail !== '' && !hash_equals($dbEmail, $sessionEmail))) {
            // A session whose customer identity no longer matches the database must not see account data.
            unset($_SESSION['user_id'], $_SESSION['customer_email']);
            return $user = null;
        }
        $_SESSION['customer_email'] = $dbEmail;
    } else {
        unset($_SESSION['customer_email']);
    }
    return $user = $row;
}
function requireLogin(): array {
    $user = currentUser();
    if (!$user) {
        $target = (string)($_SERVER['REQUEST_URI'] ?? '/account');
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $referer = (string)($_SERVER['HTTP_REFERER'] ?? '');
            $parts = $referer !== '' ? parse_url($referer) : false;
            $sameHost = is_array($parts) && (!isset($parts['host']) || strtolower($parts['host']) === strtolower((string)($_SERVER['HTTP_HOST'] ?? '')));
            $target = $sameHost ? (($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '')) : '/account';
        }
        if (!str_starts_with($target, '/')) $target = '/account';
        $_SESSION['after_login'] = $target;
        flash('info', 'برای ادامه ابتدا وارد حساب خود شوید.');
        redirect('/login');
    }
    return $user;
}
function requireCustomer(): array {
    $user = requireLogin();
    if (($user['role'] ?? '') === 'admin') {
        // Keep admin sessions in the admin area instead of bouncing through customer login.
        redirect('/admin');
    }
    if (($user['role'] ?? '') !== 'customer' || empty($user['email'])) {
        flash('error', 'برای ادامه باید با حساب مشتری وارد شوید.');
        redirect('/login');
    }
    return $user;
}
function requireAdmin(): array {
    $user = currentUser();
    if (!$user) {
        flash('error', 'برای دسترسی به پنل مدیریت باید وارد شوید.');
        redirect('/admin/login');
    }
    if (($user['role'] ?? '') !== 'admin') {
        http_response_code(403);
        render('error', [
            'title' => 'دسترسی غیرمجاز',
            'message' => 'حساب شما اجازه دسترسی به بخش مدیریت را ندارد.',
        ]);
        exit;
    }
    return $user;
}
/**
 * Expire administrator sessions after 30 minutes of inactivity or 8 hours total.
 * Existing sessions without timestamps receive a fresh, bounded window once after deployment.
 */
function enforceAdminSessionLifetime(): void {
    $user = currentUser();
    if (!$user || ($user['role'] ?? '') !== 'admin') {
        unset($_SESSION['admin_authenticated_at'], $_SESSION['admin_last_activity_at']);
        return;
    }

    $now = time();
    $authenticatedAt = (int)($_SESSION['admin_authenticated_at'] ?? 0);
    $lastActivityAt = (int)($_SESSION['admin_last_activity_at'] ?? 0);
    if ($authenticatedAt < 1 || $lastActivityAt < 1 || $authenticatedAt > $now || $lastActivityAt > $now || $lastActivityAt < $authenticatedAt) {
        $_SESSION['admin_authenticated_at'] = $now;
        $_SESSION['admin_last_activity_at'] = $now;
        return;
    }

    $idleTimeout = max(300, min(86400, (int)config('security.admin_idle_timeout_seconds', 1800)));
    $absoluteTimeout = max($idleTimeout, min(604800, (int)config('security.admin_absolute_timeout_seconds', 28800)));
    if (($now - $lastActivityAt) >= $idleTimeout || ($now - $authenticatedAt) >= $absoluteTimeout) {
        logAdminAudit('auth.session.expired', 'admin', (int)$user['id']);
        unset(
            $_SESSION['user_id'],
            $_SESSION['customer_email'],
            $_SESSION['admin_authenticated_at'],
            $_SESSION['admin_last_activity_at'],
            $_SESSION['cart'],
            $_SESSION['_customer_cart_user_id'],
            $_SESSION['coupon']
        );
        session_regenerate_id(true);
        rotateCsrfToken();
        flash('info', 'به دلیل پایان اعتبار نشست مدیریت، لطفاً دوباره وارد شوید.');
        redirect('/admin/login');
    }

    $_SESSION['admin_last_activity_at'] = $now;
}

/**
 * Write privacy-conscious administrator activity records to the protected persistent log folder.
 * Raw IP addresses, request bodies, passwords, customer details and payment data are never recorded.
 */
function logAdminAudit(string $action, string $resourceType = 'system', string|int|null $resourceId = null, ?int $verifiedAdminId = null): void {
    try {
        $actor = currentUser();
        $adminId = $verifiedAdminId !== null
            ? max(0, $verifiedAdminId)
            : (($actor && ($actor['role'] ?? '') === 'admin') ? (int)$actor['id'] : 0);
        if ($adminId < 1) return;

        $secret = (string)config('security.app_key', '');
        if (strlen($secret) < 32) throw new RuntimeException('Audit log secret is not configured.');

        $ip = function_exists('requestClientIp') ? requestClientIp() : (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        if (!filter_var($ip, FILTER_VALIDATE_IP)) $ip = 'unknown';

        $path = parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $path = is_string($path) && $path !== '' ? $path : '/';
        $path = preg_replace('/[\x00-\x1F\x7F]/', '', $path) ?? '/';

        $cleanAction = preg_replace('/[^a-zA-Z0-9._-]/', '', $action) ?? '';
        $cleanType = preg_replace('/[^a-zA-Z0-9._-]/', '', $resourceType) ?? '';
        $cleanId = $resourceId === null ? null : substr(preg_replace('/[\x00-\x1F\x7F]/', '', (string)$resourceId) ?? '', 0, 100);
        $entry = [
            'timestamp' => gmdate('c'),
            'admin_id' => $adminId,
            'action' => substr($cleanAction, 0, 80),
            'resource_type' => substr($cleanType, 0, 60),
            'resource_id' => $cleanId,
            'method' => substr(strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')), 0, 10),
            'path' => substr($path, 0, 200),
            'ip_hash' => hash_hmac('sha256', $ip, $secret),
        ];

        $directory = APP_ROOT . '/storage/logs';
        if (!is_dir($directory) && !@mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new RuntimeException('Audit log directory is unavailable.');
        }
        if (!is_writable($directory)) throw new RuntimeException('Audit log directory is not writable.');

        $file = $directory . '/admin-audit.jsonl';
        if (is_file($file) && (int)@filesize($file) >= 5 * 1024 * 1024) {
            $archive = $directory . '/admin-audit-' . date('Ymd-His') . '-' . bin2hex(random_bytes(2)) . '.jsonl';
            if (!@rename($file, $archive)) throw new RuntimeException('Audit log rotation failed.');
        }

        $json = json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if (!is_string($json) || @file_put_contents($file, $json . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException('Audit log write failed.');
        }
    } catch (Throwable $e) {
        logApp('Admin audit logging failed: ' . get_class($e));
    }
}

function render(string $view, array $data = [], string $layout = 'layout'): void {
    extract($data, EXTR_SKIP);
    ob_start();
    require APP_ROOT . '/app/views/' . $view . '.php';
    $content = ob_get_clean();
    require APP_ROOT . '/app/views/' . $layout . '.php';
}
function hasActiveDiscount(array $product): bool {
    $sale = (int)($product['sale_price_toman'] ?? 0);
    $regular = (int)($product['price_toman'] ?? 0);
    $expiresAt = trim((string)($product['sale_expires_at'] ?? ''));
    if ($sale <= 0 || $regular <= 0 || $sale >= $regular || $expiresAt === '') return false;
    $expiresTimestamp = strtotime($expiresAt);
    return $expiresTimestamp !== false && $expiresTimestamp > time();
}
function productPrice(array $product): int {
    return hasActiveDiscount($product) ? (int)$product['sale_price_toman'] : (int)($product['price_toman'] ?? 0);
}
function cartItems(): array {
    $cart = $_SESSION['cart'] ?? [];
    if (!is_array($cart) || !$cart) return [];
    $ids = array_values(array_filter(array_map('intval', array_keys($cart)), fn($id) => $id > 0));
    if (!$ids) return [];
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare("SELECT p.*, c.name AS category_name, b.name AS brand_name FROM products p LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN brands b ON b.id=p.brand_id WHERE p.is_active=1 AND p.id IN ($marks)");
    $stmt->execute($ids);
    $items = [];
    foreach ($stmt->fetchAll() as $product) {
        $qty = max(1, min(20, (int)($cart[$product['id']] ?? 1)));
        $price = productPrice($product);
        $items[] = ['product' => $product, 'quantity' => $qty, 'unit_price' => $price, 'line_total' => $price * $qty];
    }
    return $items;
}
function cartCount(): int {
    return array_sum(array_map('intval', $_SESSION['cart'] ?? []));
}
function cartSubtotal(array $items): int {
    return array_sum(array_column($items, 'line_total'));
}
function setting(string $key, mixed $default = null): mixed {
    static $settings = null;
    if ($settings === null) {
        $settings = [];
        try { foreach (db()->query('SELECT setting_key, setting_value FROM settings')->fetchAll() as $row) $settings[$row['setting_key']] = $row['setting_value']; } catch (Throwable) {}
    }
    return $settings[$key] ?? $default;
}
function setSetting(string $key, string $value): void {
    $stmt = db()->prepare('INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value), updated_at=NOW()');
    $stmt->execute([$key, $value]);
}

/** Read only server-generated brand banner paths; never trust a URL or arbitrary path from settings. */
function brandBannerImageMap(): array {
    $stored = json_decode((string)setting('brand_banner_images', '{}'), true);
    if (!is_array($stored)) return [];

    $images = [];
    foreach ($stored as $brandId => $path) {
        $id = (int)$brandId;
        if ($id < 1 || !is_string($path)) continue;
        if (!preg_match('~^/uploads/brands/[a-f0-9]{36}\\.(?:jpg|png|webp)$~D', $path)) continue;
        $images[$id] = $path;
    }
    return $images;
}

/** Persist the brand banner map after applying the same strict path allow-list used when reading it. */
function storeBrandBannerImageMap(array $images): void {
    $safe = [];
    foreach ($images as $brandId => $path) {
        $id = (int)$brandId;
        if ($id < 1 || !is_string($path)) continue;
        if (!preg_match('~^/uploads/brands/[a-f0-9]{36}\\.(?:jpg|png|webp)$~D', $path)) continue;
        $safe[$id] = $path;
    }
    ksort($safe, SORT_NUMERIC);
    setSetting('brand_banner_images', json_encode($safe, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
}

/** Delete only files created by the brand-banner uploader, and only from the resolved brands folder. */
function removeBrandBannerImageFile(?string $path): void {
    if (!is_string($path) || !preg_match('~^/uploads/brands/[a-f0-9]{36}\\.(?:jpg|png|webp)$~D', $path)) return;
    $directory = realpath(APP_ROOT . '/uploads/brands');
    $file = realpath(APP_ROOT . $path);
    if ($directory === false || $file === false || !str_starts_with($file, $directory . DIRECTORY_SEPARATOR) || !is_file($file)) return;
    @unlink($file);
}

/** Return the selected storefront palette, falling back safely to the default green theme. */
function storePalette(): string {
    $palette = (string)setting('store_palette', 'green');
    return in_array($palette, ['green', 'blue', 'burgundy'], true) ? $palette : 'green';
}

/** Build an adjacency-list category tree without relying on recursive SQL support. */
function buildCategoryTree(array $rows, int $parentId = 0, array $path = []): array {
    $branch = [];
    foreach ($rows as $row) {
        if ((int)($row['parent_id'] ?? 0) !== $parentId) continue;
        $id = (int)($row['id'] ?? 0);
        if ($id <= 0 || in_array($id, $path, true)) continue;
        $row['children'] = buildCategoryTree($rows, $id, [...$path, $id]);
        $branch[] = $row;
    }
    return $branch;
}

/**
 * Add active product counts to a category tree. Each parent receives the sum of
 * products assigned directly to it and products in all descendant categories.
 * The source tree and product-count map are not modified.
 */
function categoryTreeWithProductCounts(array $tree, array $directProductCounts): array {
    foreach ($tree as $index => $node) {
        $total = (int)($directProductCounts[(int)($node['id'] ?? 0)] ?? 0);
        $children = $node['children'] ?? [];
        if ($children) {
            $node['children'] = categoryTreeWithProductCounts($children, $directProductCounts);
            foreach ($node['children'] as $child) $total += (int)($child['product_count'] ?? 0);
        }
        $node['product_count'] = $total;
        $tree[$index] = $node;
    }
    return $tree;
}

/** Flatten a category tree for select boxes and admin lists, preserving its depth. */
function flattenCategoryTree(array $tree, int $depth = 0): array {
    $flat = [];
    foreach ($tree as $node) {
        $children = $node['children'] ?? [];
        unset($node['children']);
        $node['_depth'] = $depth;
        $flat[] = $node;
        if ($children) $flat = array_merge($flat, flattenCategoryTree($children, $depth + 1));
    }
    return $flat;
}

/** Return a category id plus all descendant ids, including nested descendants. */
function categoryDescendantIds(array $rows, int $rootId): array {
    $ids = [$rootId];
    $seen = [$rootId => true];
    for ($i = 0; $i < count($ids); $i++) {
        $parent = $ids[$i];
        foreach ($rows as $row) {
            $id = (int)($row['id'] ?? 0);
            if ((int)($row['parent_id'] ?? 0) === $parent && $id > 0 && !isset($seen[$id])) {
                $seen[$id] = true;
                $ids[] = $id;
            }
        }
    }
    return $ids;
}

/** Find the nesting depth of a category. Roots are depth zero. */
function categoryDepth(array $flatCategories, int $categoryId): int {
    foreach ($flatCategories as $category) {
        if ((int)$category['id'] === $categoryId) return (int)($category['_depth'] ?? 0);
    }
    return -1;
}
function orderStatusLabel(string $status): string {
    return ['pending_payment'=>'در انتظار پرداخت','processing'=>'در حال آماده‌سازی','shipped'=>'ارسال شده','completed'=>'تکمیل شده','cancelled'=>'لغو شده','refunded'=>'مرجوع / مسترد','manual_review'=>'نیازمند بررسی مدیر'][$status] ?? $status;
}
function orderPaymentLabel(string $status): string {
    return ['unpaid'=>'پرداخت نشده','paid'=>'پرداخت شده','failed'=>'ناموفق','refunded'=>'مسترد شده'][$status] ?? $status;
}
function safeUpload(array $file, string $subdir = 'products'): ?string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) throw new RuntimeException('بارگذاری تصویر ناموفق بود.');
    if ((int)$file['size'] > 5 * 1024 * 1024) throw new RuntimeException('حجم تصویر باید کمتر از ۵ مگابایت باشد.');
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    if (!isset($allowed[$mime])) throw new RuntimeException('فقط تصاویر JPG، PNG و WEBP مجاز هستند.');
    $dir = APP_ROOT . '/uploads/' . $subdir;
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) throw new RuntimeException('ساخت پوشه تصویر ممکن نیست.');
    $name = bin2hex(random_bytes(18)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) throw new RuntimeException('ذخیره تصویر انجام نشد.');
    return '/uploads/' . $subdir . '/' . $name;
}
/**
 * Atomically consume one request from a per-IP, per-action rate-limit bucket.
 * Raw IP addresses are never stored; the key is HMACed with the installation secret.
 */
function consumeRequestRateLimit(string $scope, int $limit, int $windowSeconds): bool {
    $scope = strtolower(trim($scope));
    if ($scope === '' || !preg_match('/^[a-z0-9._-]{1,60}$/D', $scope)) {
        throw new InvalidArgumentException('Invalid rate-limit scope.');
    }
    $limit = max(1, min(1000, $limit));
    $windowSeconds = max(30, min(86400, $windowSeconds));
    $ip = function_exists('requestClientIp') ? requestClientIp() : (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (!filter_var($ip, FILTER_VALIDATE_IP)) $ip = 'unknown';
    $secret = (string)config('security.app_key', '');
    if (strlen($secret) < 32) throw new RuntimeException('Application secret is not configured for rate limiting.');
    $rateKey = hash_hmac('sha256', $scope . '|' . $ip, $secret);

    $sql = "INSERT INTO request_rate_limits (rate_key, request_count, window_started_at, window_expires_at, updated_at)
            VALUES (?, 1, NOW(), DATE_ADD(NOW(), INTERVAL {$windowSeconds} SECOND), NOW())
            ON DUPLICATE KEY UPDATE
              request_count = IF(window_expires_at <= NOW(), 1, LEAST(request_count + 1, 65535)),
              window_started_at = IF(window_expires_at <= NOW(), NOW(), window_started_at),
              window_expires_at = IF(window_expires_at <= NOW(), DATE_ADD(NOW(), INTERVAL {$windowSeconds} SECOND), window_expires_at),
              updated_at = NOW()";
    $pdo = db();
    $pdo->prepare($sql)->execute([$rateKey]);
    $stmt = $pdo->prepare('SELECT request_count FROM request_rate_limits WHERE rate_key = ? LIMIT 1');
    $stmt->execute([$rateKey]);
    return (int)$stmt->fetchColumn() <= $limit;
}

function logApp(string $message): void {
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    $directory = APP_ROOT . '/storage/logs';
    if (!is_dir($directory)) @mkdir($directory, 0750, true);
    if (!is_dir($directory) || !is_writable($directory)) {
        error_log(trim($line));
        return;
    }
    $file = $directory . '/app.log';
    if (is_file($file) && (int)@filesize($file) > 5 * 1024 * 1024) {
        @rename($file, $directory . '/app-' . date('Ymd-His') . '.log');
    }
    if (@file_put_contents($file, $line, FILE_APPEND | LOCK_EX) === false) {
        error_log(trim($line));
    }
}
function isPost(): bool { return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }
function postString(string $key, int $max = 2000): string {
    $value = trim((string)($_POST[$key] ?? ''));
    return mbSafeLength($value, $max);
}
function mbSafeLength(string $value, int $max): string {
    if (function_exists('mb_substr')) return mb_substr($value, 0, $max, 'UTF-8');
    return substr($value, 0, $max * 4);
}
function requirePost(): void {
    if (!isPost()) { http_response_code(405); exit('Method Not Allowed'); }
    verifyCsrf();
}
