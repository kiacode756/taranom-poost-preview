<?php
$root = dirname(__DIR__);
$controller = file_get_contents($root . '/app/controllers/StoreController.php');
$home = file_get_contents($root . '/app/views/home.php');
$shop = file_get_contents($root . '/app/views/shop.php');
$css = file_get_contents($root . '/assets/css/app.css');
$checks = [
    'home query selects only active brands with active products' => str_contains($controller, 'INNER JOIN products p ON p.brand_id=b.id AND p.is_active=1') && str_contains($controller, 'WHERE b.is_active=1') && str_contains($controller, 'HAVING COUNT(DISTINCT p.id)>0'),
    'home passes the brand collection to the view' => str_contains($controller, "'brands'=>\$brands"),
    'category showcase is replaced by brand showcase' => str_contains($home, 'برندهای موجود') && str_contains($home, 'brand-grid') && !str_contains($home, 'دسته‌بندی محصولات'),
    'brand card uses the existing shop brand filter' => str_contains($home, "'/shop?brand='.rawurlencode((string)\$brandItem['slug'])"),
    'brand name is rendered as English/Latin wordmark' => str_contains($home, 'brand-card-name') && str_contains($home, 'lang="en" dir="ltr"'),
    'brand product count is shown' => str_contains($home, "number_format((int)\$brandItem['product_count'])"),
    'shop keeps the selected brand filter and contextual heading' => str_contains($shop, '$selectedBrandName') && str_contains($shop, 'محصولات برند'),
    'brand wordmark has dedicated Latin font styling' => str_contains($css, '.brand-card-name') && str_contains($css, 'Arial,Helvetica,sans-serif'),
    'brand grid has mobile responsive layout' => str_contains($css, '@media(max-width:650px){.brand-grid{grid-template-columns:repeat(2'),
];
$failed = 0;
foreach ($checks as $label => $passed) {
    echo ($passed ? "PASS" : "FAIL") . " - $label\n";
    if (!$passed) $failed++;
}
exit($failed ? 1 : 0);
