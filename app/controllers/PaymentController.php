<?php
declare(strict_types=1);

final class PaymentController {
    public static function callback(): void {
        $authority=trim((string)($_GET['Authority']??''));
        $status=strtoupper((string)($_GET['Status']??''));
        if ($authority==='' || !preg_match('/^[A-Za-z0-9]{6,100}$/D',$authority)) { flash('error','شناسه تراکنش معتبر نیست.'); redirect('/account'); }
        $stmt=db()->prepare('SELECT p.*,o.id AS order_id,o.order_number,o.total_toman,o.payment_status,o.user_id,o.stock_released,o.coupon_code,o.coupon_released FROM payments p JOIN orders o ON o.id=p.order_id WHERE p.authority=? LIMIT 1');
        $stmt->execute([$authority]); $payment=$stmt->fetch();
        if (!$payment) { http_response_code(404); exit('تراکنش پیدا نشد.'); }
        if ($payment['payment_status']==='paid') { flash('success','این سفارش قبلاً پرداخت شده است.'); redirect('/account'); }
        if ((string)$payment['provider'] !== 'zarinpal' || (int)$payment['amount_toman'] !== (int)$payment['total_toman']) {
            $reviewed=self::flagManualReview($payment, 'amount_mismatch', 'اختلاف مبلغ یا ارائه‌دهنده در رکورد پرداخت؛ بررسی دستی الزامی است.');
            if (!$reviewed) { flash('success','این سفارش هم‌زمان پرداخت‌شده ثبت شده است.'); redirect('/account'); }
            logApp('Payment amount/provider mismatch for order '.$payment['order_number']);
            flash('error','اطلاعات تراکنش نیازمند بررسی پشتیبانی است. از پرداخت مجدد خودداری کنید.'); redirect('/account');
        }
        // Status is a browser-return parameter, not proof of payment. Always verify Authority
        // and the exact stored order amount against Zarinpal before changing order/payment state.
        if ($status !== 'OK') logApp('Zarinpal callback returned non-OK status for '.$payment['order_number'].'; verifying server-side.');

        try {
            $result=PaymentService::verifyZarinpalPayment($authority,(int)$payment['amount_toman']);
        } catch (Throwable $e) {
            $reviewed=self::flagManualReview($payment, 'verification_error', 'پاسخ تأیید درگاه دریافت نشد؛ سفارش و موجودی تا تطبیق تراکنش محفوظ بماند.', substr($e->getMessage(),0,480));
            if (!$reviewed) { flash('success','این سفارش هم‌زمان پرداخت‌شده ثبت شده است.'); redirect('/account'); }
            logApp('Payment verification transport error: '.$e->getMessage());
            flash('error','تأیید بانکی فعلاً در دسترس نیست. سفارش و موجودی برای بررسی پشتیبانی نگه داشته شد؛ دوباره پرداخت نکنید.'); redirect('/account');
        }

        $code=(int)($result['data']['code']??0);
        $ref=(string)($result['data']['ref_id']??'');
        if (!in_array($code,[100,101],true)) {
            $verifyErrorCode=(int)($result['errors']['code']??$result['data']['code']??0);
            $gatewayMessage=substr((string)($result['errors']['message']??$result['data']['message']??'عدم تأیید درگاه'),0,480);
            if ($verifyErrorCode===-51) {
                // Zarinpal's explicit not-paid response is definitive; inventory can be released.
                try {
                    $failed=self::finalizeFailedPayment($payment,$gatewayMessage);
                    if (!$failed) { flash('success','این سفارش هم‌زمان توسط درخواست دیگری پرداخت‌شده ثبت شده است.'); redirect('/account'); }
                } catch (Throwable $e) { logApp('Payment failure update failed: '.$e->getMessage()); }
                flash('error','درگاه پرداخت را ناموفق اعلام کرد. اگر با این حال وجهی از حساب شما کم شده، با پشتیبانی تماس بگیرید.'); redirect('/account');
            }

            // Any other Verify rejection (especially amount mismatch) is treated as uncertain.
            // Preserve inventory and coupon reservation until the merchant reconciles it in the gateway panel.
            $reviewed=self::flagManualReview($payment,'verification_error','پاسخ Verify برای تعیین قطعی وضعیت پرداخت کافی نبود (کد '.$verifyErrorCode.')؛ موجودی و سهمیه تخفیف آزاد نشدند.', $gatewayMessage);
            if (!$reviewed) { flash('success','این سفارش هم‌زمان پرداخت‌شده ثبت شده است.'); redirect('/account'); }
            logApp('Payment verification returned non-definitive code '.$verifyErrorCode.' for '.$payment['order_number']);
            flash('info','وضعیت پرداخت از پاسخ درگاه قطعی نشد؛ سفارش و موجودی برای بررسی مدیر حفظ شدند. اگر وجهی از حساب شما کم شده، دوباره پرداخت نکنید.'); redirect('/account');
        }

        try {
            $outcome=self::finalizeVerifiedPayment($payment,$ref,$code);
            if ($outcome['already_paid']) { flash('success','این سفارش قبلاً پرداخت شده است.'); redirect('/account'); }
            $_SESSION['last_order_number']=$outcome['order_number'];
            if ($outcome['manual_review']) flash('info','پرداخت تأیید شد. سفارش برای بررسی موجودی یا اطلاعات تکمیلی به مدیر فروشگاه ارجاع شد.');
            else flash('success','پرداخت با موفقیت تأیید شد. شماره سفارش: '.$outcome['order_number']);
            redirect('/account');
        } catch (Throwable $e) {
            logApp('Payment finalization failed: '.$e->getMessage());
            flash('error','پرداخت در درگاه تأیید شده، اما ثبت نهایی سفارش کامل نشد. از پرداخت مجدد خودداری کنید و با پشتیبانی تماس بگیرید.'); redirect('/account');
        }
    }

