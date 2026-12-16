<?php
declare(strict_types=1);

/**
 * Minimal SMTP client for transactional HTML email.
 * Gmail App Password authentication uses smtp.gmail.com:587 with STARTTLS.
 */
final class SmtpMailer {
    /** @return array{code:int,response:string} */
    private static function readResponse($socket): array {
        $response = '';
        $code = 0;
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (preg_match('/^(\d{3})([ -])/', $line, $matches)) {
                $code = (int)$matches[1];
                if ($matches[2] === ' ') {
                    return ['code' => $code, 'response' => trim($response)];
                }
            }
        }
        $meta = stream_get_meta_data($socket);
        $reason = !empty($meta['timed_out']) ? 'SMTP server timed out.' : 'SMTP server closed the connection unexpectedly.';
        throw new RuntimeException($reason . ($response !== '' ? ' ' . trim($response) : ''));
    }

    private static function expect($socket, array $expectedCodes): string {
        $result = self::readResponse($socket);
        if (!in_array($result['code'], $expectedCodes, true)) {
            throw new RuntimeException('SMTP server returned ' . $result['code'] . ': ' . $result['response']);
        }
        return $result['response'];
    }

    private static function writeAll($socket, string $data): void {
        $length = strlen($data);
        $offset = 0;
        while ($offset < $length) {
            $written = fwrite($socket, substr($data, $offset));
            if ($written === false || $written === 0) {
                throw new RuntimeException('Could not write to SMTP connection.');
            }
            $offset += $written;
        }
    }

    private static function command($socket, string $command, array $expectedCodes): string {
        if (str_contains($command, "\r") || str_contains($command, "\n")) {
            throw new RuntimeException('Invalid SMTP command.');
        }
        self::writeAll($socket, $command . "\r\n");
        return self::expect($socket, $expectedCodes);
    }

    public static function sendHtml(
        array $smtp,
        string $fromAddress,
        string $fromName,
        string $toAddress,
        string $subject,
        string $htmlBody
    ): bool {
        if (!extension_loaded('openssl')) {
            throw new RuntimeException('PHP OpenSSL extension is required for SMTP TLS.');
        }

        $host = trim((string)($smtp['host'] ?? 'smtp.gmail.com'));
        $port = (int)($smtp['port'] ?? 587);
        $encryption = strtolower(trim((string)($smtp['encryption'] ?? 'tls')));
        $username = trim((string)($smtp['username'] ?? ''));
        // Google displays App Passwords in groups separated by spaces. Spaces are not part of the credential.
        $password = preg_replace('/\s+/', '', (string)($smtp['password'] ?? '')) ?? '';
        $timeout = max(5, min(60, (int)($smtp['timeout'] ?? 20)));

        if ($host === '' || !preg_match('/^[a-z0-9.-]+$/i', $host)) {
            throw new RuntimeException('SMTP host is invalid.');
        }
        if ($port < 1 || $port > 65535) {
            throw new RuntimeException('SMTP port is invalid.');
        }
        if (!in_array($encryption, ['tls', 'ssl'], true)) {
            throw new RuntimeException('SMTP encryption must be tls or ssl.');
        }
        if (!filter_var($fromAddress, FILTER_VALIDATE_EMAIL) || !filter_var($toAddress, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('SMTP sender or recipient email address is invalid.');
        }
        if (!filter_var($username, FILTER_VALIDATE_EMAIL) || $password === '') {
            throw new RuntimeException('SMTP username or password is not configured.');
        }
        if (preg_match('/[\r\n]/', $fromName . $subject)) {
            throw new RuntimeException('Invalid email header value.');
        }

        $transport = $encryption === 'ssl' ? 'ssl://' : 'tcp://';
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
                'peer_name' => $host,
                'SNI_enabled' => true,
            ],
        ]);

        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client(
            $transport . $host . ':' . $port,
            $errno,
            $errstr,
            $timeout,
            STREAM_CLIENT_CONNECT,
            $context
        );
        if (!is_resource($socket)) {
            throw new RuntimeException('Could not connect to SMTP server: ' . $errstr . ' (' . $errno . ').');
        }

        stream_set_timeout($socket, $timeout);
        try {
            self::expect($socket, [220]);
            $appHost = (string)(parse_url((string)config('app_url', ''), PHP_URL_HOST) ?: 'localhost');
            $ehloName = preg_replace('/[^a-z0-9.-]/i', '', $appHost) ?: 'localhost';
            self::command($socket, 'EHLO ' . $ehloName, [250]);

            if ($encryption === 'tls') {
                self::command($socket, 'STARTTLS', [220]);
                $crypto = stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                if ($crypto !== true) {
                    throw new RuntimeException('Could not establish SMTP TLS encryption.');
                }
                self::command($socket, 'EHLO ' . $ehloName, [250]);
            }

            self::command($socket, 'AUTH LOGIN', [334]);
            self::command($socket, base64_encode($username), [334]);
            self::command($socket, base64_encode($password), [235]);
            self::command($socket, 'MAIL FROM:<' . $fromAddress . '>', [250]);
            self::command($socket, 'RCPT TO:<' . $toAddress . '>', [250, 251]);
            self::command($socket, 'DATA', [354]);

            $encodedName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $domain = (string)(strrchr($fromAddress, '@') ?: '@localhost');
            $messageId = '<' . bin2hex(random_bytes(12)) . $domain . '>';
            $headers = [
                'Date: ' . gmdate('D, d M Y H:i:s') . ' +0000',
                'From: ' . $encodedName . ' <' . $fromAddress . '>',
                'To: <' . $toAddress . '>',
                'Subject: ' . $encodedSubject,
                'Message-ID: ' . $messageId,
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
            ];
            $message = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($htmlBody), 76, "\r\n");
            // Dot-stuff any line beginning with a dot before SMTP DATA termination.
            $message = preg_replace('/(^|\r\n)\./', '$1..', $message) ?? $message;
            self::writeAll($socket, rtrim($message, "\r\n") . "\r\n.\r\n");
            self::expect($socket, [250]);
            self::command($socket, 'QUIT', [221]);
            return true;
        } finally {
            if (is_resource($socket)) {
                fclose($socket);
            }
        }
    }
}
