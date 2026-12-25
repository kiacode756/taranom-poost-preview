<?php
$flash = pullFlash();
$user = currentUser();
$palette = storePalette();
$accountIsAdmin = $user && (($user['role'] ?? '') === 'admin');
$accountPath = !$user ? '/login' : ($accountIsAdmin ? '/admin' : '/account');
$accountLabel = !$user ? 'ورود / ثبت‌نام' : ($accountIsAdmin ? 'پنل مدیریت' : 'حساب من');
$accountIcon = $accountIsAdmin ? 'layout-dashboard' : 'user-round';
?>
<!doctype html>
<html lang="fa" dir="rtl" data-store-palette="<?=e($palette)?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?=e($title ?? 'ترنم پوست')?> | ترنم پوست</title>
<meta name="description" content="فروشگاه محصولات مراقبت از پوست و زیبایی ترنم پوست">
<link rel="icon" href="<?=e(url('/assets/img/logo.svg'))?>" type="image/svg+xml">
<link rel="stylesheet" href="<?=e(url('/assets/css/app.css?v=1.0.75-balanced-desktop-brand-layout'))?>">
<script defer src="<?=e(url('/assets/js/app.js?v=1.0.56-mobile-banner-template'))?>"></script>
</head>
<body>
<div class="announcement">زیبایی و مراقبت آگاهانه؛ سفارش‌های شما با بسته‌بندی مناسب ارسال می‌شوند.</div>
<header class="header">
  <div class="container head-main">
    <a class="store-brand" href="<?=e(url('/'))?>" aria-label="ترنم پوست، صفحه اصلی">
      <?=brandMarkSvg('store-brand-mark')?>
      <span class="store-brand-copy"><strong>ترنم پوست</strong><small lang="en" dir="ltr">TARANOM POOST</small></span>
    </a>
    <form class="search" method="get" action="<?=e(url('/shop'))?>"><input type="search" name="q" value="<?=e($_GET['q']??'')?>" placeholder="نام محصول، برند یا دسته‌بندی را جست‌وجو کنید..."><button type="submit" aria-label="جست‌وجو"><?=uiIcon('search')?></button></form>
    <div class="head-actions">
      <a class="header-account-action" href="<?=e(url($accountPath))?>"><?=uiIcon($accountIcon)?> <span><?=e($accountLabel)?></span></a>
      <a href="<?=e(url('/wishlist'))?>"><?=uiIcon('heart')?> <span>علاقه‌مندی</span></a>
      <a class="header-cart-action" href="<?=e(url('/cart'))?>"><?=uiIcon('shopping-bag')?> <span>سبد خرید</span><b><?=cartCount()?></b></a>
    </div>
  </div>
  <nav class="nav"><div class="container nav-inner">
    <a href="<?=e(url('/'))?>">خانه</a><a href="<?=e(url('/shop'))?>">فروشگاه</a>
    <?php
      try {
        $navCategoryRows=db()->query('SELECT id,name,slug,parent_id FROM categories WHERE is_active=1 ORDER BY sort_order,name')->fetchAll();
        $navCategoryTree=buildCategoryTree($navCategoryRows);
      } catch(Throwable) { $navCategoryRows=[]; $navCategoryTree=[]; }
      if($navCategoryTree){
        $directProductCounts=[];
        try {
          $countRows=db()->query('SELECT category_id,COUNT(*) AS total FROM products WHERE is_active=1 AND category_id IS NOT NULL GROUP BY category_id')->fetchAll();
          foreach($countRows as $countRow) $directProductCounts[(int)$countRow['category_id']]=(int)$countRow['total'];
        } catch(Throwable) {
          // Keep navigation visible even if product-count aggregation is temporarily unavailable.
          $directProductCounts=[];
        }
        $navCategoryTree=categoryTreeWithProductCounts($navCategoryTree,$directProductCounts);
      }
      $renderNavCategoryNode=function(array $node,int $level=0,string $prefix='nav') use (&$renderNavCategoryNode): string {
        $children=$node['children']??[];
        $id=(int)($node['id']??0);
        $hasChildren=!empty($children);
        $panelId=$prefix.'-category-children-'.$id;
        $classes='nav-tree-item nav-tree-level-'.$level.($hasChildren?' has-children':' is-leaf');
        $productCount=(int)($node['product_count']??0);
        $html='<div class="'.e($classes).'">';
        $html.='<div class="nav-tree-row">';
        $html.='<a class="nav-tree-link" href="'.e(url('/category/'.$node['slug'])).'"><span class="nav-tree-name">'.e($node['name']).'</span><span class="nav-product-count">'.e(number_format($productCount)).' محصول</span></a>';
        if($hasChildren){
          $html.='<button class="nav-tree-toggle" type="button" data-category-toggle aria-expanded="false" aria-controls="'.e($panelId).'" aria-label="نمایش زیرمجموعه‌های '.e($node['name']).'">';
          $html.='<span class="nav-tree-toggle-label">زیرمنو</span>'.uiIcon('chevron-down').'</button>';
        }
        $html.='</div>';
        if($hasChildren){
          $html.='<div class="nav-tree-children" id="'.e($panelId).'" hidden>';
          foreach($children as $child) $html.=$renderNavCategoryNode($child,$level+1,$prefix);
          $html.='</div>';
        }
        $html.='</div>';
        return $html;
      };
    ?>
    <?php if($navCategoryTree):?><details class="nav-category-menu"><summary>دسته‌بندی‌ها <?=uiIcon('chevron-down')?></summary><div class="nav-mega-panel"><div class="nav-tree-grid">
      <?php foreach($navCategoryTree as $root) echo $renderNavCategoryNode($root,0,'nav'); ?>
    </div></div></details><?php endif;?>
    <a href="<?=e(url('/about'))?>">درباره ما</a><a href="<?=e(url('/contact'))?>">تماس با ما</a>
  </div></nav>
