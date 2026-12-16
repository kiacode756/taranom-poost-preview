<?php
declare(strict_types=1);

/**
 * A payment simulator for local development only.
 * It is deliberately fail-closed and cannot be enabled on a public host.
 */
final class LocalPaymentTestController {
    public static function enabled(): bool {
        if ((string)config('environment', 'production') !== 'development') return false;
        if ((string)config('payment.driver', 'disabled') !== 'local_test') return false;

        $appUrl = (string)config('app_url', '');
        $appHost = strtolower((string)(parse_url($appUrl, PHP_URL_HOST) ?: ''));
        $requestHostHeader = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
        if ($appHost === '' || $requestHostHeader === '' || str_contains($requestHostHeader, "\r") || str_contains($requestHostHeader, "\n")) return false;
        $requestHost = strtolower((string)(parse_url('http://' . $requestHostHeader, PHP_URL_HOST) ?: ''));
        if ($requestHost === '' || !hash_equals($appHost, $requestHost)) return false;

        $isLocalHost = in_array($appHost, ['localhost', '127.0.0.1', '::1'], true)
            || str_ends_with($appHost, '.localhost')
            || str_ends_with($appHost, '.test');
        if (!$isLocalHost) return false;

        // The simulator must only be reachable from the same machine, not a LAN client.
        $remote = strtolower(trim((string)($_SERVER['REMOTE_ADDR'] ?? '')));
        return in_array($remote, ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true);
    }

    public static function page(): void {
        if (!self::enabled()) {
            http_response_code(404);
            exit('صفحه پیدا نشد.');
        }
        $user = requireCustomer();
        $orderNumber = trim((string)($_GET['order'] ?? ''));
        if (!preg_match('/^TP[A-Z0-9]{8,38}$/D', $orderNumber)) {
            http_response_code(404);
            exit('سفارش پیدا نشد.');
        }

        $stmt = db()->prepare(
            "SELECT o.id,o.order_number,o.total_toman,o.status,o.payment_status,o.stock_released,
                    p.status AS payment_record_status,p.amount_toman,p.gateway_message
             FROM orders o
             JOIN payments p ON p.order_id=o.id AND p.provider='local_test'
             WHERE o.order_number=? AND o.user_id=?
             ORDER BY p.id DESC LIMIT 1"
        );
        $stmt->execute([$orderNumber, (int)$user['id']]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$order || (int)$order['amount_toman'] !== (int)$order['total_toman']) {
            http_response_code(404);
            exit('سفارش آزمایشی پیدا نشد.');
        }

        $canSimulate = $order['status'] === 'pending_payment'
            && $order['payment_status'] === 'unpaid'
            && $order['payment_record_status'] === 'initiated'
            && (int)$order['stock_released'] === 0;

        render('local-payment-test', [
            'title' => 'شبیه‌ساز پرداخت محلی',
            'order' => $order,
            'canSimulate' => $canSimulate,
        ]);
    }

