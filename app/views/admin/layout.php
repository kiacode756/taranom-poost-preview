<?php
$flash = pullFlash();
$user = currentUser();
$palette = storePalette();

$adminPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$appBasePath = (string)(parse_url((string)config('app_url', ''), PHP_URL_PATH) ?? '');
if ($appBasePath !== '' && $appBasePath !== '/' && str_starts_with($adminPath, $appBasePath)) {
    $adminPath = substr($adminPath, strlen($appBasePath));
}
$adminPath = '/' . trim($adminPath, '/');
if ($adminPath === '//') $adminPath = '/';

$adminNav = [
    ['/admin', 'layout-dashboard', 'نمای کلی'],
    ['/admin/products', 'package', 'محصولات'],
    ['/admin/categories', 'tags', 'دسته‌بندی و برند'],
    ['/admin/slides', 'image', 'اسلایدهای صفحه اصلی'],
    ['/admin/orders', 'clipboard-list', 'سفارش‌ها'],
    ['/admin/customers', 'users', 'مشتریان'],
    ['/admin/coupons', 'tag', 'کدهای تخفیف'],
    ['/admin/reviews', 'star', 'دیدگاه‌ها'],
    ['/admin/messages', 'message-square', 'پیام‌های تماس'],
    ['/admin/team', 'users', 'مدیران'],
    ['/admin/settings', 'settings', 'تنظیمات'],
];
?>
<!doctype html>
<html lang="fa" dir="rtl" data-admin-theme="light" data-store-palette="<?=e($palette)?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script>
(function () {
  try {
    var savedTheme = localStorage.getItem('taranom-admin-theme');
    if (savedTheme === 'dark' || savedTheme === 'light') {
      document.documentElement.setAttribute('data-admin-theme', savedTheme);
    }
  } catch (error) { /* Keep the default light theme when storage is unavailable. */ }
})();
</script>
<title><?=e($title ?? 'مدیریت')?> | ترنم پوست</title>
<link rel="stylesheet" href="<?=e(url('/assets/css/app.css?v=1.0.74-balanced-desktop-brand-banner-admin'))?>">
<script defer src="<?=e(url('/assets/js/app.js?v=1.0.33'))?>"></script>
</head>
<body class="admin-layout-body">
<div class="announcement">پنل مدیریت ترنم پوست</div>
<header class="header">
  <div class="container head-main admin-head-main">
    <a class="admin-brand" href="<?=e(url('/'))?>" aria-label="ترنم پوست، مشاهده فروشگاه">
      <?=brandMarkSvg('admin-brand-mark')?>
      <span class="admin-brand-copy">
        <strong>ترنم پوست</strong>
        <small lang="en" dir="ltr">TARANOM POOST</small>
      </span>
    </a>
    <div class="muted small">مدیریت فروشگاه</div>
    <div class="head-actions">
      <button class="theme-toggle" id="adminThemeToggle" type="button" data-theme-toggle aria-label="فعال‌سازی حالت تیره" aria-pressed="false" title="فعال‌سازی حالت تیره">
        <span data-theme-icon-light><?=uiIcon('moon')?></span>
        <span data-theme-icon-dark hidden><?=uiIcon('sun')?></span>
        <span class="theme-toggle-label" data-theme-label-light>حالت تیره</span>
        <span class="theme-toggle-label" data-theme-label-dark hidden>حالت روشن</span>
      </button>
      <a href="<?=e(url('/'))?>">مشاهده سایت</a>
      <?php if($user):?>
        <form method="post" action="<?=e(url('/logout'))?>" style="display:inline">
          <?=csrfField()?>
          <button class="btn btn-sm btn-outline" type="submit"><?=uiIcon('log-out')?>خروج</button>
        </form>
      <?php endif;?>
    </div>
  </div>
</header>
<main class="container">
  <div class="admin-shell">
    <?php if($user && $user['role']==='admin'):?>
      <aside class="admin-side" aria-label="منوی مدیریت">
        <h3>مدیریت ترنم پوست</h3>
        <?php foreach($adminNav as [$targetPath, $iconName, $label]):
          $isActive = $targetPath === '/admin'
              ? $adminPath === '/admin'
              : ($adminPath === $targetPath || str_starts_with($adminPath, $targetPath . '/'));
        ?>
          <a href="<?=e(url($targetPath))?>" class="<?= $isActive ? 'active' : '' ?>" <?= $isActive ? 'aria-current="page"' : '' ?>>
            <?=uiIcon($iconName)?><span><?=e($label)?></span>
          </a>
        <?php endforeach;?>
      </aside>
    <?php endif;?>
    <section class="admin-content">
      <?php if($flash):?><div class="alert <?=e($flash['type'])?>"><?=e($flash['message'])?></div><?php endif;?>
      <?=$content?>
    </section>
  </div>
</main>
</body>
</html>
