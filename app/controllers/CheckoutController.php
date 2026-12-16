<?php
declare(strict_types=1);

final class CheckoutStockException extends RuntimeException {}

final class CheckoutController {
    public static function page(): void {
        $user=requireCustomer(); $items=cartItems();
        if (!$items) { flash('info','سبد خرید شما خالی است.'); redirect('/shop'); }
        foreach ($items as $item) {
            $stock = max(0, (int)$item['product']['stock']);
            if ($stock < (int)$item['quantity']) {
                $_SESSION['cart_stock_validation_failed'] = true;
                flash('error', 'موجودی محصول «' . $item['product']['name'] . '» کافی نیست. تعداد درخواستی: ' . (int)$item['quantity'] . '، موجودی فعلی: ' . $stock . '. سبد خرید را اصلاح کنید.');
                redirect('/cart');
            }
        }
        $subtotal=cartSubtotal($items); $couponCode=(string)($_SESSION['coupon']??'');
        $discount=$couponCode!==''?StoreController::couponDiscount($couponCode,$subtotal):0;
        $postFee=max(0,(int)setting('post_fee_toman',config('shipping.post_fee_toman',65000)));
        $tipaxFee=max(0,(int)setting('tipax_fee_toman',config('shipping.tipax_fee_toman',95000)));
        $freeOver=max(0,(int)setting('free_over_toman',config('shipping.free_over_toman',0)));
        $discountedSubtotal=max(0,$subtotal-$discount);
        $freeShippingEligible=$freeOver>0 && $discountedSubtotal >= $freeOver;
        $shippingPostFee=$freeShippingEligible?0:$postFee;
        $shippingTipaxFee=$freeShippingEligible?0:$tipaxFee;
        $paymentDriver=(string)config('payment.driver','disabled');
        $localPaymentTestMode=LocalPaymentTestController::enabled();
        $checkoutPaymentAvailable=$localPaymentTestMode
            || ($paymentDriver==='zarinpal' && trim((string)config('payment.zarinpal_merchant_id',''))!=='');
        render('checkout',[
            'title'=>'تسویه حساب','user'=>$user,'items'=>$items,'subtotal'=>$subtotal,'discount'=>$discount,
            'postFee'=>$postFee,'tipaxFee'=>$tipaxFee,'freeOver'=>$freeOver,
            'shippingPostFee'=>$shippingPostFee,'shippingTipaxFee'=>$shippingTipaxFee,
            'freeShippingEligible'=>$freeShippingEligible,
            'localPaymentTestMode'=>$localPaymentTestMode,
            'checkoutPaymentAvailable'=>$checkoutPaymentAvailable,
        ]);
    }

