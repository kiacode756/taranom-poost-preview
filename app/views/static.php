<div class="page-title"><h1><?=e($heading)?></h1></div>
<div class="about-page-shell">
  <section class="form-card about-intro-card"><p><?=nl2br(e($body))?></p><?php if(($showNote??true)): ?><p class="muted small">این متن اولیه است؛ پیش از انتشار نهایی، اطلاعات تماس، قوانین بازگشت کالا و شرایط فروش باید توسط صاحب فروشگاه تکمیل شود.</p><?php endif; ?></section>
  <?php if(($isAbout??false) && (($storeAddress??'')!=='' || ($storeHours??'')!=='' || ($storeMapUrl??'')!=='')): ?>
    <section class="about-store-card" aria-labelledby="about-store-title">
      <div class="about-store-card-heading">
        <span class="about-store-card-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg></span>
        <div><span class="about-store-eyebrow">مراجعه حضوری</span><h2 id="about-store-title">فروشگاه حضوری ترنم پوست</h2></div>
      </div>
      <div class="about-store-details">
        <?php if(($storeAddress??'')!==''): ?><div class="about-store-detail"><strong>آدرس فروشگاه</strong><p><?=nl2br(e($storeAddress))?></p></div><?php endif; ?>
        <?php if(($storeHours??'')!==''): ?><div class="about-store-detail"><strong>ساعات مراجعه</strong><p><?=nl2br(e($storeHours))?></p></div><?php endif; ?>
      </div>
      <?php if(($storeMapUrl??'')!==''): ?><a class="about-store-map-link" href="<?=e($storeMapUrl)?>" target="_blank" rel="noopener noreferrer">مشاهده مسیر فروشگاه روی نقشه <span aria-hidden="true">←</span></a><?php endif; ?>
    </section>
  <?php endif; ?>
</div>
