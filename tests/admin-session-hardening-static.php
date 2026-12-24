<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$bootstrap = file_get_contents($root . '/app/bootstrap.php');
$helpers = file_get_contents($root . '/app/helpers.php');
$index = file_get_contents($root . '/index.php');
$auth = file_get_contents($root . '/app/controllers/AuthController.php');
$remember = file_get_contents($root . '/app/services/RememberMeService.php');
$config = file_get_contents($root . '/config/config.example.php');
$logsHtaccess = file_get_contents($root . '/storage/logs/.htaccess');

$checks = [
    'bootstrap enforces admin session lifetime after restoring customer sessions' =>
        str_contains($bootstrap, 'enforceAdminSessionLifetime();')
        && strpos($bootstrap, 'CustomerCartService::restoreForCurrentCustomer();') < strpos($bootstrap, 'enforceAdminSessionLifetime();'),
    'admin session has idle and absolute timeouts with safe bounds' =>
        str_contains($helpers, "config('security.admin_idle_timeout_seconds', 1800)")
        && str_contains($helpers, "config('security.admin_absolute_timeout_seconds', 28800)")
        && str_contains($helpers, '$now - $lastActivityAt')
        && str_contains($helpers, '$now - $authenticatedAt'),
    'expired admin session is invalidated and redirected to admin login' =>
        str_contains($helpers, "unset(\n            \$_SESSION['user_id']")
        && str_contains($helpers, "redirect('/admin/login');"),
    'CSRF token can be rotated with cryptographic randomness' =>
        str_contains($helpers, 'function rotateCsrfToken(): void')
        && str_contains($helpers, 'bin2hex(random_bytes(32))'),
    'admin login regenerates session and rotates CSRF token' =>
        str_contains($auth, 'session_regenerate_id(true);' . "\n        rotateCsrfToken();")
        && str_contains($auth, "\$_SESSION['admin_authenticated_at'] = time();")
        && str_contains($auth, "\$_SESSION['admin_last_activity_at'] = time();"),
    'customer login and remember restoration rotate CSRF token' =>
        str_contains($auth, 'rotateCsrfToken();')
        && str_contains($remember, 'rotateCsrfToken();'),
    'admin route responses are not cached and access is audited after authorization' =>
        str_contains($index, "header('Cache-Control: private, no-store, max-age=0, must-revalidate');")
        && str_contains($index, "logAdminAudit('route.access', 'route', \$path);")
        && strpos($index, 'requireAdmin();') < strpos($index, "logAdminAudit('route.access'"),
    'audit log hashes IP and records structured JSON without raw request data' =>
        str_contains($helpers, "hash_hmac('sha256', \$ip, \$secret)")
        && str_contains($helpers, 'JSON_UNESCAPED_UNICODE')
        && str_contains($helpers, 'admin-audit.jsonl')
        && str_contains($helpers, 'FILE_APPEND | LOCK_EX'),
    'audit log is protected from web access and rotated by size' =>
        str_contains($logsHtaccess, 'Require all denied')
        && str_contains($helpers, '5 * 1024 * 1024')
        && str_contains($helpers, 'rename($file, $archive)'),
    'default configuration documents admin session timeouts' =>
        str_contains($config, "'admin_idle_timeout_seconds' => 1800")
        && str_contains($config, "'admin_absolute_timeout_seconds' => 28800"),
    'verified admin identity takes precedence over a stale cached session actor' =>
        str_contains($helpers, '$verifiedAdminId !== null')
        && str_contains($helpers, '$verifiedAdminId'),
    'admin login and logout events are recorded, including an explicit identity for the just-authenticated login' =>
        str_contains($helpers, '?int $verifiedAdminId = null')
        && str_contains($auth, "logAdminAudit('auth.login.success', 'admin', (int)\$user['id'], (int)\$user['id'])")
        && str_contains($auth, "logAdminAudit('auth.logout', 'admin'"),
];

$failed = 0;
foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS' : 'FAIL') . ' - ' . $name . PHP_EOL;
    if (!$passed) $failed++;
}
echo count($checks) . ' admin session/audit checks, ' . $failed . ' failures.' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
