<?php if (!empty($heroSlides)): ?>
<section class="hero-slider" dir="rtl" lang="fa" data-home-slider aria-label="بنرهای ویژه ترنم پوست" aria-roledescription="carousel">
  <div class="hero-slider-track">
    <?php foreach ($heroSlides as $slideIndex => $slide):
      $slideHref = (string)($slide['link_url'] ?? '/shop');
      $slideHref = str_starts_with($slideHref, '/') ? url($slideHref) : $slideHref;
      $slideTitle = trim((string)($slide['title'] ?? ''));
      $slideSubtitle = trim((string)($slide['subtitle'] ?? ''));
      $slideButton = trim((string)($slide['button_text'] ?? ''));
      $desktopImage = trim((string)($slide['image_path'] ?? ''));
      $mobileImage = trim((string)($slide['mobile_image_path'] ?? ''));
      $fallbackImage = $desktopImage !== '' ? $desktopImage : $mobileImage;
    ?>
      <a class="hero-slide<?=$slideIndex===0?' is-active':''?><?=$desktopImage!==''?' has-desktop-image':''?><?=$mobileImage!==''?' has-mobile-image':''?>" href="<?=e($slideHref)?>" data-hero-slide aria-hidden="<?=$slideIndex===0?'false':'true'?>" tabindex="<?=$slideIndex===0?'0':'-1'?>" aria-label="<?=e($slideTitle!==''?$slideTitle:($slide['alt_text']??'مشاهده محصولات'))?>">
        <picture class="hero-slide-media">
          <?php if($mobileImage!==''):?><source media="(max-width: 760px)" srcset="<?=e(url($mobileImage))?>"><?php endif;?>
          <img class="hero-slide-image" src="<?=e(url($fallbackImage))?>" alt="<?=e($slide['alt_text']??'بنر ترنم پوست')?>" <?= $slideIndex===0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
        </picture>
        <span class="hero-slide-shade" aria-hidden="true"></span>
        <?php if($slideTitle!=='' || $slideSubtitle!=='' || $slideButton!==''):?>
          <div class="hero-slide-copy<?=($slideTitle !== '' || $slideSubtitle !== '') ? ' has-copy-text' : '' ?>" dir="rtl" lang="fa">
            <?php if($slideTitle!==''):?><strong class="hero-slide-title"><?=e($slideTitle)?></strong><?php endif;?>
            <?php if($slideSubtitle!==''):?><span class="hero-slide-subtitle"><?=e($slideSubtitle)?></span><?php endif;?>
            <?php if($slideButton!==''):?><span class="hero-slide-cta"><?=e($slideButton)?> <?=uiIcon('arrow-left')?></span><?php endif;?>
          </div>
        <?php endif;?>
      </a>
    <?php endforeach;?>
  </div>
  <?php if(count($heroSlides)>1):?>
    <button class="hero-slider-arrow hero-slider-prev" type="button" data-hero-prev aria-label="اسلاید قبلی"><?=uiIcon('chevron-right')?></button>
    <button class="hero-slider-arrow hero-slider-next" type="button" data-hero-next aria-label="اسلاید بعدی"><?=uiIcon('chevron-left')?></button>
  <?php endif;?>
</section>
<?php else: ?>
<section class="hero">
 <div class="hero-copy"><span class="eyebrow">TARANOM POOST · SKINCARE</span><h1>مراقبت از پوست، با انتخابی آگاهانه</h1><p>محصولات مراقبت از پوست را با اطلاعات شفاف، بررسی مشخصات و تجربه خریدی ساده انتخاب کنید.</p><a class="btn" href="<?=e(url('/shop'))?>">مشاهده محصولات <?=uiIcon('arrow-left')?></a></div>
 <div class="hero-art" role="img" aria-label="تصویر محصولات مراقبت از پوست"></div>
