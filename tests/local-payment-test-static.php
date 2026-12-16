<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$controller = file_get_contents($root . '/app/controllers/LocalPaymentTestController.php');
$checkout = file_get_contents($root . '/app/controllers/CheckoutController.php');
$bootstrap = file_get_contents($root . '/app/bootstrap.php');
$index = file_get_contents($root . '/index.php');
$checkoutView = file_get_contents($root . '/app/views/checkout.php');
$testView = file_get_contents($root . '/app/views/local-payment-test.php');
$configExample = file_get_contents($root . '/config/config.example.php');
$adminOrder = file_get_contents($root . '/app/views/admin/order-view.php');
$tests = [
    'simulator requires development environment and explicit local_test driver' => str_contains($controller, "config('environment', 'production') !== 'development'") && str_contains($controller, "config('payment.driver', 'disabled') !== 'local_test'"),
    'simulator validates configured host and request host match' => str_contains($controller, 'hash_equals($appHost, $requestHost)'),
    'simulator accepts only reserved local hostnames' => str_contains($controller, "str_ends_with(\$appHost, '.test')") && str_contains($controller, "str_ends_with(\$appHost, '.localhost')"),
    'simulator requires loopback client address' => str_contains($controller, "['127.0.0.1', '::1', '::ffff:127.0.0.1']"),
    'checkout rejects local simulator unless strict local guard passes' => str_contains($checkout, "if (\$paymentDriver==='local_test')") && str_contains($checkout, 'LocalPaymentTestController::enabled()'),
    'local payment row is written inside the order transaction' => str_contains($checkout, "'local_test', NULL, ?, 'initiated'") && strpos($checkout, "'local_test', NULL, ?, 'initiated'") < strpos($checkout, '$pdo->commit();'),
    'local mode redirects to internal simulator rather than an external gateway' => str_contains($checkout, "redirect('/dev/payment-test?order='"),
    'simulator controller is loaded from bootstrap' => str_contains($bootstrap, "LocalPaymentTestController.php"),
    'simulator routes have separate GET and POST endpoints' => str_contains($index, "'/dev/payment-test') LocalPaymentTestController::page()") && str_contains($index, "'/dev/payment-test/finish') LocalPaymentTestController::finish()"),
    'result submission requires CSRF and customer authentication' => str_contains($controller, 'requirePost();') && str_contains($controller, '$user = requireCustomer();'),
    'order lookup is scoped to the logged-in user' => str_contains($controller, 'WHERE order_number=? AND user_id=? FOR UPDATE'),
    'repeated result submissions are idempotently rejected' => str_contains($controller, "\$payment['status'] !== 'initiated'") && str_contains($controller, 'تغییری اعمال نشد'),
    'simulated success marks paid but keeps inventory reservation' => str_contains($controller, "status='processing',payment_status='paid'") && str_contains($controller, "LOCAL TEST ONLY: simulated success") && !str_contains($controller, "UPDATE orders SET status='processing',payment_status='paid',stock_released=1"),
    'simulated failure restores product inventory in a transaction' => str_contains($controller, 'UPDATE products SET stock=stock+?,updated_at=NOW() WHERE id=?') && str_contains($controller, "status='cancelled',payment_status='failed',stock_released=1,coupon_released=1"),
    'simulated failure releases coupon usage reservation' => str_contains($controller, 'used_count=GREATEST(0,used_count-1)'),
    'checkout labels the local test mode without claiming real payment' => str_contains($checkoutView, 'ثبت سفارش آزمایشی') && str_contains($checkoutView, 'هیچ تراکنش بانکی ایجاد نمی‌کند'),
    'checkout disables order submission when no payment provider is configured' => str_contains($checkoutView, 'پرداخت آنلاین هنوز فعال نشده است') && str_contains($checkout, '$checkoutPaymentAvailable'),
    'simulator page clearly states no money moves and has two CSRF-protected choices' => str_contains($testView, 'هیچ پولی از حسابی کسر نمی‌شود') && substr_count($testView, '<?=csrfField()?>') === 2,
    'example config documents local_test as development-only' => str_contains($configExample, 'local_test (development + loopback host only)'),
    'admin order page labels local test as non-payment' => str_contains($adminOrder, 'شبیه‌ساز محلی (بدون پرداخت)'),
];
$failed = 0;
foreach ($tests as $name => $ok) {
    echo ($ok ? 'PASS' : 'FAIL') . ' - ' . $name . PHP_EOL;
    if (!$ok) $failed++;
}
echo count($tests) . " checks, {$failed} failures." . PHP_EOL;
exit($failed ? 1 : 0);
