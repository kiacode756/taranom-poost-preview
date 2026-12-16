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
  <hr style="border:0;border-top:1px solid var(--line);margin:20px 0"><h3>برندهای فعلی</h3>
  <?php foreach($brands as $b):?><div class="summary-line"><span><?=e($b['name'])?> <small class="muted">(<?=e($b['product_count'])?>)</small></span><form method="post" action="<?=e(url('/admin/brands/delete'))?>"><?=csrfField()?><input type="hidden" name="id" value="<?=e($b['id'])?>"><button class="text-link" data-confirm="برند حذف شود؟">حذف</button></form></div><?php endforeach;?>
 </div>
</div>
