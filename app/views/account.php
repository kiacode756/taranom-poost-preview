<div class="page-title"><h1>حساب کاربری</h1><p>سلام <?=e($user['name'])?>؛ سفارش‌های ثبت‌شده شما.</p></div>
<div class="two-col">
  <section class="panel-card">
    <h3>اطلاعات حساب</h3>
    <p>نام: <b><?=e($user['name'])?></b></p>
    <p>ایمیل: <b dir="ltr"><?=e($user['email'] ?? '')?></b></p>
    <p class="muted small">شماره تماس هنگام ثبت هر سفارش دریافت می‌شود.</p>
    <a class="btn btn-outline btn-sm" href="<?=e(url('/wishlist'))?>">مشاهده علاقه‌مندی‌ها</a>
    <form method="post" action="<?=e(url('/logout'))?>" style="margin-top:12px"><?=csrfField()?><button class="btn btn-danger btn-sm">خروج از حساب</button></form>
  </section>
  <section class="panel-card">
    <h3>تغییر رمز عبور</h3>
    <form method="post" action="<?=e(url('/account/password'))?>">
      <?=csrfField()?>
      <div class="field"><label for="current-password">رمز فعلی</label><input id="current-password" type="password" name="current_password" autocomplete="current-password" required></div>
      <div class="field"><label for="new-password">رمز جدید (حداقل ۱۲ کاراکتر)</label><input id="new-password" type="password" name="new_password" autocomplete="new-password" minlength="12" maxlength="72" required></div>
      <div class="field"><label for="new-password-confirm">تکرار رمز جدید</label><input id="new-password-confirm" type="password" name="new_password_confirmation" autocomplete="new-password" minlength="12" maxlength="72" required></div>
      <button class="btn btn-outline btn-sm" type="submit">ذخیره رمز جدید</button>
    </form>
  </section>
</div>
<section class="section"><div class="section-head"><h2>سفارش‌های من</h2></div><?php if($orders):?><div class="table-wrap"><table class="table"><thead><tr><th>شماره سفارش</th><th>تاریخ</th><th>مبلغ</th><th>وضعیت سفارش</th><th>پرداخت</th><th>کد رهگیری</th></tr></thead><tbody><?php foreach($orders as $o):?><tr><td><?=e($o['order_number'])?></td><td><?=e($o['created_at'])?></td><td><?=money($o['total_toman'])?></td><td><span class="status"><?=e(orderStatusLabel($o['status']))?></span></td><td><?=e(orderPaymentLabel($o['payment_status']))?></td><td><?=e($o['tracking_code']?:'—')?></td></tr><?php endforeach;?></tbody></table></div><?php else:?><div class="empty">هنوز سفارشی ثبت نکرده‌اید.</div><?php endif;?></section>