</section>
<?php endif; ?>
<section class="section brand-showcase"><div class="section-head"><div><h2>برندهای موجود</h2><p>محصولات موردنظرت را بر اساس برند انتخاب کن.</p></div><a class="text-link" href="<?=e(url('/shop'))?>">همه محصولات <?=uiIcon('arrow-left')?></a></div>
 <?php if (!empty($brands)): ?>
 <div class="brand-grid">
  <?php foreach ($brands as $brandItem): ?>
   <?php $brandBannerPath = trim((string)($brandItem['banner_image_path'] ?? '')); ?>
   <?php if ($brandBannerPath !== ''): ?>
    <a class="brand-card has-brand-banner" href="<?=e(url('/shop?brand='.rawurlencode((string)$brandItem['slug'])))?>" aria-label="مشاهده محصولات برند <?=e($brandItem['name'])?>">
     <span class="brand-card-banner-wrap">
      <img class="brand-card-banner" src="<?=e(url($brandBannerPath))?>" alt="بنر برند <?=e($brandItem['name'])?>" loading="lazy">
     </span>
     <span class="brand-card-content brand-card-content-banner">
      <span class="brand-card-copy">
       <span class="brand-card-kicker" lang="en" dir="ltr">DISCOVER THE BRAND</span>
       <strong class="brand-card-name" dir="auto"><?=e($brandItem['name'])?></strong>
       <span class="brand-card-meta"><b><?=e(number_format((int)$brandItem['product_count']))?></b> محصول</span>
      </span>
      <span class="brand-card-cta">مشاهده و خرید محصولات <?=uiIcon('arrow-left')?></span>
     </span>
    </a>
   <?php else: ?>
    <a class="brand-card" href="<?=e(url('/shop?brand='.rawurlencode((string)$brandItem['slug'])))?>" aria-label="مشاهده محصولات برند <?=e($brandItem['name'])?>">
     <span class="brand-card-image-wrap">
      <img class="brand-card-image" src="<?=e(url((string)($brandItem['image_path'] ?: '/assets/img/product-placeholder.svg')))?>" alt="محصولی از برند <?=e($brandItem['name'])?>" loading="lazy">
     </span>
     <span class="brand-card-content">
      <span class="brand-card-kicker" lang="en" dir="ltr">DISCOVER THE BRAND</span>
      <strong class="brand-card-name" dir="auto"><?=e($brandItem['name'])?></strong>
      <span class="brand-card-meta"><b><?=e(number_format((int)$brandItem['product_count']))?></b> محصول</span>
      <span class="brand-card-cta">مشاهده و خرید محصولات <?=uiIcon('arrow-left')?></span>
     </span>
    </a>
   <?php endif; ?>
  <?php endforeach; ?>
 </div>
 <?php else: ?>
  <div class="empty brand-empty"><h3>هنوز برندی به محصولات فعال متصل نشده است.</h3><p>پس از انتخاب برند برای محصولات موجود، برندها در این بخش نمایش داده می‌شوند.</p></div>
 <?php endif; ?>
</section>
<?php if (!empty($deals)):
 $dealCount = count($deals);
 $dealLayoutClass = $dealCount === 1 ? 'deals-count-one' : ($dealCount <= 4 ? 'deals-count-' . $dealCount : 'deals-count-many');
?>
<section class="section deals-section <?=e($dealLayoutClass)?>" data-deals-section data-server-now="<?=e(time())?>" data-deal-count="<?=e($dealCount)?>">
 <div class="section-head deals-section-head">
  <div><span class="deals-kicker">LIMITED-TIME OFFERS</span><h2>پیشنهادهای ویژه ۲۴ ساعته</h2><p>قیمت‌های تخفیفی تا پایان شمارش معکوس هر محصول معتبر هستند.</p></div>
  <div class="deals-section-actions">
   <a class="text-link" href="<?=e(url('/shop?sort=price_asc'))?>">مشاهده فروشگاه <?=uiIcon('arrow-left')?></a>
   <?php if($dealCount > 4): ?><div class="deals-carousel-nav" role="group" aria-label="حرکت بین پیشنهادهای ویژه">
    <button type="button" data-deals-prev aria-label="پیشنهاد قبلی"><?=uiIcon('arrow-right')?></button>
    <button type="button" data-deals-next aria-label="پیشنهاد بعدی"><?=uiIcon('arrow-left')?></button>
   </div><?php endif; ?>
  </div>
 </div>
 <div class="product-grid deals-grid<?=$dealCount > 4 ? ' deals-grid-carousel' : ''?>" data-deals-track><?php foreach($deals as $product) require APP_ROOT.'/app/views/partials/product-card.php';?></div>
</section>
<?php endif; ?>
<?php if($featured):?><section class="section"><div class="section-head"><div><h2>محصولات منتخب</h2><p>انتخاب‌هایی که فروشگاه برای نمایش ویژه در نظر گرفته است.</p></div><a class="text-link" href="<?=e(url('/shop?sort=popular'))?>">مشاهده همه <?=uiIcon('arrow-left')?></a></div><div class="product-grid"><?php foreach($featured as $product)require APP_ROOT.'/app/views/partials/product-card.php';?></div></section><?php endif;?>
<section class="section"><div class="section-head"><div><h2>جدیدترین محصولات</h2><p>تازه‌ترین محصولات اضافه‌شده به ترنم پوست.</p></div><a class="text-link" href="<?=e(url('/shop'))?>">همه محصولات <?=uiIcon('arrow-left')?></a></div>
<?php if($latest):?><div class="product-grid"><?php foreach($latest as $product)require APP_ROOT.'/app/views/partials/product-card.php';?></div><?php else:?><div class="empty"><h3>به‌زودی محصولات ترنم پوست اینجا نمایش داده می‌شوند.</h3><p>پس از ورود محصولات از پنل مدیریت، فروشگاه آماده نمایش خواهد بود.</p></div><?php endif;?></section>
<div class="benefits"><div class="benefit"><span class="benefit-icon"><?=uiIcon('shield-check')?></span><div><b>اطلاعات شفاف محصول</b><small>مشخصات و ترکیبات</small></div></div><div class="benefit"><span class="benefit-icon"><?=uiIcon('truck')?></span><div><b>ارسال به سراسر ایران</b><small>پست و تیپاکس</small></div></div><div class="benefit"><span class="benefit-icon"><?=uiIcon('credit-card')?></span><div><b>پرداخت امن</b><small>از طریق درگاه بانکی</small></div></div><div class="benefit"><span class="benefit-icon"><?=uiIcon('headset')?></span><div><b>پشتیبانی سفارش</b><small>پیگیری خرید</small></div></div></div>
