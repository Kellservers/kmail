<?php

return [
    'mail' => [
        'verify_peer' => true,
        'ca_file' => env('WEBMAIL_CA_FILE'),
        'require_tls' => true,
        'connect_timeout_seconds' => 10,
        'operation_timeout_seconds' => 30,
        'max_connections_per_account' => 2,
        'trusted_authentication_servers' => [],
    ],
    'attachments' => ['clamdscan' => env('WEBMAIL_CLAMDSCAN'), 'require_scan' => (bool) env('WEBMAIL_REQUIRE_ATTACHMENT_SCAN', false)],
    'message' => [
        'remote_images' => false,
        'iframe_sandbox' => '',
        'content_security_policy' => "default-src 'none'; img-src data:; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'; frame-ancestors 'self'",
    ],
];
