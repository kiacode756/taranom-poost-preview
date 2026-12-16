<?php
declare(strict_types=1);

final class StockGuardRedirect extends RuntimeException {
    public function __construct(public readonly string $path) { parent::__construct($path); }
}

final class StockGuardStatement {
    private array|false $row = false;
    public function __construct(private string $sql) {}
    public function execute(array $params = []): bool {
        $id = (int)($params[0] ?? 0);
        $products = $GLOBALS['stock_guard_products'] ?? [];
        $this->row = $products[$id] ?? false;
        if ($this->row && str_contains($this->sql, 'is_active=1') && (int)$this->row['is_active'] !== 1) {
            $this->row = false;
        }
        return true;
    }
    public function fetch(int $mode = PDO::FETCH_DEFAULT): array|false { return $this->row; }
}

final class StockGuardDatabase {
    public function prepare(string $sql): StockGuardStatement { return new StockGuardStatement($sql); }
}

$GLOBALS['stock_guard_flash'] = null;
$GLOBALS['stock_guard_products'] = [
    1 => ['id'=>1,'name'=>'محصول یک','slug'=>'product-one','stock'=>3,'is_active'=>1],
    2 => ['id'=>2,'name'=>'محصول دو','slug'=>'product-two','stock'=>2,'is_active'=>1],
];
function db(): StockGuardDatabase { return new StockGuardDatabase(); }
function requirePost(): void {
    if (($_POST['_csrf'] ?? '') !== ($_SESSION['_csrf'] ?? '')) throw new RuntimeException('CSRF token mismatch');
}
function flash(string $type, string $message): void { $GLOBALS['stock_guard_flash'] = [$type, $message]; }
function redirect(string $path): never { throw new StockGuardRedirect($path); }

require dirname(__DIR__) . '/app/services/CustomerCartService.php';
require dirname(__DIR__) . '/app/controllers/StoreController.php';
require dirname(__DIR__) . '/app/controllers/CheckoutController.php';

function stockAssert(bool $condition, string $label): void {
    echo ($condition ? 'PASS' : 'FAIL') . ' - ' . $label . PHP_EOL;
    if (!$condition) throw new RuntimeException($label);
}
function invokeStockGuard(callable $call, string $expectedPath): void {
    try { $call(); throw new RuntimeException('Expected redirect to ' . $expectedPath); }
    catch (StockGuardRedirect $redirect) { stockAssert($redirect->path === $expectedPath, 'Redirects to ' . $expectedPath); }
}

// Adding more than remaining stock is rejected; it is never silently clamped.
$_SESSION = ['_csrf'=>'t','cart'=>[]];
$_POST = ['_csrf'=>'t','product_id'=>'1','quantity'=>'4'];
invokeStockGuard(fn() => StoreController::addToCart(), '/product/product-one');
stockAssert(empty($_SESSION['cart']), 'Over-stock add leaves the cart empty');
stockAssert(($GLOBALS['stock_guard_flash'][0] ?? '') === 'error', 'Over-stock add shows an error');
stockAssert(str_contains($GLOBALS['stock_guard_flash'][1] ?? '', 'فقط 3 عدد'), 'Add error reports actual stock');

// Adding another quantity that would push the existing cart above stock is also rejected.
$_SESSION['cart'] = [1=>2];
$_POST = ['_csrf'=>'t','product_id'=>'1','quantity'=>'2'];
invokeStockGuard(fn() => StoreController::addToCart(), '/cart');
stockAssert(($_SESSION['cart'][1] ?? null) === 2, 'Over-stock additional add preserves existing quantity');

// Adding exactly the remaining stock succeeds.
$_SESSION['cart'] = [1=>2];
$_POST = ['_csrf'=>'t','product_id'=>'1','quantity'=>'1'];
invokeStockGuard(fn() => StoreController::addToCart(), '/cart');
stockAssert(($_SESSION['cart'][1] ?? null) === 3, 'Adding exactly up to stock succeeds');
stockAssert(($GLOBALS['stock_guard_flash'][0] ?? '') === 'success', 'Valid add shows success');

// Cart update validates all line quantities before applying any of them.
$_SESSION['cart'] = [1=>1,2=>1];
$_POST = ['_csrf'=>'t','quantity'=>[1=>'2',2=>'3']];
invokeStockGuard(fn() => StoreController::updateCart(), '/cart');
stockAssert($_SESSION['cart'] === [1=>1,2=>1], 'A failed multi-item update applies no partial changes');
stockAssert(str_contains($GLOBALS['stock_guard_flash'][1] ?? '', 'فقط 2 عدد'), 'Cart update reports the actual available stock');
stockAssert(str_contains($GLOBALS['stock_guard_flash'][1] ?? '', 'هیچ‌یک از تغییرات اعمال نشد'), 'Cart update explains that no changes were applied');
stockAssert(!empty($_SESSION['cart_stock_validation_failed']), 'Failed cart update requires explicit correction before checkout');

// A valid update to the available limits is accepted.
$_SESSION['cart'] = [1=>1,2=>1];
$_POST = ['_csrf'=>'t','quantity'=>[1=>'3',2=>'2']];
invokeStockGuard(fn() => StoreController::updateCart(), '/cart');
stockAssert($_SESSION['cart'] === [1=>3,2=>2], 'Valid cart update saves quantities within stock');
stockAssert(empty($_SESSION['cart_stock_validation_failed']), 'Valid cart update clears the checkout block');

// Zero quantity removes an item.
$_SESSION['cart'] = [1=>2,2=>1];
$_POST = ['_csrf'=>'t','quantity'=>[1=>'0',2=>'1']];
invokeStockGuard(fn() => StoreController::updateCart(), '/cart');
stockAssert(!isset($_SESSION['cart'][1]) && ($_SESSION['cart'][2] ?? null) === 1, 'Zero quantity removes only that line');

// Invalid values such as quantity 21 are rejected, not silently reduced.
$_SESSION['cart'] = [1=>1];
$_POST = ['_csrf'=>'t','quantity'=>[1=>'21']];
invokeStockGuard(fn() => StoreController::updateCart(), '/cart');
stockAssert($_SESSION['cart'] === [1=>1], 'Quantity above the per-order cap is rejected without changing cart');

// Checkout GET also blocks an old cart if stock was reduced after the item was added.
$GLOBALS['stock_guard_checkout_items'] = [
    ['product'=>['id'=>1,'name'=>'محصول یک','stock'=>2],'quantity'=>3,'line_total'=>300],
];
function requireCustomer(): array { return ['id'=>5,'email'=>'customer@example.test']; }
function cartItems(): array { return $GLOBALS['stock_guard_checkout_items']; }
invokeStockGuard(fn() => CheckoutController::page(), '/cart');
stockAssert(str_contains($GLOBALS['stock_guard_flash'][1] ?? '', 'موجودی فعلی: 2'), 'Checkout guard reports the live stock after it changed');
stockAssert(!empty($_SESSION['cart_stock_validation_failed']), 'Checkout stock failure blocks checkout until cart is corrected');

echo "Cart and checkout stock-guard behavior tests passed.\n";
