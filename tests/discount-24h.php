<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/helpers.php';
date_default_timezone_set('Asia/Tehran');
$now = time();
$base = ['price_toman'=>100000, 'sale_price_toman'=>80000];
$cases = [
  'future expiry activates discount' => hasActiveDiscount($base + ['sale_expires_at'=>date('Y-m-d H:i:s',$now+3600)]) === true,
  'past expiry deactivates discount' => hasActiveDiscount($base + ['sale_expires_at'=>date('Y-m-d H:i:s',$now-60)]) === false,
  'missing expiry never activates discount' => hasActiveDiscount($base) === false,
  'invalid sale price never activates discount' => hasActiveDiscount(['price_toman'=>100000,'sale_price_toman'=>100000,'sale_expires_at'=>date('Y-m-d H:i:s',$now+3600)]) === false,
  'discounted price returned while active' => productPrice($base + ['sale_expires_at'=>date('Y-m-d H:i:s',$now+3600)]) === 80000,
  'regular price returned after expiry' => productPrice($base + ['sale_expires_at'=>date('Y-m-d H:i:s',$now-60)]) === 100000,
];
$failed=0;
foreach($cases as $name=>$passed){echo ($passed?'PASS':'FAIL')." - $name\n"; if(!$passed)$failed++;}
exit($failed?1:0);
