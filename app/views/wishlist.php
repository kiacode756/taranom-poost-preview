<div class="page-title"><h1>علاقه‌مندی‌ها</h1><p>محصولاتی که ذخیره کرده‌اید.</p></div>
<?php if($products):?>
<div class="product-grid">
 <?php $wishlistPage=true; foreach($products as $product)require APP_ROOT.'/app/views/partials/product-card.php'; unset($wishlistPage);?>
</div>
<?php else:?>
<div class="empty">هنوز محصولی به علاقه‌مندی‌ها اضافه نکرده‌اید.</div>
<?php endif;?>