    /** Admin-only retry for an uncertain payment. Only a positive provider verification can mark it paid. */
    public static function retryVerificationFromAdmin(): void {
        requirePost();
        requireAdmin();
        if (!consumeRequestRateLimit('admin-payment-verify',5,900)) {
            flash('error','تعداد درخواست‌های بررسی پرداخت زیاد است. ۱۵ دقیقه دیگر دوباره تلاش کنید.');
            redirect('/admin/orders');
        }
        $orderId=(int)($_POST['order_id']??0);
        if ($orderId<1) { flash('error','شناسه سفارش معتبر نیست.'); redirect('/admin/orders'); }
        $stmt=db()->prepare('SELECT p.*,o.id AS order_id,o.order_number,o.total_toman,o.payment_status,o.user_id,o.stock_released,o.coupon_code,o.coupon_released,o.status AS order_status FROM payments p JOIN orders o ON o.id=p.order_id WHERE o.id=? ORDER BY p.id DESC LIMIT 1');
        $stmt->execute([$orderId]); $payment=$stmt->fetch();
        if (!$payment) { flash('error','تراکنشی برای این سفارش پیدا نشد.'); redirect('/admin/orders/view?id='.$orderId); }
        if ($payment['payment_status']==='paid') { flash('success','این سفارش قبلاً پرداخت شده است.'); redirect('/admin/orders/view?id='.$orderId); }
        if ((string)$payment['provider']!=='zarinpal' || !in_array((string)$payment['status'],['initiated','verification_error','expired'],true) || (int)$payment['amount_toman']!==(int)$payment['total_toman'] || trim((string)$payment['authority'])==='') {
            flash('error','این تراکنش شرایط بررسی مجدد خودکار را ندارد. اطلاعات آن را از پنل درگاه تطبیق دهید.');
            redirect('/admin/orders/view?id='.$orderId);
        }
        try {
            $result=PaymentService::verifyZarinpalPayment((string)$payment['authority'],(int)$payment['amount_toman']);
        } catch (Throwable $e) {
            $reviewed=self::flagManualReview($payment,'verification_error','تلاش مجدد مدیر برای Verify نیز به پاسخ قطعی نرسید؛ بررسی پنل درگاه لازم است.',substr($e->getMessage(),0,480));
            if (!$reviewed) { flash('success','این سفارش هم‌زمان پرداخت‌شده ثبت شده است.'); redirect('/admin/orders/view?id='.$orderId); }
            logApp('Admin payment verification retry transport error for '.$payment['order_number'].': '.$e->getMessage());
            flash('error','ارتباط با درگاه برقرار نشد. سفارش و موجودی حفظ شدند و همچنان نیازمند بررسی دستی هستند.');
            redirect('/admin/orders/view?id='.$orderId);
        }
        $code=(int)($result['data']['code']??0);
        if (!in_array($code,[100,101],true)) {
            $message=(string)($result['errors']['message']??('پاسخ Verify با کد '.$code.' موفق نبود.'));
            $reviewed=self::flagManualReview($payment,'verification_error','Verify مجدد از پنل مدیریت موفقیت پرداخت را تأیید نکرد؛ مدیر باید تراکنش را در پنل زرین‌پال تطبیق دهد.',substr($message,0,480));
            if (!$reviewed) { flash('success','این سفارش هم‌زمان پرداخت‌شده ثبت شده است.'); redirect('/admin/orders/view?id='.$orderId); }
            flash('info','زرین‌پال پرداخت را با پاسخ موفق تأیید نکرد. موجودی آزاد نشده و سفارش برای بررسی دستی باقی ماند.');
            redirect('/admin/orders/view?id='.$orderId);
        }
        try {
            $outcome=self::finalizeVerifiedPayment($payment,(string)($result['data']['ref_id']??''),$code);
            if ($outcome['already_paid']) flash('success','این سفارش هم‌زمان توسط درخواست دیگری پرداخت‌شده ثبت شده است.');
            elseif ($outcome['manual_review']) flash('info','پرداخت از سمت زرین‌پال تأیید شد؛ سفارش برای بررسی موجودی یا اطلاعات تکمیلی در وضعیت بررسی مدیر باقی ماند.');
            else flash('success','پرداخت با موفقیت از سمت زرین‌پال تأیید شد و سفارش آماده‌سازی است.');
        } catch (Throwable $e) {
            logApp('Admin payment verification finalization failed for '.$payment['order_number'].': '.$e->getMessage());
            flash('error','درگاه پرداخت را تأیید کرد، اما ثبت نهایی انجام نشد. سفارش را در پنل درگاه تطبیق دهید و دوباره پرداخت نکنید.');
        }
        redirect('/admin/orders/view?id='.$orderId);
    }

