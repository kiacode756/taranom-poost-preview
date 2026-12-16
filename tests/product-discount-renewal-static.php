<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$admin = file_get_contents($root . '/app/controllers/AdminController.php');
$form = file_get_contents($root . '/app/views/admin/product-form.php');
$layout = file_get_contents($root . '/app/views/layout.php');
$version = trim(file_get_contents($root . '/VERSION'));
$checks = [
    'save product delegates expiration decisions to one helper' => str_contains($admin, 'self::resolveSaleExpiry(') && str_contains($admin, 'private static function resolveSaleExpiry('),
    'success text only says 24 hours started when timer actually restarted' => str_contains($admin, '$sale !== null && $saleTimerRestarted') && str_contains($admin, 'اعتبار تخفیف از زمان ذخیره برای ۲۴ ساعت شروع شد.'),
    'success text says the existing expiration was preserved for a normal edit' => str_contains($admin, 'زمان پایان تخفیف قبلی حفظ شد و تمدید نشد.'),
    'success text explains missing timer instead of claiming active promotion' => str_contains($admin, 'زمان اعتبار برای آن فعال نیست'),
    'discount removal message only appears when an old discount existed' => str_contains($admin, 'elseif ($oldSalePrice !== null)'),
    'form distinguishes expired sale and missing expiration timestamp' => str_contains($form, 'اعتبار تخفیف منقضی شده است') && str_contains($form, 'برای این تخفیف زمان اعتبار ثبت نشده است'),
    'manual 24-hour renewal remains an explicit checkbox' => str_contains($form, 'name="restart_sale_timer"') && str_contains($form, 'شروع یا تمدید تخفیف با اعتبار ۲۴ ساعت'),
    'public asset cache and release version updated' => $version === '1.0.49' && str_contains($layout, 'app.css?v=1.0.49') && str_contains($layout, 'app.js?v=1.0.49'),
];
$failed = 0;
foreach ($checks as $name => $ok) {
    echo ($ok ? 'PASS' : 'FAIL') . ' - ' . $name . PHP_EOL;
    if (!$ok) $failed++;
}
echo count($checks) . " checks, {$failed} failures." . PHP_EOL;
exit($failed ? 1 : 0);
