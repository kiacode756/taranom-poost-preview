<?php
declare(strict_types=1);

final class SmsService {
    public static function sendOtp(string $phone, string $code): bool {
        $driver = (string)config('sms.driver', 'disabled');
        if ($driver === 'log' && config('environment') !== 'production') {
            $safePhone = substr($phone, 0, 4) . '***' . substr($phone, -3);
            file_put_contents(APP_ROOT . '/storage/logs/otp.log', date('c') . " phone={$safePhone} code={$code}\n", FILE_APPEND | LOCK_EX);
            return true;
        }
        if ($driver === 'kavenegar') {
            $apiKey = (string)config('sms.api_key', '');
            $template = (string)config('sms.template', '');
            if ($apiKey === '' || $template === '' || !function_exists('curl_init')) return false;
            $url = 'https://api.kavenegar.com/v1/' . rawurlencode($apiKey) . '/verify/lookup.json';
            $query = http_build_query(['receptor' => $phone, 'token' => $code, 'template' => $template]);
            $ch = curl_init($url . '?' . $query);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_HTTPHEADER => ['Accept: application/json'],
            ]);
            $body = curl_exec($ch);
            $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);
            if ($body === false || $status < 200 || $status >= 300) {
                logApp('Kavenegar OTP error: HTTP ' . $status . ' ' . $error);
                return false;
            }
            $json = json_decode((string)$body, true);
            return isset($json['return']['status']) && (int)$json['return']['status'] === 200;
        }
        return false;
    }
}
