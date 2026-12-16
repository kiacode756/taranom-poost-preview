<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/helpers.php';

$cases = [
    '  User.Name@Example.COM  ' => 'user.name@example.com',
    'ADMIN@EXAMPLE.COM' => 'admin@example.com',
];
foreach ($cases as $input => $expected) {
    if (normalizeEmail($input) !== $expected) {
        fwrite(STDERR, "Email normalization failed for {$input}\n");
        exit(1);
    }
}
$password = 'Taranom-Test-Password-2026!';
$hash = password_hash($password, PASSWORD_DEFAULT);
if (!password_verify($password, $hash) || password_verify($password . 'x', $hash)) {
    fwrite(STDERR, "Password hashing test failed\n");
    exit(1);
}
echo "Customer email normalization and password hashing tests passed.\n";
