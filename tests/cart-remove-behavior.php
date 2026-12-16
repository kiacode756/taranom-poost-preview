<?php
declare(strict_types=1);

final class CartRemoveRedirect extends RuntimeException {
    public function __construct(public readonly string $path) { parent::__construct($path); }
}

$GLOBALS['test_flash'] = null;
function requirePost(): void {
    if (($_POST['_csrf'] ?? '') !== ($_SESSION['_csrf'] ?? '')) {
        throw new RuntimeException('CSRF token mismatch');
    }
}
function flash(string $type, string $message): void { $GLOBALS['test_flash'] = [$type, $message]; }
function redirect(string $path): never { throw new CartRemoveRedirect($path); }

require dirname(__DIR__) . '/app/services/CustomerCartService.php';
require dirname(__DIR__) . '/app/controllers/StoreController.php';

function assertTrue(bool $condition, string $label): void {
    echo ($condition ? 'PASS' : 'FAIL') . ' - ' . $label . PHP_EOL;
    if (!$condition) throw new RuntimeException($label);
}

// Removing one product leaves the other product and the applicable coupon untouched.
$_SESSION = ['_csrf' => 'test-token', 'cart' => [12 => 2, 34 => 1], 'coupon' => 'SAVE10'];
$_POST = ['_csrf' => 'test-token', 'product_id' => '12'];
try { StoreController::removeFromCart(); } catch (CartRemoveRedirect $e) { assertTrue($e->path === '/cart', 'Redirects back to cart'); }
assertTrue(!isset($_SESSION['cart'][12]), 'Selected product is removed');
assertTrue(($_SESSION['cart'][34] ?? null) === 1, 'Other cart product remains');
assertTrue(($_SESSION['coupon'] ?? null) === 'SAVE10', 'Coupon remains while cart still has products');
assertTrue(($GLOBALS['test_flash'][0] ?? null) === 'success', 'Success feedback is set');

// Removing the last product empties the cart and clears the session coupon.
$_SESSION['cart'] = [34 => 1];
$_SESSION['coupon'] = 'SAVE10';
$_POST = ['_csrf' => 'test-token', 'product_id' => '34'];
try { StoreController::removeFromCart(); } catch (CartRemoveRedirect $e) { assertTrue($e->path === '/cart', 'Last-item removal redirects back to cart'); }
assertTrue(empty($_SESSION['cart']), 'Cart is empty after last item is removed');
assertTrue(!isset($_SESSION['coupon']), 'Coupon is cleared when cart becomes empty');

// A product ID not in the session cart is not treated as a successful removal.
$_SESSION['cart'] = [56 => 1];
$_POST = ['_csrf' => 'test-token', 'product_id' => '999'];
try { StoreController::removeFromCart(); } catch (CartRemoveRedirect $e) { assertTrue($e->path === '/cart', 'Unknown product ID redirects back to cart'); }
assertTrue(($_SESSION['cart'][56] ?? null) === 1, 'Unknown product ID does not change cart');
assertTrue(($GLOBALS['test_flash'][0] ?? null) === 'error', 'Unknown product ID reports an error');

// Invalid CSRF token must stop processing and leave the cart unchanged.
$_SESSION['cart'] = [78 => 1];
$_SESSION['_csrf'] = 'right-token';
$_POST = ['_csrf' => 'wrong-token', 'product_id' => '78'];
try {
    StoreController::removeFromCart();
    throw new RuntimeException('Expected CSRF rejection');
} catch (RuntimeException $e) {
    assertTrue($e->getMessage() === 'CSRF token mismatch', 'Invalid CSRF token is rejected');
}
assertTrue(($_SESSION['cart'][78] ?? null) === 1, 'Invalid CSRF request cannot remove a product');
