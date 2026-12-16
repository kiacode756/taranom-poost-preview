<?php
$root = dirname(__DIR__);
$home = file_get_contents($root . '/app/views/home.php');
$css = file_get_contents($root . '/assets/css/app.css');
$layout = file_get_contents($root . '/app/views/layout.php');
$version = trim(file_get_contents($root . '/VERSION'));
$checks = [
    'homepage still contains the brand showcase' => str_contains($home, 'brand-showcase') && str_contains($home, 'brand-grid'),
    'brand cards use a dedicated burgundy background' => str_contains($css, '.brand-showcase .brand-card{border-color:#7b293f;background:linear-gradient(145deg,#8b344c 0%,#71243b 58%,#54192e 100%)'),
    'brand card wordmarks are light for contrast' => str_contains($css, '.brand-showcase .brand-card-name{color:#fff}'),
    'the requested skincare routine promo block is removed' => !str_contains($home, 'روتین مراقبت از پوستت را کامل کن') && !str_contains($home, 'رفتن به فروشگاه') && !str_contains($home, 'class="promo"'),
    'homepage retains the latest products section' => str_contains($home, 'جدیدترین محصولات'),
    'static asset cache keys are bumped to 1.0.49' => str_contains($layout, 'app.css?v=1.0.49') && str_contains($layout, 'app.js?v=1.0.49'),
    'release version is 1.0.49' => $version === '1.0.49',
];
$failed = 0;
foreach ($checks as $label => $passed) {
    echo ($passed ? 'PASS' : 'FAIL') . " - $label\n";
    if (!$passed) $failed++;
}
exit($failed ? 1 : 0);
