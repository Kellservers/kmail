```{=html}
<p align="center">
```
`<a href="https://github.com/Kellservers/kmail">`{=html}
`<img src="https://raw.githubusercontent.com/Kellservers/kmail/main/public/assets/brand/kmail-logo-dark.png" width="360" alt="KMail">`{=html}
`</a>`{=html}
```{=html}
</p>
```
```{=html}
<h1 align="center">
```
KMail
```{=html}
</h1>
```
```{=html}
<p align="center">
```
`<strong>`{=html}A self-hostable webmail application for managing email
accounts from one modern workspace.`</strong>`{=html}
```{=html}
</p>
```
```{=html}
<p align="center">
```
`<a href="https://github.com/Kellservers/kmail">`{=html}`<img src="https://img.shields.io/badge/project-KMail-2457A6?logo=maildotru&logoColor=white" alt="KMail project">`{=html}`</a>`{=html}
`<a href="https://www.php.net/">`{=html}`<img src="https://img.shields.io/badge/PHP-8.4.1%2B-777BB4?logo=php&logoColor=white" alt="PHP 8.4.1 or newer">`{=html}`</a>`{=html}
`<a href="https://laravel.com/">`{=html}`<img src="https://img.shields.io/badge/Laravel-13.x-FF2D20?logo=laravel&logoColor=white" alt="Laravel 13">`{=html}`</a>`{=html}
`<a href="https://github.com/Kellservers/kmail/releases">`{=html}`<img src="https://img.shields.io/github/v/release/Kellservers/kmail?display_name=tag&label=latest%20release" alt="Latest release">`{=html}`</a>`{=html}
`<a href="https://github.com/Kellservers/kmail/releases">`{=html}`<img src="https://img.shields.io/github/downloads/Kellservers/kmail/total?label=downloads" alt="GitHub release downloads">`{=html}`</a>`{=html}
`<a href="https://github.com/Kellservers/kmail/actions">`{=html}`<img src="https://img.shields.io/badge/tests-not%20yet%20automated-lightgrey?logo=githubactions" alt="GitHub Actions tests not yet automated">`{=html}`</a>`{=html}
`<a href="https://github.com/Kellservers/kmail/blob/main/composer.json">`{=html}`<img src="https://img.shields.io/badge/license-MIT%20(metadata)-blue" alt="MIT declared in Composer metadata">`{=html}`</a>`{=html}
`<a href="https://github.com/Kellservers/kmail">`{=html}`<img src="https://img.shields.io/github/stars/Kellservers/kmail?style=flat" alt="GitHub stars">`{=html}`</a>`{=html}
`<a href="https://github.com/Kellservers/kmail/network/members">`{=html}`<img src="https://img.shields.io/github/forks/Kellservers/kmail?style=flat" alt="GitHub forks">`{=html}`</a>`{=html}
```{=html}
</p>
```
```{=html}
<p align="center">
```
`<a href="#overview">`{=html}Overview`</a>`{=html} ·
`<a href="#features">`{=html}Features`</a>`{=html} ·
`<a href="#hosting-panel-compatibility">`{=html}Hosting
panels`</a>`{=html} ·
`<a href="#requirements">`{=html}Requirements`</a>`{=html} ·
`<a href="#installation">`{=html}Installation`</a>`{=html} ·
`<a href="#security">`{=html}Security`</a>`{=html} ·
`<a href="#development">`{=html}Development`</a>`{=html}
```{=html}
</p>
```

------------------------------------------------------------------------

## Overview

**KMail** is a self-hostable webmail application built with Laravel. It
provides a browser-based workspace for connecting to existing email
mailboxes, reading and organizing messages, composing rich emails,
managing contacts and handling outbound delivery.

KMail is designed to work in two deployment models:

1.  **Hosting-panel integration:** connect to mailboxes hosted by
    services managed through cPanel or DirectAdmin using the mail
    server's IMAP and SMTP services.
2.  **Independent installation:** deploy KMail as a standalone web
    application on a compatible PHP hosting environment or server and
    connect it to supported mail servers.

KMail is a webmail client and mailbox-management application. It is not,
by itself, an SMTP/IMAP mail-server replacement, DNS manager or hosting
control panel. Your mailboxes continue to be provided by your existing
mail infrastructure.

