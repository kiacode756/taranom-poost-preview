<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$controller = file_get_contents($root . '/app/controllers/AuthController.php');
$start = strpos($controller, 'public static function registerCustomer(): void');
$end = strpos($controller, 'public static function loginCustomer(): void', $start === false ? 0 : $start);
if ($start === false || $end === false) {
    fwrite(STDERR, "Could not locate customer registration method.\n");
    exit(1);
}
$method = substr($controller, $start, $end - $start);
$insert = strpos($method, '$stmt->execute([$email, $name, password_hash($password, PASSWORD_DEFAULT)]);');
$lookup = strpos($method, '$idStmt = db()->prepare("SELECT id FROM users WHERE email = ? AND role = \'customer\' LIMIT 1");');
$lookupExecute = strpos($method, '$idStmt->execute([$email]);');
$cleanup = strpos($method, "DELETE FROM auth_attempts WHERE attempt_key = ?");
$login = strpos($method, 'self::completeCustomerLogin($newCustomerId);');
$checks = [
    'new customer is resolved by its unique normalized email after INSERT' => $insert !== false && $lookup !== false && $lookup > $insert,
    'customer ID lookup uses both email and customer role' => $lookup !== false && str_contains($method, "SELECT id FROM users WHERE email = ? AND role = 'customer' LIMIT 1"),
    'lookup is executed before rate-limit cleanup' => $lookupExecute !== false && $cleanup !== false && $lookupExecute < $cleanup,
    'resolved customer ID is used for automatic login' => $lookup !== false && $login !== false && $lookup < $login && str_contains($method, 'self::completeCustomerLogin($newCustomerId);'),
    'missing customer ID is rejected and logged by existing error handling' => str_contains($method, 'if ($newCustomerId < 1)') && str_contains($method, 'شناسه حساب تازه‌ساخته‌شده پیدا نشد.'),
];
$failed = false;
foreach ($checks as $label => $passed) {
    echo ($passed ? 'PASS' : 'FAIL') . " - $label\n";
    if (!$passed) $failed = true;
}
exit($failed ? 1 : 0);
