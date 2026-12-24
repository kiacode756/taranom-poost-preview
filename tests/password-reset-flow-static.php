<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$view = file_get_contents($root . '/app/views/login.php');
$controller = file_get_contents($root . '/app/controllers/AuthController.php');
$routes = file_get_contents($root . '/index.php');
$schema = file_get_contents($root . '/database/schema.sql');
$migration = file_get_contents($root . '/database/migrations/1.0.37-password-reset-tokens.sql');
$smtp = file_get_contents($root . '/app/services/SmtpMailer.php');
$auth = file_get_contents($root . '/app/controllers/AuthController.php');
$configExample = file_get_contents($root . '/config/config.example.php');
$account = file_get_contents($root . '/app/views/account.php');
$checks = [
  'password reset sends through SMTP rather than PHP mail' => str_contains($auth, 'SmtpMailer::sendHtml') && !str_contains($auth, 'return @mail('),
  'Gmail SMTP host, STARTTLS and AUTH LOGIN are supported' => str_contains($smtp, 'smtp.gmail.com') || str_contains($auth, "'smtp.gmail.com'") && str_contains($smtp, 'STARTTLS') && str_contains($smtp, 'AUTH LOGIN'),
  'App Password is read from private config and whitespace is removed' => str_contains($auth, "config('mail.smtp_password', '')") && str_contains($smtp, "preg_replace('/\\s+/'"),
  'example config documents Gmail SMTP settings' => str_contains($configExample, "'smtp_host' => 'smtp.gmail.com'") && str_contains($configExample, "'smtp_port' => 587"),
  'login mode exposes a forgot-password link' => str_contains($view, 'رمز عبورم را فراموش کرده‌ام') || str_contains($view, 'رمز عبورم را فراموش کرده‌ام'),
  'login page preserves reset-token access and redirects active sessions by role' =>
    str_contains($controller, '$activeUser = currentUser();')
    && str_contains($controller, "\$mode !== 'reset'")
    && str_contains($controller, "redirect((\$activeUser['role'] ?? '') === 'admin' ? '/admin' : '/account');"),
  'forgot mode asks only for account email' => str_contains($view, 'forgot-email') && str_contains($view, "url('/auth/password/forgot')"),
  'reset mode requires a valid server-checked token before rendering form' => str_contains($view, 'resetTokenValid') && str_contains($view, 'reset-password'),
  'routes exist for reset request and completion' => str_contains($routes, "'/auth/password/forgot'") && str_contains($routes, "'/auth/password/reset'"),
  'reset tokens are stored hashed and expire after 30 minutes' => str_contains($controller, "hash('sha256', \$token)") && str_contains($controller, 'INTERVAL 30 MINUTE') && str_contains($migration, 'token_hash CHAR(64)'),
  'reset token is single-use' => str_contains($controller, 'used_at = NOW()') && str_contains($controller, 'used_at IS NULL'),
  'email enumeration is prevented with a generic success message' => str_contains($controller, 'اگر حسابی با این ایمیل وجود داشته باشد، لینک بازیابی رمز برای آن ارسال می‌شود.'),
  'rate limit protects password reset requests' => str_contains($controller, "isRateLimited(\$key, 3, 60)"),
  'schema and migration both include reset token table' => str_contains($schema, 'CREATE TABLE IF NOT EXISTS password_reset_tokens') && str_contains($migration, 'CREATE TABLE IF NOT EXISTS password_reset_tokens'),
  'SMTP sender and App Password are required before issuing a reset token' => str_contains($auth, "config('mail.smtp_username', '')") && str_contains($auth, "config('mail.smtp_password', '')") && str_contains($auth, 'تنظیمات SMTP ایمیل کامل نیست'),
  'account page remains unchanged in this login-page-only enhancement' => str_contains($account, 'تغییر رمز عبور'),
];
$failed = false;
foreach ($checks as $label => $ok) { echo ($ok ? 'PASS: ' : 'FAIL: ') . $label . PHP_EOL; if (!$ok) $failed = true; }
exit($failed ? 1 : 0);
