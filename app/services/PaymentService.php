<?php
declare(strict_types=1);

final class PaymentService {
    public static function createZarinpalPayment(array $order): array {
        if (config('payment.driver') !== 'zarinpal') throw new RuntimeException('درگاه پرداخت هنوز در تنظیمات فعال نشده است.');
        if (!function_exists('curl_init')) throw new RuntimeException('افزونه cURL روی هاست فعال نیست.');
        $merchant = trim((string)config('payment.zarinpal_merchant_id', ''));
        if ($merchant === '') throw new RuntimeException('شناسه پذیرنده زرین‌پال هنوز تنظیم نشده است.');
        $base = config('payment.zarinpal_sandbox', false) ? 'https://sandbox.zarinpal.com' : 'https://api.zarinpal.com';
        $callback = url('/payment/callback');
        $payload = [
            'merchant_id' => $merchant,
            'amount' => (int)$order['total_toman'] * 10,
            'callback_url' => $callback,
            'description' => 'سفارش ترنم پوست ' . $order['order_number'],
            'metadata' => ['mobile' => $order['phone']],
        ];
        $response = self::postJson($base . '/pg/v4/payment/request.json', $payload);
        $code = (int)($response['data']['code'] ?? 0);
        $authority = (string)($response['data']['authority'] ?? '');
        if ($code !== 100 || $authority === '') {
            $message = (string)($response['errors']['message'] ?? 'پاسخ نامعتبر از درگاه پرداخت دریافت شد.');
            throw new RuntimeException('ایجاد تراکنش ناموفق بود: ' . $message);
        }
        return [
            'authority' => $authority,
            'redirect_url' => ($base === 'https://sandbox.zarinpal.com' ? 'https://sandbox.zarinpal.com/pg/StartPay/' : 'https://www.zarinpal.com/pg/StartPay/') . rawurlencode($authority),
        ];
    }

    public static function verifyZarinpalPayment(string $authority, int $amountToman): array {
        if (config('payment.driver') !== 'zarinpal') throw new RuntimeException('درگاه پرداخت در تنظیمات فعال نیست.');
        $merchant = trim((string)config('payment.zarinpal_merchant_id', ''));
        if ($merchant === '') throw new RuntimeException('شناسه پذیرنده زرین‌پال تنظیم نشده است.');
        $base = config('payment.zarinpal_sandbox', false) ? 'https://sandbox.zarinpal.com' : 'https://api.zarinpal.com';
        return self::postJson($base . '/pg/v4/payment/verify.json', [
            'merchant_id' => $merchant,
            'authority' => $authority,
            'amount' => $amountToman * 10,
        ]);
    }

    private static function postJson(string $url, array $payload): array {
        $ch = curl_init($url);
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_USERAGENT => 'TaranomPoostStore/1.0',
        ]);
        $raw = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        if ($raw === false || $status < 200 || $status >= 300) {
            logApp('Payment gateway HTTP error: ' . $status . ' ' . $error);
            throw new RuntimeException('ارتباط با درگاه پرداخت برقرار نشد.');
        }
        $decoded = json_decode((string)$raw, true);
        if (!is_array($decoded)) throw new RuntimeException('پاسخ درگاه قابل خواندن نیست.');
        return $decoded;
    }
}
