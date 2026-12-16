<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$schema=file_get_contents($root.'/database/schema.sql');
$migration=file_get_contents($root.'/database/migrations/1.0.43-prelaunch.sql');
$helpers=file_get_contents($root.'/app/helpers.php');
$auth=file_get_contents($root.'/app/controllers/AuthController.php');
$store=file_get_contents($root.'/app/controllers/StoreController.php');
$checkout=file_get_contents($root.'/app/controllers/CheckoutController.php');
$payment=file_get_contents($root.'/app/controllers/PaymentController.php');
$checks=[
 'schema creates request rate table'=>str_contains($schema,'CREATE TABLE IF NOT EXISTS request_rate_limits'),
 'migration creates request rate table'=>str_contains($migration,'CREATE TABLE IF NOT EXISTS request_rate_limits'),
 'rate keys use HMAC and application secret'=>str_contains($helpers,"hash_hmac('sha256'") && str_contains($helpers,"config('security.app_key'"),
 'rate-limit upsert is atomic'=>str_contains($helpers,'ON DUPLICATE KEY UPDATE'),
 'rate table stores no raw IP column'=>!preg_match('/CREATE TABLE IF NOT EXISTS request_rate_limits[\\s\\S]*?\\bip(_address)?\\b/i',$migration),
 'customer login is rate-limited'=>str_contains($auth,"consumeRequestRateLimit('customer-login'"),
 'customer registration is rate-limited'=>str_contains($auth,"consumeRequestRateLimit('customer-register'"),
 'password reset is rate-limited by IP'=>str_contains($auth,"consumeRequestRateLimit('customer-password-reset'"),
 'admin login is rate-limited'=>str_contains($auth,"consumeRequestRateLimit('admin-login'"),
 'contact form is rate-limited'=>str_contains($store,"consumeRequestRateLimit('contact-submit'"),
 'order tracking is rate-limited'=>str_contains($store,"consumeRequestRateLimit('order-tracking'"),
 'checkout submission is rate-limited'=>str_contains($checkout,"consumeRequestRateLimit('checkout-submit'"),
 'admin payment verification retry is rate-limited'=>str_contains($payment,"consumeRequestRateLimit('admin-payment-verify'"),
];
$failed=0;foreach($checks as $name=>$ok){echo ($ok?'PASS':'FAIL')." - {$name}\n";if(!$ok)$failed++;}if($failed){fwrite(STDERR,"{$failed} request rate-limit check(s) failed.\n");exit(1);}echo "Request rate-limit static checks passed.\n";
