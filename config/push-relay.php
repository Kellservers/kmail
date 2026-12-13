<?php

return [
    'host_enabled' => (bool) env('KMAIL_PUSH_RELAY_HOST_ENABLED', false),
    'project_id' => env('KMAIL_PUSH_RELAY_PROJECT_ID', 'kmail-mobile-2026'),
    'client_url' => env('KMAIL_PUSH_RELAY_URL'),
    'client_token' => env('KMAIL_PUSH_RELAY_TOKEN'),
    'registration_days' => 30,
    'registration_limit' => 10000,
];
