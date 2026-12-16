<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$admin = file_get_contents($root.'/app/controllers/AdminController.php');
$store = file_get_contents($root.'/app/controllers/StoreController.php');
$slideForm = file_get_contents($root.'/app/views/admin/slides.php');
$productForm = file_get_contents($root.'/app/views/admin/product-form.php');
$shopView = file_get_contents($root.'/app/views/shop.php');
$migration = file_get_contents($root.'/database/migrations/1.0.30-product-origin-country.sql');
$checks = [
    'product form offers Iran/Korea/other/unknown' => str_contains($productForm, 'name="origin_country"') && str_contains($productForm, 'value="iran"') && str_contains($productForm, 'value="korea"') && str_contains($productForm, 'value="other"'),
    'product save validates allowed country codes' => str_contains($admin, "in_array(\$originCountry, ['', 'iran', 'korea', 'other'], true)"),
    'product update persists origin country' => str_contains($admin, 'SET category_id=?,brand_id=?,origin_country=?,name=?'),
    'product insert persists origin country' => str_contains($admin, 'category_id,brand_id,origin_country,name'),
    'slide manager offers country destination selector' => str_contains($slideForm, 'name="country_target"') && str_contains($slideForm, 'محصولات ایرانی') && str_contains($slideForm, 'محصولات کره جنوبی'),
    'slide save maps country to internal shop URL' => str_contains($admin, "'iran'=>'/shop?country=iran'") && str_contains($admin, "'korea'=>'/shop?country=korea'"),
    'slide JSON stores country target and separate manual link' => str_contains($admin, "'country_target' => \$countryTarget") && str_contains($admin, "'manual_link_url' => \$manualLink"),
    'shop filters by product country' => str_contains($store, "p.origin_country=?"),
    'country remains in shop filter state' => str_contains($store, "compact('q','category','brand','country','skin','sort')"),
    'country filter is visible in shop form' => str_contains($shopView, 'name="country"'),
    'country page limits categories and brands to that country' => str_contains($store, 'visibleCategoryRows') && str_contains($store, 'origin_country=?'),
    'migration adds country column and index' => str_contains($migration, 'ADD COLUMN origin_country') && str_contains($migration, 'idx_products_country_active'),
];
$failed = 0;
foreach ($checks as $name => $ok) { echo ($ok ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL; if (!$ok) $failed++; }
echo count($checks).' checks; '.$failed.' failures.'.PHP_EOL;
exit($failed ? 1 : 0);
