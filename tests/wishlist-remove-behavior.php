<?php
declare(strict_types=1);

final class WishlistRemoveRedirect extends RuntimeException {
    public function __construct(public readonly string $path) { parent::__construct($path); }
}

$GLOBALS['wishlist_rows'] = [
    ['user_id' => 7, 'product_id' => 12],
    ['user_id' => 7, 'product_id' => 34],
    ['user_id' => 9, 'product_id' => 12],
];
$GLOBALS['wishlist_flash'] = null;
$GLOBALS['wishlist_user'] = ['id' => 7];

function requirePost(): void {
    if (($_POST['_csrf'] ?? '') !== ($_SESSION['_csrf'] ?? '')) {
        throw new RuntimeException('CSRF token mismatch');
    }
}
function requireLogin(): array { return $GLOBALS['wishlist_user']; }
function flash(string $type, string $message): void { $GLOBALS['wishlist_flash'] = [$type, $message]; }
function redirect(string $path): never { throw new WishlistRemoveRedirect($path); }

final class WishlistRemoveFakeStatement {
    private int $affected = 0;
    public function __construct(private readonly string $sql) {}
    public function execute(array $params): bool {
        if (!str_starts_with($this->sql, 'DELETE FROM wishlists WHERE user_id=? AND product_id=?')) {
            throw new RuntimeException('Unexpected SQL: ' . $this->sql);
        }
        [$userId, $productId] = array_map('intval', $params);
        $before = count($GLOBALS['wishlist_rows']);
        $GLOBALS['wishlist_rows'] = array_values(array_filter(
            $GLOBALS['wishlist_rows'],
            static fn(array $row): bool => !((int)$row['user_id'] === $userId && (int)$row['product_id'] === $productId)
        ));
        $this->affected = $before - count($GLOBALS['wishlist_rows']);
        return true;
    }
    public function rowCount(): int { return $this->affected; }
}
final class WishlistRemoveFakeDb {
    public function prepare(string $sql): WishlistRemoveFakeStatement { return new WishlistRemoveFakeStatement($sql); }
}
function db(): WishlistRemoveFakeDb { return new WishlistRemoveFakeDb(); }

require dirname(__DIR__) . '/app/controllers/StoreController.php';

function assertWishlist(bool $condition, string $label): void {
    echo ($condition ? 'PASS' : 'FAIL') . ' - ' . $label . PHP_EOL;
    if (!$condition) throw new RuntimeException($label);
}

$_SESSION = ['_csrf' => 'correct-token'];
$_POST = ['_csrf' => 'correct-token', 'product_id' => '12'];
try { StoreController::removeFromWishlist(); }
catch (WishlistRemoveRedirect $e) { assertWishlist($e->path === '/wishlist', 'Redirects back to wishlist'); }
assertWishlist(!in_array(['user_id' => 7, 'product_id' => 12], $GLOBALS['wishlist_rows'], true), 'Selected customer-product relation is removed');
assertWishlist(in_array(['user_id' => 7, 'product_id' => 34], $GLOBALS['wishlist_rows'], true), 'Other wishlist product remains');
assertWishlist(in_array(['user_id' => 9, 'product_id' => 12], $GLOBALS['wishlist_rows'], true), 'Same product saved by another customer remains untouched');
assertWishlist(($GLOBALS['wishlist_flash'][0] ?? null) === 'success', 'Successful removal reports success');

$_POST = ['_csrf' => 'correct-token', 'product_id' => '999'];
try { StoreController::removeFromWishlist(); }
catch (WishlistRemoveRedirect $e) { assertWishlist($e->path === '/wishlist', 'Unknown item redirects back to wishlist'); }
assertWishlist(($GLOBALS['wishlist_flash'][0] ?? null) === 'error', 'Unknown item reports an error');

$_POST = ['_csrf' => 'correct-token', 'product_id' => '0'];
try { StoreController::removeFromWishlist(); }
catch (WishlistRemoveRedirect $e) { assertWishlist($e->path === '/wishlist', 'Invalid product ID redirects back to wishlist'); }
assertWishlist(($GLOBALS['wishlist_flash'][0] ?? null) === 'error', 'Invalid product ID is rejected');

$_POST = ['_csrf' => 'wrong-token', 'product_id' => '34'];
try {
    StoreController::removeFromWishlist();
    throw new RuntimeException('Expected CSRF rejection');
} catch (RuntimeException $e) {
    assertWishlist($e->getMessage() === 'CSRF token mismatch', 'Invalid CSRF token is rejected');
}
assertWishlist(in_array(['user_id' => 7, 'product_id' => 34], $GLOBALS['wishlist_rows'], true), 'Invalid CSRF request cannot delete wishlist item');
