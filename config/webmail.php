<?php

return [
    'environment_overrides' => [
        'APP_NAME' => env('APP_NAME'),
        'WEBMAIL_DEFAULT_THEME' => env('WEBMAIL_DEFAULT_THEME'),
        'WEBMAIL_MAX_ATTACHMENT_BYTES' => env('WEBMAIL_MAX_ATTACHMENT_BYTES'),
        'WEBMAIL_DEFAULT_PROFILE' => env('WEBMAIL_DEFAULT_PROFILE'),
        'WEBMAIL_ALLOWED_DOMAINS' => env('WEBMAIL_ALLOWED_DOMAINS'),
        'WEBMAIL_IMAP_HOST' => env('WEBMAIL_IMAP_HOST'),
        'WEBMAIL_IMAP_PORT' => env('WEBMAIL_IMAP_PORT'),
        'WEBMAIL_IMAP_ENCRYPTION' => env('WEBMAIL_IMAP_ENCRYPTION'),
        'WEBMAIL_SMTP_HOST' => env('WEBMAIL_SMTP_HOST'),
        'WEBMAIL_SMTP_PORT' => env('WEBMAIL_SMTP_PORT'),
        'WEBMAIL_SMTP_ENCRYPTION' => env('WEBMAIL_SMTP_ENCRYPTION'),
    ],
    'name' => env('APP_NAME', 'Kmail'),
    'setup' => [
        'environment_path' => base_path('.env'),
        'deployment_path' => env('WEBMAIL_DEPLOYMENT_PATH', storage_path('app/private/deployment.json')),
        'lock_path' => storage_path('app/private/installation.lock'),
    ],
    'credentials' => [
        'persistent' => env('WEBMAIL_ALLOW_PERSISTENT_CREDENTIALS', false),
        'session_ttl_seconds' => (int) env('WEBMAIL_CREDENTIAL_TTL_SECONDS', 7200),
        'key_version' => env('WEBMAIL_CREDENTIAL_KEY_VERSION', 'v1'),
    ],
    'storage_disk' => 'webmail',
    'max_attachment_bytes' => (int) env('WEBMAIL_MAX_ATTACHMENT_BYTES', 26214400),
    'cache_retention_days' => (int) env('WEBMAIL_CACHE_RETENTION_DAYS', 7),
    'poll_seconds' => (int) env('WEBMAIL_POLL_SECONDS', 60),
    'default_theme' => env('WEBMAIL_DEFAULT_THEME', 'system'),
];
