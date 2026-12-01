<?php

declare(strict_types=1);

require_once __DIR__ . '/env.php';
require_once __DIR__ . '/app.php';

return [
    /*
    |--------------------------------------------------------------------------
    | Public callback URL
    |--------------------------------------------------------------------------
    | Used by Daraja and Paystack to reach your local application.
    */

    'callback_base_url' => rtrim(
        (string) env_value('PAYMENT_CALLBACK_BASE_URL', APP_URL),
        '/'
    ),

    /*
    |--------------------------------------------------------------------------
    | M-Pesa Daraja Configuration
    |--------------------------------------------------------------------------
    */

    'daraja' => [
        'environment' => strtolower(
            (string) env_value('DARAJA_ENV', 'sandbox')
        ),

        'consumer_key' => (string) env_value('DARAJA_CONSUMER_KEY', ''),
        'consumer_secret' => (string) env_value('DARAJA_CONSUMER_SECRET', ''),
        'shortcode' => (string) env_value('DARAJA_SHORTCODE', ''),
        'passkey' => (string) env_value('DARAJA_PASSKEY', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Paystack Configuration
    |--------------------------------------------------------------------------
    */

    'paystack' => [
        'environment' => strtolower(
            (string) env_value('PAYSTACK_ENV', 'test')
        ),

        'public_key' => (string) env_value('PAYSTACK_PUBLIC_KEY', ''),
        'secret_key' => (string) env_value('PAYSTACK_SECRET_KEY', ''),
        'webhook_secret' => (string) env_value('PAYSTACK_WEBHOOK_SECRET', ''),
    ],
];
