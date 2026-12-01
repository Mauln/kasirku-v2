<?php

declare(strict_types=1);

return [
    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'ap-southeast-3'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Kasirku v2.0 Adapter Configuration (Sub-Fase 0B)
    'otp' => [
        'driver' => env('OTP_DRIVER', 'log'),
        'fonnte' => [
            'token' => env('FONNTE_TOKEN'),
            'url' => env('FONNTE_URL', 'https://api.fonnte.com/send'),
        ],
    ],

    'email' => [
        'driver' => env('EMAIL_SENDER_DRIVER', env('MAIL_MAILER', 'log')),
    ],

    'storage' => [
        'driver' => env('STORAGE_DRIVER', 'local'),
        'key' => env('R2_ACCESS_KEY_ID', env('STORAGE_KEY')),
        'secret' => env('R2_SECRET_ACCESS_KEY', env('STORAGE_SECRET')),
        'bucket' => env('R2_BUCKET', env('STORAGE_BUCKET')),
        'endpoint' => env('R2_ENDPOINT', env('STORAGE_ENDPOINT')),
    ],

    'support' => [
        'chat_driver' => env('SUPPORT_CHAT_DRIVER', 'mailto'),
        'kb_driver' => env('KB_DRIVER', 'markdown'),
        'status_driver' => env('STATUS_DRIVER', 'instatus'),
        'chat_url' => env('SUPPORT_CHAT_URL', 'mailto:support@kasirku.id'),
        'kb_url' => env('KB_URL', '/help'),
        'status_url' => env('STATUS_URL', 'https://kasirku.instatus.com'),
    ],

    'error_tracker' => [
        'driver' => env('ERROR_TRACKER_DRIVER', 'log'),
        'dsn' => env('SENTRY_LARAVEL_DSN', env('GLITCHTIP_DSN')),
    ],

    'printer' => [
        'driver' => env('PRINTER_DRIVER', 'log'),
    ],

    'guard' => [
        'enforced' => (bool) env('GUARD_RULES_ENFORCED', false),
        'force_https' => (bool) env('FORCE_HTTPS', false),
        'telescope_enabled' => (bool) env('TELESCOPE_ENABLED', false),
    ],
];
