<?php

// Payhub's settings for laravel/passkeys. Re-apply these after `vendor:publish --tag=passkeys-config`.
return [
    // Passkeys are bound to a domain. localhost works for testing; 127.0.0.1 and plain IP addresses do not.
    'relying_party_id' => parse_url((string) config('app.url'), PHP_URL_HOST),

    'allowed_origins' => [
        config('app.url'),
    ],

    'user_handle_secret' => env('PASSKEYS_USER_HANDLE_SECRET', config('app.key')),

    'timeout' => 60000,

    'guard' => 'web',

    'middleware' => ['web'],

    // Signed-in operators manage their passkeys from the profile page. The admin session is the sign-in,
    // so the extra "confirm your password" step is off here (Filament does not provide the Laravel route it needs).
    'management_middleware' => [],

    'throttle' => 'throttle:6,1',

    'redirect' => '/admin',
];
