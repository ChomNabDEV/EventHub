<?php

return [
    'merchant_id' => env('PAYWAY_MERCHANT_ID'),
    'api_key' => env('PAYWAY_API_KEY'),
    'base_url' => rtrim((string) env('PAYWAY_BASE_URL', 'https://checkout-sandbox.payway.com.kh'), '/'),
    'callback_url' => env(
        'PAYWAY_CALLBACK_URL',
        rtrim((string) env('APP_URL', 'http://127.0.0.1:8000'), '/').'/payments/aba-payway/callback'
    ),
    'payment_option' => 'abapay_khqr',
    'lifetime_minutes' => (int) env('PAYWAY_QR_LIFETIME', 10),
    'qr_image_template' => env('PAYWAY_QR_IMAGE_TEMPLATE', 'template3_color'),
    'timeout_seconds' => (int) env('PAYWAY_TIMEOUT_SECONDS', 15),
];
