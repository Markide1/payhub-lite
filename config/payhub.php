<?php

return [
    // How Payhub names itself in emails, whatever APP_NAME says.
    'brand' => env('PAYHUB_BRAND_NAME', 'payhub-lite'),
    // Where the homepage's 3D planet and its textures are loaded from. Host your own copies in production.
    'home_assets_url' => env('PAYHUB_HOME_ASSETS_URL', 'https://api.getlayers.ai/storage/v1/object/public/public/assets/ascend-d9857ad1f2'),
    'support_email' => env('PAYHUB_SUPPORT_EMAIL', 'support@payhub.test'),

    // The first operator, created by `php artisan db:seed`. Blank password = generated and printed once.
    'operator' => [
        'email' => env('PAYHUB_OPERATOR_EMAIL', 'operator@payhub.test'),
        'name' => env('PAYHUB_OPERATOR_NAME', 'Operator'),
        'password' => env('PAYHUB_OPERATOR_PASSWORD'),
    ],

    // Operators must set up an authenticator app before they can use the admin panel.
    'require_mfa' => (bool) env('PAYHUB_REQUIRE_MFA', env('APP_ENV') === 'production'),

    'live_mode_enabled' => env('PAYHUB_LIVE_MODE_ENABLED', false),
    'display_timezone' => env('PAYHUB_DISPLAY_TIMEZONE', 'Africa/Nairobi'),
    'payment_ttl_minutes' => (int) env('PAYHUB_PAYMENT_TTL_MINUTES', 30),
    // Pending payments are only expired this long after expires_at, giving reconciliation time to find a late success.
    'expiry_grace_minutes' => (int) env('PAYHUB_EXPIRY_GRACE_MINUTES', 10),
    'stk_pending_timeout_seconds' => (int) env('PAYHUB_STK_PENDING_TIMEOUT_SECONDS', 180),
    'webhook_max_attempts' => (int) env('PAYHUB_WEBHOOK_MAX_ATTEMPTS', 8),
    // KES 150,000 in minor units, until provider limits are confirmed in the M1 spike.
    'max_amount_minor' => (int) env('PAYHUB_MAX_AMOUNT_MINOR', 15000000),

    'paystack' => [
        'base_url' => env('PAYHUB_PAYSTACK_BASE_URL', 'https://api.paystack.co'),
        // Paystack amount = Payhub minor units x factor. Confirm in the M1 spike (see docs/05).
        'amount_factor' => (int) env('PAYHUB_PAYSTACK_AMOUNT_FACTOR', 1),
    ],

    'daraja' => [
        'base_url' => [
            'test' => env('PAYHUB_DARAJA_SANDBOX_URL', 'https://sandbox.safaricom.co.ke'),
            'live' => env('PAYHUB_DARAJA_LIVE_URL', 'https://api.safaricom.co.ke'),
        ],
        // Safaricom source IPs allowed to call the STK callback. Empty means no IP check (the per-attempt token still applies).
        // Fill in from the Daraja documentation once confirmed. Comma separated in .env.
        'callback_ips' => array_values(array_filter(array_map('trim', explode(',', (string) env('PAYHUB_DARAJA_CALLBACK_IPS', ''))))),
    ],

    'till' => [
        'max_statement_bytes' => (int) env('PAYHUB_TILL_MAX_STATEMENT_BYTES', 5 * 1024 * 1024),
        'max_statement_rows' => (int) env('PAYHUB_TILL_MAX_STATEMENT_ROWS', 20000),
        'timezone' => env('PAYHUB_TILL_TIMEZONE', 'Africa/Nairobi'),
    ],

    // Separate from APP_KEY. Generate: php -r "echo bin2hex(random_bytes(32));"
    'phone_hash_key' => env('PAYHUB_PHONE_HASH_KEY'),
];
