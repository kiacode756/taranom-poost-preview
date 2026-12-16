<article class="product-card"<?=!empty($product['sale_expires_at_ts'])?' data-deal-card':''?>>
 <a class="product-img" href="<?=e(url('/product/'.$product['slug']))?>">
  <img loading="lazy" src="<?=e(url($product['image_path']?:'/assets/img/product-placeholder.svg'))?>" alt="<?=e($product['name'])?>">
  <?php if(hasActiveDiscount($product)):?><span class="product-badge">تخفیف</span><?php endif;?>
  <?php if((int)($product['stock']??0)<1):?><span class="product-stock-badge" role="status">ناموجود</span><?php endif;?>
 </a>
 <div class="product-body">
  <div class="product-brand"><?=e($product['brand_name']??'')?></div>
  <a href="<?=e(url('/product/'.$product['slug']))?>"><h3 class="product-name"><?=e($product['name'])?></h3></a>
  <div class="product-price"><span class="price-current"><?=money(productPrice($product))?></span><?php if(hasActiveDiscount($product)):?><span class="price-old"><?=money($product['price_toman'])?></span><?php endif;?></div>
  <?php if(!empty($product['sale_expires_at_ts'])):?><div class="sale-countdown" data-sale-countdown data-expiry="<?=e((int)$product['sale_expires_at_ts'])?>"><span>پایان تخفیف در</span><b data-sale-time>۲۴:۰۰:۰۰</b></div><?php endif;?>
  <div class="product-actions"><a class="btn btn-outline btn-sm" href="<?=e(url('/product/'.$product['slug']))?>">مشاهده محصول</a><?php if((int)$product['stock']>0):?><form method="post" action="<?=e(url('/cart/add'))?>"><?=csrfField()?><input type="hidden" name="product_id" value="<?=e($product['id'])?>"><input type="hidden" name="quantity" value="1"><button class="btn btn-sm" type="submit">افزودن</button></form><?php endif;?></div>
  <?php if(!empty($wishlistPage)):?>
  <form class="wishlist-remove-form" method="post" action="<?=e(url('/wishlist/remove'))?>">
   <?=csrfField()?>
   <input type="hidden" name="product_id" value="<?=e($product['id'])?>">
   <button class="btn btn-danger btn-sm wishlist-remove-btn" type="submit" aria-label="حذف <?=e($product['name'])?> از علاقه‌مندی‌ها" onclick="return confirm('این محصول از علاقه‌مندی‌های شما حذف شود؟')">
    <svg aria-hidden="true" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="m19 6-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/></svg>
    <span>حذف از علاقه‌مندی‌ها</span>
   </button>
  </form>
  <?php endif;?>
 </div>
</article>
