<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$adminController = file_get_contents($root . '/app/controllers/AdminController.php');
$storeController = file_get_contents($root . '/app/controllers/StoreController.php');
$settingsView = file_get_contents($root . '/app/views/admin/settings.php');
$footer = file_get_contents($root . '/app/views/layout.php');
$staticView = file_get_contents($root . '/app/views/static.php');
$install = file_get_contents($root . '/install.php');
$css = file_get_contents($root . '/assets/css/app.css');
$checks = [
    'admin loads editable About and physical-store settings' => str_contains($adminController, "'about_text'") && str_contains($adminController, "'store_address'") && str_contains($adminController, "'store_hours'") && str_contains($adminController, "'store_map_url'"),
    'admin form includes all requested editable fields' => str_contains($settingsView, 'name="about_text"') && str_contains($settingsView, 'name="store_address"') && str_contains($settingsView, 'name="store_hours"') && str_contains($settingsView, 'name="store_map_url"'),
    'admin guidance says address is shown on About page, not footer' => str_contains($settingsView, 'فقط در صفحه اصلی «درباره ما»') && str_contains($settingsView, 'بدنه صفحه «درباره ما»'),
    'map URL is validated as HTTP or HTTPS before saving' => str_contains($adminController, "filter_var(\$values['store_map_url'],FILTER_VALIDATE_URL)") && str_contains($adminController, "preg_match('~^https?://~i'"),
    'About page uses editable text and loads address details' => str_contains($storeController, "setting('about_text',\$aboutDefault)") && str_contains($storeController, "setting('store_address'") && str_contains($storeController, "setting('store_hours'") && str_contains($storeController, "setting('store_map_url'"),
    'About page contains the physical-store card and map link' => str_contains($staticView, 'about-store-card') && str_contains($staticView, 'آدرس فروشگاه') && str_contains($staticView, 'ساعات مراجعه') && str_contains($staticView, 'مشاهده مسیر فروشگاه روی نقشه'),
    'physical address is no longer rendered in the global footer' => !str_contains($footer, 'footer-address-card') && !str_contains($footer, 'store_address'),
    'footer retains editable short About copy safely' => str_contains($footer, "setting('about_text'") && str_contains($footer, 'nl2br(e($footerAbout))'),
    'About page map link opens safely in a new tab' => str_contains($staticView, 'target="_blank" rel="noopener noreferrer"') && str_contains($storeController, "'storeMapUrl'=>\$storeMapValid ? \$storeMapUrl : ''"),
    'initial generic note is hidden on About page' => str_contains($storeController, "'showNote'=>\$page!=='about'") && str_contains($staticView, 'if(($showNote??true))'),
    'new installs seed the new setting keys' => str_contains($install, "'store_address'=>'','store_hours'=>'','store_map_url'=>''"),
    'About store card styling supports responsive and color palettes' => str_contains($css, '.about-store-card') && str_contains($css, 'data-store-palette="blue"') && str_contains($css, 'data-store-palette="burgundy"') && str_contains($css, '@media(max-width:650px){.footer-about-copy'),
];
$failed = [];
foreach ($checks as $label => $ok) {
    echo ($ok ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
    if (!$ok) $failed[] = $label;
}
echo sprintf("\n%d/%d checks passed.\n", count($checks) - count($failed), count($checks));
exit($failed ? 1 : 0);
