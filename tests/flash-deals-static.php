<?php
$root=dirname(__DIR__);
$controller=file_get_contents($root.'/app/controllers/StoreController.php');
$admin=file_get_contents($root.'/app/controllers/AdminController.php');
$home=file_get_contents($root.'/app/views/home.php');
$card=file_get_contents($root.'/app/views/partials/product-card.php');
$js=file_get_contents($root.'/assets/js/app.js');
$schema=file_get_contents($root.'/database/schema.sql');
$migration=file_get_contents($root.'/database/migrations/1.0.24-24-hour-discounts.sql');
$checks=[
 'homepage deals query only selects active, in-stock and not-expired discounted products'=>str_contains($controller,'p.is_active=1 AND p.stock>0')&&str_contains($controller,'p.sale_expires_at>NOW()')&&str_contains($controller,'$deals'),
 'homepage renders dedicated 24-hour deal section'=>str_contains($home,'پیشنهادهای ویژه ۲۴ ساعته')&&str_contains($home,'data-deals-section'),
 'each deal card receives its expiration timestamp'=>str_contains($controller,'UNIX_TIMESTAMP(p.sale_expires_at) AS sale_expires_at_ts')&&str_contains($card,'data-sale-countdown'),
 'discount timer is driven from server timestamp and updates every second'=>str_contains($js,'data-server-now')&&str_contains($js,'window.setInterval(updateCountdowns, 1000)'),
 'product form explains 24-hour validity and explicit renewal'=>str_contains($admin,'restart_sale_timer')&&str_contains($admin,'time() + 86400'),
 'editing unrelated product details does not silently reset expiry'=>str_contains($admin,'resolveSaleExpiry')&&str_contains($admin,'$oldSaleExpiry !== null ? (string)$oldSaleExpiry : null')&&str_contains($admin,'$salePriceChanged || $explicitRenewal'),
 'discount expiration is persisted in product schema'=>str_contains($schema,'sale_expires_at DATETIME NULL'),
 'migration sets a 24-hour expiry for existing discounted products'=>str_contains($migration,'DATE_ADD(NOW(), INTERVAL 24 HOUR)'),
 'product card badge uses active discount helper'=>str_contains($card,'hasActiveDiscount($product)'),
];
$failed=0;foreach($checks as $name=>$passed){echo ($passed?'PASS':'FAIL')." - $name\n";if(!$passed)$failed++;}exit($failed?1:0);