> **Integration status:** KMail's architecture supports connecting to
> external IMAP/SMTP mail services, including mailboxes commonly
> provisioned through cPanel and DirectAdmin. A separately installable
> native cPanel/DirectAdmin plugin, one-click account provisioning,
> panel SSO and automatic panel API integration are not claimed by this
> README unless implemented and verified in a future release. Panel
> integration may require the hosting provider's mail-server settings
> and deployment-specific configuration.

## Why KMail?

-   Host your webmail interface under your own domain.
-   Connect to existing mailboxes instead of requiring KMail to operate
    a mail server.
-   Use a single application interface for supported connected accounts.
-   Keep application data and deployment under your own operational
    control.
-   Deploy independently or alongside an existing hosting-panel
    environment.
-   Build on a Laravel application architecture with dedicated mailbox,
    delivery and credential services.

## Features

The following describes functionality represented in the current
application source. Individual features and provider compatibility
should be validated in the target deployment before being treated as
production guarantees. Features controlled by disabled configuration
flags may not be available until enabled and fully verified.

### Mailbox and account management

-   Connect to existing mailboxes using IMAP and SMTP configuration.
-   Configure mail-server profiles.
-   Authenticate against configured mailbox services.
-   Maintain mailbox account and sender-identity records.
-   Organize mailbox folders and folder mappings.
-   Display mailbox quota information where supported by the mail
    server.
-   Inspect server capabilities to determine which operations are
    available.
-   Support account-specific preferences and mailbox context.

### Inbox and message management

-   Browse mailbox folders and messages.
-   Open and read email messages.
-   Track read and unread state.
-   Star and unstar messages.
-   Move messages between folders.
-   Delete messages.
-   Download message attachments and message parts.
-   Print messages.
-   Work with labels and message organization.
-   Recover and inspect uncertain mailbox move operations.

### Compose and send email

-   Compose messages in a rich-text editor powered by Tiptap.
-   Save drafts and reopen them for editing.
-   Support To, CC and BCC recipient fields.
-   Add and manage email signatures.
-   Reply, reply-all and forward workflows where supported by the
    message context.
-   Look up recipient suggestions from contacts.
-   Upload and remove draft attachments.
-   Track draft revisions to help prevent stale edits from overwriting
    newer content.
-   Submit outbound messages through configured SMTP services.
-   Track delivery states and handle uncertain delivery outcomes.

### Delivery reliability and recovery

KMail includes an explicit outbound-delivery state model. The source
defines states including draft, scheduled, queued, submitting, accepted,
retryable, failed, uncertain, cancelled, sent-copy-pending and complete.

The delivery design includes:

-   Idempotency keys for outbound operations.
-   Draft revision checks.
-   Delivery-recipient records.
-   Encrypted outbound message snapshots.
-   Recovery paths for certain delivery failures.
-   Handling for uncertain SMTP outcomes to avoid unsafe blind retries.
-   Sent-copy recovery when the message was accepted but saving the Sent
    copy did not complete.

A successful SMTP submission and successful placement in the Sent folder
are separate operations. KMail's delivery model accounts for that
distinction.

### Contacts and personalization

-   Manage personal contacts.
-   Store multiple email addresses for a contact.
-   Search contacts while composing.
-   Import and export contacts where enabled.
-   Organize contact groups where supported.
-   Configure sender signatures.
-   Store user preferences.

### User interface

-   Responsive webmail workspace.
-   Desktop and mobile-oriented layouts.
-   Light and dark theme support.
-   Sidebar and mailbox navigation.
-   Rich-text email composition.
-   Loading, error and notification states.
-   Reusable Blade interface components.
-   Alpine.js-powered interactions.

### Installation and administration

-   Guided installation workflow.
-   System requirement checks.
-   Database connection testing.
-   Mail-server configuration and connection testing.
-   Initial administrator creation.
-   Installation finalization and installation lock.
-   Separate administrator authentication area.
-   Application configuration and operational settings.

### Security-oriented design

-   Account-scoped mailbox access and authorization policies.
-   Encrypted storage for sensitive mailbox credentials and selected
    message data.
-   Private attachment storage.
-   HTML sanitization for untrusted email content.
-   Remote email images disabled by default in the inspected
    sanitization path.