    public static function finish(): void {
        requirePost();
        if (!self::enabled()) {
            http_response_code(404);
            exit('صفحه پیدا نشد.');
        }
        $user = requireCustomer();
        $orderNumber = trim(postString('order_number', 40));
        $outcome = postString('outcome', 12);
        if (!preg_match('/^TP[A-Z0-9]{8,38}$/D', $orderNumber) || !in_array($outcome, ['success', 'failure'], true)) {
            flash('error', 'درخواست آزمایشی معتبر نیست.');
            redirect('/account');
        }

        $pdo = db();
        try {
            $pdo->beginTransaction();

            // Match the same lock order used by admin cancellation and payment finalization.
            $orderLock = $pdo->prepare('SELECT * FROM orders WHERE order_number=? AND user_id=? FOR UPDATE');
            $orderLock->execute([$orderNumber, (int)$user['id']]);
            $order = $orderLock->fetch(PDO::FETCH_ASSOC);
            if (!$order) throw new RuntimeException('سفارش آزمایشی برای این حساب پیدا نشد.');

            $paymentLock = $pdo->prepare("SELECT * FROM payments WHERE order_id=? AND provider='local_test' ORDER BY id DESC LIMIT 1 FOR UPDATE");
            $paymentLock->execute([(int)$order['id']]);
            $payment = $paymentLock->fetch(PDO::FETCH_ASSOC);
            if (!$payment || (int)$payment['amount_toman'] !== (int)$order['total_toman']) {
                throw new RuntimeException('رکورد پرداخت آزمایشی یا مبلغ آن معتبر نیست.');
            }

            // A repeated submission must never change a completed result or release stock twice.
            if ($order['payment_status'] !== 'unpaid' || $order['status'] !== 'pending_payment'
                || $payment['status'] !== 'initiated' || (int)$order['stock_released'] !== 0) {
                $pdo->commit();
                flash('info', 'این سفارش قبلاً تعیین تکلیف شده است؛ تغییری اعمال نشد.');
                redirect('/account');
            }

            if ($outcome === 'success') {
                $pdo->prepare("UPDATE payments SET status='verified',gateway_message=?,updated_at=NOW() WHERE id=?")
                    ->execute(['LOCAL TEST ONLY: simulated success; no real payment was made.', (int)$payment['id']]);
                $pdo->prepare("UPDATE orders SET status='processing',payment_status='paid',paid_at=COALESCE(paid_at,NOW()),updated_at=NOW() WHERE id=?")
                    ->execute([(int)$order['id']]);
                $message = 'پرداخت آزمایشی با موفقیت شبیه‌سازی شد. هیچ پولی جابه‌جا نشده است؛ موجودی برای سفارش رزرو باقی ماند.';
            } else {
                $itemsLock = $pdo->prepare('SELECT product_id,quantity FROM order_items WHERE order_id=? AND product_id IS NOT NULL ORDER BY product_id ASC FOR UPDATE');
                $itemsLock->execute([(int)$order['id']]);
                $items = $itemsLock->fetchAll(PDO::FETCH_ASSOC);
                $productLock = $pdo->prepare('SELECT id FROM products WHERE id=? FOR UPDATE');
                $restoreStock = $pdo->prepare('UPDATE products SET stock=stock+?,updated_at=NOW() WHERE id=?');
                foreach ($items as $item) {
                    $productLock->execute([(int)$item['product_id']]);
                    if ($productLock->fetchColumn() !== false) {
                        $restoreStock->execute([(int)$item['quantity'], (int)$item['product_id']]);
                    }
                }

                if (!empty($order['coupon_code']) && !(int)$order['coupon_released']) {
                    $couponLock = $pdo->prepare('SELECT id FROM coupons WHERE code=? FOR UPDATE');
                    $couponLock->execute([(string)$order['coupon_code']]);
                    if ($couponLock->fetchColumn() !== false) {
                        $pdo->prepare('UPDATE coupons SET used_count=GREATEST(0,used_count-1) WHERE code=?')
                            ->execute([(string)$order['coupon_code']]);
                    }
                }

                $pdo->prepare("UPDATE payments SET status='failed',gateway_message=?,updated_at=NOW() WHERE id=?")
                    ->execute(['LOCAL TEST ONLY: simulated failure; no real payment was attempted.', (int)$payment['id']]);
                $pdo->prepare("UPDATE orders SET status='cancelled',payment_status='failed',stock_released=1,coupon_released=1,updated_at=NOW() WHERE id=?")
                    ->execute([(int)$order['id']]);
                $message = 'پرداخت ناموفق آزمایشی ثبت شد. سفارش لغو و موجودی و سهمیه تخفیف آزاد شد؛ هیچ تراکنش بانکی انجام نشده است.';
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            logApp('Local payment simulation failed for '.$orderNumber.': '.$e->getMessage());
            flash('error', 'ثبت نتیجه آزمایشی انجام نشد. وضعیت سفارش و موجودی تغییر نکرده‌اند.');
            redirect('/account');
        }

        flash('success', $message);
        redirect('/account');
    }
}
