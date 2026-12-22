<?php
/**
 * Configuration template. Copy to config/config.php (the installer writes it).
 * config/config.php is git-ignored / never committed; it holds live secrets.
 * No credentials live in this sample file.
 */

return [
    'installed' => false,
    'env'       => 'local',          // local | testing | production
    'debug'     => true,              // false in production: no stack traces/credentials in output

    'app' => [
        'name'      => 'AI Logo Generator',
        'url'       => 'https://logo.example.test',
        'timezone'  => 'UTC',
        'locale'    => 'en',
        'currency'  => 'INR',
        'tagline'   => 'Original SVG logo concepts for founders, agencies and creators.',
    ],

    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => '',
        'user'    => '',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],

    'session' => [
        'name'     => 'ALOGSESSID',
        'lifetime' => 7200,           // seconds; idle expiry
        'secure'   => null,           // null = auto-detect HTTPS; true forces HTTPS cookie
        'samesite' => 'Lax',
    ],

    // Server-side quotas (enforced in QuotaService; plan rows may add monthly credits).
    'quota' => [
        'guest_generations_per_day' => 5,
        'guest_exports_per_day'      => 3,
        'free_monthly_generations'   => 10,
        'free_monthly_exports'       => 10,
    ],

    'mail' => [
        'driver'   => 'log',          // log | mail ; 'log' writes storage/logs/mail.log (no external service)
        'from'     => 'no-reply@logo.example.test',
        'from_name' => 'AI Logo Generator',
    ],

    // Optional external image-generation provider. Disabled by default.
    // No key in browser code; configured via admin settings UI, stored in DB (redacted in logs).
    'provider' => [
        'image_engine' => 'local',    // local | external
        'endpoint'     => '',
        'api_key'      => '',
        'model'        => '',
        'timeout'      => 20,
    ],

    'uploads' => [
        'max_bytes'      => 2_097_152, // 2 MB per uploaded asset
        'allowed_mimes'  => ['image/png', 'image/svg+xml'],
        'max_image_px'   => 2048,
    ],

    'security' => [
        'login_max_attempts'   => 5,
        'login_window_seconds' => 300,
        'reset_max_attempts'   => 3,
        'reset_window_seconds'  => 300,
        'password_min_length'   => 10,
    ],
];
