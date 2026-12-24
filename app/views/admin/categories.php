<div class="admin-top"><div><h1>دسته‌بندی‌ها و برندها</h1><span class="muted small">ساختار چندسطحی کاتالوگ فروشگاه</span></div></div>
<div class="two-col">
 <div class="panel-card">
  <h3>افزودن دسته‌بندی</h3>
  <form method="post" action="<?=e(url('/admin/categories/save'))?>"><?=csrfField()?>
   <div class="field"><label>نام دسته‌بندی</label><input name="name" required maxlength="120" placeholder="مثلاً سرم و آمپول کره‌ای"></div>
   <div class="field"><label>دسته والد</label><select name="parent_id"><option value="0">بدون والد (دسته اصلی)</option><?php foreach($categories as $c): if((int)($c['_depth']??0)>=2) continue;?><option value="<?=e($c['id'])?>"><?=e(str_repeat('　　',(int)($c['_depth']??0)).((int)($c['_depth']??0)>0?'↳ ':'').$c['name'])?></option><?php endforeach;?></select><small class="help">برای ساخت زیرمنو، دسته والد را انتخاب کنید. حداکثر سه سطح پشتیبانی می‌شود.</small></div>
   <button class="btn btn-sm">افزودن دسته‌بندی</button>
  </form>
  <hr style="border:0;border-top:1px solid var(--line);margin:20px 0">
  <h3>درخت دسته‌بندی‌ها</h3>
  <?php foreach($categories as $c):?><div class="category-admin-row" style="--category-depth:<?=e($c['_depth']??0)?>"><span class="category-admin-name"><?=e($c['name'])?> <small class="muted">(<?=e($c['product_count'])?> محصول)</small></span><form method="post" action="<?=e(url('/admin/categories/delete'))?>"><?=csrfField()?><input type="hidden" name="id" value="<?=e($c['id'])?>"><button class="text-link" data-confirm="این دسته حذف شود؟ زیر‌دسته‌ها به دسته اصلی منتقل می‌شوند و محصولات بدون دسته می‌مانند.">حذف</button></form></div><?php endforeach;?>
 </div>
 <div class="panel-card">
  <h3>افزودن برند</h3>
  <form method="post" action="<?=e(url('/admin/brands/save'))?>"><?=csrfField()?><div class="field"><label>نام برند</label><input name="name" required placeholder="نام برند محصول"></div><button class="btn btn-sm">افزودن</button></form>
  <hr style="border:0;border-top:1px solid var(--line);margin:20px 0">
  <h3>برندهای فعلی و تصویر بنر</h3>
  <p class="muted small">برای هر برند می‌توانی یک بنر عریض بارگذاری کنی. همان تصویر با حفظ نسبت اصلی در دسکتاپ، تبلت و موبایل کوچک می‌شود؛ در صورت نداشتن بنر، تصویر محصول فعلی نمایش داده می‌شود.</p>
  <div class="brand-admin-list">
   <?php foreach($brands as $b): ?>
    <section class="brand-admin-item">
     <div class="brand-admin-item-head">
      <div><strong><?=e($b['name'])?></strong><small class="muted"><?=e(number_format((int)$b['product_count']))?> محصول</small></div>
      <?php if(!empty($b['banner_image_path'])): ?><span class="status approved">بنر ثبت شده</span><?php else: ?><span class="status">بدون بنر</span><?php endif; ?>
     </div>
     <?php if(!empty($b['banner_image_path'])): ?>
      <img class="brand-admin-banner-preview" src="<?=e(url($b['banner_image_path']))?>" alt="پیش‌نمایش بنر <?=e($b['name'])?>" loading="lazy">
     <?php else: ?>
      <div class="brand-admin-banner-placeholder"><?=uiIcon('image-plus')?><span>هنوز تصویری برای این برند ثبت نشده</span></div>
     <?php endif; ?>
     <form class="brand-admin-banner-form" method="post" action="<?=e(url('/admin/brands/banner/save'))?>" enctype="multipart/form-data">
      <?=csrfField()?>
      <input type="hidden" name="brand_id" value="<?=e($b['id'])?>">
      <div class="field">
       <label for="brand-banner-<?=e($b['id'])?>">تصویر بنر برند</label>
       <input id="brand-banner-<?=e($b['id'])?>" type="file" name="banner_image" accept="image/jpeg,image/png,image/webp">
       <small class="help">JPG، PNG یا WEBP تا ۵ مگابایت. تصویر عریض با نسبت حدود ۱۶:۵ نتیجه بهتری دارد؛ تصویر کشیده نمی‌شود.</small>
      </div>
      <?php if(!empty($b['banner_image_path'])): ?>
       <label class="brand-admin-remove-banner"><input type="checkbox" name="remove_banner_image" value="1"> حذف بنر فعلی</label>
      <?php endif; ?>
      <div class="brand-admin-item-actions">
       <button class="btn btn-sm" type="submit">ذخیره بنر</button>
      </div>
     </form>
     <form method="post" action="<?=e(url('/admin/brands/delete'))?>"><?=csrfField()?><input type="hidden" name="id" value="<?=e($b['id'])?>"><button class="btn btn-sm btn-danger" type="submit" data-confirm="برند و تصویر بنر آن حذف شود؟ محصولات این برند بدون برند باقی می‌مانند.">حذف برند</button></form>
    </section>
   <?php endforeach; ?>
  </div>
 </div>
</div>
