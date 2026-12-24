<?php
declare(strict_types=1);

final class AuthController {
    public static function loginPage(): void {
        $mode = (string)($_GET['mode'] ?? 'login');
        if (!in_array($mode, ['login', 'register', 'forgot', 'reset'], true)) $mode = 'login';
        // Keep password-reset links usable with an existing session, but route active
        // sessions to the correct area so admin sessions never enter the customer login loop.
        $activeUser = currentUser();
        if ($activeUser && $mode !== 'reset') {
            redirect(($activeUser['role'] ?? '') === 'admin' ? '/admin' : '/account');
        }
        $resetToken = (string)($_GET['token'] ?? '');
        $resetTokenValid = false;
        if ($mode === 'reset' && preg_match('/^[a-f0-9]{64}$/', $resetToken)) {
            try {
                $tokenStmt = db()->prepare('SELECT id FROM password_reset_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1');
                $tokenStmt->execute([hash('sha256', $resetToken)]);
                $resetTokenValid = (bool)$tokenStmt->fetchColumn();
            } catch (Throwable $e) {
                logApp('Password reset token lookup failed: ' . $e->getMessage());
            }
        }
        $titles = ['login' => 'ورود به حساب کاربری', 'register' => 'ساخت حساب کاربری', 'forgot' => 'بازیابی رمز عبور', 'reset' => 'انتخاب رمز جدید'];
        render('login', [
            'title' => $titles[$mode],
            'mode' => $mode,
            'resetToken' => $resetToken,
            'resetTokenValid' => $resetTokenValid,
        ]);
    }

    private static function clientIp(): string {
        return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    }

    private static function attemptKey(string $scope, string $identity): string {
        return $scope . ':' . hash('sha256', self::clientIp() . '|' . mbSafeLower($identity));
    }

    private static function isRateLimited(string $key, int $maxAttempts = 8, int $minutes = 15): bool {
        $minutes = max(1, min(1440, $minutes));
        $stmt = db()->prepare("SELECT COUNT(*) FROM auth_attempts WHERE attempt_key = ? AND created_at > DATE_SUB(NOW(), INTERVAL {$minutes} MINUTE)");
        $stmt->execute([$key]);
        return (int)$stmt->fetchColumn() >= $maxAttempts;
    }

    private static function recordFailedAttempt(string $key): void {
        db()->prepare('INSERT INTO auth_attempts (attempt_key) VALUES (?)')->execute([$key]);
    }

