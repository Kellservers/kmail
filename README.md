<div align="center">

<a href="https://github.com/Kellservers/kmail">
  <img src="https://raw.githubusercontent.com/Kellservers/kmail/main/public/assets/brand/kmail-logo-light.png" width="360" alt="Kmail">
</a>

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

**Kmail** is a self-hostable webmail application built with Laravel. It provides a browser-based workspace for connecting to existing email mailboxes, reading and organizing messages, composing rich emails, managing contacts, and handling outbound delivery.

Kmail supports two deployment models:

1. **Hosting-panel integration:** connect mailboxes hosted through cPanel or DirectAdmin to their existing IMAP and SMTP services.
2. **Independent installation:** deploy Kmail on a compatible PHP host or server and connect it to supported mail providers.

> [!IMPORTANT]
> Kmail is a webmail client and mailbox-management application, not an SMTP or IMAP server replacement, DNS manager, or hosting control panel. Mailboxes continue to be provided by your existing mail infrastructure.

### Why Kmail?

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
- Display real mailbox quota and usage where supported, cached at sign-in.
- Keep a mailbox signed in for up to 30 days with the optional Remember me setting; signing out revokes remembered access.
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
- Search using validated address, subject, body, date, status, and size filters.
- Browse Starred and Important across folders and deduplicated All Mail.
- Receive new-message notifications and acknowledge them.
- View sanitized HTML, quoted replies, message details, source, and conversation references.
- Load remote images only after explicit consent.

### Compose and send

- Compose rich-text email with Tiptap.
- Save drafts and reopen them for editing.
- Add To, CC, and BCC recipients.
- Manage rich-text signatures, default Sent from name, templates, and contact suggestions.
- Reply, reply-all, and forward messages.
- Upload and remove draft attachments.
- Prevent stale draft revisions from overwriting newer edits.
- Sync drafts manually to the server with explicit keep-both conflict recovery.
- Insert private inline images, forward original attachments, or send plain-text messages.
- Submit outbound messages through configured SMTP services.

### Delivery reliability

Kmail uses an explicit outbound-delivery state model, including draft, scheduled, queued, submitting, accepted, retryable, failed, uncertain, cancelled, sent-copy-pending, and complete.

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

- Responsive desktop and mobile layouts: navigation drawer, full-width mobile list, separate reader with Back to messages, and floating Compose control.
- Categorized settings tabs with AJAX saves.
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

Kmail can connect to mailboxes hosted on cPanel-managed domains when the account provides compatible IMAP and SMTP access.

1. Create email accounts in cPanel.
2. Obtain the provider's IMAP and SMTP hostnames, ports, encryption modes, and usernames.
3. Deploy Kmail on a compatible web host or server.
4. Configure the Kmail mail-server profile.
5. Connect and test a mailbox.

