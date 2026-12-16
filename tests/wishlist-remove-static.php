<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$index = file_get_contents($root . '/index.php');
$controller = file_get_contents($root . '/app/controllers/StoreController.php');
$view = file_get_contents($root . '/app/views/wishlist.php');
$card = file_get_contents($root . '/app/views/partials/product-card.php');
$css = file_get_contents($root . '/assets/css/app.css');

$start = strpos($controller, 'public static function removeFromWishlist(): void {');
$end = strpos($controller, 'public static function addReview(): void {', $start ?: 0);
$method = ($start !== false && $end !== false) ? substr($controller, $start, $end - $start) : '';

$checks = [
    'POST /wishlist/remove route is registered' => str_contains($index, "\$path==='/wishlist/remove') StoreController::removeFromWishlist();"),
    'Removal endpoint requires POST and CSRF validation' => str_contains($method, 'requirePost();'),
    'Removal endpoint requires an authenticated customer' => str_contains($method, 'requireLogin();'),
    'Deletion is scoped to current user and selected product' => str_contains($method, 'DELETE FROM wishlists WHERE user_id=? AND product_id=?'),
    'Removal reports success only when a row was deleted' => str_contains($method, '$stmt->rowCount() > 0'),
    'Wishlist page marks product cards for wishlist-only action' => str_contains($view, '$wishlistPage=true'),
    'Wishlist card uses a separate POST removal form' => str_contains($card, "url('/wishlist/remove')"),
    'Removal button has accessible label and confirmation' => str_contains($card, 'aria-label="حذف <?=e($product[\'name\'])?> از علاقه‌مندی‌ها"') && str_contains($card, "confirm('این محصول از علاقه‌مندی‌های شما حذف شود؟')"),
    'Removal button is styled separately from other product-card actions' => str_contains($css, '.wishlist-remove-btn{width:100%'),
];

$failed = false;
foreach ($checks as $label => $ok) {
    echo ($ok ? 'PASS' : 'FAIL') . ' - ' . $label . PHP_EOL;
    if (!$ok) $failed = true;
}
exit($failed ? 1 : 0);