    private static function completeCustomerLogin(int $userId, bool $rememberMe = false): never {
        $stmt = db()->prepare("SELECT email FROM users WHERE id = ? AND role = 'customer' LIMIT 1");
        $stmt->execute([$userId]);
        $email = normalizeEmail((string)$stmt->fetchColumn());
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'اطلاعات حساب مشتری معتبر نیست. دوباره وارد شوید.');
            redirect('/login');
        }
        session_regenerate_id(true);
        rotateCsrfToken();
        unset($_SESSION['admin_user_id'], $_SESSION['admin_authenticated_at'], $_SESSION['admin_last_activity_at']);
        $_SESSION['user_id'] = $userId;
        $_SESSION['customer_email'] = $email;
        $cartPersistenceReady = CustomerCartService::restoreAfterLogin($userId);
        $rememberEnabled = false;
        if ($rememberMe) {
            $rememberEnabled = RememberMeService::issue($userId);
        } else {
            RememberMeService::revokeCurrent();
        }
        $next = (string)($_SESSION['after_login'] ?? '/account');
        unset($_SESSION['after_login']);
        if (!str_starts_with($next, '/') || str_starts_with($next, '//')) $next = '/account';
        if (!$cartPersistenceReady) {
            flash('info', 'ورود موفق بود، اما ذخیره ماندگار سبد خرید فعال نشد. فایل مهاجرت نسخه ۱.۰.۴۹ را اجرا کنید.');
        } elseif ($rememberMe && !$rememberEnabled) {
            flash('info', 'ورود موفق بود، اما ذخیره ماندگار ورود فعال نشد. اجرای مهاجرت دیتابیس را بررسی کنید.');
        } else {
            flash('success', 'با موفقیت وارد حساب کاربری شدید.');
        }
        redirect($next);
    }

    public static function registerCustomer(): void {
        requirePost();
        if (!consumeRequestRateLimit('customer-register', 5, 3600)) {
            flash('error', 'تعداد درخواست‌های ثبت‌نام از این اتصال زیاد است. یک ساعت دیگر دوباره تلاش کنید.');
            redirect('/login?mode=register');
        }
        $name = postString('name', 160);
        $email = normalizeEmail(postString('email', 190));
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['password_confirmation'] ?? '');
        $key = self::attemptKey('customer-register', 'registration');

        if (self::isRateLimited($key, 5, 15)) {
            flash('error', 'تعداد تلاش‌های ثبت‌نام زیاد است. ۱۵ دقیقه دیگر دوباره امتحان کنید.');
            redirect('/login?mode=register');
        }
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            self::recordFailedAttempt($key);
            flash('error', 'نام و نشانی ایمیل معتبر را وارد کنید.');
            redirect('/login?mode=register');
        }
        if (strlen($password) < 12 || strlen($password) > 72) {
            self::recordFailedAttempt($key);
            flash('error', 'رمز عبور باید حداقل ۱۲ و حداکثر ۷۲ بایت باشد. از رمز طولانی و منحصربه‌فرد استفاده کنید.');
            redirect('/login?mode=register');
        }
        if (!hash_equals($password, $confirm)) {
            self::recordFailedAttempt($key);
            flash('error', 'تکرار رمز عبور با رمز اصلی یکسان نیست.');
            redirect('/login?mode=register');
        }

        try {
            $stmt = db()->prepare("INSERT INTO users (email, name, password_hash, role) VALUES (?, ?, ?, 'customer')");
            $stmt->execute([$email, $name, password_hash($password, PASSWORD_DEFAULT)]);
            // Resolve the newly created customer by the normalized, unique email.
            // This avoids relying on connection-level AUTO_INCREMENT state during
            // automatic login and guarantees that the selected row is this account.
            $idStmt = db()->prepare("SELECT id FROM users WHERE email = ? AND role = 'customer' LIMIT 1");
            $idStmt->execute([$email]);
            $newCustomerId = (int)$idStmt->fetchColumn();
            if ($newCustomerId < 1) {
                throw new RuntimeException('شناسه حساب تازه‌ساخته‌شده پیدا نشد.');
            }
            db()->prepare('DELETE FROM auth_attempts WHERE attempt_key = ?')->execute([$key]);
            self::completeCustomerLogin($newCustomerId);
        } catch (PDOException $e) {
            if ((string)$e->getCode() === '23000') {
                flash('error', 'با این ایمیل قبلاً حساب ساخته شده است؛ وارد حساب شوید.');
                redirect('/login?mode=login');
            }
            logApp('Customer registration failed: ' . $e->getMessage());
            flash('error', 'ثبت‌نام انجام نشد. دوباره تلاش کنید.');
            redirect('/login?mode=register');
        } catch (Throwable $e) {
            logApp('Customer registration failed: ' . $e->getMessage());
            flash('error', 'ثبت‌نام انجام نشد. دوباره تلاش کنید.');
            redirect('/login?mode=register');
        }
    }

    public static function loginCustomer(): void {
        requirePost();
        if (!consumeRequestRateLimit('customer-login', 12, 900)) {
            flash('error', 'تعداد تلاش‌های ورود از این اتصال زیاد است. ۱۵ دقیقه دیگر دوباره امتحان کنید.');
            redirect('/login');
        }
        $email = normalizeEmail(postString('email', 190));
        $password = (string)($_POST['password'] ?? '');
        $rememberMe = (string)($_POST['remember_me'] ?? '') === '1';
        $key = self::attemptKey('customer-login', $email !== '' ? $email : 'missing-email');

        if (self::isRateLimited($key, 8, 15)) {
            flash('error', 'تلاش‌های ورود بیش از حد بوده است. ۱۵ دقیقه دیگر دوباره امتحان کنید.');
            redirect('/login');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            self::recordFailedAttempt($key);
            flash('error', 'ایمیل و رمز عبور معتبر را وارد کنید.');
            redirect('/login');
        }

        $stmt = db()->prepare("SELECT id, password_hash FROM users WHERE email = ? AND role = 'customer' LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user || empty($user['password_hash']) || !password_verify($password, (string)$user['password_hash'])) {
            self::recordFailedAttempt($key);
            flash('error', 'ایمیل یا رمز عبور صحیح نیست.');
            redirect('/login');
        }

        db()->prepare('DELETE FROM auth_attempts WHERE attempt_key = ?')->execute([$key]);
        if (password_needs_rehash((string)$user['password_hash'], PASSWORD_DEFAULT)) {
            db()->prepare('UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?')
                ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }
        self::completeCustomerLogin((int)$user['id'], $rememberMe);
    }

    /** Send a password-reset link through authenticated SMTP (Gmail App Password supported). */
    private static function sendPasswordResetEmail(string $email, string $token): bool {
        require_once APP_ROOT . '/app/services/SmtpMailer.php';

        $fromAddress = trim((string)config('mail.from_address', ''));
        $fromName = trim((string)config('mail.from_name', 'ترنم پوست'));
        $smtp = [
            'host' => (string)config('mail.smtp_host', 'smtp.gmail.com'),
            'port' => (int)config('mail.smtp_port', 587),
            'encryption' => (string)config('mail.smtp_encryption', 'tls'),
            'username' => (string)config('mail.smtp_username', ''),
            'password' => (string)config('mail.smtp_password', ''),
            'timeout' => (int)config('mail.smtp_timeout', 20),
        ];

        if ($fromAddress === '' || !filter_var($fromAddress, FILTER_VALIDATE_EMAIL)) return false;
        if (!filter_var($smtp['username'], FILTER_VALIDATE_EMAIL) || trim($smtp['password']) === '') return false;

        $baseUrl = rtrim((string)config('app_url', ''), '/');
        if ($baseUrl === '' || !filter_var($baseUrl, FILTER_VALIDATE_URL)) return false;
        $resetUrl = $baseUrl . '/login?mode=reset&token=' . rawurlencode($token);
        $safeUrl = htmlspecialchars($resetUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $body = '<!doctype html><html lang="fa" dir="rtl"><meta charset="UTF-8"><body style="font-family:Tahoma,Arial,sans-serif;line-height:2;color:#333">'
            . '<h2>بازیابی رمز عبور ترنم پوست</h2><p>برای انتخاب رمز عبور جدید روی دکمه زیر کلیک کنید. این لینک تا ۳۰ دقیقه معتبر است و فقط یک بار استفاده می‌شود.</p>'
            . '<p><a href="' . $safeUrl . '" style="display:inline-block;background:#7a2943;color:#fff;padding:10px 22px;border-radius:8px;text-decoration:none">تغییر رمز عبور</a></p>'
            . '<p>اگر این درخواست را شما ثبت نکرده‌اید، این ایمیل را نادیده بگیرید.</p><p style="font-size:12px;color:#777">ترنم پوست</p></body></html>';

        try {
            return SmtpMailer::sendHtml(
                $smtp,
                $fromAddress,
                $fromName,
                $email,
                'بازیابی رمز عبور ترنم پوست',
                $body
            );
        } catch (Throwable $e) {
            logApp('Password reset SMTP delivery failed: ' . $e->getMessage());
            return false;
        }
    }

    public static function requestPasswordReset(): void {
        requirePost();
        if (!consumeRequestRateLimit('customer-password-reset', 5, 3600)) {
            flash('info', 'درخواست‌های بازیابی از این اتصال زیاد است. کمی بعد دوباره تلاش کنید.');
            redirect('/login?mode=forgot');
        }
        $email = normalizeEmail(postString('email', 190));
        $key = self::attemptKey('customer-password-reset', $email !== '' ? $email : 'missing-email');
        if (self::isRateLimited($key, 3, 60)) {
            flash('info', 'اگر حسابی با این ایمیل وجود داشته باشد، لینک بازیابی ارسال می‌شود. کمی بعد دوباره بررسی کنید.');
            redirect('/login?mode=forgot');
        }
        self::recordFailedAttempt($key);

        $fromAddress = trim((string)config('mail.from_address', ''));
        $smtpUsername = trim((string)config('mail.smtp_username', ''));
        $smtpPassword = preg_replace('/\s+/', '', (string)config('mail.smtp_password', '')) ?? '';
        $smtpHost = trim((string)config('mail.smtp_host', 'smtp.gmail.com'));
        $smtpPort = (int)config('mail.smtp_port', 587);
        $smtpEncryption = strtolower(trim((string)config('mail.smtp_encryption', 'tls')));
        if (
            $fromAddress === '' || !filter_var($fromAddress, FILTER_VALIDATE_EMAIL)
            || !filter_var($smtpUsername, FILTER_VALIDATE_EMAIL) || $smtpPassword === ''
            || $smtpHost === '' || $smtpPort < 1 || $smtpPort > 65535
            || !in_array($smtpEncryption, ['tls', 'ssl'], true)
        ) {
            flash('error', 'تنظیمات SMTP ایمیل کامل نیست. آدرس Gmail، نام کاربری، App Password، سرور و پورت را بررسی کنید.');
            redirect('/login?mode=forgot');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            flash('info', 'اگر حسابی با این ایمیل وجود داشته باشد، لینک بازیابی ارسال می‌شود.');
            redirect('/login?mode=forgot');
        }

        try {
            $userStmt = db()->prepare("SELECT id FROM users WHERE email = ? AND role = 'customer' LIMIT 1");
            $userStmt->execute([$email]);
            $userId = (int)$userStmt->fetchColumn();
            if ($userId > 0) {
                $token = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $token);
                db()->beginTransaction();
                db()->prepare('DELETE FROM password_reset_tokens WHERE email = ? AND used_at IS NULL')->execute([$email]);
                db()->prepare('INSERT INTO password_reset_tokens (email, token_hash, expires_at, request_ip) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE), ?)')
                    ->execute([$email, $tokenHash, self::clientIp()]);
                db()->commit();
                if (!self::sendPasswordResetEmail($email, $token)) {
                    db()->prepare('DELETE FROM password_reset_tokens WHERE token_hash = ?')->execute([$tokenHash]);
                    logApp('Password reset email could not be sent; check SMTP host, port, TLS, sender, Gmail username and App Password configuration.');
                }
            }
            flash('success', 'اگر حسابی با این ایمیل وجود داشته باشد، لینک بازیابی رمز برای آن ارسال می‌شود.');
        } catch (Throwable $e) {
            if (db()->inTransaction()) db()->rollBack();
            logApp('Password reset request failed: ' . $e->getMessage());
            flash('error', 'درخواست بازیابی انجام نشد. کمی بعد دوباره تلاش کنید.');
        }
        redirect('/login?mode=forgot');
    }

    public static function resetCustomerPassword(): void {
        requirePost();
        $token = trim((string)($_POST['token'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['password_confirmation'] ?? '');
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            flash('error', 'لینک بازیابی نامعتبر یا منقضی شده است.');
            redirect('/login?mode=forgot');
        }
        if (strlen($password) < 12 || strlen($password) > 72) {
            flash('error', 'رمز جدید باید حداقل ۱۲ و حداکثر ۷۲ بایت باشد.');
            redirect('/login?mode=reset&token=' . rawurlencode($token));
        }
        if (!hash_equals($password, $confirm)) {
            flash('error', 'تکرار رمز جدید یکسان نیست.');
            redirect('/login?mode=reset&token=' . rawurlencode($token));
        }

        try {
            db()->beginTransaction();
            $tokenStmt = db()->prepare('SELECT email FROM password_reset_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1 FOR UPDATE');
            $tokenStmt->execute([hash('sha256', $token)]);
            $email = normalizeEmail((string)$tokenStmt->fetchColumn());
            if ($email === '') {
                db()->rollBack();
                flash('error', 'لینک بازیابی نامعتبر یا منقضی شده است.');
                redirect('/login?mode=forgot');
            }
            $userStmt = db()->prepare("SELECT id FROM users WHERE email = ? AND role = 'customer' LIMIT 1 FOR UPDATE");
            $userStmt->execute([$email]);
            $userId = (int)$userStmt->fetchColumn();
            if ($userId < 1) {
                db()->rollBack();
                flash('error', 'حساب مشتری برای این لینک پیدا نشد.');
                redirect('/login?mode=forgot');
            }
            db()->prepare('UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?')
                ->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
            db()->prepare('UPDATE password_reset_tokens SET used_at = NOW() WHERE token_hash = ?')->execute([hash('sha256', $token)]);
            db()->prepare('DELETE FROM password_reset_tokens WHERE email = ? AND token_hash <> ?')->execute([$email, hash('sha256', $token)]);
            db()->commit();
            RememberMeService::revokeAllForUser($userId);
            RememberMeService::revokeCurrent();
            if ((int)($_SESSION['user_id'] ?? 0) === $userId) {
                unset($_SESSION['user_id'], $_SESSION['customer_email'], $_SESSION['admin_authenticated_at'], $_SESSION['admin_last_activity_at']);
                session_regenerate_id(true);
                rotateCsrfToken();
            }
            flash('success', 'رمز عبور با موفقیت تغییر کرد. اکنون با رمز جدید وارد شوید.');
            redirect('/login?mode=login');
        } catch (Throwable $e) {
            if (db()->inTransaction()) db()->rollBack();
            logApp('Password reset completion failed: ' . $e->getMessage());
            flash('error', 'تغییر رمز انجام نشد. دوباره درخواست بازیابی بدهید.');
            redirect('/login?mode=forgot');
        }
    }

    public static function changeCustomerPassword(): void {
        requirePost();
        $user = requireLogin();
        if (($user['role'] ?? '') !== 'customer') {
            flash('error', 'این بخش فقط برای حساب مشتریان است.');
            redirect('/account');
        }
        $current = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['new_password_confirmation'] ?? '');
        $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$user['id']]);
        $hash = (string)$stmt->fetchColumn();
        if ($current === '' || $hash === '' || !password_verify($current, $hash)) {
            flash('error', 'رمز عبور فعلی صحیح نیست.');
            redirect('/account');
        }
        if (strlen($new) < 12 || strlen($new) > 72) {
            flash('error', 'رمز جدید باید حداقل ۱۲ و حداکثر ۷۲ بایت باشد.');
            redirect('/account');
        }
        if (!hash_equals($new, $confirm)) {
            flash('error', 'تکرار رمز جدید یکسان نیست.');
            redirect('/account');
        }
        db()->prepare('UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?')
            ->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
        RememberMeService::revokeAllForUser((int)$user['id']);
        RememberMeService::revokeCurrent();
        session_regenerate_id(true);
        rotateCsrfToken();
        flash('success', 'رمز عبور حساب شما تغییر کرد.');
        redirect('/account');
    }

    public static function adminLoginPage(): void {
        render('admin/login', ['title' => 'ورود مدیر'], 'admin/layout');
    }

    public static function adminLogin(): void {
        requirePost();
        if (!consumeRequestRateLimit('admin-login', 8, 900)) {
            flash('error', 'تعداد تلاش‌های ورود مدیریت زیاد است. ۱۵ دقیقه دیگر دوباره تلاش کنید.');
            redirect('/admin/login');
        }
        $username = postString('username', 80);
        $password = (string)($_POST['password'] ?? '');
        $ip = self::clientIp();
        $key = 'admin:' . hash('sha256', $ip . ':' . strtolower($username));
        $stmt = db()->prepare("SELECT COUNT(*) FROM auth_attempts WHERE attempt_key = ? AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
        $stmt->execute([$key]);
        if ((int)$stmt->fetchColumn() >= 8) {
            flash('error', 'تلاش‌های ورود بیش از حد بوده است. بعداً دوباره تلاش کنید.');
            redirect('/admin/login');
        }
        $stmt = db()->prepare("SELECT * FROM users WHERE username = ? AND role = 'admin' LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, (string)$user['password_hash'])) {
            db()->prepare('INSERT INTO auth_attempts (attempt_key) VALUES (?)')->execute([$key]);
            flash('error', 'نام کاربری یا رمز عبور صحیح نیست.');
            redirect('/admin/login');
        }
        db()->prepare('DELETE FROM auth_attempts WHERE attempt_key = ?')->execute([$key]);
        RememberMeService::revokeCurrent();
        session_regenerate_id(true);
        rotateCsrfToken();
        unset($_SESSION['customer_email'], $_SESSION['cart'], $_SESSION['_customer_cart_user_id'], $_SESSION['cart_stock_validation_failed'], $_SESSION['coupon']);
        $_SESSION['admin_authenticated_at'] = time();
        $_SESSION['admin_last_activity_at'] = time();
        $_SESSION['user_id'] = (int)$user['id'];
        logAdminAudit('auth.login.success', 'admin', (int)$user['id'], (int)$user['id']);
        flash('success', 'به پنل مدیریت خوش آمدید.');
        redirect('/admin');
    }

    public static function logout(): void {
        requirePost();
        $activeUser = currentUser();
        if ($activeUser && ($activeUser['role'] ?? '') === 'admin') {
            logAdminAudit('auth.logout', 'admin', (int)$activeUser['id']);
        }
        CustomerCartService::persistForCurrentUser();
        RememberMeService::revokeCurrent();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', $params['secure'], $params['httponly']);
        }
        session_destroy();
        redirect('/');
    }
}