    public static function submit(): void {
        requirePost();
        if (!consumeRequestRateLimit('checkout-submit', 8, 900)) {
            flash('error','تعداد درخواست‌های ثبت سفارش زیاد است. ۱۵ دقیقه دیگر دوباره تلاش کنید.');
            redirect('/checkout');
        }
        $user=requireCustomer(); $items=cartItems();
        if (!$items) { flash('error','سبد خرید خالی است.'); redirect('/shop'); }
        $name=postString('recipient_name',160); $phone=normalizePhone(postString('phone',30));
        $province=postString('province',100); $city=postString('city',100); $postal=digitsEn(postString('postal_code',20)); $address=postString('address',1500);
        $shipping=postString('shipping_method',20); $note=postString('customer_note',1000);
        if ($name===''||!preg_match('/^09\d{9}$/',$phone)||$province===''||$city===''||!preg_match('/^\d{10}$/',$postal)||$address===''||!in_array($shipping,['post','tipax'],true)) {
            flash('error','اطلاعات گیرنده، شماره موبایل، نشانی، کد پستی و روش ارسال را بررسی کنید.'); redirect('/checkout');
        }
        $paymentDriver=(string)config('payment.driver','disabled');
        if ($paymentDriver==='local_test') {
            if (!LocalPaymentTestController::enabled()) {
                flash('error','شبیه‌ساز پرداخت فقط در محیط توسعه و روی دامنه محلی قابل استفاده است.');
                redirect('/checkout');
            }
        } elseif ($paymentDriver!=='zarinpal' || trim((string)config('payment.zarinpal_merchant_id',''))==='') {
            flash('error','درگاه پرداخت هنوز فعال نشده یا شناسه پذیرنده تنظیم نشده است. سفارش ثبت نشد.');
            redirect('/checkout');
        }
        $couponCode=(string)($_SESSION['coupon']??''); $discount=0; $subtotal=0;
        $pdo=db();
        try {
            $pdo->beginTransaction();
            // Lock products in a deterministic order, then recalculate current price/discount
            // from the locked database rows. Never trust a stale pre-transaction cart snapshot.
            usort($items, static fn(array $a,array $b): int => (int)$a['product']['id'] <=> (int)$b['product']['id']);
            $productLock=$pdo->prepare('SELECT id,name,sku,stock,is_active,price_toman,sale_price_toman,sale_expires_at FROM products WHERE id=? FOR UPDATE');
            foreach ($items as $index => $item) {
                $productLock->execute([(int)$item['product']['id']]);
                $row=$productLock->fetch(PDO::FETCH_ASSOC);
                if (!$row || (int)$row['is_active'] !== 1 || (int)$row['stock'] < (int)$item['quantity']) {
                    $available = $row ? max(0, (int)$row['stock']) : 0;
                    throw new CheckoutStockException('موجودی محصول «' . $item['product']['name'] . '» هنگام ثبت سفارش کافی نیست. تعداد درخواستی: ' . (int)$item['quantity'] . '، موجودی فعلی: ' . $available . '. سبد خرید را اصلاح کنید.');
                }
                $unitPrice=productPrice($row);
                if ($unitPrice<1) throw new RuntimeException('قیمت محصول «'.$row['name'].'» معتبر نیست.');
                $items[$index]['product']=$row;
                $items[$index]['unit_price']=$unitPrice;
                $items[$index]['line_total']=$unitPrice*(int)$item['quantity'];
            }
            $subtotal=cartSubtotal($items);
            if ($subtotal<1) throw new RuntimeException('مبلغ محصولات سبد خرید معتبر نیست.');
            if ($couponCode!=='') {
                $couponLock=$pdo->prepare("SELECT * FROM coupons WHERE code=? AND is_active=1 AND (starts_at IS NULL OR starts_at<=NOW()) AND (expires_at IS NULL OR expires_at>=NOW()) FOR UPDATE");
                $couponLock->execute([$couponCode]); $coupon=$couponLock->fetch();
                if (!$coupon || $subtotal < (int)$coupon['min_order_toman'] || ($coupon['max_uses']!==null && (int)$coupon['used_count'] >= (int)$coupon['max_uses'])) throw new RuntimeException('کد تخفیف دیگر معتبر نیست؛ آن را از سبد خرید حذف یا دوباره بررسی کنید.');
                $discount=calculateCouponDiscount($coupon, $subtotal);
                $pdo->prepare('UPDATE coupons SET used_count=used_count+1 WHERE id=?')->execute([$coupon['id']]);
            }
            $postFee=(int)setting('post_fee_toman',config('shipping.post_fee_toman',65000)); $tipaxFee=(int)setting('tipax_fee_toman',config('shipping.tipax_fee_toman',95000));
            $freeOver=(int)setting('free_over_toman',config('shipping.free_over_toman',0));
            $shippingFee=($freeOver>0&&$subtotal-$discount >= $freeOver)?0:($shipping==='post'?$postFee:$tipaxFee);
            $total=max(0,$subtotal-$discount+$shippingFee);
            if ($total < 1000) throw new RuntimeException('مبلغ نهایی سفارش باید حداقل ۱۰۰۰ تومان باشد.');
            $number='TP'.date('ymd').strtoupper(bin2hex(random_bytes(4)));
            $customerEmail = normalizeEmail((string)$user['email']);
            if (!filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('ایمیل حساب کاربری معتبر نیست. از حساب خارج شوید و دوباره وارد شوید.');
            $stmt=$pdo->prepare("INSERT INTO orders (order_number,user_id,customer_email,customer_name,phone,province,city,postal_code,address,shipping_method,shipping_fee_toman,subtotal_toman,discount_toman,total_toman,coupon_code,status,payment_status,customer_note) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, 'pending_payment','unpaid',?)");
            $stmt->execute([$number,$user['id'],$customerEmail,$name,$phone,$province,$city,$postal,$address,$shipping,$shippingFee,$subtotal,$discount,$total,$couponCode?:null,$note]);
            $orderId=(int)$pdo->lastInsertId();
            $itemInsert=$pdo->prepare('INSERT INTO order_items (order_id,product_id,product_name,sku,unit_price_toman,quantity,line_total_toman) VALUES (?,?,?,?,?,?,?)');
            $stockUpdate=$pdo->prepare('UPDATE products SET stock=stock-?,updated_at=NOW() WHERE id=? AND stock>=?');
            foreach ($items as $item) {
                $p=$item['product'];
                $itemInsert->execute([$orderId,$p['id'],$p['name'],$p['sku'],$item['unit_price'],$item['quantity'],$item['line_total']]);
                $stockUpdate->execute([$item['quantity'],$p['id'],$item['quantity']]);
                if ($stockUpdate->rowCount()!==1) throw new RuntimeException('موجودی محصول تغییر کرده است.');
            }
            if ($paymentDriver==='local_test') {
                $pdo->prepare("INSERT INTO payments (order_id,provider,authority,amount_toman,status,gateway_message) VALUES (?, 'local_test', NULL, ?, 'initiated', ?)")
                    ->execute([$orderId,$total,'LOCAL TEST ONLY: no payment request was sent to any provider.']);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($e instanceof CheckoutStockException) $_SESSION['cart_stock_validation_failed'] = true;
            flash('error', $e->getMessage());
            redirect($e instanceof CheckoutStockException ? '/cart' : '/checkout');
        }
        if ($paymentDriver==='local_test') {
            CustomerCartService::clearForUser((int)$user['id']);
            unset($_SESSION['cart'],$_SESSION['coupon']);
            redirect('/dev/payment-test?order='.rawurlencode($number));
        }

        try {
            $payment=PaymentService::createZarinpalPayment(['order_number'=>$number,'total_toman'=>$total,'phone'=>$phone]);
            $stmt=$pdo->prepare("INSERT INTO payments (order_id,provider,authority,amount_toman,status) VALUES (?, 'zarinpal', ?, ?, 'initiated')");
            $stmt->execute([$orderId,$payment['authority'],$total]);
            CustomerCartService::clearForUser((int)$user['id']);
            unset($_SESSION['cart'],$_SESSION['coupon']);
            redirect($payment['redirect_url']);
        } catch (Throwable $e) {
            self::releaseStock($orderId);
            self::releaseCouponReservation($orderId);
            $pdo->prepare("UPDATE orders SET status='cancelled',payment_status='failed',updated_at=NOW() WHERE id=?")->execute([$orderId]);
            logApp('Payment start failed for '.$number.': '.$e->getMessage());
            flash('error','درگاه پرداخت هنوز فعال نیست یا ارتباط با آن برقرار نشد. سفارش ایجاد نشد؛ تنظیمات درگاه را بررسی کنید.'); redirect('/checkout');
        }
    }

    public static function releaseStock(int $orderId): void {
        $pdo=db();
        $pdo->beginTransaction();
        try {
            $stmt=$pdo->prepare('SELECT stock_released FROM orders WHERE id=? FOR UPDATE'); $stmt->execute([$orderId]); $order=$stmt->fetch();
            if ($order && !(int)$order['stock_released']) {
                $items=$pdo->prepare('SELECT product_id,quantity FROM order_items WHERE order_id=? AND product_id IS NOT NULL'); $items->execute([$orderId]);
                foreach ($items->fetchAll() as $item) $pdo->prepare('UPDATE products SET stock=stock+? WHERE id=?')->execute([(int)$item['quantity'],(int)$item['product_id']]);
                $pdo->prepare('UPDATE orders SET stock_released=1 WHERE id=?')->execute([$orderId]);
            }
            $pdo->commit();
        } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
    }

    public static function releaseCouponReservation(int $orderId): void {
        $pdo=db(); $pdo->beginTransaction();
        try {
            $stmt=$pdo->prepare('SELECT coupon_code,coupon_released FROM orders WHERE id=? FOR UPDATE'); $stmt->execute([$orderId]); $order=$stmt->fetch();
            if ($order && !(int)$order['coupon_released']) {
                if (!empty($order['coupon_code'])) $pdo->prepare('UPDATE coupons SET used_count=GREATEST(0,used_count-1) WHERE code=?')->execute([$order['coupon_code']]);
                $pdo->prepare('UPDATE orders SET coupon_released=1 WHERE id=?')->execute([$orderId]);
            }
            $pdo->commit();
        } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
    }
}
