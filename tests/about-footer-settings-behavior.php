<?php
declare(strict_types=1);

final class AboutSettingsRedirect extends RuntimeException {
    public function __construct(public readonly string $path) { parent::__construct($path); }
}
$GLOBALS['about_settings_saved'] = [];
$GLOBALS['about_settings_flash'] = null;
function requirePost(): void {}
function requireAdmin(): void {}
function postString(string $key, int $max = 2000): string {
    $value = trim((string)($_POST[$key] ?? ''));
    return function_exists('mb_substr') ? mb_substr($value, 0, $max, 'UTF-8') : substr($value, 0, $max * 4);
}
function parseMoneyInput(string $value): ?int {
    $digits = str_replace([',', ' '], '', $value);
    return $digits !== '' && ctype_digit($digits) ? (int)$digits : null;
}
function instagramProfileUrl(string $value): string { return ''; }
function baleProfileUrl(string $value): string { return ''; }
function setSetting(string $key, string $value): void { $GLOBALS['about_settings_saved'][$key] = $value; }
function flash(string $type, string $message): void { $GLOBALS['about_settings_flash'] = [$type, $message]; }
function redirect(string $path): never { throw new AboutSettingsRedirect($path); }

require dirname(__DIR__) . '/app/controllers/AdminController.php';

function check(bool $condition, string $message): void {
    echo ($condition ? '[PASS] ' : '[FAIL] ') . $message . PHP_EOL;
    if (!$condition) throw new RuntimeException($message);
}

$_POST = [
    'store_phone' => '', 'store_instagram' => '', 'store_bale' => '', 'contact_email' => '',
    'about_text' => "درباره ترنم پوست\nمعرفی فروشگاه در دو خط.",
    'store_address' => 'کرمان، خیابان نمونه، پلاک ۱۰',
    'store_hours' => 'شنبه تا پنجشنبه، ۹ تا ۱۸',
    'store_map_url' => 'https://maps.app.goo.gl/example',
    'post_fee_toman' => '65000', 'tipax_fee_toman' => '95000', 'free_over_toman' => '0',
    'store_palette' => 'blue',
];
try { AdminController::saveSettings(); } catch (AboutSettingsRedirect $redirect) {
    check($redirect->path === '/admin/settings', 'successful save returns to the settings page');
}
check(($GLOBALS['about_settings_saved']['about_text'] ?? '') === "درباره ترنم پوست\nمعرفی فروشگاه در دو خط.", 'About text and its line break are persisted');
check(($GLOBALS['about_settings_saved']['store_address'] ?? '') === 'کرمان، خیابان نمونه، پلاک ۱۰', 'physical address is persisted');
check(($GLOBALS['about_settings_saved']['store_hours'] ?? '') === 'شنبه تا پنجشنبه، ۹ تا ۱۸', 'visit hours are persisted');
check(($GLOBALS['about_settings_saved']['store_map_url'] ?? '') === 'https://maps.app.goo.gl/example', 'valid HTTPS map URL is persisted');
check(($GLOBALS['about_settings_flash'][0] ?? '') === 'success', 'valid settings produce a success flash');

$GLOBALS['about_settings_saved'] = [];
$GLOBALS['about_settings_flash'] = null;
$_POST['store_map_url'] = 'javascript:alert(1)';
try { AdminController::saveSettings(); } catch (AboutSettingsRedirect $redirect) {
    check($redirect->path === '/admin/settings', 'invalid map URL returns to the settings page');
}
check($GLOBALS['about_settings_saved'] === [], 'invalid map URL does not save settings');
check(($GLOBALS['about_settings_flash'][0] ?? '') === 'error', 'invalid map URL produces an error message');

echo "About/footer settings behavior tests passed.\n";