-   TLS certificate verification in mail protocol configuration.
-   Rate limiting on selected sensitive routes.
-   Delivery idempotency and recovery safeguards.
-   Security-event and mailbox-operation records.

Security controls must be configured and tested in the actual
deployment. The presence of a security feature in source code is not a
substitute for a security assessment.

## Hosting-panel compatibility

### cPanel

KMail can connect to mailboxes hosted on cPanel-managed domains when the
hosting account provides compatible IMAP and SMTP access.

Typical deployment pattern:

1.  Create the email accounts in cPanel.
2.  Obtain the provider's IMAP hostname, port, encryption mode and
    mailbox username.
3.  Obtain the provider's SMTP hostname, port, authentication and
    encryption settings.
4.  Deploy KMail on a compatible web host or server.
5.  Configure the relevant KMail mail-server profile.
6.  Connect and test a mailbox using its email address and credentials.

Useful references:

-   [cPanel documentation](https://docs.cpanel.net/)
-   [cPanel email
    accounts](https://docs.cpanel.net/cpanel/email/email-accounts/)
-   [cPanel email client
    configuration](https://docs.cpanel.net/cpanel/email/connect-devices/)

### DirectAdmin

KMail can connect to mailboxes hosted on DirectAdmin-managed domains
when the mail service exposes compatible IMAP and SMTP endpoints.

Typical deployment pattern:

1.  Create the domain and mailbox in DirectAdmin.
2.  Obtain the mail server's IMAP and SMTP connection settings.
3.  Deploy KMail on a compatible PHP server.
4.  Configure the mail-server profile in KMail.
5.  Connect and test the mailbox.

Useful reference:

-   [DirectAdmin documentation](https://docs.directadmin.com/)

### Independent installation

KMail can also be deployed without cPanel or DirectAdmin. In this model:

-   KMail runs as its own web application.
-   Mailboxes remain on any compatible IMAP/SMTP service.
-   The application database stores KMail's own users, mailbox
    references, preferences and application records.
-   The mail provider remains responsible for receiving, storing and
    relaying email.

The deployment administrator is responsible for DNS, TLS certificates,
mail-server credentials, firewall policy, backups, scheduled tasks and
server maintenance.

## Architecture

At a high level, KMail is organized into the following layers:

``` text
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
        Application     Database     Private Storage
        Mail Services   Mail Data    Attachments
             |
       +-----+------+
       |            |
       v            v
      IMAP         SMTP
       |            |
       v            v
 Existing Mailbox  Outbound Mail
     Servers        Servers
       |
       v
 cPanel / DirectAdmin / Other IMAP Providers
```

The application source separates HTTP controllers, application services,
domain concepts, infrastructure adapters, models and policies.

## Technology stack

  Layer                     Technology
  ------------------------- ------------------------------------------
  Backend framework         Laravel 13
  Backend language          PHP
  Mailbox access            IMAP
  Outbound delivery         SMTP
  IMAP library              Webklex PHP-IMAP
  Email HTML sanitization   Symfony HTML Sanitizer
  Frontend rendering        Laravel Blade
  CSS                       Tailwind CSS
  Frontend interactions     Alpine.js
  Rich-text editor          Tiptap
  Build tooling             Vite
  Database layer            Laravel Eloquent and migrations
  Automated tests           PHPUnit and JavaScript Node test tooling

## Requirements

### Runtime requirements

  -----------------------------------------------------------------------
  Requirement                         Current project guidance
  ----------------------------------- -----------------------------------
  PHP                                 8.4.1 or newer is the installer
                                      requirement currently observed

  Laravel                             13.x

  Composer                            Required for PHP dependencies

  Node.js and npm                     Required to install frontend
                                      dependencies and build assets

  Database                            SQLite or MySQL/MariaDB
                                      configuration paths are present

  Web server                          Apache or Nginx configured to serve
                                      the Laravel `public/` directory

  Mail access                         Reachable IMAP and SMTP services

  TLS                                 Valid certificates and certificate
                                      verification for mail connections

  HTTPS                               Required for production web access

  Scheduler                           Required for scheduled/background
                                      mail workflows that are enabled

  Writable paths                      Laravel storage and cache paths
                                      must be writable by the application
                                      user
  -----------------------------------------------------------------------

**PHP version note:** The current installer checks for PHP 8.4.1 or
newer, while the inspected Composer manifest still declares `^8.3`. This
repository inconsistency must be resolved before a stable release. Use
PHP 8.4.1 or newer unless the project maintainers formally change and
test the supported minimum.

### Hosting considerations

Shared hosting may impose restrictions on long-running processes, cron
frequency, filesystem permissions, PHP extensions, outbound connections
or custom web-server configuration. Confirm these limits with the
hosting provider before deployment.

For production, the web document root must point to KMail's `public/`
directory, not the repository root.

## Installation

KMail includes a guided installation workflow in the application. The
exact production installation procedure should be taken from the release
documentation once a versioned release and deployment guide are
published.

### Development setup

The following is a conventional Laravel development workflow. Review the
repository's current environment and installer behavior before using it
on an existing or production installation.

``` bash
git clone https://github.com/Kellservers/kmail.git
cd kmail

composer install

cp .env.example .env
php artisan key:generate
```

Configure the database and application environment in `.env`, then
install frontend dependencies and build the assets:

``` bash
npm install
npm run build
```

For a local development environment, configure a supported database and
run the migrations according to the application's installation workflow.

``` bash
php artisan migrate
php artisan serve
```

Open the local application URL shown by Artisan and follow the available
installation process.

> **Do not use development defaults in production.** Set a secure
> application key, disable debug mode, configure HTTPS, use production
> database credentials, restrict filesystem permissions and verify the
> mail-server settings before exposing the application publicly.

### Mail-server configuration

For each mailbox, the administrator needs the provider's actual
connection details.

  Setting                            Description
  ---------------------------------- ------------------------------------
  IMAP hostname                      Incoming mail server hostname
  IMAP port                          Port supplied by the mail provider
  IMAP encryption                    TLS/SSL or STARTTLS as supported
  SMTP hostname                      Outgoing mail server hostname
  SMTP port                          Port supplied by the mail provider
  SMTP encryption                    TLS/SSL or STARTTLS as supported
  Username                           Usually the complete email address
  Password or supported credential   Mailbox authentication credential

Do not assume that every cPanel or DirectAdmin host uses the same
hostname, port or encryption policy. Use the settings supplied by the
hosting provider.

## Background processing

Some capabilities, including scheduled delivery and background mailbox
access, depend on server-side configuration and must not be assumed
active merely because their interface or database records exist.

Where enabled, configure Laravel's scheduler using the standard
scheduler entry in the server's cron system:

``` cron
* * * * * cd /path/to/kmail && php artisan schedule:run >> /dev/null 2>&1
```

The server must also have the required cache, database and credential
configuration for the background feature being used. Monitor scheduler
execution and failures.

## Configuration and deployment checklist

Before exposing a production installation:

-   [ ] Use a supported PHP version.
-   [ ] Configure a unique, strong `APP_KEY`.
-   [ ] Set `APP_ENV=production`.
-   [ ] Set `APP_DEBUG=false`.
-   [ ] Set the correct HTTPS `APP_URL`.
-   [ ] Configure a supported production database.
-   [ ] Configure secure session and cookie settings.
-   [ ] Ensure only the `public/` directory is web-accessible.
-   [ ] Ensure storage and cache directories have appropriate
    permissions.
-   [ ] Configure IMAP and SMTP using provider-supplied settings.
-   [ ] Verify TLS certificate validation.
-   [ ] Configure backups and test restoration.
-   [ ] Configure scheduler monitoring for enabled background features.
-   [ ] Review logs for secrets and personal data exposure.
-   [ ] Test mailbox ownership and administrator isolation.
-   [ ] Test sending, receiving, attachments and recovery workflows.

## Security

Email applications handle highly sensitive data. Deploy KMail with a
security-first operational model.

### Security recommendations

-   Always use HTTPS.
-   Never commit `.env` files, mailbox passwords, OAuth tokens or
    private keys.
-   Use strong, unique administrator credentials.
-   Restrict access to the installer and disable it after setup.
-   Keep PHP, Laravel and dependencies patched.
-   Use mail-server TLS with certificate verification.
-   Keep attachment storage private.
-   Scan uploaded files before allowing them to be sent or downloaded
    where a scanning service is configured.
-   Configure rate limits and monitor authentication failures.
-   Back up the database and encryption key securely.
-   Test account isolation and authorization before production.
-   Avoid exposing debug pages or detailed exception traces.

### Reporting a vulnerability

Please do not publish exploitable security details in a public issue.
Contact the repository maintainers privately through the GitHub
organization or an established security contact. A dedicated security
policy and private reporting address should be published by the
maintainers.

## Testing and build status

The repository contains PHPUnit unit and feature tests and a separate
set of JavaScript tests. IMAP/SMTP integration tests are also present
but require their integration environment and explicit configuration.

**Important:** A GitHub Actions CI workflow was not present in the
repository tree inspected for this README. Therefore, this README does
not claim that a GitHub Actions build is currently passing. The test
badge above intentionally reports that automated GitHub Actions testing
is not yet configured.

Before a release, the project should automate:

-   Composer dependency validation.
-   PHP syntax and formatting checks.
-   PHPUnit unit and feature tests.
-   JavaScript tests.
-   Vite production build.
-   Database migration tests.
-   Dedicated IMAP/SMTP integration tests.
-   Fresh-install verification.
-   Dependency security checks.

## Versioning and downloads

KMail's Composer manifest does not currently declare an application
version. Use the repository's [GitHub
Releases](https://github.com/Kellservers/kmail/releases) page for
published release versions and downloadable release assets.

Until a tagged release is published:

-   The project should be considered unreleased development software.
-   The latest-release badge may display no release.
-   GitHub release download counts may be zero.
-   The default branch may change without a stable-release guarantee.

For reproducible deployments, use a published release tag or a specific
commit rather than relying on a moving branch.

## Roadmap and areas of active development

The repository's current source and feature configuration indicate areas
that require further completion or verification:

-   Stronger first-time installer protection.
-   Correct authorization for multiple mail-server profiles.
-   Consistent PHP platform requirements.
-   Attachment scanning enforcement.
-   Consistent server-side feature-flag enforcement.
-   Complete scheduled-delivery regression coverage.
-   Automated IMAP/SMTP integration testing.
-   Durable credential and background-feature capability checks.
-   Complete OAuth2 mailbox authentication lifecycle.
-   Fully verified undo-send behavior.
-   Completion of snooze, filters and vacation responder functionality.
-   Automated GitHub Actions.
-   Expanded installation, upgrade, backup and recovery documentation.
-   Browser, mobile, accessibility and performance testing.

Features controlled by disabled flags or incomplete workflows should
remain clearly identified as unavailable until they are implemented and
verified.

## Contributing

Contributions, bug reports and improvement suggestions are welcome.

Before submitting a pull request:

1.  Review the existing application architecture.
2.  Preserve account isolation and credential security.
3.  Add or update tests for changed behavior.
4.  Run the relevant PHPUnit and JavaScript tests.
5.  Build the frontend assets.
6.  Document configuration or migration changes.
7.  Avoid committing secrets, environment files or user mailbox data.

Open an issue for substantial changes so the maintainers can discuss the
design before implementation.

-   [Open an issue](https://github.com/Kellservers/kmail/issues)
-   [View pull requests](https://github.com/Kellservers/kmail/pulls)
-   [Browse the source](https://github.com/Kellservers/kmail)

## License

The current `composer.json` declares the project license as **MIT**.
However, a root-level `LICENSE` file was not present in the repository
tree inspected when this README was prepared.

The maintainers should add the actual license text and confirm that all
included assets and dependencies are compatible before distributing a
release. Until that is done, treat the MIT badge as reflecting Composer
metadata, not as a substitute for a published license file.

## Acknowledgements

KMail is built on the Laravel ecosystem and open-source packages. See
`composer.json` and `package.json` for the dependency list and their
respective licenses.

------------------------------------------------------------------------

```{=html}
<p align="center">
```
`<strong>`{=html}KMail`</strong>`{=html}`<br>`{=html} Your mail. Your
infrastructure. Your workspace.
```{=html}
</p>
```
```{=html}
<p align="center">
```
`<a href="https://github.com/Kellservers/kmail">`{=html}GitHub
Repository`</a>`{=html} ·
`<a href="https://github.com/Kellservers/kmail/releases">`{=html}Releases`</a>`{=html}
·
`<a href="https://github.com/Kellservers/kmail/issues">`{=html}Issues`</a>`{=html}
```{=html}
</p>
```