</header>
<?php if(!empty($navCategoryTree)): ?>
<div class="mobile-category-backdrop" data-mobile-category-backdrop hidden></div>
<aside class="mobile-category-drawer" id="mobileCategoryDrawer" data-mobile-category-drawer aria-hidden="true" hidden>
  <div class="mobile-category-drawer-head">
    <div><strong>دسته‌بندی محصولات</strong><small>دسته موردنظرت را انتخاب کن</small></div>
    <button class="mobile-category-close" type="button" data-mobile-category-close aria-label="بستن دسته‌بندی‌ها"><?=uiIcon('chevron-down')?></button>
  </div>
  <div class="mobile-category-drawer-body">
    <div class="nav-tree-grid"><?php foreach($navCategoryTree as $root) echo $renderNavCategoryNode($root,0,'mobile'); ?></div>
  </div>
</aside>
<?php endif; ?>
<main class="container">
<?php if($flash):?><div class="alert <?=e($flash['type'])?>"><?=e($flash['message'])?></div><?php endif;?>
<?=$content?>
</main>
<footer class="footer"><div class="container">
  <div class="footer-grid">
    <?php
      $footerAbout = trim((string)setting('about_text', 'ترنم پوست، فروشگاهی برای انتخاب و خرید محصولات مراقبت از پوست و زیبایی است.'));
    ?>
    <div class="footer-about-column">
      <a class="footer-brand" href="<?=e(url('/'))?>" aria-label="ترنم پوست، صفحه اصلی"><?=brandMarkSvg('footer-brand-mark')?><span><strong>ترنم پوست</strong><small lang="en" dir="ltr">TARANOM POOST</small></span></a>
      <h3>درباره ما</h3>
      <?php if($footerAbout !== ''): ?><p class="footer-about-copy"><?=nl2br(e($footerAbout))?></p><?php endif; ?>
    </div>
    <div><h3>راهنمای خرید</h3><div class="footer-links"><a href="<?=e(url('/faq'))?>">پرسش‌های متداول</a><a href="<?=e(url('/terms'))?>">قوانین و شرایط</a><a href="<?=e(url('/privacy'))?>">حریم خصوصی</a><a href="<?=e(url('/tracking'))?>">پیگیری سفارش</a></div></div>
    <div><h3>دسترسی سریع</h3><div class="footer-links"><a href="<?=e(url('/shop'))?>">فروشگاه</a><a href="<?=e(url('/about'))?>">درباره ما</a><a href="<?=e(url('/contact'))?>">تماس با ما</a><a href="<?=e(url($accountPath))?>"><?=e($accountLabel)?></a></div></div>
    <?php
      $footerPhone = trim((string)setting('store_phone', ''));
      $footerPhoneHref = contactPhoneHref($footerPhone);
      $footerInstagram = trim((string)setting('store_instagram', ''));
      $footerInstagramUrl = instagramProfileUrl($footerInstagram);
      $footerBale = trim((string)setting('store_bale', ''));
      $footerBaleUrl = baleProfileUrl($footerBale);
      $footerEmail = trim((string)setting('contact_email', ''));
      $footerEmailValid = $footerEmail !== '' && filter_var($footerEmail, FILTER_VALIDATE_EMAIL);
    ?>
    <div class="footer-contact-column">
      <h3>ارتباط با ما</h3>
      <div class="footer-contact-list">
        <?php if($footerPhone !== ''): ?>
          <?php if($footerPhoneHref !== ''): ?>
            <a class="footer-contact-item" href="<?=e($footerPhoneHref)?>" aria-label="تماس تلفنی با ترنم پوست">
          <?php else: ?>
            <div class="footer-contact-item is-unlinked" aria-label="شماره تماس فروشگاه">
          <?php endif; ?>
            <span class="footer-contact-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M5 4h4l2 5-2.5 1.8a15 15 0 0 0 4.7 4.7L15 13l5 2v4c0 1.1-.9 2-2 2C10.3 21 3 13.7 3 6c0-1.1.9-2 2-2Z"/></svg></span>
            <span class="footer-contact-copy"><strong>تماس تلفنی</strong><small dir="ltr"><?=e($footerPhone)?></small></span>
          <?php if($footerPhoneHref !== ''): ?></a><?php else: ?></div><?php endif; ?>
        <?php endif; ?>
        <?php if($footerInstagram !== ''): ?>
          <?php if($footerInstagramUrl !== ''): ?><a class="footer-contact-item" href="<?=e($footerInstagramUrl)?>" target="_blank" rel="noopener noreferrer" aria-label="مشاهده صفحه اینستاگرام ترنم پوست"><?php else: ?><div class="footer-contact-item is-unlinked"><?php endif; ?>
            <span class="footer-contact-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.7" r=".9" fill="currentColor" stroke="none"/></svg></span>
            <span class="footer-contact-copy"><strong>اینستاگرام</strong><small dir="ltr"><?=e(instagramDisplayLabel($footerInstagram))?></small></span>
          <?php if($footerInstagramUrl !== ''): ?></a><?php else: ?></div><?php endif; ?>
        <?php endif; ?>
        <?php if($footerBale !== ''): ?>
          <?php if($footerBaleUrl !== ''): ?><a class="footer-contact-item" href="<?=e($footerBaleUrl)?>" target="_blank" rel="noopener noreferrer" aria-label="ارتباط با ترنم پوست در بله"><?php else: ?><div class="footer-contact-item is-unlinked"><?php endif; ?>
            <span class="footer-contact-icon footer-contact-icon--bale" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M6.1 3.7C4.4 2.6 2.8 3.7 2.8 5.7v7.1c0 4.6 3.6 8.1 8.2 8.1h2c4.6 0 8.2-3.5 8.2-8.1s-3.6-8.1-8.2-8.1H9.2L6.1 3.7Z"/><path d="m7.8 12.1 2.8 2.7 5.8-5.6"/></svg></span>
            <span class="footer-contact-copy"><strong>پیام‌رسان بله</strong><small dir="ltr"><?=e(baleDisplayLabel($footerBale))?></small></span>
          <?php if($footerBaleUrl !== ''): ?></a><?php else: ?></div><?php endif; ?>
        <?php endif; ?>
        <?php if($footerEmail !== ''): ?>
          <?php if($footerEmailValid): ?><a class="footer-contact-item" href="mailto:<?=e($footerEmail)?>" aria-label="ارسال ایمیل به ترنم پوست"><?php else: ?><div class="footer-contact-item is-unlinked"><?php endif; ?>
            <span class="footer-contact-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></span>
            <span class="footer-contact-copy"><strong>ایمیل</strong><small dir="ltr"><?=e($footerEmail)?></small></span>
          <?php if($footerEmailValid): ?></a><?php else: ?></div><?php endif; ?>
        <?php endif; ?>
        <?php if($footerPhone===''&&$footerInstagram===''&&$footerBale===''&&$footerEmail===''): ?><span class="small muted">اطلاعات تماس به‌زودی تکمیل می‌شود.</span><?php endif; ?>
      </div>
    </div>
  </div>
  <div class="copyright">تمام حقوق این وب‌سایت متعلق به ترنم پوست است.</div>
</div></footer>
<nav class="mobile-bottom-nav" aria-label="دسترسی سریع موبایل">
  <a class="mobile-bottom-nav-item" href="<?=e(url('/'))?>" data-mobile-nav-link="home"><?=uiIcon('home')?><span>خانه</span></a>
  <button class="mobile-bottom-nav-item" type="button" data-mobile-category-open aria-controls="mobileCategoryDrawer" aria-expanded="false"><?=uiIcon('layout-dashboard')?><span>دسته‌بندی</span></button>
  <a class="mobile-bottom-nav-item" href="<?=e(url('/cart'))?>" data-mobile-nav-link="cart"><?=uiIcon('shopping-bag')?><span>سبد خرید</span><b class="mobile-bottom-nav-count"><?=cartCount()?></b></a>
  <button class="mobile-bottom-nav-item" type="button" data-mobile-search-open><?=uiIcon('search')?><span>جستجو</span></button>
  <a class="mobile-bottom-nav-item" href="<?=e(url($accountPath))?>" data-mobile-nav-link="account"><?=uiIcon($accountIcon)?><span><?=e($accountLabel)?></span></a>
</nav>
</body></html>
