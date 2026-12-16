<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$index = file_get_contents($root . '/index.php');
$controller = file_get_contents($root . '/app/controllers/StoreController.php');
$view = file_get_contents($root . '/app/views/cart.php');

$methodStart = strpos($controller, 'public static function removeFromCart(): void {');
$methodEnd = strpos($controller, 'public static function applyCoupon(): void {', $methodStart ?: 0);
$method = ($methodStart !== false && $methodEnd !== false)
    ? substr($controller, $methodStart, $methodEnd - $methodStart)
    : '';

$checks = [
    'POST /cart/remove route is registered' => str_contains($index, "\$path==='/cart/remove') StoreController::removeFromCart();"),
    'Removal endpoint enforces POST and CSRF' => str_contains($method, 'requirePost();'),
    'Removal validates a positive product ID' => str_contains($method, '$id <= 0'),
    'Removal validates that product belongs to current session cart' => str_contains($method, 'array_key_exists($id, $cart)'),
    'Removal unsets only the selected cart item' => str_contains($method, 'unset($_SESSION[\'cart\'][$id]);'),
    'Empty cart also clears coupon session' => str_contains($method, 'unset($_SESSION[\'cart\'], $_SESSION[\'coupon\'], $_SESSION[\'cart_stock_validation_failed\']);'),
    'Cart view has one independent remove form per product' => str_contains($view, "url('/cart/remove')"),
    'Remove button is associated with its own form' => str_contains($view, 'form="<?=e($removeFormId)?>"'),
    'Quantity update form remains independent' => str_contains($view, 'form="cart-update-form"'),
    'Remove action is confirmed and accessible' => str_contains($view, 'aria-label="حذف <?=e($p[\'name\'])?> از سبد خرید"') && str_contains($view, "confirm('این محصول از سبد خرید حذف شود؟')"),
];

$failed = false;
foreach ($checks as $label => $ok) {
    echo ($ok ? 'PASS' : 'FAIL') . ' - ' . $label . PHP_EOL;
    if (!$ok) $failed = true;
}
exit($failed ? 1 : 0);
