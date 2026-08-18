<?php

return [
    'current' => env('APP_VERSION', '1.0.0'),
    'build'   => env('APP_BUILD', '20260312'),

    // Remote update server endpoint
    'update_url' => env('UPDATE_SERVER_URL', 'https://updates.example.com/api'),

    // License key for authenticated updates
    'license_key' => env('UPDATE_LICENSE_KEY', ''),

    // Product identifier
    'product' => env('UPDATE_PRODUCT', 'ictasset'),

    'channel' => env('UPDATE_CHANNEL', 'stable'),

    'require_signed_updates' => env('UPDATE_REQUIRE_SIGNED', true),

    'download_url_expiry_minutes' => (int) env('UPDATE_DOWNLOAD_URL_EXPIRY', 30),

    'private_key_path' => storage_path('app/update-signing/private.pem'),

    'public_key_path' => storage_path('app/update-signing/public.pem'),

    'trusted_public_key_path' => storage_path('app/update-signing/trusted-public.pem'),

    'public_key_url' => env('UPDATE_PUBLIC_KEY_URL', rtrim((string) env('UPDATE_SERVER_URL', 'https://updates.example.com/api'), '/') . '/public-key'),

    'public_key_fingerprint' => env('UPDATE_PUBLIC_KEY_FINGERPRINT', ''),

    'api_require_license' => env('UPDATE_API_REQUIRE_LICENSE', false),

    'release_api_token' => env('UPDATE_RELEASE_API_TOKEN', ''),

    'api_allowed_license_keys' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('UPDATE_API_ALLOWED_LICENSE_KEYS', ''))
    ))),
];
