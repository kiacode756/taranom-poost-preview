<div class="admin-top"><h1>کدهای تخفیف</h1></div>
<div class="panel-card" style="margin-bottom:18px">
  <h3>ایجاد کد تخفیف</h3>
  <form method="post" action="<?=e(url('/admin/coupons/save'))?>">
    <?=csrfField()?>
    <div class="form-grid">
      <div class="field"><label for="coupon-code">کد</label><input id="coupon-code" name="code" required maxlength="60" placeholder="WELCOME10" autocomplete="off"></div>
      <div class="field"><label for="coupon-type">نوع تخفیف</label><select id="coupon-type" name="discount_type" data-coupon-type><option value="percent">درصدی</option><option value="fixed">مبلغ ثابت (تومان)</option></select></div>
      <div class="field">
        <label for="coupon-value">مقدار تخفیف</label>
        <div class="money-input-wrap">
          <input id="coupon-value" class="coupon-discount-input" name="discount_value" type="text" inputmode="decimal" data-coupon-value required autocomplete="off" aria-describedby="coupon-value-help">
          <span class="money-suffix" data-coupon-suffix>درصد</span>
        </div>
        <small id="coupon-value-help" class="help coupon-value-help" data-coupon-help>درصد تخفیف را بین ۰٫۰۱ تا ۱۰۰ وارد کنید. نمونه: ۱۰٫۵ درصد.</small>
      </div>
      <div class="field">
        <label for="coupon-min-order">حداقل مبلغ سفارش</label>
        <div class="money-input-wrap"><input id="coupon-min-order" name="min_order_toman" type="text" inputmode="numeric" data-money-input value="0"><span class="money-suffix">تومان</span></div>
      </div>
      <div class="field"><label for="coupon-max-uses">حداکثر دفعات استفاده (خالی = نامحدود)</label><input id="coupon-max-uses" name="max_uses" type="number" min="1" step="1"></div>
    </div>
    <p class="help">محدودیت استفاده هنگام ایجاد سفارش و رزرو کد بررسی می‌شود؛ صرفاً اعمال کد در سبد خرید مصرف محسوب نمی‌شود. در صورت لغو سفارش یا پرداخت ناموفق، سهمیه رزروشده آزاد می‌شود.</p>
    <button class="btn" type="submit">ایجاد کد</button>
  </form>
</div>
<?php if($coupons):?><div class="table-wrap"><table class="table"><thead><tr><th>کد</th><th>نوع</th><th>مقدار</th><th>مصرف / رزرو</th><th>وضعیت</th><th></th></tr></thead><tbody><?php foreach($coupons as $c):?><tr><td><?=e($c['code'])?></td><td><?=$c['discount_type']==='percent'?'درصدی':'مبلغ ثابت'?></td><td><?= $c['discount_type']==='percent' ? e(rtrim(rtrim(number_format((float)$c['discount_value'], 2, '.', ''), '0'), '.')).'٪' : e(money((int)$c['discount_value'])) ?></td><td><?=e($c['used_count'])?> / <?=e($c['max_uses']??'∞')?></td><td><?=$c['is_active']?'فعال':'غیرفعال'?></td><td><form method="post" action="<?=e(url('/admin/coupons/toggle'))?>"><?=csrfField()?><input type="hidden" name="id" value="<?=e($c['id'])?>"><button class="text-link">تغییر وضعیت</button></form></td></tr><?php endforeach;?></tbody></table></div><?php endif;?>
