<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$admin=file_get_contents($root.'/app/controllers/AdminController.php');
$orderView=file_get_contents($root.'/app/views/admin/order-view.php');
$methodStart=strpos($admin,'public static function updateOrder(): void');
$methodEnd=strpos($admin,'public static function customers(): void',$methodStart===false?0:$methodStart);
$method=($methodStart!==false&&$methodEnd!==false)?substr($admin,$methodStart,$methodEnd-$methodStart):'';
$checks=[
    'admin order update starts a transaction before reading state'=>strpos($method,'$pdo->beginTransaction();')!==false && strpos($method,'$pdo->beginTransaction();') < strpos($method,'SELECT status,payment_status,stock_released,coupon_code,coupon_released FROM orders WHERE id=? FOR UPDATE'),
    'order row is locked before checking payment status'=>str_contains($method,'FROM orders WHERE id=? FOR UPDATE') && str_contains($method,'payment_status'),
    'stock reservation release is inside the same transaction'=>str_contains($method,'UPDATE products SET stock=stock+?,updated_at=NOW()') && str_contains($method,'$pdo->commit();'),
    'coupon reservation release is idempotent and in the transaction'=>str_contains($method,'coupon_released') && str_contains($method,'used_count=GREATEST(0,used_count-1)'),
    'order status update occurs before transaction commit'=>strpos($method,'UPDATE orders SET status=?,tracking_code=?,updated_at=NOW()')!==false && strpos($method,'UPDATE orders SET status=?,tracking_code=?,updated_at=NOW()') < strrpos($method,'$pdo->commit();'),
    'cancelled orders cannot be reopened'=>str_contains($method,"allowedForPayment=['cancelled']") && str_contains($method,"status']==='cancelled'"),
    'order view hides reopening states for cancelled orders'=>str_contains($orderView,"status']==='cancelled'?['cancelled']"),
    'errors roll back an open transaction'=>str_contains($method,'if ($pdo->inTransaction()) $pdo->rollBack();'),
];
$failed=0;
foreach($checks as $name=>$ok){
    echo ($ok?'PASS':'FAIL')." - {$name}\n";
    if(!$ok)$failed++;
}
if($failed){fwrite(STDERR,"{$failed} atomic order-cancellation check(s) failed.\n");exit(1);}
echo "Atomic order-cancellation static checks passed.\n";
