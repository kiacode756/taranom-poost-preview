<?php
declare(strict_types=1);

/**
 * Persistent customer login tokens.
 * Raw validators are stored only in the browser cookie; the database stores SHA-256 hashes.
 */
final class RememberMeService {
    private const COOKIE_NAME = 'taranom_remember';
    private const COOKIE_TTL = 2592000; // 30 days
    private const SELECTOR_BYTES = 9;
    private const VALIDATOR_BYTES = 32;

    private static function isHttps(): bool {
        return function_exists('requestIsHttps') ? requestIsHttps() : (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off');
    }

    private static function cookieOptions(int $expires): array {
        return [
            'expires' => $expires,
            'path' => '/',
            'secure' => self::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ];
    }

    private static function parseCookie(string $value): ?array {
        if (!preg_match('/^([a-f0-9]{18})\.([a-f0-9]{64})$/D', $value, $matches)) {
            return null;
        }
        return ['selector' => $matches[1], 'validator' => $matches[2]];
    }

    private static function writeCookie(string $value, int $expires): void {
        setcookie(self::COOKIE_NAME, $value, self::cookieOptions($expires));
        if ($value === '') {
            unset($_COOKIE[self::COOKIE_NAME]);
        } else {
            $_COOKIE[self::COOKIE_NAME] = $value;
        }
    }

    public static function clearCookie(): void {
        self::writeCookie('', time() - 3600);
    }

    /** Create a fresh persistent token after an explicit customer login. */
    public static function issue(int $userId): bool {
        if ($userId < 1) return false;

        self::revokeCurrent();

        try {
            $selector = bin2hex(random_bytes(self::SELECTOR_BYTES));
            $validator = bin2hex(random_bytes(self::VALIDATOR_BYTES));
            $tokenHash = hash('sha256', $validator);

            db()->prepare('DELETE FROM customer_remember_tokens WHERE user_id = ? AND expires_at <= NOW()')
                ->execute([$userId]);
            db()->prepare('INSERT INTO customer_remember_tokens (user_id, selector, token_hash, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 30 DAY))')
                ->execute([$userId, $selector, $tokenHash]);

            self::writeCookie($selector . '.' . $validator, time() + self::COOKIE_TTL);
            return true;
        } catch (Throwable $e) {
            // A remember-me failure must not block an otherwise valid login.
            self::clearCookie();
            logApp('Remember-me token creation failed: ' . $e->getMessage());
            return false;
        }
    }

    /** Restore a customer session from a valid cookie and rotate its validator. */
    public static function restore(): void {
        if ((int)($_SESSION['user_id'] ?? 0) > 0) return;

        $rawCookie = (string)($_COOKIE[self::COOKIE_NAME] ?? '');
        if ($rawCookie === '') return;

        $parts = self::parseCookie($rawCookie);
        if ($parts === null) {
            self::clearCookie();
            return;
        }

        try {
            $stmt = db()->prepare(
                "SELECT t.user_id, t.token_hash, u.email
                 FROM customer_remember_tokens t
                 INNER JOIN users u ON u.id = t.user_id
                 WHERE t.selector = ? AND t.expires_at > NOW() AND u.role = 'customer'
                 LIMIT 1"
            );
            $stmt->execute([$parts['selector']]);
            $record = $stmt->fetch();

            $presentedHash = hash('sha256', $parts['validator']);
            if (!$record || !hash_equals((string)$record['token_hash'], $presentedHash)) {
                self::clearCookie();
                return;
            }

            $email = normalizeEmail((string)($record['email'] ?? ''));
            $userId = (int)($record['user_id'] ?? 0);
            if ($userId < 1 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                self::clearCookie();
                return;
            }

            // Rotate the validator using a compare-and-swap update. A copied old cookie
            // cannot be replayed after the first successful restoration.
            $newValidator = bin2hex(random_bytes(self::VALIDATOR_BYTES));
            $newHash = hash('sha256', $newValidator);
            $rotate = db()->prepare(
                'UPDATE customer_remember_tokens
                 SET token_hash = ?, expires_at = DATE_ADD(NOW(), INTERVAL 30 DAY), last_used_at = NOW()
                 WHERE selector = ? AND token_hash = ? AND expires_at > NOW()'
            );
            $rotate->execute([$newHash, $parts['selector'], $presentedHash]);
            if ($rotate->rowCount() !== 1) {
                self::clearCookie();
                return;
            }

            if (!session_regenerate_id(true)) {
                self::clearCookie();
                return;
            }
            rotateCsrfToken();
            unset($_SESSION['admin_user_id'], $_SESSION['admin_authenticated_at'], $_SESSION['admin_last_activity_at']);
            $_SESSION['user_id'] = $userId;
            $_SESSION['customer_email'] = $email;
            self::writeCookie($parts['selector'] . '.' . $newValidator, time() + self::COOKIE_TTL);
        } catch (Throwable $e) {
            // Keep the cookie when the database is temporarily unavailable; retry next request.
            logApp('Remember-me session restoration failed: ' . $e->getMessage());
        }
    }

    /** Revoke only the persistent token represented by this browser's cookie. */
    public static function revokeCurrent(): void {
        $parts = self::parseCookie((string)($_COOKIE[self::COOKIE_NAME] ?? ''));
        if ($parts !== null) {
            try {
                db()->prepare('DELETE FROM customer_remember_tokens WHERE selector = ? AND token_hash = ?')
                    ->execute([$parts['selector'], hash('sha256', $parts['validator'])]);
            } catch (Throwable $e) {
                logApp('Remember-me current-token revocation failed: ' . $e->getMessage());
            }
        }
        self::clearCookie();
    }

    /** Revoke all persistent customer logins after a password change/reset. */
    public static function revokeAllForUser(int $userId): void {
        if ($userId < 1) return;
        try {
            db()->prepare('DELETE FROM customer_remember_tokens WHERE user_id = ?')->execute([$userId]);
        } catch (Throwable $e) {
            logApp('Remember-me all-token revocation failed: ' . $e->getMessage());
        }
    }
}
