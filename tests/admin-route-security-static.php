<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$index = file_get_contents($root . '/index.php');
$helpers = file_get_contents($root . '/app/helpers.php');
$admin = file_get_contents($root . '/app/controllers/AdminController.php');
$payment = file_get_contents($root . '/app/controllers/PaymentController.php');
$layout = file_get_contents($root . '/app/views/layout.php');

$checks = [
    'router protects /admin and nested admin routes before dispatch' =>
        str_contains($index, '$isAdminRoute = $path === \'/admin\' || str_starts_with($path, \'/admin/\');')
        && str_contains($index, 'if ($isAdminRoute) {')
        && str_contains($index, 'if (!$isAdminLoginRequest) {')
        && str_contains($index, 'requireAdmin();'),
    'only GET and POST admin login requests bypass the route guard' =>
        str_contains($index, '$isAdminLoginRequest = $path === \'/admin/login\' && in_array($method, [\'GET\', \'POST\'], true);'),
    'unauthenticated visitors are sent to the admin login page' =>
        str_contains($helpers, 'if (!$user) {') && str_contains($helpers, "redirect('/admin/login');"),
    'authenticated non-admin users receive HTTP 403' =>
        str_contains($helpers, 'if (($user[\'role\'] ?? \'\') !== \'admin\') {')
        && str_contains($helpers, 'http_response_code(403);')
        && str_contains($helpers, "'title' => 'دسترسی غیرمجاز'"),
    'every AdminController action enforces the admin role' => (function () use ($admin): bool {
        preg_match_all(
            '/public static function\s+([A-Za-z0-9_]+)\s*\([^)]*\)\s*:\s*void\s*\{([\s\S]*?)(?=\n    public static function|\n})/',
            $admin,
            $matches,
            PREG_SET_ORDER
        );
        if (!$matches) return false;
        foreach ($matches as $method) {
            if (!str_contains(substr($method[2], 0, 1000), 'requireAdmin()')) return false;
        }
        return true;
    })(),
    'admin payment verification independently enforces the admin role' =>
        str_contains($payment, 'public static function retryVerificationFromAdmin(): void')
        && str_contains(substr($payment, strpos($payment, 'public static function retryVerificationFromAdmin(): void'), 1200), 'requireAdmin();'),
    'desktop account link uses role-aware destination and label' =>
        str_contains($layout, '$accountPath = !$user ? \'/login\' : ($accountIsAdmin ? \'/admin\' : \'/account\');')
        && str_contains($layout, 'href="<?=e(url($accountPath))?>"')
        && str_contains($layout, '<?=e($accountLabel)?>'),
    'mobile account link uses the same role-aware destination and label' =>
        str_contains($layout, 'data-mobile-nav-link="account"')
        && str_contains($layout, 'href="<?=e(url($accountPath))?>"')
        && str_contains($layout, '<?=uiIcon($accountIcon)?>'),
    'footer account link uses the same role-aware destination and label' =>
        str_contains($layout, '<a href="<?=e(url($accountPath))?>"><?=e($accountLabel)?></a>'),
];

$failed = 0;
foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS' : 'FAIL') . ' - ' . $name . PHP_EOL;
    if (!$passed) $failed++;
}
echo count($checks) . ' admin security/navigation checks, ' . $failed . ' failures.' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
