<?php $mode = in_array(($mode ?? 'login'), ['login', 'register', 'forgot', 'reset'], true) ? (string)$mode : 'login'; ?>
<div class="auth-wrap auth-wrap-wide auth-page">
  <div class="auth-brand">
    <?=brandMarkSvg('auth-brand-mark')?>
    <h1 class="auth-page-title">حساب کاربری ترنم پوست</h1>
    <p class="muted small"><?= $mode === 'register' ? 'برای ساخت حساب، اطلاعات زیر را وارد کنید.' : ($mode === 'forgot' ? 'ایمیل حساب خود را وارد کنید تا لینک بازیابی رمز برایتان ارسال شود.' : ($mode === 'reset' ? 'رمز عبور جدیدی برای حساب خود انتخاب کنید.' : 'برای مشاهده سفارش‌ها و ادامه خرید وارد حساب خود شوید.')) ?></p>
  </div>

  <nav class="auth-mode-switch" aria-label="انتخاب ورود یا ثبت‌نام">
    <a class="auth-mode-link<?= $mode === 'login' ? ' is-active' : '' ?>" href="<?=e(url('/login?mode=login'))?>"<?= $mode === 'login' ? ' aria-current="page"' : '' ?>>ورود به حساب</a>
    <a class="auth-mode-link<?= $mode === 'register' ? ' is-active' : '' ?>" href="<?=e(url('/login?mode=register'))?>"<?= $mode === 'register' ? ' aria-current="page"' : '' ?>>ساخت حساب جدید</a>
  </nav>

  <section class="form-card auth-form-card auth-single-card">
    <?php if ($mode === 'forgot'): ?>
      <h2 class="auth-form-title">بازیابی رمز عبور</h2>
      <form method="post" action="<?=e(url('/auth/password/forgot'))?>" autocomplete="on">
        <?=csrfField()?>
        <div class="field"><label for="forgot-email">ایمیل حساب کاربری</label><input id="forgot-email" type="email" name="email" autocomplete="email" inputmode="email" maxlength="190" placeholder="name@example.com" required></div>
        <button class="btn" type="submit" style="width:100%">ارسال لینک بازیابی</button>
      </form>
      <p class="auth-alt-action"><a href="<?=e(url('/login?mode=login'))?>">بازگشت به ورود</a></p>
    <?php elseif ($mode === 'reset'): ?>
      <?php if (!empty($resetTokenValid)): ?>
        <h2 class="auth-form-title">انتخاب رمز عبور جدید</h2>
        <form method="post" action="<?=e(url('/auth/password/reset'))?>" autocomplete="on">
          <?=csrfField()?>
          <input type="hidden" name="token" value="<?=e($resetToken ?? '')?>">
          <div class="field"><label for="reset-password">رمز جدید (حداقل ۱۲ کاراکتر)</label><input id="reset-password" type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" required></div>
          <div class="field"><label for="reset-password-confirm">تکرار رمز جدید</label><input id="reset-password-confirm" type="password" name="password_confirmation" autocomplete="new-password" minlength="12" maxlength="72" required></div>
          <button class="btn" type="submit" style="width:100%">ذخیره رمز جدید</button>
        </form>
      <?php else: ?>
        <div class="alert error">این لینک بازیابی نامعتبر یا منقضی شده است. دوباره درخواست بازیابی بدهید.</div>
        <p class="auth-alt-action"><a href="<?=e(url('/login?mode=forgot'))?>">درخواست لینک جدید</a></p>
      <?php endif; ?>
    <?php elseif ($mode === 'register'): ?>
      <h2 class="auth-form-title">ساخت حساب کاربری</h2>
      <form method="post" action="<?=e(url('/auth/register'))?>" autocomplete="on">
        <?=csrfField()?>
        <div class="field"><label for="register-name">نام و نام خانوادگی</label><input id="register-name" name="name" autocomplete="name" maxlength="160" required></div>
        <div class="field"><label for="register-email">ایمیل</label><input id="register-email" type="email" name="email" autocomplete="email" inputmode="email" maxlength="190" placeholder="name@example.com" required></div>
        <div class="field"><label for="register-password">رمز عبور (حداقل ۱۲ کاراکتر)</label><input id="register-password" type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" required></div>
        <div class="field"><label for="register-password-confirm">تکرار رمز عبور</label><input id="register-password-confirm" type="password" name="password_confirmation" autocomplete="new-password" minlength="12" maxlength="72" required></div>
        <button class="btn" type="submit" style="width:100%">ساخت حساب کاربری</button>
      </form>
      <p class="auth-alt-action">قبلاً حساب ساخته‌اید؟ <a href="<?=e(url('/login?mode=login'))?>">وارد حساب شوید</a></p>
    <?php else: ?>
      <h2 class="auth-form-title">ورود به حساب</h2>
      <form method="post" action="<?=e(url('/auth/login'))?>" autocomplete="on">
        <?=csrfField()?>
        <div class="field"><label for="login-email">ایمیل</label><input id="login-email" type="email" name="email" autocomplete="email" inputmode="email" maxlength="190" placeholder="name@example.com" required></div>
        <div class="field"><label for="login-password">رمز عبور</label><input id="login-password" type="password" name="password" autocomplete="current-password" required></div>
        <label class="auth-remember-row"><input type="checkbox" name="remember_me" value="1"><span>مرا به خاطر بسپار (تا ۳۰ روز)</span></label>
        <button class="btn" type="submit" style="width:100%">ورود</button>
      </form>
      <p class="auth-forgot-link"><a href="<?=e(url('/login?mode=forgot'))?>">رمز عبورم را فراموش کرده‌ام</a></p>
      <p class="auth-alt-action">حساب کاربری ندارید؟ <a href="<?=e(url('/login?mode=register'))?>">اینجا ثبت‌نام کنید</a></p>
    <?php endif; ?>
  </section>

  <p class="help auth-help">شماره موبایل در زمان ثبت سفارش برای هماهنگی ارسال دریافت می‌شود و برای ورود به حساب نیاز نیست.</p>
</div>
