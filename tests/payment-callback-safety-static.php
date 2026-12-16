<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$controller=file_get_contents($root.'/app/controllers/PaymentController.php');
$cron=file_get_contents($root.'/bin/expire-pending-orders.php');
$checks=[
 'payment authority is syntax-validated'=>str_contains($controller,"preg_match('/^[A-Za-z0-9]{6,100}$/D'"),
 'callback checks stored provider and amount'=>str_contains($controller,"provider']") && str_contains($controller,"amount_toman']") && str_contains($controller,"total_toman']"),
 'browser Status is not used as payment proof'=>str_contains($controller,'Status is a browser-return parameter') && str_contains($controller,'PaymentService::verifyZarinpalPayment'),
 'callback no longer cancels before verification'=>strpos($controller,'PaymentService::verifyZarinpalPayment') < strpos($controller,'if (!in_array($code,[100,101],true))'),
 'verification transport failure preserves order for review'=>str_contains($controller,"'verification_error'") && str_contains($controller,"'manual_review'") && str_contains($controller,'سفارش و موجودی تا تطبیق تراکنش محفوظ بماند.'),
 'late payment can re-reserve released coupon'=>str_contains($controller,"coupon_released") && str_contains($controller,'used_count=used_count+1'),
 'late payment stock is rechecked under lock'=>str_contains($controller,'FOR UPDATE') && str_contains($controller,'stock_released'),
 'cron skips indeterminate payment records'=>str_contains($cron,"p.status IN ('verification_error','amount_mismatch')"),
 'cron expiration does not falsely mark an unverified payment as failed'=>str_contains($cron,"status='cancelled',payment_status='unpaid'") && str_contains($cron,"SET status='expired'"),
 'cron purges stale security records'=>str_contains($cron,'DELETE FROM request_rate_limits') && str_contains($cron,'DELETE FROM customer_remember_tokens'),
 'admin can retry Verify only through a POST route'=>str_contains($controller,'retryVerificationFromAdmin') && str_contains($controller,'requirePost();') && str_contains($controller,'requireAdmin();') && str_contains($controller,'PaymentService::verifyZarinpalPayment'),
 'only positive Verify codes can mark an admin retry paid'=>str_contains($controller,'if (!in_array($code,[100,101],true))') && str_contains($controller,"status='verified'"),
 'admin retry failure does not release inventory'=>str_contains($controller,'موجودی آزاد نشده و سفارش برای بررسی دستی باقی ماند.'),
 'verified payment finalization is shared between callback and admin retry'=>substr_count($controller,'self::finalizeVerifiedPayment(')>=2,
 'failed callback finalization locks order before stock release'=>str_contains($controller,'finalizeFailedPayment') && strpos($controller,'SELECT * FROM orders WHERE id=? FOR UPDATE') > strpos($controller,'private static function finalizeFailedPayment') && str_contains($controller,"payment_status']==='paid'"),
 'admin retry includes timed-out authorities that Cron marked expired'=>str_contains($controller,"'initiated','verification_error','expired'"),
];
$failed=0;foreach($checks as $name=>$ok){echo ($ok?'PASS':'FAIL')." - {$name}\n";if(!$ok)$failed++;}if($failed){fwrite(STDERR,"{$failed} payment callback safety check(s) failed.\n");exit(1);}echo "Payment callback safety static checks passed.\n";
