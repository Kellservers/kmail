<?php

return [
    'inbox' => ['path' => 'inbox', 'title' => 'Inbox', 'icon' => 'inbox', 'description' => 'Your incoming messages.'],
    'starred' => ['path' => 'starred', 'title' => 'Starred', 'icon' => 'star', 'description' => 'Messages you have starred.'],
    'important' => ['path' => 'important', 'title' => 'Important', 'icon' => 'bookmark', 'description' => 'Messages marked important.'],
    'snoozed' => ['path' => 'snoozed', 'title' => 'Snoozed', 'icon' => 'clock', 'description' => 'Messages set aside until later.'],
    'sent' => ['path' => 'sent', 'title' => 'Sent', 'icon' => 'send', 'description' => 'Messages sent from this mailbox.'],
    'outbox' => ['path' => 'outbox', 'title' => 'Outbox', 'icon' => 'send-horizontal', 'description' => 'Delivery attempts and messages waiting to send.'],
    'drafts' => ['path' => 'drafts', 'title' => 'Drafts', 'icon' => 'file-text', 'description' => 'Drafts saved in Kmail for this mailbox.'],
    'scheduled' => ['path' => 'scheduled', 'title' => 'Scheduled', 'icon' => 'calendar-clock', 'description' => 'Messages scheduled for later delivery.'],
    'archive' => ['path' => 'archive', 'title' => 'Archive', 'icon' => 'archive', 'description' => 'Archived messages.'],
    'spam' => ['path' => 'spam', 'title' => 'Spam', 'icon' => 'shield-alert', 'description' => 'Messages in your junk folder.'],
    'trash' => ['path' => 'trash', 'title' => 'Trash', 'icon' => 'trash-2', 'description' => 'Deleted messages awaiting permanent removal.'],
    'all-mail' => ['path' => 'all-mail', 'title' => 'All Mail', 'icon' => 'mails', 'description' => 'Messages across this mailbox.'],
    'clients' => ['path' => 'folders/infrastructure', 'title' => 'Infrastructure', 'icon' => 'folder', 'description' => 'The Infrastructure folder.'],
    'clients-aws' => ['path' => 'folders/billing-alerts', 'title' => 'Billing & Alerts', 'icon' => 'folder', 'description' => 'The Billing & Alerts folder.'],
    'label-security' => ['path' => 'labels/security', 'title' => 'Security', 'icon' => 'tag', 'description' => 'Messages with the Security label.'],
    'label-eng' => ['path' => 'labels/engineering', 'title' => 'Engineering', 'icon' => 'tag', 'description' => 'Messages with the Engineering label.'],
    'label-finance' => ['path' => 'labels/finance', 'title' => 'Finance', 'icon' => 'tag', 'description' => 'Messages with the Finance label.'],
    'contacts' => ['path' => 'contacts', 'title' => 'Contacts', 'icon' => 'users', 'description' => 'Contacts saved for this mailbox.'],
    'settings' => ['path' => 'settings', 'title' => 'Settings', 'icon' => 'settings', 'description' => 'Your mailbox preferences. Server configuration is managed separately by administrators.'],
];
