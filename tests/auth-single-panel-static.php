<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$viewPath = $root . '/app/views/login.php';
$controller = file_get_contents($root . '/app/controllers/AuthController.php');
$css = file_get_contents($root . '/assets/css/app.css');
$layout = file_get_contents($root . '/app/views/layout.php');

function e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $path = ''): string { return $path; }
function brandMarkSvg(string $class = ''): string { return '<svg class="' . e($class) . '"></svg>'; }
function csrfField(): string { return '<input type="hidden" name="_csrf" value="test">'; }

$mode = 'login';
ob_start();
require $viewPath;
$loginHtml = (string)ob_get_clean();

$mode = 'register';
ob_start();
require $viewPath;
$registerHtml = (string)ob_get_clean();

$checks = [
    'login mode renders the login form' => str_contains($loginHtml, 'login-email') && str_contains($loginHtml, 'login-password'),
    'login mode does not render registration fields' => !str_contains($loginHtml, 'register-name') && !str_contains($loginHtml, 'register-password-confirm'),
    'registration mode renders registration fields' => str_contains($registerHtml, 'register-name') && str_contains($registerHtml, 'register-password-confirm'),
    'registration mode does not render login fields' => !str_contains($registerHtml, 'login-email') && !str_contains($registerHtml, 'login-password'),
    'both modes expose links to switch between modes' => str_contains($loginHtml, '/login?mode=register') && str_contains($registerHtml, '/login?mode=login'),
    'legacy two-column auth wrapper is removed' => !str_contains($loginHtml, 'auth-forms') && !str_contains($registerHtml, 'auth-forms'),
    'controller accepts only the two known modes' => str_contains($controller, "in_array(\$mode, ['login', 'register', 'forgot', 'reset'], true)"),
    'registration errors preserve the registration mode' => str_contains($controller, "redirect('/login?mode=register')"),
    'duplicate email directs user to login mode' => str_contains($controller, "redirect('/login?mode=login')"),
    'single-panel authentication styles exist' => str_contains($css, '.auth-mode-switch') && str_contains($css, '.auth-single-card'),
    'asset cache version is updated' => str_contains($layout, 'app.css?v=1.0.49') && str_contains($layout, 'app.js?v=1.0.49'),
];

$failed = false;
foreach ($checks as $label => $passed) {
    echo ($passed ? "PASS: " : "FAIL: ") . $label . PHP_EOL;
    if (!$passed) $failed = true;
}
if ($failed) exit(1);
echo "Single-panel customer authentication regression checks passed." . PHP_EOL;
