<div class="page-title"><h1>تسویه حساب</h1><p>اطلاعات ارسال سفارش را کامل کنید.</p></div>
<div class="cart-layout"><form class="form-card" method="post" action="<?=e(url('/checkout'))?>"><?=csrfField()?>
<h3 style="margin-top:0">اطلاعات گیرنده</h3><?php if(!empty($localPaymentTestMode)): ?><div class="alert info">حالت تست محلی فعال است؛ سفارش فقط در دیتابیس آزمایشی ثبت می‌شود و هیچ پرداخت واقعی انجام نمی‌شود.</div><?php endif; ?><p class="help">این سفارش با حساب <b dir="ltr"><?=e($user['email'] ?? '')?></b> ثبت می‌شود. نام گیرنده از اطلاعات حساب شما پر شده و قابل ویرایش است.</p><div class="form-grid"><div class="field"><label>نام و نام خانوادگی</label><input name="recipient_name" value="<?=e($user['name'] ?? '')?>" autocomplete="name" maxlength="160" required></div><div class="field"><label>شماره موبایل</label><input name="phone" value="<?=e($user['phone'])?>" required></div><div class="field"><label>استان</label><input name="province" required></div><div class="field"><label>شهر</label><input name="city" required></div><div class="field"><label>کد پستی ۱۰ رقمی</label><input name="postal_code" inputmode="numeric" maxlength="10" required></div></div><div class="field"><label>نشانی کامل</label><textarea name="address" required placeholder="خیابان، کوچه، پلاک، واحد"></textarea></div>
<h3>روش ارسال</h3><div class="field"><label><input type="radio" name="shipping_method" value="post" checked> <span data-shipping-option-text="post">پست (<?= $shippingPostFee===0 ? 'رایگان' : money($shippingPostFee) ?>)</span></label><label style="margin-top:8px"><input type="radio" name="shipping_method" value="tipax"> <span data-shipping-option-text="tipax">تیپاکس (<?= $shippingTipaxFee===0 ? 'رایگان' : money($shippingTipaxFee) ?>)</span></label></div>
<div class="field"><label>توضیحات سفارش (اختیاری)</label><textarea name="customer_note" rows="3"></textarea></div><?php if(!empty($localPaymentTestMode)): ?><button class="btn" type="submit">ثبت سفارش آزمایشی</button><p class="help">پس از ثبت، صفحه شبیه‌ساز محلی باز می‌شود. انتخاب نتیجه موفق یا ناموفق هیچ تراکنش بانکی ایجاد نمی‌کند.</p><?php elseif(!empty($checkoutPaymentAvailable)): ?><button class="btn" type="submit">ثبت سفارش و پرداخت آنلاین</button><p class="help">پس از ثبت سفارش، مبلغ بر اساس اطلاعات نهایی سرور محاسبه و شما به درگاه پرداخت منتقل می‌شوید. سفارش تنها پس از تأیید سمت سرور درگاه، پرداخت‌شده محسوب می‌شود.</p><?php else: ?><button class="btn" type="button" disabled>پرداخت آنلاین هنوز فعال نشده است</button><p class="help">ثبت سفارش پس از آماده‌سازی و فعال‌سازی درگاه پرداخت در مرحله نهایی لانچ امکان‌پذیر خواهد بود.</p><?php endif; ?>
</form><aside class="summary" id="checkout-order-summary" aria-live="polite"
 data-checkout-summary
 data-subtotal="<?=e($subtotal)?>"
 data-discount="<?=e($discount)?>"
 data-post-fee="<?=e($postFee)?>"
 data-tipax-fee="<?=e($tipaxFee)?>"
 data-free-over="<?=e($freeOver)?>">
<h3>خلاصه سفارش</h3><?php foreach($items as $item):?><div class="summary-line"><span><?=e($item['product']['name'])?> × <?=e($item['quantity'])?></span><b><?=money($item['line_total'])?></b></div><?php endforeach;?>
<div class="summary-line"><span>جمع محصولات</span><b><?=money($subtotal)?></b></div>
<?php if($discount):?><div class="summary-line"><span>تخفیف</span><b>- <?=money($discount)?></b></div><?php endif;?>
<div class="summary-line"><span>روش ارسال</span><b id="checkout-shipping-method">پست</b></div>
<div class="summary-line"><span>هزینه ارسال</span><b id="checkout-shipping-fee"><?= $shippingPostFee===0 ? 'رایگان' : money($shippingPostFee) ?></b></div>
<div class="summary-total"><span>مبلغ نهایی</span><strong id="checkout-grand-total"><?=money(max(0,$subtotal-$discount+$shippingPostFee))?></strong></div>
<?php if($freeOver>0 && !$freeShippingEligible):?><p class="help">با خرید <?=money($freeOver)?> پس از تخفیف، ارسال رایگان می‌شود.</p><?php elseif($freeShippingEligible):?><p class="help">سفارش شما مشمول ارسال رایگان است.</p><?php endif;?>
</aside></div>
