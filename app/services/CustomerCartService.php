<?php
declare(strict_types=1);

/**
 * Persists signed-in customer carts across logout/login and merges guest carts on login.
 * The session remains the request-local cache; MySQL is the durable source for customers.
 */
final class CustomerCartService {
    private const MAX_QUANTITY = 20;
    private const MAX_LINES = 100;

    private static function normalizeCart(mixed $cart): array {
        if (!is_array($cart)) return [];
        $normalized = [];
        foreach ($cart as $rawId => $rawQuantity) {
            $id = filter_var((string)$rawId, FILTER_VALIDATE_INT);
            $quantity = filter_var($rawQuantity, FILTER_VALIDATE_INT);
            if ($id === false || $id === null || $id < 1 || $quantity === false || $quantity === null || $quantity < 1) continue;
            $normalized[(int)$id] = min(self::MAX_QUANTITY, (int)$quantity);
            if (count($normalized) >= self::MAX_LINES) break;
        }
        ksort($normalized, SORT_NUMERIC);
        return $normalized;
    }

    /** Merge persisted cart with the current guest cart, capping each line at the order limit. */
    public static function mergeCarts(array $savedCart, array $guestCart): array {
        $merged = self::normalizeCart($savedCart);
        foreach (self::normalizeCart($guestCart) as $productId => $quantity) {
            $merged[$productId] = min(self::MAX_QUANTITY, (int)($merged[$productId] ?? 0) + $quantity);
        }
        ksort($merged, SORT_NUMERIC);
        return array_slice($merged, 0, self::MAX_LINES, true);
    }

    private static function activeProductIds(PDO $pdo, array $cart): array {
        if (!$cart) return [];
        $ids = array_keys($cart);
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT id FROM products WHERE is_active=1 AND id IN ({$marks})");
        $stmt->execute($ids);
        return array_fill_keys(array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN)), true);
    }

    private static function replaceRows(PDO $pdo, int $userId, array $cart): array {
        $lock = $pdo->prepare("SELECT id FROM users WHERE id=? AND role='customer' FOR UPDATE");
        $lock->execute([$userId]);
        if (!$lock->fetchColumn()) throw new RuntimeException('Customer cart owner is not a customer account.');

        $cart = self::normalizeCart($cart);
        $activeIds = self::activeProductIds($pdo, $cart);
        $cart = array_filter($cart, static fn(int $quantity, int $id): bool => isset($activeIds[$id]), ARRAY_FILTER_USE_BOTH);
        $pdo->prepare('DELETE FROM customer_cart_items WHERE user_id=?')->execute([$userId]);
        if (!$cart) return [];

        $insert = $pdo->prepare('INSERT INTO customer_cart_items (user_id,product_id,quantity) VALUES (?,?,?)');
        foreach ($cart as $productId => $quantity) {
            $insert->execute([$userId, $productId, $quantity]);
        }
        return $cart;
    }

    /** Called immediately after an explicit customer login; merges guest and saved items. */
    public static function restoreAfterLogin(int $userId): bool {
        if ($userId < 1) return false;
        $guestCart = self::normalizeCart($_SESSION['cart'] ?? []);
        $pdo = null;
        try {
            $pdo = db();
            $pdo->beginTransaction();
            $owner = $pdo->prepare("SELECT id FROM users WHERE id=? AND role='customer' FOR UPDATE");
            $owner->execute([$userId]);
            if (!$owner->fetchColumn()) {
                $pdo->rollBack();
                return false;
            }
            $savedStmt = $pdo->prepare('SELECT product_id,quantity FROM customer_cart_items WHERE user_id=? FOR UPDATE');
            $savedStmt->execute([$userId]);
            $savedCart = [];
            foreach ($savedStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $savedCart[(int)$row['product_id']] = (int)$row['quantity'];
            }
            $merged = self::mergeCarts($savedCart, $guestCart);
            $activeIds = self::activeProductIds($pdo, $merged);
            $merged = array_filter($merged, static fn(int $quantity, int $id): bool => isset($activeIds[$id]), ARRAY_FILTER_USE_BOTH);
            self::replaceRowsWithoutRelocking($pdo, $userId, $merged);
            $pdo->commit();

            if ($merged) $_SESSION['cart'] = $merged;
            else unset($_SESSION['cart']);
            $_SESSION['_customer_cart_user_id'] = $userId;
            unset($_SESSION['cart_stock_validation_failed']);
            return true;
        } catch (Throwable $e) {
            if ($pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
            logApp('Customer cart restore failed: ' . $e->getMessage());
            return false;
        }
    }

    /** Same as replaceRows, but restoreAfterLogin already holds the customer row lock. */
    private static function replaceRowsWithoutRelocking(PDO $pdo, int $userId, array $cart): void {
        $pdo->prepare('DELETE FROM customer_cart_items WHERE user_id=?')->execute([$userId]);
        if (!$cart) return;
        $insert = $pdo->prepare('INSERT INTO customer_cart_items (user_id,product_id,quantity) VALUES (?,?,?)');
        foreach (self::normalizeCart($cart) as $productId => $quantity) {
            $insert->execute([$userId, $productId, $quantity]);
        }
    }

    /** Bootstrap hook for existing sessions and Remember Me restorations. */
    public static function restoreForCurrentCustomer(): void {
        $userId = (int)($_SESSION['user_id'] ?? 0);
        if ($userId < 1 || (int)($_SESSION['_customer_cart_user_id'] ?? 0) === $userId) return;
        self::restoreAfterLogin($userId);
    }

    /** Persist the current session cart; guest carts intentionally remain session-only. */
    public static function persistForCurrentUser(): bool {
        $userId = (int)($_SESSION['user_id'] ?? 0);
        if ($userId < 1) return true;
        if ((int)($_SESSION['_customer_cart_user_id'] ?? 0) !== $userId) {
            if (!self::restoreAfterLogin($userId)) return false;
        }
        $pdo = null;
        try {
            $pdo = db();
            $pdo->beginTransaction();
            $cart = self::normalizeCart($_SESSION['cart'] ?? []);
            $cart = self::replaceRows($pdo, $userId, $cart);
            $pdo->commit();
            if ($cart) $_SESSION['cart'] = $cart;
            else unset($_SESSION['cart']);
            $_SESSION['_customer_cart_user_id'] = $userId;
            return true;
        } catch (Throwable $e) {
            if ($pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
            logApp('Customer cart save failed: ' . $e->getMessage());
            return false;
        }
    }

    /** Empty the durable cart after an order has successfully entered the payment flow. */
    public static function clearForUser(int $userId): bool {
        if ($userId < 1) return false;
        try {
            db()->prepare('DELETE FROM customer_cart_items WHERE user_id=?')->execute([$userId]);
            if ((int)($_SESSION['user_id'] ?? 0) === $userId) {
                unset($_SESSION['cart'], $_SESSION['cart_stock_validation_failed']);
                $_SESSION['_customer_cart_user_id'] = $userId;
            }
            return true;
        } catch (Throwable $e) {
            logApp('Customer cart clear failed: ' . $e->getMessage());
            return false;
        }
    }
}
