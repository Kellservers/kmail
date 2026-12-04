<?php

return [
    'default' => env('WEBMAIL_DEFAULT_PROFILE', 'default'),
    'allow_custom_hosts' => false,
    'profiles' => [
        'default' => [
            'domains' => array_values(array_filter(array_map('trim', explode(',', env('WEBMAIL_ALLOWED_DOMAINS', ''))))),
            'imap' => [
                'host' => env('WEBMAIL_IMAP_HOST', ''),
                'port' => (int) env('WEBMAIL_IMAP_PORT', 993),
                'encryption' => env('WEBMAIL_IMAP_ENCRYPTION', 'implicit_tls'),
            ],
            'smtp' => [
                'host' => env('WEBMAIL_SMTP_HOST', ''),
                'port' => (int) env('WEBMAIL_SMTP_PORT', 587),
                'encryption' => env('WEBMAIL_SMTP_ENCRYPTION', 'starttls'),
            ],
            'sieve' => null,
            'auth_modes' => ['password'],
        ],
    ],
];
