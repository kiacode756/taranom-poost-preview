<div class="page-title"><h1>سبد خرید</h1><p>پیش از ادامه، تعداد و مشخصات محصولات را بررسی کنید.</p></div>
<?php if(!$items):?><div class="empty"><h3>سبد خرید شما خالی است.</h3><p>برای شروع، محصولات موردنظرتان را انتخاب کنید.</p><a class="btn" href="<?=e(url('/shop'))?>">رفتن به فروشگاه</a></div><?php else:?>
<?php $cartStockValidationFailed = $cartStockValidationFailed ?? !empty($_SESSION['cart_stock_validation_failed']); $hasStockIssue = $hasStockIssue ?? false; ?>
<div class="cart-layout"><section>
<form id="cart-update-form" method="post" action="<?=e(url('/cart/update'))?>"><?=csrfField()?></form>
<div class="table-wrap"><table class="table cart-table"><thead><tr><th>محصول</th><th>قیمت واحد</th><th>تعداد</th><th>جمع</th><th>عملیات</th></tr></thead><tbody>
<?php foreach($items as $item):$p=$item['product'];$removeFormId='cart-remove-'.$p['id'];$productStock=max(0,(int)($p['stock']??0));$lineStockIssue=(int)$item['quantity']>$productStock;?>
<tr>
<td><div class="cart-product"><img src="<?=e(url($p['image_path']?:'/assets/img/product-placeholder.svg'))?>" alt=""><a href="<?=e(url('/product/'.$p['slug']))?>"><?=e($p['name'])?></a></div></td>
<td><?=money($item['unit_price'])?></td>
<td>
<input form="cart-update-form" class="qty cart-quantity-input" type="number" min="0" max="<?=e(min(20, $productStock))?>" name="quantity[<?=e($p['id'])?>]" value="<?=e($item['quantity'])?>" data-original-value="<?=e($item['quantity'])?>" aria-label="تعداد <?=e($p['name'])?>">
<?php if($lineStockIssue):?><div class="cart-stock-warning" role="alert">موجودی فعلی: <?=e($productStock)?> عدد. تعداد را اصلاح کنید.</div><?php endif;?>
</td>
<td><b><?=money($item['line_total'])?></b></td>
<td>
<form id="<?=e($removeFormId)?>" class="cart-remove-form" method="post" action="<?=e(url('/cart/remove'))?>" hidden><?=csrfField()?><input type="hidden" name="product_id" value="<?=e($p['id'])?>"></form>
<button class="btn btn-danger btn-sm cart-remove-btn" type="submit" form="<?=e($removeFormId)?>" aria-label="حذف <?=e($p['name'])?> از سبد خرید" title="حذف محصول از سبد خرید" onclick="return confirm('این محصول از سبد خرید حذف شود؟')"><svg aria-hidden="true" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="m19 6-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/></svg><span>حذف از سبد</span></button>
</td>
</tr>
<?php endforeach;?>
</tbody></table></div>
<div style="display:flex;justify-content:flex-start;margin-top:12px"><button class="btn btn-outline btn-sm" type="submit" form="cart-update-form">اعمال تغییر تعداد و محاسبه مجدد</button></div><p class="help" style="margin-top:7px">بعد از تغییر تعداد هر محصول، این دکمه را بزنید تا مبلغ ردیف‌ها و جمع سبد دوباره محاسبه شود.</p>
</section>
<aside class="summary"><h3>خلاصه سفارش</h3><div class="summary-line"><span>جمع محصولات</span><b><?=money($subtotal)?></b></div><?php if($discount):?><div class="summary-line"><span>تخفیف</span><b>- <?=money($discount)?></b></div><?php endif;?><div class="summary-line"><span>هزینه ارسال</span><span class="muted">در مرحله بعد</span></div><div class="summary-total">جمع فعلی: <?=money($subtotal-$discount)?></div>
<form class="inline-form" method="post" action="<?=e(url('/cart/coupon'))?>"><?=csrfField()?><input name="coupon_code" placeholder="کد تخفیف" value="<?=e($coupon??'')?>"><button class="btn btn-outline btn-sm">اعمال</button></form><?php if($coupon):?><form method="post" action="<?=e(url('/cart/coupon'))?>" style="margin-top:8px"><?=csrfField()?><input type="hidden" name="coupon_code" value="__REMOVE__"><button class="text-link" type="submit">حذف کد تخفیف</button></form><?php endif;?>
<?php if($cartStockValidationFailed):?><button class="btn cart-checkout-disabled" style="width:100%;margin-top:16px" type="button" disabled>ابتدا تعداد نامعتبر را اصلاح کنید</button><p class="cart-stock-warning" role="alert">تعدادهای قبلی نامعتبر بودند. تعداد صحیح را وارد و «اعمال تغییر تعداد» را بزنید.</p>
<?php else:?><a class="btn cart-checkout-link" data-cart-stock-blocked="<?= $hasStockIssue ? '1' : '0' ?>" aria-disabled="<?= $hasStockIssue ? 'true' : 'false' ?>" style="width:100%;margin-top:16px;<?= $hasStockIssue ? 'opacity:.55;pointer-events:none;' : '' ?>" href="<?=e(url('/checkout'))?>">ادامه و تسویه حساب</a><p class="cart-checkout-warning" role="alert" <?= $hasStockIssue ? '' : 'hidden' ?>>موجودی بعضی محصولات کاهش یافته است. تعداد را اصلاح و اعمال کنید.</p><?php endif;?>
</aside></div>
<?php endif;?>
