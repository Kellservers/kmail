<div align="center">

<a href="https://github.com/Kellservers/kmail">
  <img src="https://raw.githubusercontent.com/Kellservers/kmail/main/public/assets/brand/kmail-logo-light.png" width="360" alt="KMail">
</a>

# KMail

**A self-hostable webmail application for managing email accounts from one modern workspace.**

[![PHP](https://img.shields.io/badge/PHP-8.4.1%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?logo=laravel&logoColor=white)](https://laravel.com/)
[![License](https://img.shields.io/badge/license-MIT-blue.svg)](https://github.com/Kellservers/kmail/blob/main/composer.json)
[![Latest Release](https://img.shields.io/github/v/release/Kellservers/kmail?display_name=tag&label=latest%20release)](https://github.com/Kellservers/kmail/releases)
[![Downloads](https://img.shields.io/github/downloads/Kellservers/kmail/total)](https://github.com/Kellservers/kmail/releases)
[![GitHub Stars](https://img.shields.io/github/stars/Kellservers/kmail?style=social)](https://github.com/Kellservers/kmail/stargazers)
[![GitHub Forks](https://img.shields.io/github/forks/Kellservers/kmail?style=social)](https://github.com/Kellservers/kmail/network/members)

[Overview](#overview) · [Features](#features) · [Hosting Panels](#hosting-panel-compatibility) · [Requirements](#requirements) · [Installation](#installation) · [Security](#security) · [Contributing](#contributing)

</div>

---

## Overview

**KMail** is a self-hostable webmail application built with Laravel. It provides a browser-based workspace for connecting to existing email mailboxes, reading and organizing messages, composing rich emails, managing contacts, and handling outbound delivery.

KMail supports two deployment models:

1. **Hosting-panel integration:** connect mailboxes hosted through cPanel or DirectAdmin to their existing IMAP and SMTP services.
2. **Independent installation:** deploy KMail on a compatible PHP host or server and connect it to supported mail providers.

> [!IMPORTANT]
> KMail is a webmail client and mailbox-management application, not an SMTP or IMAP server replacement, DNS manager, or hosting control panel. Mailboxes continue to be provided by your existing mail infrastructure.

### Why KMail?

- Host the webmail interface under your own domain.
- Connect existing mailboxes instead of operating a mail server.
- Manage supported accounts from a single workspace.
- Keep application data and deployment under your operational control.
- Deploy independently or alongside cPanel or DirectAdmin.
- Build on a Laravel architecture with dedicated mailbox, delivery, and credential services.

## Features

> [!NOTE]
> Features must be validated in the target deployment. Behavior controlled by disabled configuration flags may be unavailable until enabled and verified.

### Mailbox and account management

- Connect to existing mailboxes using IMAP and SMTP.
- Configure and test mail-server profiles.
- Maintain mailbox accounts and sender identities.
- Organize folders and folder mappings.
- Display mailbox quota information where supported.
- Inspect server capabilities.
- Support account-specific preferences and mailbox context.

### Inbox and message management

- Browse folders and messages.
- Read email and download attachments or message parts.
- Track read and unread state.
- Star, move, and delete messages.
- Print messages.
- Work with labels and message organization.
- Recover from uncertain mailbox move operations.

### Compose and send

- Compose rich-text email with Tiptap.
- Save drafts and reopen them for editing.
- Add To, CC, and BCC recipients.
- Manage signatures and contact suggestions.
- Reply, reply-all, and forward messages.
- Upload and remove draft attachments.
- Prevent stale draft revisions from overwriting newer edits.
- Submit outbound messages through configured SMTP services.

### Delivery reliability

KMail uses an explicit outbound-delivery state model, including draft, scheduled, queued, submitting, accepted, retryable, failed, uncertain, cancelled, sent-copy-pending, and complete.

- Idempotency keys for outbound operations.
- Draft revision checks.
- Delivery-recipient records.
- Encrypted outbound message snapshots.
- Recovery paths for delivery failures.
- Safer handling for uncertain SMTP outcomes.
- Sent-copy recovery when SMTP accepts a message but saving the Sent copy fails.

### Contacts and personalization

- Manage contacts and multiple email addresses.
- Search contacts while composing.
- Import and export contacts where enabled.
- Organize contact groups.
- Configure sender signatures.
- Store user preferences.

### User interface

- Responsive desktop and mobile layouts.
- Light and dark themes.
- Sidebar and mailbox navigation.
- Loading, error, and notification states.
- Blade components, Tailwind CSS, and Alpine.js interactions.

### Installation and administration

- Guided installation workflow.
- System requirement and database connection checks.
- Mail-server configuration and connection testing.
- Initial administrator creation.
- Installation finalization and lock.
- Separate administrator authentication area.
- Application configuration and operational settings.

### Security-oriented design

- Account-scoped mailbox access and authorization policies.
- Encrypted sensitive credentials and selected message data.
- Private attachment storage.
- HTML sanitization for untrusted email content.
- Remote email images disabled by default in the sanitization path.
- TLS certificate verification.
- Rate limiting on sensitive routes.
- Delivery idempotency and recovery safeguards.
- Security-event and mailbox-operation records.

## Hosting-panel compatibility

### cPanel

KMail can connect to mailboxes hosted on cPanel-managed domains when the account provides compatible IMAP and SMTP access.

1. Create email accounts in cPanel.
2. Obtain the provider's IMAP and SMTP hostnames, ports, encryption modes, and usernames.
3. Deploy KMail on a compatible web host or server.
4. Configure the KMail mail-server profile.
5. Connect and test a mailbox.

- [cPanel documentation](https://docs.cpanel.net/)
- [cPanel email accounts](https://docs.cpanel.net/cpanel/email/email-accounts/)
- [cPanel email client configuration](https://docs.cpanel.net/cpanel/email/connect-devices/)

### DirectAdmin

KMail can connect to mailboxes hosted on DirectAdmin-managed domains when the mail service exposes compatible IMAP and SMTP endpoints.

1. Create the domain and mailbox in DirectAdmin.
2. Obtain the mail server's IMAP and SMTP settings.
3. Deploy KMail on a compatible PHP server.
4. Configure the mail-server profile.
5. Connect and test the mailbox.

- [DirectAdmin documentation](https://docs.directadmin.com/)

### Independent installation

In an independent deployment:

- KMail runs as its own web application.
- Mailboxes remain on any compatible IMAP/SMTP service.
- The application database stores KMail users, mailbox references, preferences, and application records.
- The mail provider remains responsible for receiving, storing, and relaying email.

The administrator is responsible for DNS, TLS certificates, credentials, firewall policy, backups, scheduled tasks, and server maintenance.

## Architecture

```text
                    Users / Web Browser
                            |
                            v
                  KMail Web Interface
               Blade / Tailwind / Alpine.js
                            |
                            v
                  Laravel Application
           Authentication / Policies / Services
                            |
              +-------------+-------------+
              |             |             |
              v             v             v
         Application      Database    Private Storage
         Mail Services    Mail Data    Attachments
              |
        +-----+------+
        |            |
        v            v
       IMAP         SMTP
        |            |
        v            v
  Existing Mailbox  Outbound Mail
      Servers          Servers
        |
        v
 cPanel / DirectAdmin / Other Mail Providers
```

The application separates HTTP controllers, application services, domain concepts, infrastructure adapters, models, and policies.

## Technology stack

| Layer | Technology |
| --- | --- |
| Backend framework | Laravel 13 |
| Backend language | PHP 8.4.1+ |
| Mailbox access | IMAP |
| Outbound delivery | SMTP |
| IMAP library | Webklex PHP-IMAP |
| Email HTML sanitization | Symfony HTML Sanitizer |
| Frontend rendering | Laravel Blade |
| CSS | Tailwind CSS |
| Frontend interactions | Alpine.js |
| Rich-text editor | Tiptap |
| Build tooling | Vite |
| Database layer | Laravel Eloquent and migrations |
| Automated tests | PHPUnit and JavaScript Node test tooling |

## Requirements

| Requirement | Guidance |
| --- | --- |
| PHP | 8.4.1 or newer is the current installer requirement |
| Laravel | 13.x |
| Composer | Required for PHP dependencies |
| Node.js and npm | Required for frontend dependencies and assets |
| Database | SQLite or MySQL/MariaDB |
| Web server | Apache or Nginx configured to serve `public/` |
| Mail access | Reachable IMAP and SMTP services |
| TLS | Valid certificates and certificate verification |
| HTTPS | Required for production |
| Scheduler | Required for enabled scheduled or background workflows |
| Writable paths | Laravel storage and cache paths |

> [!WARNING]
> The current installer checks for PHP 8.4.1 or newer, while `composer.json` still declares `^8.3`. Use PHP 8.4.1 or newer unless the project maintainers formally change and test the supported minimum.

### Hosting considerations

Shared hosting may restrict long-running processes, cron frequency, filesystem permissions, PHP extensions, outbound connections, or web-server configuration.

The web document root must point to KMail's `public/` directory, not the repository root.

## Installation

> [!CAUTION]
> The exact production installation procedure should follow a published, versioned deployment guide. Review the current repository environment and installer before using development commands on an existing or production installation.

### Development setup

```bash
git clone https://github.com/Kellservers/kmail.git
cd kmail

composer install
cp .env.example .env
php artisan key:generate
```

Configure the database and application environment in `.env`, then install the frontend dependencies:

```bash
npm install
npm run build
```

Run migrations and start the local server:

```bash
php artisan migrate
php artisan serve
```

Open the local URL shown by Artisan and complete the available installation process.

> [!CAUTION]
> Do not use development defaults in production. Set a strong application key, disable debug mode, configure HTTPS, use production database credentials, restrict filesystem permissions, and verify the mail-server settings.

### Mail-server configuration

| Setting | Description |
| --- | --- |
| IMAP hostname | Incoming mail server hostname |
| IMAP port | Port supplied by the mail provider |
| IMAP encryption | TLS/SSL or STARTTLS as supported |
| SMTP hostname | Outgoing mail server hostname |
| SMTP port | Port supplied by the mail provider |
| SMTP encryption | TLS/SSL or STARTTLS as supported |
| Username | Usually the complete email address |
| Password or credential | Mailbox authentication credential |

Do not assume that every cPanel or DirectAdmin host uses the same hostname, port, or encryption policy. Use settings supplied by the hosting provider.

## Background processing

Scheduled delivery and background mailbox access depend on server-side configuration and must not be assumed active merely because related interfaces or database records exist.

Configure Laravel's scheduler on supported workflows:

```cron
* * * * * cd /path/to/kmail && php artisan schedule:run >> /dev/null 2>&1
```

Monitor scheduler execution and failures. The server must also provide the required cache, database, and credential configuration.

## Production checklist

- [ ] Use a supported PHP version.
- [ ] Configure a unique, strong `APP_KEY`.
- [ ] Set `APP_ENV=production`.
- [ ] Set `APP_DEBUG=false`.
- [ ] Set the correct HTTPS `APP_URL`.
- [ ] Configure a supported production database.
- [ ] Configure secure session and cookie settings.
- [ ] Ensure only `public/` is web-accessible.
- [ ] Apply appropriate storage and cache permissions.
- [ ] Configure IMAP and SMTP using provider-supplied settings.
- [ ] Verify TLS certificate validation.
- [ ] Configure backups and test restoration.
- [ ] Configure scheduler monitoring.
- [ ] Review logs for secrets and personal data.
- [ ] Test mailbox ownership and administrator isolation.
- [ ] Test sending, receiving, attachments, and recovery workflows.

## Security

Email applications handle highly sensitive data. Deploy KMail with a security-first operational model.

### Security recommendations

- Always use HTTPS.
- Never commit `.env` files, mailbox passwords, OAuth tokens, or private keys.
- Use strong, unique administrator credentials.
- Restrict the installer and disable it after setup.
- Keep PHP, Laravel, and dependencies patched.
- Use mail-server TLS with certificate verification.
- Keep attachment storage private.
- Scan uploaded files where a scanning service is configured.
- Configure rate limits and monitor authentication failures.
- Back up the database and encryption key securely.
- Test account isolation and authorization before production.
- Avoid exposing debug pages or detailed exception traces.

### Reporting a vulnerability

Do not publish exploitable security details in a public issue. Contact the repository maintainers privately through the GitHub organization or an established security contact.

## Testing

The repository contains PHPUnit unit and feature tests and JavaScript tests. IMAP/SMTP integration tests require a configured integration environment.

> [!IMPORTANT]
> A GitHub Actions CI workflow was not present in the inspected repository tree. This README therefore does not claim that automated GitHub Actions testing currently passes.

Before a release, automate:

- Composer dependency validation.
- PHP syntax and formatting checks.
- PHPUnit unit and feature tests.
- JavaScript tests.
- Vite production build.
- Database migration tests.
- Dedicated IMAP/SMTP integration tests.
- Fresh-install verification.
- Dependency security checks.

## Versioning and downloads

KMail's Composer manifest does not currently declare an application version. Use [GitHub Releases](https://github.com/Kellservers/kmail/releases) for published release versions and downloadable assets.

Until a tagged release is published:

- The project should be considered unreleased development software.
- The latest-release badge may display no release.
- GitHub release download counts may be zero.
- The default branch may change without a stable-release guarantee.

For reproducible deployments, use a published release tag or a specific commit rather than the moving default branch.

## Roadmap

Areas requiring further completion or verification include:

- Installer protection and authorization hardening.
- Consistent PHP platform requirements.
- Attachment scanning enforcement.
- Consistent server-side feature-flag enforcement.
- Scheduled-delivery regression coverage.
- Automated IMAP/SMTP integration testing.
- Durable credential and background-feature capability checks.
- Complete OAuth2 mailbox authentication lifecycle.
- Fully verified undo-send behavior.
- Snooze, filters, and vacation responder workflows.
- Automated GitHub Actions.
- Installation, upgrade, backup, and recovery documentation.
- Browser, mobile, accessibility, and performance testing.

Features controlled by disabled flags or incomplete workflows should remain clearly identified as unavailable until implemented and verified.

## Contributing

Contributions, bug reports, and improvement suggestions are welcome.

Before submitting a pull request:

1. Review the existing application architecture.
2. Preserve account isolation and credential security.
3. Add or update tests for changed behavior.
4. Run the relevant PHPUnit and JavaScript tests.
5. Build the frontend assets.
6. Document configuration or migration changes.
7. Avoid committing secrets, environment files, or mailbox data.

- [Open an issue](https://github.com/Kellservers/kmail/issues)
- [View pull requests](https://github.com/Kellservers/kmail/pulls)
- [Browse the source](https://github.com/Kellservers/kmail)

## License

The current `composer.json` declares the project license as **MIT**.

> [!WARNING]
> A root-level `LICENSE` file was not found in the inspected repository. Maintainers should add the actual license text and confirm that included assets and dependencies are compatible before distribution.

## Acknowledgements

KMail is built on the Laravel ecosystem and open-source packages. See `composer.json` and `package.json` for dependency lists and licenses.

---

<div align="center">

**KMail**<br>
Your mail. Your infrastructure. Your workspace.

[GitHub Repository](https://github.com/Kellservers/kmail) · [Releases](https://github.com/Kellservers/kmail/releases) · [Issues](https://github.com/Kellservers/kmail/issues)

</div>
