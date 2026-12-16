<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$index=file_get_contents($root.'/index.php');
$admin=file_get_contents($root.'/app/controllers/AdminController.php');
$orders=file_get_contents($root.'/app/views/admin/orders.php');
$orderView=file_get_contents($root.'/app/views/admin/order-view.php');
$dashboard=file_get_contents($root.'/app/views/admin/dashboard.php');
$checks=[
 'admin retry endpoint is routed as POST'=>str_contains($index,"\$method==='POST' && \$path==='/admin/orders/verify-payment'") && str_contains($index,'PaymentController::retryVerificationFromAdmin()'),
 'admin order page loads recent payment records'=>str_contains($admin,'FROM payments WHERE order_id=? ORDER BY id DESC LIMIT 3') && str_contains($admin,"'payments'=>\$p->fetchAll()"),
 'manual review is an order filter'=>str_contains($orders,"'manual_review'") && str_contains($orders,'orderStatusLabel($st)'),
 'order view offers only eligible server verification retry'=>str_contains($orderView,'بررسی مجدد پرداخت از زرین‌پال') && str_contains($orderView,"['initiated','verification_error','expired']"),
 'dashboard surfaces orders needing review'=>str_contains($admin,"status='manual_review'") && str_contains($dashboard,"/admin/orders?status=manual_review"),
 'admin cannot reopen a definitively failed or cancelled order as pending'=>str_contains($admin,"payment_status") && str_contains($admin,"allowedForPayment=['cancelled']") && str_contains($orderView,"payment_status']==='unpaid'?") && str_contains($orderView,"status']==='cancelled'?['cancelled']"),
];
$failed=0;foreach($checks as $name=>$ok){echo ($ok?'PASS':'FAIL')." - {$name}\n";if(!$ok)$failed++;}
if($failed){fwrite(STDERR,"{$failed} admin manual-review workflow check(s) failed.\n");exit(1);}echo "Admin manual-review workflow checks passed.\n";