- [cPanel documentation](https://docs.cpanel.net/)
- [cPanel email accounts](https://docs.cpanel.net/cpanel/email/email-accounts/)
- [cPanel email client configuration](https://docs.cpanel.net/cpanel/email/connect-devices/)

### DirectAdmin

Kmail can connect to mailboxes hosted on DirectAdmin-managed domains when the mail service exposes compatible IMAP and SMTP endpoints.

1. Create the domain and mailbox in DirectAdmin.
2. Obtain the mail server's IMAP and SMTP settings.
3. Deploy Kmail on a compatible PHP server.
4. Configure the mail-server profile.
5. Connect and test the mailbox.

- [DirectAdmin documentation](https://docs.directadmin.com/)

### Independent installation

In an independent deployment:

- Kmail runs as its own web application.
- Mailboxes remain on any compatible IMAP/SMTP service.
- The application database stores Kmail users, mailbox references, preferences, and application records.
- The mail provider remains responsible for receiving, storing, and relaying email.

The administrator is responsible for DNS, TLS certificates, credentials, firewall policy, backups, scheduled tasks, and server maintenance.

## Architecture

```text
                    Users / Web Browser
                            |
                            v
                  Kmail Web Interface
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

### Hosting considerations

Shared hosting may restrict long-running processes, cron frequency, filesystem permissions, PHP extensions, outbound connections, or web-server configuration.

The web document root must point to Kmail's `public/` directory, not the repository root.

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

Enable background access in administrator settings, then explicitly authorize it in mailbox settings. Credentials are encrypted and expire after up to seven days. Schedule-send, delayed Undo Send, and snooze require an online scheduler.

Configure Laravel's scheduler on supported workflows:

```cron
* * * * * cd /path/to/kmail && php artisan schedule:run >> /dev/null 2>&1
```

The scheduler processes due sends, wakes snoozed messages, and cleans expired attachments. Sent-copy recovery retries IMAP append without repeating SMTP submission; uncertain delivery requires review. Monitor execution and failures, and configure the required cache, database, and credential storage.

Attachment scanning is optional and requires a configured ClamAV executable. Set `WEBMAIL_CLAMDSCAN` to its path and `WEBMAIL_REQUIRE_ATTACHMENT_SCAN=true` to reject uploads and sends that cannot be scanned cleanly.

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

Email applications handle highly sensitive data. Deploy Kmail with a security-first operational model.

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

Run the PHP suite, JavaScript tests, and production build:

```bash
php artisan test --compact
node --test tests/Js/*.test.js
npm run build
```

Run real IMAP/SMTP integration checks against the disposable local mail fixture:

```bash
python3 tests/Fixtures/mail/run.py
```

The fixture uses Java/GreenMail with temporary local mailboxes and TLS certificates. It does not use production mailbox credentials. Browser interaction and accessibility testing remain separate checks.

## Versioning and downloads

Kmail's Composer manifest does not currently declare an application version. Use [GitHub Releases](https://github.com/Kellservers/kmail/releases) for published release versions and downloadable assets.

Until a tagged release is published:

- The project should be considered unreleased development software.
- The latest-release badge may display no release.
- GitHub release download counts may be zero.
- The default branch may change without a stable-release guarantee.

For reproducible deployments, use a published release tag or a specific commit rather than the moving default branch.

## Roadmap

Remaining work includes:

- Advanced attachment-presence and exclusion search predicates.
- Wider reconciliation of changes made by external mail clients.
- Automatic remote draft synchronization and expanded conflict-recovery coverage.
- Recovery for abandoned operations and legacy moves without recorded intent.
- Filesystem-orphan cleanup and production scanning configuration.
- Provider-specific spam training and verified alternate sender addresses.
- Complete OAuth2 mailbox authentication lifecycle, filters, and vacation responders.
- Browser, mobile, accessibility, and performance validation.
- Automated GitHub Actions and versioned upgrade/recovery documentation.

Cross-folder searches inspect up to 50 selectable folders. Bulk selections cover up to 1,000 physical messages and report that scope. All Mail fallback deduplicates Message-ID copies and finalizes its total as the cursor is scanned.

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

Kmail is built on the Laravel ecosystem and open-source packages. See `composer.json` and `package.json` for dependency lists and licenses.

---

<div align="center">

**Kmail**<br>
Your mail. Your infrastructure. Your workspace.

[GitHub Repository](https://github.com/Kellservers/kmail) · [Releases](https://github.com/Kellservers/kmail/releases) · [Issues](https://github.com/Kellservers/kmail/issues)

</div>


### Shared notification relay hosting

The backend includes a dedicated relay deployment in `deploy/relay`. It serves the notification API only, with Caddy HTTPS, MySQL, persistent storage, automatic migrations, and scheduled maintenance. It does not replace an existing webmail website. Point a dedicated relay hostname at a server with Docker Engine/Compose and ports 80/443 available, then run:

```sh
sh deploy/relay/prepare.sh relay.example.com /absolute/path/firebase-service-account.json
sh deploy/relay/start.sh
docker compose --env-file .env.relay -f deploy/relay/compose.yaml exec app php artisan mobile:relay-status
```

To transfer the backend using an existing, authorized SSH connection, run `sh deploy/relay/upload.sh your-ssh-alias /srv/kmail-relay`; SSH host verification stays enabled and runtime secrets/data are excluded from the upload. Hosting access must be connected once by its owner, independently of mailbox sign-in.

The preparation script creates persistent encryption/database keys under ignored `.secrets/`, retains existing credentials on later runs, and never prints their contents. Keep `.secrets/`, `.env.relay`, database backups, and the storage volume secure. Startup requires a sender credential for the configured Firebase project. Docker is optional on an existing PHP host: deploy this backend, apply migrations, configure the `KMAIL_PUSH_RELAY_*` and `FIREBASE_*` environment values, and run Laravel's scheduler through the host's existing process manager.

Enroll each trusted Kmail installation using `php artisan mobile:relay-installation INSTALLATION_UUID` on the relay host. Store its issued token only on that installation with `KMAIL_PUSH_RELAY_URL=https://relay.example.com/api/push/v1` and `KMAIL_PUSH_RELAY_TOKEN`. Phone registration then happens automatically after mailbox sign-in when the user has enabled notifications; Firebase/hosting administrator access is never granted to mailbox users. Revoke an installation with the command's `--revoke` option.

`GET /api/push/v1/health` reports redacted readiness and returns 503 until the sender and database are configured. `php artisan mobile:relay-status` provides local diagnostics without exposing credentials. For a Google Cloud Run deployment, `FIREBASE_USE_WORKLOAD_IDENTITY=true` uses the assigned runtime service identity instead of a downloaded JSON key. Assign a dedicated service account the Firebase Cloud Messaging API Admin role; hosting/deployment IAM access is separate. Google-hosted dynamic PHP/container execution requires a linked Cloud Billing account; this repository does not enable billing or deploy resources automatically.


### Administrator-managed Firebase credentials

Independent servers should select **Shared Kmail relay** under **Administration → Server settings → Mobile notifications**. The administrator supplies the HTTPS relay API URL and the installation credential issued by the relay operator using `mobile:relay-installation`. The form displays the installation ID for enrollment. The URL and credential are saved in `.env`; the credential is never returned to the form or phone. Selecting relay delivery removes the sender key saved through the form. Mailbox users simply install the official APK, sign in, and allow notifications. The Firebase project stays the same across servers; no custom APK is required. Relay enrollment remains restricted to approved installations.

The relay operator can configure the sender under **Administration → Server settings → Mobile notifications**. Saving requires the administrator password. Upload the Firebase service-account JSON for the project used by the mobile app; the public `google-services.json` is not a sender key. The official app uses `kmail-mobile-2026`; independent Firebase projects require matching app builds and `KMAIL_MOBILE_FIREBASE_PROJECT_ID`.

The form writes `FIREBASE_ADMIN_MANAGED`, `FIREBASE_PROJECT_ID`, `FIREBASE_PUSH_ENABLED`, and `FIREBASE_SERVICE_ACCOUNT_JSON` into the server's `.env` without application encryption. It preserves unrelated settings, clears Laravel's configuration cache, and keeps `.env` permissions at `0600`. The credential is never echoed into the form or sent to the phone. Disabling notifications remains authoritative; removing a saved credential does not reactivate old environment/relay credentials. Keep `.env` out of Git and the public document root. Firebase messaging can use the no-cost Spark plan and the existing PHP host; keep the existing Laravel scheduler running for delivery.
