<?php

return [
    'firebase_project_id' => env('KMAIL_MOBILE_FIREBASE_PROJECT_ID', 'kmail-mobile-2026'),
    'callback_origin' => 'https://kmail.kellservers.com',
    'android_cert_sha256' => env('KMAIL_ANDROID_CERT_SHA256'),
    'apple_team_id' => env('KMAIL_APPLE_TEAM_ID'),
    'clients' => [
        'ios' => ['id' => '34c77bd7-01e9-4b1f-a919-c38882153ab1', 'name' => 'Kmail for iOS', 'path' => '/oauth/ios/callback'],
        'android' => ['id' => '1e612d44-3a21-44cd-af57-117da4236b22', 'name' => 'Kmail for Android', 'path' => '/oauth/android/callback'],
    ],
    'scopes' => [
        'account:read' => 'View this mailbox identity',
        'mail:read' => 'Read messages, folders and attachments',
        'mail:write' => 'Manage messages and drafts',
        'mail:send' => 'Send email from this mailbox',
        'offline_access' => 'Keep this device connected until you revoke access',
        'contacts:read' => 'Read contacts',
        'contacts:write' => 'Manage contacts',
    ],
];
