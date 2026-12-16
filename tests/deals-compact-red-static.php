<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$css = file_get_contents($root . '/assets/css/app.css');
$front = file_get_contents($root . '/app/views/layout.php');
$admin = file_get_contents($root . '/app/views/admin/layout.php');
$version = trim(file_get_contents($root . '/VERSION'));
$checks = [
    'deal section uses a red visual palette' => str_contains($css, '--deal-red:#b83236') && str_contains($css, 'background:linear-gradient(130deg,#fff8f6 0%,#fbecea 100%)'),
    'deal section spacing and border are more compact' => str_contains($css, 'padding:18px 20px 20px') && str_contains($css, 'border-radius:18px'),
    'deal cards use a centered compact horizontal layout' => str_contains($css, 'grid-template-columns:repeat(auto-fit,minmax(min(100%,350px),390px))') && str_contains($css, 'grid-template-columns:minmax(112px,38%) minmax(0,1fr)'),
    'countdown uses matching red treatment' => str_contains($css, '.deals-grid .sale-countdown') && str_contains($css, 'background:var(--deal-red-soft)'),
    'sale price and action buttons use red treatment' => str_contains($css, '.deals-grid .price-current{color:var(--deal-red-dark)') && str_contains($css, 'background:var(--deal-red);border-color:var(--deal-red)'),
    'mobile deals layout remains single-column and compact' => str_contains($css, '@media(max-width:650px)') && str_contains($css, '.deals-grid{grid-template-columns:minmax(0,1fr);gap:9px}'),
    'front-end stylesheet cache version is current' => str_contains($front, 'app.css?v=1.0.49'),
    'admin stylesheet cache version was bumped' => str_contains($admin, 'app.css?v=1.0.33'),
    'release version is 1.0.49' => $version === '1.0.49',
];
$failed = 0;
foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS' : 'FAIL') . ' - ' . $name . PHP_EOL;
    if (!$passed) $failed++;
}
exit($failed ? 1 : 0);
