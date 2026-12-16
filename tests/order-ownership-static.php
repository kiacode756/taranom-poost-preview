<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$store = file_get_contents($root . '/app/controllers/StoreController.php');
$checkout = file_get_contents($root . '/app/controllers/CheckoutController.php');
$helpers = file_get_contents($root . '/app/helpers.php');
$auth = file_get_contents($root . '/app/controllers/AuthController.php');
$schema = file_get_contents($root . '/database/schema.sql');
$checks = [
    'account uses customer-only guard' => str_contains($store, '$user = requireCustomer();'),
    'account query scopes by user id' => str_contains($store, 'WHERE o.user_id = ?'),
    'account query scopes by email' => str_contains($store, 'AND o.customer_email = u.email'),
    'account query excludes orders before account creation' => str_contains($store, 'AND o.created_at >= u.created_at'),
    'checkout stores customer email snapshot' => str_contains($checkout, 'customer_email,customer_name'),
    'checkout requires customer account' => str_contains($checkout, '$user=requireCustomer();'),
    'customer session binds email' => str_contains($helpers, '$_SESSION[\'customer_email\'] = $dbEmail;'),
    'login session stores email binding' => str_contains($auth, '$_SESSION[\'customer_email\'] = $email;'),
    'fresh schema includes customer email snapshot' => str_contains($schema, 'customer_email VARCHAR(190) NULL'),
];
$failed = [];
foreach ($checks as $label => $ok) {
    echo ($ok ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
    if (!$ok) $failed[] = $label;
}
exit($failed ? 1 : 0);
