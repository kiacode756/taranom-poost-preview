<?php
declare(strict_types=1);

const APP_ROOT = __DIR__ . '/..';
$configuredPath = getenv('TARANOM_CONFIG_PATH');
$configFile = (is_string($configuredPath) && trim($configuredPath) !== '')
    ? trim($configuredPath)
    : APP_ROOT . '/config/config.php';
if (!is_file($configFile)) {
    http_response_code(503);
    echo 'راه‌اندازی فروشگاه کامل نشده است. ابتدا install.php را اجرا کنید.';
    exit;
}
$GLOBALS['app_config'] = require $configFile;

date_default_timezone_set((string) config('timezone', 'Asia/Tehran'));

function requestIsTrustedProxy(): bool {
    $remote = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $trusted = config('security.trusted_proxy_ips', []);
    return filter_var($remote, FILTER_VALIDATE_IP) && is_array($trusted) && in_array($remote, $trusted, true);
}

function requestClientIp(): string {
    $remote = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (!filter_var($remote, FILTER_VALIDATE_IP)) return 'unknown';
    // Railway's edge overwrites X-Real-IP and documents it as the original client address.
    if (getenv('RAILWAY_PROJECT_ID') !== false) {
        $railwayClientIp = trim((string)($_SERVER['HTTP_X_REAL_IP'] ?? ''));
        if (filter_var($railwayClientIp, FILTER_VALIDATE_IP)) return $railwayClientIp;
    }
    if (requestIsTrustedProxy()) {
        // Use headers that the configured proxy must overwrite. Do not trust X-Forwarded-For:
        // some proxies append to a client-supplied list, allowing a caller to spoof the first IP.
        $forwarded = trim((string)($_SERVER['HTTP_CF_CONNECTING_IP'] ?? ''));
        if (!filter_var($forwarded, FILTER_VALIDATE_IP)) $forwarded = trim((string)($_SERVER['HTTP_X_REAL_IP'] ?? ''));
        if (filter_var($forwarded, FILTER_VALIDATE_IP)) return $forwarded;
    }
    return $remote;
}

function requestIsHttps(): bool {
    $directHttps = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
        || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;
    if ($directHttps) return true;
    // Railway terminates TLS at its edge and always sets X-Forwarded-Proto to https.
    // Trust this header only when Railway's own project environment marker is present.
    if (getenv('RAILWAY_PROJECT_ID') !== false
        && strtolower(trim((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))) === 'https') {
        return true;
    }
    // Other forwarded-protocol headers are trusted only from an explicitly allow-listed proxy IP.
    return config('security.trust_proxy_https', false) === true
        && requestIsTrustedProxy()
        && strtolower(trim((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))) === 'https';
}

$https = requestIsHttps();
$appUrl = rtrim((string)config('app_url', ''), '/');
$appUrlScheme = strtolower((string)(parse_url($appUrl, PHP_URL_SCHEME) ?: ''));
if (
    config('environment', 'production') === 'production'
    && config('security.force_https', false) === true
    && $appUrlScheme === 'https'
    && !$https
) {
    $requestUri = (string)($_SERVER['REQUEST_URI'] ?? '/');
    if ($requestUri === '' || $requestUri[0] !== '/' || str_starts_with($requestUri, '//')) $requestUri = '/';
    $basePath = rtrim((string)(parse_url($appUrl, PHP_URL_PATH) ?: ''), '/');
    if ($basePath !== '' && $basePath !== '/' && str_starts_with($requestUri, $basePath . '/')) {
        $requestUri = substr($requestUri, strlen($basePath));
    }
    header('Location: ' . $appUrl . $requestUri, true, 308);
    exit;
}

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_trans_sid', '0');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
if (config('environment', 'production') === 'production') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}
$sessionName = (string) config('security.session_name', 'taranom_session');
session_name($sessionName);
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $https,
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once APP_ROOT . '/app/helpers.php';
require_once APP_ROOT . '/app/Database.php';
require_once APP_ROOT . '/app/services/SmsService.php';
require_once APP_ROOT . '/app/services/PaymentService.php';
require_once APP_ROOT . '/app/services/RememberMeService.php';
require_once APP_ROOT . '/app/services/CustomerCartService.php';
require_once APP_ROOT . '/app/controllers/StoreController.php';
require_once APP_ROOT . '/app/controllers/AuthController.php';
require_once APP_ROOT . '/app/controllers/CheckoutController.php';
require_once APP_ROOT . '/app/controllers/PaymentController.php';
require_once APP_ROOT . '/app/controllers/AdminController.php';
require_once APP_ROOT . '/app/controllers/LocalPaymentTestController.php';

// Restore an opted-in customer login when the PHP session cookie has expired.
RememberMeService::restore();
CustomerCartService::restoreForCurrentCustomer();
enforceAdminSessionLifetime();

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
if ($https) {
    header('Strict-Transport-Security: max-age=31536000');
}

if (!isset($_SESSION['_csrf'])) {
    $_SESSION['_csrf'] = bin2hex(random_bytes(32));
}

function config(?string $key = null, mixed $default = null): mixed {
    $cfg = $GLOBALS['app_config'] ?? [];
    if ($key === null) return $cfg;
    foreach (explode('.', $key) as $segment) {
        if (!is_array($cfg) || !array_key_exists($segment, $cfg)) return $default;
        $cfg = $cfg[$segment];
    }
    return $cfg;
}
