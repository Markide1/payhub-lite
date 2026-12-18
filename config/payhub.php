<?php

return [
    'live_mode_enabled' => env('PAYHUB_LIVE_MODE_ENABLED', false),
    'display_timezone' => env('PAYHUB_DISPLAY_TIMEZONE', 'Africa/Nairobi'),
    'payment_ttl_minutes' => (int) env('PAYHUB_PAYMENT_TTL_MINUTES', 30),
    'stk_pending_timeout_seconds' => (int) env('PAYHUB_STK_PENDING_TIMEOUT_SECONDS', 180),
    'webhook_max_attempts' => (int) env('PAYHUB_WEBHOOK_MAX_ATTEMPTS', 8),

    // Separate from APP_KEY. Generate: php -r "echo bin2hex(random_bytes(32));"
    'phone_hash_key' => env('PAYHUB_PHONE_HASH_KEY'),
];
