<?php
return [
    'app_name' => 'ترنم پوست',
    'app_url' => 'https://example.com',
    'timezone' => 'Asia/Tehran',
    'environment' => 'production',
    'debug' => false,
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'taranom_store',
        'user' => 'taranom_user',
        'pass' => 'CHANGE_THIS',
        'charset' => 'utf8mb4',
    ],
    'mail' => [
        'from_address' => 'your-account@gmail.com', // Must match the Gmail account used for SMTP.
        'from_name' => 'ترنم پوست',
        'smtp_host' => 'smtp.gmail.com',
        'smtp_port' => 587,
        'smtp_encryption' => 'tls', // Gmail: STARTTLS on port 587.
        'smtp_username' => 'your-account@gmail.com',
        'smtp_password' => '', // Paste the 16-character Google App Password here, without spaces.
        'smtp_timeout' => 20,
    ],
    'security' => [
        'app_key' => 'REPLACE_WITH_RANDOM_64_CHAR_SECRET',
        'session_name' => 'taranom_session',
        'admin_idle_timeout_seconds' => 1800, // 30 minutes of inactivity.
        'admin_absolute_timeout_seconds' => 28800, // 8 hours maximum per admin login.
        'force_https' => true,
        'trust_proxy_https' => false, // Enable only behind an allow-listed reverse proxy.
        'trusted_proxy_ips' => [], // Exact REMOTE_ADDR values of trusted proxies; never use 0.0.0.0/0.
    ],
    'sms' => [
        'driver' => 'disabled', // kavenegar | log (local development only) | disabled
        'api_key' => '',
        'template' => '',
    ],
    'payment' => [
        'driver' => 'disabled', // zarinpal | disabled | local_test (development + loopback host only)
        'zarinpal_merchant_id' => '',
        'zarinpal_sandbox' => false,
    ],
    'shipping' => [
        'post_fee_toman' => 65000,
        'tipax_fee_toman' => 95000,
        'free_over_toman' => 0,
    ],
];
