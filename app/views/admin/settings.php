<div class="admin-top"><h1>تنظیمات فروشگاه</h1></div>
<form class="form-card" method="post" action="<?=e(url('/admin/settings'))?>">
  <?=csrfField()?>

  <section class="settings-section">
    <h2 class="settings-section-title">راه‌های ارتباطی</h2>
    <div class="form-grid">
      <div class="field">
        <label for="store_phone">شماره تماس فروشگاه</label>
        <input id="store_phone" name="store_phone" value="<?=e($values['store_phone'])?>" placeholder="مثلاً 09123456789">
        <small class="help">برای فعال بودن دکمه تماس، شماره کامل و بدون ستاره وارد کنید.</small>
      </div>
      <div class="field">
        <label for="store_instagram">شناسه یا آدرس اینستاگرام</label>
        <input id="store_instagram" name="store_instagram" value="<?=e($values['store_instagram'])?>" placeholder="مثلاً taranom_poost یا پیوند پروفایل">
        <small class="help">می‌توانید فقط شناسه را وارد کنید؛ لینک پروفایل به‌صورت خودکار ساخته می‌شود.</small>
      </div>
      <div class="field">
        <label for="store_bale">شناسه یا پیوند بله</label>
        <input id="store_bale" name="store_bale" value="<?=e($values['store_bale'])?>" placeholder="مثلاً taranom_poost یا https://ble.ir/...">
        <small class="help">اگر خالی باشد، آیکون بله در فوتر نمایش داده نمی‌شود.</small>
      </div>
      <div class="field">
        <label for="contact_email">ایمیل تماس</label>
        <input id="contact_email" type="email" name="contact_email" value="<?=e($values['contact_email'])?>">
      </div>
    </div>
  </section>

  <section class="settings-section">
    <h2 class="settings-section-title">بخش «درباره ما» و فروشگاه حضوری</h2>
    <p class="muted small settings-section-help">متن معرفی در صفحه «درباره ما» و به‌صورت خلاصه در فوتر نمایش داده می‌شود؛ آدرس، ساعات مراجعه و لینک نقشه فقط در صفحه اصلی «درباره ما» قرار می‌گیرند.</p>
    <div class="field">
      <label for="about_text">متن معرفی فروشگاه</label>
      <textarea id="about_text" name="about_text" rows="5" maxlength="4000" placeholder="متن معرفی ترنم پوست را وارد کنید..."><?=e($values['about_text'])?></textarea>
      <small class="help">این متن کاملاً قابل ویرایش است. برای ایجاد پاراگراف جدید، Enter بزنید.</small>
    </div>
    <div class="form-grid">
      <div class="field">
        <label for="store_address">آدرس فروشگاه حضوری</label>
        <textarea id="store_address" name="store_address" rows="3" maxlength="800" placeholder="استان، شهر، خیابان، کوچه، پلاک و واحد..."><?=e($values['store_address'])?></textarea>
        <small class="help">آدرس کامل را وارد کنید؛ این اطلاعات در بدنه صفحه «درباره ما» و پایین متن معرفی نمایش داده می‌شود.</small>
      </div>
      <div class="field">
        <label for="store_hours">ساعات مراجعه حضوری</label>
        <textarea id="store_hours" name="store_hours" rows="3" maxlength="240" placeholder="مثلاً شنبه تا پنجشنبه، ۹ تا ۱۸"><?=e($values['store_hours'])?></textarea>
        <small class="help">اختیاری است؛ در صفحه «درباره ما» و فقط در صورت تکمیل نمایش داده می‌شود.</small>
      </div>
      <div class="field settings-map-field">
        <label for="store_map_url">لینک موقعیت فروشگاه روی نقشه</label>
        <input id="store_map_url" type="url" name="store_map_url" value="<?=e($values['store_map_url'])?>" maxlength="500" placeholder="https://maps.app.goo.gl/...">
        <small class="help">لینک اشتراک‌گذاری مکان از Google Maps، نشان یا بلد را وارد کنید. پیوند مشاهده مسیر فقط در صفحه «درباره ما» و با لینک معتبر نمایش داده می‌شود.</small>
      </div>
    </div>
  </section>

  <section class="settings-section">
    <h2 class="settings-section-title">هزینه‌های ارسال</h2>
    <div class="form-grid">
      <div class="field">
        <label for="post_fee_toman">هزینه پست</label>
        <div class="money-input-wrap"><input id="post_fee_toman" type="text" inputmode="numeric" data-money-input name="post_fee_toman" value="<?=e(formatIntegerInput($values['post_fee_toman']))?>"><span class="money-suffix">تومان</span></div>
      </div>
      <div class="field">
        <label for="tipax_fee_toman">هزینه تیپاکس</label>
        <div class="money-input-wrap"><input id="tipax_fee_toman" type="text" inputmode="numeric" data-money-input name="tipax_fee_toman" value="<?=e(formatIntegerInput($values['tipax_fee_toman']))?>"><span class="money-suffix">تومان</span></div>
      </div>
      <div class="field">
        <label for="free_over_toman">ارسال رایگان برای سفارش بالاتر از (صفر = غیرفعال)</label>
        <div class="money-input-wrap"><input id="free_over_toman" type="text" inputmode="numeric" data-money-input name="free_over_toman" value="<?=e(formatIntegerInput($values['free_over_toman']))?>"><span class="money-suffix">تومان</span></div>
      </div>
    </div>
  </section>

  <fieldset class="palette-field">
    <legend>پالت رنگی سایت</legend>
    <p class="help">انتخاب رنگ روی فروشگاه و پنل مدیریت اعمال می‌شود؛ حالت روشن/تیره پنل مستقل باقی می‌ماند.</p>
    <div class="palette-choice-grid">
      <label class="palette-choice"><input type="radio" name="store_palette" value="green" <?=$values['store_palette']==='green'?'checked':''?>><span class="palette-swatch"><i style="background:#5b7354"></i><i style="background:#e7ebdf"></i><i style="background:#f7f5ef"></i></span><strong>سبز زیتونی</strong><small>پالت فعلی</small></label>
      <label class="palette-choice"><input type="radio" name="store_palette" value="blue" <?=$values['store_palette']==='blue'?'checked':''?>><span class="palette-swatch"><i style="background:#477fa8"></i><i style="background:#e5eef6"></i><i style="background:#f4f8fb"></i></span><strong>آبی آرام</strong><small>آبی و شیری</small></label>
      <label class="palette-choice"><input type="radio" name="store_palette" value="burgundy" <?=$values['store_palette']==='burgundy'?'checked':''?>><span class="palette-swatch"><i style="background:#873b50"></i><i style="background:#f0e4e8"></i><i style="background:#faf5f4"></i></span><strong>زرشکی لوکس</strong><small>زرشکی و کرم</small></label>
    </div>
  </fieldset>
  <button class="btn" type="submit">ذخیره تنظیمات</button>
</form>
<div class="panel-card" style="margin-top:18px"><h3>تنظیمات سرویس‌های خارجی</h3><p class="small muted">کلیدهای درگاه و پیامک را در فایل config/config.php روی هاست وارد کنید. این مقادیر در پنل عمومی نمایش داده نمی‌شوند.</p><p>درگاه پرداخت: <b><?=e(config('payment.driver','disabled'))?></b></p><p>سرویس پیامک: <b><?=e(config('sms.driver','disabled'))?></b></p></div>
