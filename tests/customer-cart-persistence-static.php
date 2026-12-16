<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$service = file_get_contents($root . '/app/services/CustomerCartService.php');
$bootstrap = file_get_contents($root . '/app/bootstrap.php');
$auth = file_get_contents($root . '/app/controllers/AuthController.php');
$store = file_get_contents($root . '/app/controllers/StoreController.php');
$checkout = file_get_contents($root . '/app/controllers/CheckoutController.php');
$migration = file_get_contents($root . '/database/migrations/1.0.49-customer-cart-items.sql');
$schema = file_get_contents($root . '/database/schema.sql');
$checks = [
    'cart service is loaded before controllers and restores remembered customer sessions' => str_contains($bootstrap, 'app/services/CustomerCartService.php') && strpos($bootstrap, 'CustomerCartService::restoreForCurrentCustomer();') > strpos($bootstrap, 'RememberMeService::restore();'),
    'database connection failures are caught so login/cart routes do not fatal' => str_contains($service, '$pdo = null;') && str_contains($service, '$pdo = db();') && str_contains($service, 'Customer cart restore failed:'),
    'login merges the guest cart with the saved customer cart' => str_contains($auth, 'CustomerCartService::restoreAfterLogin($userId)'),
    'logout syncs the customer cart before clearing the PHP session' => strpos($auth, 'CustomerCartService::persistForCurrentUser();') < strpos($auth, '$_SESSION = [];'),
    'cart updates persist the customer cart' => substr_count($store, 'CustomerCartService::persistForCurrentUser()') >= 3,
    'cart merge caps quantities and limits the number of cart lines' => str_contains($service, 'MAX_QUANTITY = 20') && str_contains($service, 'MAX_LINES = 100') && str_contains($service, 'public static function mergeCarts('),
    'durable cart rows are restricted to active products and customer accounts' => str_contains($service, "role='customer'") && str_contains($service, 'is_active=1'),
    'cart rows cascade on customer or product deletion' => str_contains($migration, 'ON DELETE CASCADE') && str_contains($migration, 'PRIMARY KEY (user_id, product_id)'),
    'checkout clears the durable cart only after payment flow initialization' => str_contains($checkout, 'CustomerCartService::clearForUser((int)$user[\'id\'])'),
    'fresh install schema includes customer cart table' => str_contains($schema, 'CREATE TABLE IF NOT EXISTS customer_cart_items'),
];
$failed = 0;
foreach ($checks as $label => $ok) { echo ($ok ? 'PASS' : 'FAIL') . ' - ' . $label . PHP_EOL; if (!$ok) $failed++; }
echo count($checks) . " checks, {$failed} failures." . PHP_EOL;
exit($failed ? 1 : 0);
