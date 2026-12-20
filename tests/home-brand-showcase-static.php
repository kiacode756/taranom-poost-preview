<?php
$root = dirname(__DIR__);
$controller = file_get_contents($root . '/app/controllers/StoreController.php');
$home = file_get_contents($root . '/app/views/home.php');
$shop = file_get_contents($root . '/app/views/shop.php');
$css = file_get_contents($root . '/assets/css/app.css');
$js = file_get_contents($root . '/assets/js/app.js');
$checks = [
    'home query selects only active brands with active products' => str_contains($controller, 'INNER JOIN products p ON p.brand_id=b.id AND p.is_active=1') && str_contains($controller, 'WHERE b.is_active=1') && str_contains($controller, 'HAVING COUNT(DISTINCT p.id)>0'),
    'home passes the brand collection to the view' => str_contains($controller, "'brands'=>\$brands"),
    'category showcase is replaced by brand showcase' => str_contains($home, 'برندهای موجود') && str_contains($home, 'brand-grid') && !str_contains($home, 'دسته‌بندی محصولات'),
    'brand card uses the existing shop brand filter' => str_contains($home, "'/shop?brand='.rawurlencode((string)\$brandItem['slug'])"),
    'brand name is rendered as English/Latin wordmark' => str_contains($home, 'brand-card-name') && str_contains($home, 'lang="en" dir="ltr"'),
    'brand product count is shown' => str_contains($home, "number_format((int)\$brandItem['product_count'])"),
    'shop keeps the selected brand filter and contextual heading' => str_contains($shop, '$selectedBrandName') && str_contains($shop, 'محصولات برند'),
    'brand wordmark has dedicated Latin font styling' => str_contains($css, '.brand-card-name') && str_contains($css, 'Arial,Helvetica,sans-serif'),
    'brand cards use a representative product image' => str_contains($controller, 'brand_product.image_path') && str_contains($controller, 'AS image_path') && str_contains($home, 'class="brand-card-image"') && str_contains($home, "$"."brandItem['image_path']"),
    'brand banners stack at full width' => str_contains($css, '.brand-showcase .brand-grid') && str_contains($css, 'grid-template-columns:minmax(0,1fr);'),
    'mobile category panel overrides legacy static positioning' => str_contains($css, '.nav-category-menu > .nav-mega-panel,') && str_contains($css, 'top:var(--category-panel-top,145px)!important') && str_contains($css, 'position:fixed!important;') && str_contains($css, 'flex:0 0 auto!important;') && str_contains($js, 'menu.addEventListener(\'toggle\', syncCategoryOverlay);'),
    'mobile category menu closes on outside click and Escape' => str_contains($js, 'openMenu.open = false;') && str_contains($js, "event.key !== 'Escape'"),
];
$failed = 0;
foreach ($checks as $label => $passed) {
    echo ($passed ? "PASS" : "FAIL") . " - $label\n";
    if (!$passed) $failed++;
}
exit($failed ? 1 : 0);
