<?php
$editing = is_array($editing ?? null) ? $editing : null;
$slides = is_array($slides ?? null) ? $slides : [];
$nextOrder = 10;
foreach ($slides as $slideRow) $nextOrder = max($nextOrder, (int)($slideRow['sort_order'] ?? 0) + 10);
?>
<div class="admin-top">
  <div>
    <h1>اسلایدهای صفحه اصلی</h1>
    <span class="muted small">تصاویر بنر اصلی را اضافه، ویرایش، مرتب و حذف کنید.</span>
  </div>
  <div class="admin-actions"><a class="btn btn-outline btn-sm" href="<?=e(url('/'))?>" target="_blank" rel="noopener">مشاهده صفحه اصلی</a></div>
</div>
<div class="panel-card slide-admin-help">
  <strong>راهنمای بنر اسلایدی</strong>
  <p class="muted small">هر تصویر یک اسلاید مستقل است. می‌توانید برای هر اسلاید تیتر، توضیح، متن دکمه و مقصد کلیک تعیین کنید. برای مقصد کشور، کشور سازنده محصولات را نیز در فرم محصول ثبت کنید. تصویر پیشنهادی عریض با نسبت حدود ۱۶:۵ است؛ فرمت‌های JPG، PNG و WEBP تا ۵ مگابایت پشتیبانی می‌شوند. حداکثر ۲۰ اسلاید قابل مدیریت است.</p>
  <p class="muted small">تا زمانی که هیچ اسلاید فعالی نداشته باشید، بنر پیش‌فرض فعلی سایت نمایش داده می‌شود.</p>
</div>

<div class="panel-card slide-editor-card">
  <h2 class="panel-card-title"><?= $editing ? 'ویرایش اسلاید' : 'افزودن اسلاید جدید' ?></h2>
  <form method="post" enctype="multipart/form-data" action="<?=e(url('/admin/slides/save'))?>" class="slide-editor-form">
    <?=csrfField()?>
    <?php if($editing):?><input type="hidden" name="slide_id" value="<?=e($editing['id'])?>"><?php endif;?>
    <div class="slide-editor-grid">
      <div class="slide-editor-fields">
        <div class="form-grid">
          <div class="field"><label for="slide-title">تیتر اسلاید</label><input id="slide-title" name="title" maxlength="180" value="<?=e($editing['title']??'')?>" placeholder="مثلاً محصولات مراقبت پوست ایرانی"></div>
          <div class="field"><label for="slide-button">متن دکمه</label><input id="slide-button" name="button_text" maxlength="80" value="<?=e($editing['button_text']??'مشاهده محصولات')?>" placeholder="مشاهده محصولات"></div>
        </div>
        <div class="field"><label for="slide-subtitle">توضیح کوتاه</label><textarea id="slide-subtitle" name="subtitle" maxlength="500" rows="3" placeholder="یک توضیح کوتاه برای این بنر بنویسید."><?=e($editing['subtitle']??'')?></textarea></div>
        <div class="form-grid">
          <div class="field"><label for="slide-country-target">کشور مقصد بنر</label><select id="slide-country-target" name="country_target"><option value="" <?=empty($editing['country_target'])?'selected':''?>>بدون فیلتر کشور (استفاده از لینک دستی)</option><option value="iran" <?=((string)($editing['country_target']??''))==='iran'?'selected':''?>>محصولات ایرانی</option><option value="korea" <?=((string)($editing['country_target']??''))==='korea'?'selected':''?>>محصولات کره جنوبی</option><option value="other" <?=((string)($editing['country_target']??''))==='other'?'selected':''?>>محصولات سایر کشورها</option></select><small class="help">با انتخاب کشور، کلیک روی بنر به صفحه همان کشور می‌رود و فیلتر دسته‌بندی نیز در دسترس خواهد بود.</small></div>
          <div class="field"><label for="slide-link">لینک دستی مقصد بنر</label><input id="slide-link" name="link_url" maxlength="500" value="<?=e($editing['manual_link_url']??(!empty($editing['country_target'])?'/shop':($editing['link_url']??'/shop')) )?>" placeholder="/shop یا لینک امن HTTPS"><small class="help">فقط وقتی کشور مقصد روی «بدون فیلتر کشور» باشد استفاده می‌شود.</small></div>
          <div class="field"><label for="slide-alt">متن جایگزین تصویر</label><input id="slide-alt" name="alt_text" maxlength="220" value="<?=e($editing['alt_text']??'')?>" placeholder="توضیح تصویر برای دسترس‌پذیری"></div>
        </div>
        <div class="form-grid">
          <div class="field"><label for="slide-sort">ترتیب نمایش</label><input id="slide-sort" type="number" name="sort_order" min="0" max="9999" value="<?=e($editing['sort_order']??$nextOrder)?>"><small class="help">عدد کمتر، زودتر نمایش داده می‌شود.</small></div>
          <div class="field"><label for="slide-image">تصویر بنر <?= $editing ? '(در صورت نیاز به تعویض)' : '*' ?></label><input id="slide-image" type="file" name="image" accept="image/jpeg,image/png,image/webp" data-slide-image-preview <?= $editing ? '' : 'required' ?>><small class="help">JPG، PNG یا WEBP؛ حداکثر ۵ مگابایت.</small></div>
        </div>
        <label class="check-row"><input type="checkbox" name="is_active" value="1" <?=!$editing || !empty($editing['is_active'])?'checked':''?>> نمایش این اسلاید در صفحه اصلی</label>
        <div class="admin-actions">
          <button class="btn" type="submit"><?=$editing?'ذخیره تغییرات':'افزودن اسلاید'?></button>
          <?php if($editing):?><a class="btn btn-outline" href="<?=e(url('/admin/slides'))?>">انصراف از ویرایش</a><?php endif;?>
        </div>
      </div>
      <div class="slide-preview-wrap">
        <span class="slide-preview-label">پیش‌نمایش تصویر</span>
        <div class="slide-preview-frame">
          <img id="slide-preview-img" src="<?=!empty($editing['image_path'])?e(url($editing['image_path'])):''?>" alt="پیش‌نمایش بنر" <?=empty($editing['image_path'])?'hidden':''?>>
          <div class="slide-preview-empty" <?=!empty($editing['image_path'])?'hidden':''?>><?=uiIcon('image-plus')?><span>تصویر بنر را انتخاب کنید</span></div>
        </div>
      </div>
    </div>
  </form>
