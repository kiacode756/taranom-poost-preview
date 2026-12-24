<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only\n"); }
require __DIR__ . '/../app/bootstrap.php';
$pdo=db();
$stmt=$pdo->query("SELECT o.id FROM orders o WHERE o.status='pending_payment' AND o.payment_status='unpaid' AND o.created_at < DATE_SUB(NOW(), INTERVAL 2 HOUR) AND NOT EXISTS (SELECT 1 FROM payments p WHERE p.order_id=o.id AND p.status IN ('verification_error','amount_mismatch')) ORDER BY o.id ASC LIMIT 200");
$ids=$stmt->fetchAll(PDO::FETCH_COLUMN);
$count=0;
foreach($ids as $id){
    try {
        $pdo->beginTransaction();
        $lock=$pdo->prepare('SELECT status,payment_status,stock_released,coupon_code,coupon_released FROM orders WHERE id=? FOR UPDATE');
        $lock->execute([$id]); $order=$lock->fetch();
        if(!$order || $order['status']!=='pending_payment' || $order['payment_status']!=='unpaid') { $pdo->commit(); continue; }
        if(!(int)$order['stock_released']){
            $items=$pdo->prepare('SELECT product_id,quantity FROM order_items WHERE order_id=? AND product_id IS NOT NULL'); $items->execute([$id]);
            foreach($items->fetchAll() as $item) $pdo->prepare('UPDATE products SET stock=stock+? WHERE id=?')->execute([(int)$item['quantity'],(int)$item['product_id']]);
        }
        if(!empty($order['coupon_code']) && !(int)$order['coupon_released']) $pdo->prepare('UPDATE coupons SET used_count=GREATEST(0,used_count-1) WHERE code=?')->execute([$order['coupon_code']]);
        $pdo->prepare("UPDATE orders SET status='cancelled',payment_status='unpaid',stock_released=1,coupon_released=1,admin_note='مهلت پرداخت سفارش به پایان رسید؛ وضعیت بانکی تأیید نشده است.',updated_at=NOW() WHERE id=?")->execute([$id]);
        $pdo->prepare("UPDATE payments SET status='expired',updated_at=NOW() WHERE order_id=? AND status IN ('initiated','verification_error')")->execute([$id]);
        $pdo->commit(); $count++;
    } catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); logApp('Expire pending order '.$id.' failed: '.$e->getMessage()); }
}
// Prune expired transient security records. Never remove live tokens or active rate-limit buckets.
try {
    $pdo->exec('DELETE FROM request_rate_limits WHERE window_expires_at < DATE_SUB(NOW(), INTERVAL 1 DAY)');
    $pdo->exec('DELETE FROM auth_attempts WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)');
    $pdo->exec('DELETE FROM password_reset_tokens WHERE expires_at < DATE_SUB(NOW(), INTERVAL 7 DAY) OR used_at < DATE_SUB(NOW(), INTERVAL 7 DAY)');
    $pdo->exec('DELETE FROM customer_remember_tokens WHERE expires_at <= NOW()');
    foreach (glob(APP_ROOT . '/storage/logs/admin-audit-*.jsonl') ?: [] as $auditArchive) {
        if (is_file($auditArchive) && (int)@filemtime($auditArchive) < time() - (90 * 86400)) @unlink($auditArchive);
    }
} catch (Throwable $e) { logApp('Transient security-record cleanup failed: '.$e->getMessage()); }
echo "Expired orders: {$count}\n";
