<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$checkout = file_get_contents($root . '/app/controllers/CheckoutController.php');
$store = file_get_contents($root . '/app/controllers/StoreController.php');
$admin = file_get_contents($root . '/app/controllers/AdminController.php');
$view = file_get_contents($root . '/app/views/admin/coupons.php');
$checks = [
    'admin saves a global max-use limit' => str_contains($admin, '$maxUses') && str_contains($admin, 'max_uses'),
    'cart apply checks remaining uses without incrementing the counter' => str_contains($store, 'used_count<max_uses') && !str_contains(substr($store, strpos($store, 'public static function couponDiscount(')), 'used_count=used_count+1'),
    'checkout locks the coupon row and rejects a fully reserved limit' => str_contains($checkout, 'FROM coupons WHERE code=?') && str_contains($checkout, 'FOR UPDATE') && str_contains($checkout, 'used_count') && str_contains($checkout, '>= (int)$coupon[\'max_uses\']'),
    'checkout increments usage/reservation in its transaction' => str_contains($checkout, 'UPDATE coupons SET used_count=used_count+1 WHERE id=?'),
    'failed/cancelled payment paths release a coupon reservation' => str_contains($checkout, 'GREATEST(0,used_count-1)') && str_contains($checkout, 'releaseCouponReservation'),
    'admin UI explains apply-versus-reserve distinction' => str_contains($view, 'صرفاً اعمال کد در سبد خرید مصرف محسوب نمی‌شود') && str_contains($view, 'مصرف / رزرو'),
];
$failed = 0;
foreach ($checks as $label => $ok) { echo ($ok ? 'PASS' : 'FAIL') . ' - ' . $label . PHP_EOL; if (!$ok) $failed++; }
echo count($checks) . " checks, {$failed} failures." . PHP_EOL;
exit($failed ? 1 : 0);
