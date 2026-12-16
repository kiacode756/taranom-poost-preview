<section class="section panel-card" style="max-width:760px;margin:28px auto">
  <div class="page-title" style="margin-bottom:18px">
    <h1>شبیه‌ساز پرداخت محلی</h1>
    <p>این صفحه فقط برای آزمایش فروشگاه روی همین کامپیوتر است.</p>
  </div>
  <div class="alert info" role="note">
    حالت آزمایشی فعال است. این صفحه به هیچ بانک یا درگاهی متصل نیست و با انتخاب هر گزینه هیچ پولی از حسابی کسر نمی‌شود.
  </div>
  <div class="summary" style="max-width:520px;margin:18px auto">
    <div class="summary-line"><span>شماره سفارش</span><b dir="ltr"><?=e($order['order_number'])?></b></div>
    <div class="summary-line"><span>مبلغ آزمایشی</span><b><?=money($order['total_toman'])?></b></div>
    <div class="summary-line"><span>وضعیت سفارش</span><b><?=e(orderStatusLabel($order['status']))?></b></div>
    <div class="summary-line"><span>وضعیت پرداخت</span><b><?=e(orderPaymentLabel($order['payment_status']))?></b></div>
  </div>
  <?php if($canSimulate): ?>
    <p class="help" style="text-align:center">برای بررسی هر دو مسیر، دو سفارش جداگانه بساز: یک‌بار نتیجه ناموفق و بار دیگر نتیجه موفق را انتخاب کن.</p>
    <div class="two-col" style="margin-top:20px">
      <form method="post" action="<?=e(url('/dev/payment-test/finish'))?>" onsubmit="return confirm('نتیجه موفق فقط در دیتابیس محلی ثبت می‌شود و هیچ پرداخت واقعی انجام نمی‌شود. ادامه می‌دهید؟')">
        <?=csrfField()?>
        <input type="hidden" name="order_number" value="<?=e($order['order_number'])?>">
        <input type="hidden" name="outcome" value="success">
        <button class="btn" type="submit" style="width:100%">شبیه‌سازی پرداخت موفق</button>
        <p class="help">سفارش پرداخت‌شده می‌شود و موجودی رزروشده باقی می‌ماند.</p>
      </form>
      <form method="post" action="<?=e(url('/dev/payment-test/finish'))?>" onsubmit="return confirm('نتیجه ناموفق فقط در دیتابیس محلی ثبت می‌شود؛ سفارش لغو و موجودی آزاد می‌شود. ادامه می‌دهید؟')">
        <?=csrfField()?>
        <input type="hidden" name="order_number" value="<?=e($order['order_number'])?>">
        <input type="hidden" name="outcome" value="failure">
        <button class="btn btn-danger" type="submit" style="width:100%">شبیه‌سازی پرداخت ناموفق</button>
        <p class="help">سفارش لغو می‌شود و موجودی و سهمیه کد تخفیف آزاد می‌شوند.</p>
      </form>
    </div>
  <?php else: ?>
    <div class="alert success">این سفارش قبلاً تعیین تکلیف شده و امکان شبیه‌سازی دوباره ندارد.</div>
    <?php if($order['payment_record_status']==='verified'): ?><p>نتیجه ثبت‌شده: پرداخت آزمایشی موفق. هیچ پولی جابه‌جا نشده است.</p><?php elseif($order['payment_record_status']==='failed'): ?><p>نتیجه ثبت‌شده: پرداخت آزمایشی ناموفق و آزادسازی رزروها.</p><?php endif; ?>
  <?php endif; ?>
  <div style="text-align:center;margin-top:22px"><a class="btn btn-outline" href="<?=e(url('/account'))?>">بازگشت به حساب کاربری</a></div>
</section>
