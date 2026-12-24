<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$service = file_get_contents($root . '/app/services/RememberMeService.php');
$bootstrap = file_get_contents($root . '/app/bootstrap.php');
$auth = file_get_contents($root . '/app/controllers/AuthController.php');
$login = file_get_contents($root . '/app/views/login.php');
$migration = file_get_contents($root . '/database/migrations/1.0.40-remember-me.sql');
$schema = file_get_contents($root . '/database/schema.sql');
$layout = file_get_contents($root . '/app/views/layout.php');
$version = trim((string)file_get_contents($root . '/VERSION'));

$checks = [
    'remember service is loaded and restoration runs during bootstrap' => str_contains($bootstrap, 'app/services/RememberMeService.php') && str_contains($bootstrap, 'RememberMeService::restore();'),
    'only customer-role accounts can be restored' => str_contains($service, "u.role = 'customer'"),
    'remember cookie is HTTP-only and SameSite Lax' => str_contains($service, "'httponly' => true") && str_contains($service, "'samesite' => 'Lax'"),
    'remember cookie is marked secure on HTTPS' => str_contains($service, "'secure' => self::isHttps()"),
    'selector and validator use cryptographically secure randomness' => str_contains($service, 'random_bytes(self::SELECTOR_BYTES)') && str_contains($service, 'random_bytes(self::VALIDATOR_BYTES)'),
    'database stores only a SHA-256 validator hash' => str_contains($service, "hash('sha256', " . '$validator' . ")") && str_contains($migration, 'token_hash CHAR(64)'),
    'persistent token expires and rotates after restoration' => str_contains($service, 'INTERVAL 30 DAY') && str_contains($service, 'last_used_at = NOW()'),
    'token rotation uses compare-and-swap protection' => str_contains($service, 'WHERE selector = ? AND token_hash = ? AND expires_at > NOW()') && str_contains($service, '$rotate->rowCount() !== 1'),
    'login page exposes an unchecked opt-in checkbox' => str_contains($login, 'type="checkbox" name="remember_me" value="1"') && str_contains($login, 'مرا به خاطر بسپار'),
    'customer login issues a token only when opted in and reports storage failure' => str_contains($auth, "(string)(\$_POST['remember_me'] ?? '') === '1'") && str_contains($auth, 'RememberMeService::issue($userId);') && str_contains($auth, 'ذخیره ماندگار ورود فعال نشد'),
    'logout revokes the browser token' => str_contains($auth, 'RememberMeService::revokeCurrent();') && str_contains($auth, 'public static function logout(): void'),
    'password change/reset revoke persistent tokens' => str_contains($auth, 'RememberMeService::revokeAllForUser($userId);') && str_contains($auth, "RememberMeService::revokeAllForUser((int)\$user['id']);"),
    'migration has unique selector, user index and cascading foreign key' => str_contains($migration, 'UNIQUE KEY uq_customer_remember_selector') && str_contains($migration, 'FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE'),
    'fresh-install schema includes the remember table' => str_contains($schema, 'CREATE TABLE IF NOT EXISTS customer_remember_tokens'),
    'release version is semantic and storefront assets have explicit cache-busting versions' =>
        preg_match('/^\\d+\\.\\d+\\.\\d+$/D', $version) === 1
        && str_contains($layout, 'app.css?v=')
        && str_contains($layout, 'app.js?v='),
];
$failed = 0;
foreach ($checks as $label => $passed) {
    echo ($passed ? 'PASS' : 'FAIL') . ': ' . $label . PHP_EOL;
    if (!$passed) $failed++;
}
echo count($checks) . ' checks, ' . $failed . ' failures.' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
