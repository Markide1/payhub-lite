<?php

return [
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

    // Separate from APP_KEY. Generate: php -r "echo bin2hex(random_bytes(32));"
    'phone_hash_key' => env('PAYHUB_PHONE_HASH_KEY'),
];
