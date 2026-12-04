<?php

return [
    'dovecot' => [
        'label' => 'Dovecot / Postfix', 'host_mode' => 'manual',
        'imap_host' => '', 'imap_port' => 993, 'imap_encryption' => 'implicit_tls',
        'smtp_host' => '', 'smtp_port' => 587, 'smtp_encryption' => 'starttls', 'auth_method' => 'password',
        'note' => 'Enter the actual Dovecot and Postfix hostnames for your deployment. Ports are secure defaults; verify them with your mail-server configuration. ManageSieve requires a separate integration.',
    ],
    'directadmin' => [
        'label' => 'DirectAdmin', 'host_mode' => 'domain',
        'imap_host' => '', 'imap_port' => 993, 'imap_encryption' => 'implicit_tls',
        'smtp_host' => '', 'smtp_port' => 587, 'smtp_encryption' => 'starttls', 'auth_method' => 'password',
        'note' => 'mail.<domain> is a suggestion. Use the hostname and ports shown in your DirectAdmin email-client settings; the TLS certificate must match the hostname.',
    ],
    'cpanel' => [
        'label' => 'cPanel', 'host_mode' => 'domain',
        'imap_host' => '', 'imap_port' => 993, 'imap_encryption' => 'implicit_tls',
        'smtp_host' => '', 'smtp_port' => 465, 'smtp_encryption' => 'implicit_tls', 'auth_method' => 'password',
        'note' => 'mail.<domain> is a suggestion. Confirm the certificate hostname under cPanel → Email Accounts → Connect Devices. Use the full mailbox address as the username.',
    ],
    // https://developers.google.com/workspace/gmail/imap/imap-smtp
    'gmail' => [
        'label' => 'Gmail', 'host_mode' => 'fixed',
        'imap_host' => 'imap.gmail.com', 'imap_port' => 993, 'imap_encryption' => 'implicit_tls',
        'smtp_host' => 'smtp.gmail.com', 'smtp_port' => 587, 'smtp_encryption' => 'starttls', 'auth_method' => 'password',
        'note' => 'Use OAuth 2.0 or an eligible Google app password, not a regular account password. OAuth authorization must be configured separately. Keep your own Google Workspace domain in Mailbox domains.',
    ],
    // https://learn.microsoft.com/en-us/exchange/clients-and-mobile-in-exchange-online/pop3-and-imap4/pop3-and-imap4
    'microsoft365' => [
        'label' => 'Microsoft 365', 'host_mode' => 'fixed',
        'imap_host' => 'outlook.office365.com', 'imap_port' => 993, 'imap_encryption' => 'implicit_tls',
        'smtp_host' => 'smtp.office365.com', 'smtp_port' => 587, 'smtp_encryption' => 'starttls', 'auth_method' => 'oauth2',
        'note' => 'OAuth 2.0 is required for mailbox sign-in. Configure Microsoft authorization separately, and enable IMAP and authenticated SMTP in the tenant where permitted. This preset configures endpoints; it does not enable OAuth by itself.',
    ],
    // https://www.zoho.com/mail/help/imap-access.html
    'zoho' => [
        'label' => 'Zoho Mail', 'host_mode' => 'fixed',
        'imap_host' => 'imap.zoho.com', 'imap_port' => 993, 'imap_encryption' => 'implicit_tls',
        'smtp_host' => 'smtp.zoho.com', 'smtp_port' => 465, 'smtp_encryption' => 'implicit_tls', 'auth_method' => 'password',
        'note' => 'These are personal/free-account US defaults. Paid organizations use imappro.zoho.com and smtppro.zoho.com. Match the servers shown in your Zoho account for its plan and data center; IMAP must be enabled, and MFA may require an app password.',
    ],
    'custom' => [
        'label' => 'Custom', 'host_mode' => 'custom',
        'imap_host' => '', 'imap_port' => 993, 'imap_encryption' => 'implicit_tls',
        'smtp_host' => '', 'smtp_port' => 587, 'smtp_encryption' => 'starttls', 'auth_method' => 'password',
        'note' => 'Enter your own IMAP and SMTP settings. Selecting Custom keeps your current values so you can edit them. TLS and certificate verification remain required.',
    ],
];