</div>

<div class="admin-top slide-list-heading">
  <div><h2>اسلایدهای ثبت‌شده <span class="count-pill"><?=count($slides)?> / ۲۰</span></h2><span class="muted small">اسلایدها بر اساس ترتیب تعیین‌شده نمایش داده می‌شوند.</span></div>
</div>
<?php if(!$slides):?>
  <div class="empty"><h3>هنوز اسلایدی ثبت نشده است.</h3><p>با افزودن اولین تصویر، بنر پیش‌فرض صفحه اصلی با اسلایدر شما جایگزین می‌شود.</p></div>
<?php else:?>
  <div class="slide-admin-list">
    <?php foreach($slides as $index=>$slide):?>
      <article class="slide-admin-item">
        <img class="slide-admin-thumb" src="<?=e(url($slide['image_path']))?>" alt="<?=e($slide['alt_text']??'')?>">
        <div class="slide-admin-info">
          <strong><?=e($slide['title']!==''?$slide['title']:'اسلاید بدون تیتر')?></strong>
          <span class="muted small">ترتیب: <?=e($slide['sort_order']??0)?> · <?=!empty($slide['is_active'])?'فعال':'غیرفعال'?></span>
          <?php if(!empty($slide['country_target'])):?><span class="muted small">کشور مقصد: <?=e(match((string)$slide['country_target']) {'iran'=>'ایران','korea'=>'کره جنوبی','other'=>'سایر کشورها',default=>'نامشخص'})?></span><?php endif;?>
          <?php if(!empty($slide['subtitle'])):?><span class="slide-admin-subtitle"><?=e($slide['subtitle'])?></span><?php endif;?>
          <span class="muted small slide-admin-link" dir="ltr"><?=e($slide['link_url']??'/shop')?></span>
        </div>
        <div class="slide-admin-actions">
          <a class="btn btn-sm btn-outline" href="<?=e(url('/admin/slides?id='.rawurlencode((string)$slide['id'])))?>">ویرایش</a>
          <form method="post" action="<?=e(url('/admin/slides/toggle'))?>"><?=csrfField()?><input type="hidden" name="slide_id" value="<?=e($slide['id'])?>"><button class="btn btn-sm btn-outline" type="submit"><?=!empty($slide['is_active'])?'غیرفعال‌کردن':'فعال‌کردن'?></button></form>
          <form method="post" action="<?=e(url('/admin/slides/delete'))?>"><?=csrfField()?><input type="hidden" name="slide_id" value="<?=e($slide['id'])?>"><button class="btn btn-sm btn-danger" type="submit" data-confirm="این اسلاید و فایل تصویر آن حذف شود؟">حذف</button></form>
        </div>
      </article>
    <?php endforeach;?>
  </div>
<?php endif;?>
