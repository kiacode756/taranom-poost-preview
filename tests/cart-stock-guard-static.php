<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$store = file_get_contents($root . '/app/controllers/StoreController.php');
$checkout = file_get_contents($root . '/app/controllers/CheckoutController.php');
$cart = file_get_contents($root . '/app/views/cart.php');
$product = file_get_contents($root . '/app/views/product.php');
$js = file_get_contents($root . '/assets/js/app.js');
$layout = file_get_contents($root . '/app/views/layout.php');
$version = trim(file_get_contents($root . '/VERSION'));
$addStart = strpos($store, 'public static function addToCart(): void {');
$addEnd = strpos($store, 'public static function cart(): void {', $addStart ?: 0);
$add = ($addStart !== false && $addEnd !== false) ? substr($store, $addStart, $addEnd - $addStart) : '';
$updateStart = strpos($store, 'public static function updateCart(): void {');
$updateEnd = strpos($store, 'public static function removeFromCart(): void {', $updateStart ?: 0);
$update = ($updateStart !== false && $updateEnd !== false) ? substr($store, $updateStart, $updateEnd - $updateStart) : '';
$checks = [
    'add-to-cart validates quantity instead of silently clamping it' => str_contains($add, '$requestedTotal > $stock') && !str_contains($add, 'min((int)$product[\'stock\']'),
    'add-to-cart reports remaining stock to the customer' => str_contains($add, '$remaining') && str_contains($add, 'flash(\'error\''),
    'cart update validates the complete request before session mutation' => strpos($update, 'if ($errors)') < strpos($update, '$_SESSION[\'cart\'] = $newCart'),
    'cart update does not silently clamp over-stock quantities' => str_contains($update, 'if ($qty > $stock)') && !str_contains($update, 'min($qty,$stock'),
    'cart row inputs expose the live stock as their maximum' => str_contains($cart, 'max="<?=e(min(20, $productStock))?>"'),
    'cart page warns when stored quantity is above current stock' => str_contains($cart, '$hasStockIssue') && str_contains($cart, 'موجودی فعلی'),
    'checkout is unavailable while server cart has a stock mismatch' => str_contains($cart, 'ابتدا تعداد نامعتبر را اصلاح کنید') && str_contains($cart, 'disabled'),
    'failed quantity update keeps checkout blocked until a valid update' => str_contains($store, 'cart_stock_validation_failed') && str_contains($store, 'unset($_SESSION') && str_contains($cart, 'cart_stock_validation_failed'),
    'product quantity control uses remaining stock after existing cart quantity' => str_contains($product, '$remainingStockForProduct') && str_contains($product, 'max="<?=e(min(20, $remainingStockForProduct))?>"'),
    'client-side checkout link blocks unsaved over-stock input values' => str_contains($js, 'cartQuantitiesWithinStock') && str_contains($js, 'event.preventDefault()') && str_contains($js, '.cart-quantity-input[form="cart-update-form"]'),
    'checkout GET detects stock reductions and redirects to the cart' => str_contains($checkout, 'موجودی محصول') && str_contains($checkout, "redirect('/cart')"),
    'checkout POST rechecks stock inside the locked transaction' => str_contains($checkout, 'FOR UPDATE') && str_contains($checkout, 'new CheckoutStockException'),
    'checkout stock race sends customer back to cart without creating order' => str_contains($checkout, 'CheckoutStockException ? \'/cart\' : \'/checkout\''),
    'release and public asset cache keys are updated' => $version === '1.0.49' && str_contains($layout, 'app.css?v=1.0.49') && str_contains($layout, 'app.js?v=1.0.49'),
];
$failed = 0;
foreach ($checks as $name => $ok) {
    echo ($ok ? 'PASS' : 'FAIL') . ' - ' . $name . PHP_EOL;
    if (!$ok) $failed++;
}
if ($failed) exit(1);
echo "Stock guard static checks passed.\n";