    private static function flagManualReview(array $payment,string $paymentStatus,string $note,?string $gatewayMessage=null): bool {
        $pdo=db();
        $pdo->beginTransaction();
        try {
            $lock=$pdo->prepare('SELECT payment_status FROM orders WHERE id=? FOR UPDATE');
            $lock->execute([$payment['order_id']]);
            $currentStatus=$lock->fetchColumn();
            if ($currentStatus==='paid') { $pdo->commit(); return false; }
            $pdo->prepare('UPDATE payments SET status=?,gateway_message=?,updated_at=NOW() WHERE id=?')
                ->execute([$paymentStatus,$gatewayMessage??$note,$payment['id']]);
            $pdo->prepare("UPDATE orders SET status='manual_review',admin_note=CONCAT(COALESCE(admin_note,''), ?),updated_at=NOW() WHERE id=? AND payment_status<>'paid'")
                ->execute(["\n".$note,$payment['order_id']]);
            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    /** Finalize a definitive unsuccessful verification under the same order lock as success. */
    private static function finalizeFailedPayment(array $payment,string $gatewayMessage): bool {
        $pdo=db();
        $pdo->beginTransaction();
        try {
            $lock=$pdo->prepare('SELECT * FROM orders WHERE id=? FOR UPDATE');
            $lock->execute([$payment['order_id']]);
            $order=$lock->fetch();
            if (!$order) throw new RuntimeException('سفارش برای ثبت نتیجه ناموفق درگاه پیدا نشد.');
            if ($order['payment_status']==='paid') { $pdo->commit(); return false; }
            if (!(int)$order['stock_released']) {
                $items=$pdo->prepare('SELECT product_id,quantity FROM order_items WHERE order_id=? AND product_id IS NOT NULL ORDER BY product_id ASC');
                $items->execute([$order['id']]);
                foreach ($items->fetchAll() as $item) {
                    $pdo->prepare('UPDATE products SET stock=stock+?,updated_at=NOW() WHERE id=?')->execute([(int)$item['quantity'],(int)$item['product_id']]);
                }
                $pdo->prepare('UPDATE orders SET stock_released=1 WHERE id=?')->execute([$order['id']]);
            }
            if (!empty($order['coupon_code']) && !(int)$order['coupon_released']) {
                $pdo->prepare('UPDATE coupons SET used_count=GREATEST(0,used_count-1) WHERE code=?')->execute([$order['coupon_code']]);
                $pdo->prepare('UPDATE orders SET coupon_released=1 WHERE id=?')->execute([$order['id']]);
            }
            $pdo->prepare("UPDATE payments SET status='failed',gateway_message=?,updated_at=NOW() WHERE id=?")
                ->execute([$gatewayMessage,$payment['id']]);
            $pdo->prepare("UPDATE orders SET payment_status='failed',status='cancelled',updated_at=NOW() WHERE id=? AND payment_status<>'paid'")
                ->execute([$order['id']]);
            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Complete a provider-confirmed payment exactly once. Stock/coupon reservations
     * released by the timeout job are restored under row locks before marking paid.
     */
    private static function finalizeVerifiedPayment(array $payment,string $ref,int $code): array {
        $pdo=db();
        $pdo->beginTransaction();
        try {
            $lock=$pdo->prepare('SELECT * FROM orders WHERE id=? FOR UPDATE');
            $lock->execute([$payment['order_id']]);
            $order=$lock->fetch();
            if (!$order) throw new RuntimeException('سفارش در زمان تأیید پیدا نشد.');
            if ($order['payment_status']==='paid') {
                $pdo->commit();
                return ['already_paid'=>true,'manual_review'=>false,'order_number'=>(string)$order['order_number']];
            }
            if ((int)$payment['amount_toman']!==(int)$order['total_toman']) throw new RuntimeException('مبلغ ذخیره‌شده پرداخت با مبلغ سفارش یکسان نیست.');

            $manualReview=($ref==='');
            if ((int)$order['stock_released']===1) {
                $items=$pdo->prepare('SELECT product_id,quantity FROM order_items WHERE order_id=? AND product_id IS NOT NULL ORDER BY product_id ASC');
                $items->execute([$order['id']]);
                $rows=$items->fetchAll();
                $restoreable=true;
                $stockRows=[];
                foreach ($rows as $item) {
                    $product=$pdo->prepare('SELECT stock FROM products WHERE id=? FOR UPDATE');
                    $product->execute([$item['product_id']]);
                    $stock=$product->fetchColumn();
                    if ($stock===false || (int)$stock < (int)$item['quantity']) { $restoreable=false; break; }
                    $stockRows[]=$item;
                }
                if ($restoreable) {
                    foreach ($stockRows as $item) $pdo->prepare('UPDATE products SET stock=stock-?,updated_at=NOW() WHERE id=?')->execute([(int)$item['quantity'],(int)$item['product_id']]);
                    $pdo->prepare('UPDATE orders SET stock_released=0 WHERE id=?')->execute([$order['id']]);
                } else {
                    $manualReview=true;
                    $pdo->prepare('UPDATE orders SET admin_note=CONCAT(COALESCE(admin_note,\'\'), ?) WHERE id=?')
                        ->execute(["\nپرداخت تأیید شده اما موجودی پس از پایان مهلت آزاد شده و اکنون کافی نیست؛ بررسی دستی لازم است.",$order['id']]);
                }
            }

            if ((int)($order['coupon_released'] ?? 0) === 1 && !empty($order['coupon_code'])) {
                $couponLock=$pdo->prepare('SELECT id FROM coupons WHERE code=? FOR UPDATE');
                $couponLock->execute([$order['coupon_code']]);
                $couponId=(int)$couponLock->fetchColumn();
                if ($couponId > 0) {
                    $pdo->prepare('UPDATE coupons SET used_count=used_count+1 WHERE id=?')->execute([$couponId]);
                    $pdo->prepare('UPDATE orders SET coupon_released=0 WHERE id=?')->execute([$order['id']]);
                } else {
                    $manualReview=true;
                    $pdo->prepare('UPDATE orders SET admin_note=CONCAT(COALESCE(admin_note,\'\'), ?) WHERE id=?')
                        ->execute(["\nکد تخفیف سفارش پس از پرداخت دیرهنگام پیدا نشد؛ بررسی دستی سهمیه تخفیف لازم است.",$order['id']]);
                }
            }
            if ($ref==='') {
                $pdo->prepare('UPDATE orders SET admin_note=CONCAT(COALESCE(admin_note,\'\'), ?) WHERE id=?')
                    ->execute(["\nدرگاه پرداخت را تأیید کرده اما شماره مرجع در پاسخ وجود ندارد؛ تطبیق دستی لازم است.",$order['id']]);
            }
            $newStatus=$manualReview?'manual_review':'processing';
            $pdo->prepare("UPDATE payments SET status='verified',reference_id=?,gateway_message=?,updated_at=NOW() WHERE id=?")
                ->execute([$ref,'Zarinpal verified code '.$code,$payment['id']]);
            $pdo->prepare("UPDATE orders SET payment_status='paid',status=?,paid_at=COALESCE(paid_at,NOW()),updated_at=NOW() WHERE id=?")
                ->execute([$newStatus,$order['id']]);
            $pdo->commit();
            $_SESSION['last_order_number']=$order['order_number'];
            return ['already_paid'=>false,'manual_review'=>$manualReview,'order_number'=>(string)$order['order_number']];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
}
