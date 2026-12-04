# Kmail implementation TODO

Source: [Implementation plan](IMPLEMENTATION_PLAN.md). Statuses: pending, in-progress, verified, blocked.

The three requested workstreams are implemented. Automated evidence and remaining environment-specific checks are recorded below; this does not mark remote mailbox authentication or the mailbox application complete.

## 1. Design system — implemented, automated checks verified

- [x] Bundle Inter, JetBrains Mono, and Lucide locally; standardize Tailwind 3 and remove the unused Tailwind 4 Vite plugin.
- [x] Implement semantic colors, light/dark/system themes, typography, reduced motion, and visible keyboard focus.
- [x] Add shared buttons, fields, badges, panels, alerts, dropdowns, dialogs, notifications, empty states, and loading skeletons.
- [x] Convert the eight supplied HTML designs directly to Blade references. `/design-system` displays the supplied inbox; `/design-system/{screen-directory}` displays a specific source design.
- [x] Apply the shared layouts and controls to welcome, authentication, and installation screens.
- [x] Normalize reference branding to Kmail; add separate administrator setup on final review and remove plaintext encryption choices; make provider controls conditional in the reference.
- [x] Verify asset build, Blade compilation, and rendered reference/authentication/installer screens.
- [ ] **Blocked on browser environment:** visual desktop/mobile review and interactive keyboard checks. Two bounded Brave headless attempts stalled on this macOS host; no screenshots or browser-interaction verification are claimed. Rendering through Laravel and a localhost HTTP 200 were verified.

Visual authority: `design-system/*/code.html`. Direct reference conversions: `resources/views/designs/`. Exact source tokens: `resources/js/design-tokens.js`, consumed by `tailwind.config.js`. Login and installer use the supplied templates; do not replace them with independently designed layouts.

## 2. Mail protocol validation — password/TLS baseline verified

- [x] Evaluate and lock Webklex PHP-IMAP 6.2.0 (MIT); reuse Symfony Mailer 8.2.0 already installed by Laravel.
- [x] Require certificate-verified implicit TLS or STARTTLS for IMAP and SMTP; support an operator-provided CA bundle without disabling verification.
- [x] Add `webmail:probe` for approved profiles, hidden credential entry, and separate DNS/TCP/TLS diagnostics. The command never sends mail.
- [x] Supply a disposable GreenMail 2.1.16 fixture with pinned SHA-256, temporary certificates, isolated ports, and automatic cleanup.
- [x] Verify SMTP delivery and IMAP MIME bodies/attachments, capabilities, folders, UID-based fetch/flags/copy, and bounded partial MIME fetches.
- [x] Verify IMAP/SMTP STARTTLS, invalid credentials, and untrusted-certificate rejection.
- [x] Verify that the operator probe reports authenticated sessions without returning passwords.
- [x] Check XOAUTH client construction while preserving certificate validation.
- [ ] **Pending provider integration:** live OAuth authorization/token refresh and server-specific SPECIAL-USE/CONDSTORE/QRESYNC behavior. GreenMail does not establish production-provider compatibility. Unsupported capabilities remain unavailable.

### Protocol spike findings

- Webklex's single scalar UID `fetch()` path can consume the tagged response and then time out. The batch UID path (`[$uid]`) passed the fixture; use and regression-test that path in the production adapter. No vendor files were patched.
- High-level MIME parsing materializes bodies. The lower-level batch fetch successfully retrieved a 64-byte `BODY.PEEK[]<offset.count>` chunk. A production streaming adapter must iterate bounded chunks, enforce message limits, and revalidate UIDVALIDITY; that adapter belongs to the mailbox phase.
- SMTP `SocketStream::isTLS()` describes implicit TLS configuration and does not prove a completed STARTTLS upgrade. The fixture verifies the STARTTLS exchange and successful authentication while `require_tls` and certificate checks remain enabled.
- The spike originally left both bindings unavailable. The subsequent administration work binds the real password-based IMAP `MailboxAuthenticator`; `MailClientFactory` reading/sending adapters remain unavailable.

Run the live fixture with Java 17+, OpenSSL, Python 3, and access to Maven Central on its first run:

```sh
python3 tests/Fixtures/mail/run.py
```

The fixture sends only to its disposable local mailbox. It is separate from the default test suite and requires no production credentials, Docker, or installed mail server.

## 3. Installer — implemented, automated checks verified

- [x] Redirect unconfigured application pages to `/install` before database sessions start. The installer explains IMAP/SMTP server configuration; first-run setup needs no installation token. CSRF protection, rate limiting, validated input, and the permanent completion lock remain. Configuration detection does not contact the remote server or treat temporary outages as a reason to reinstall.

- [x] Open fresh installations directly at a product-focused welcome screen; remove setup tokens, unlock routes, and enable flags.
- [x] Protect setup mutations with CSRF, validation, rate limiting, and the permanent installation lock.
- [x] Use private file sessions/cache during browser setup so an empty or unreachable database cannot prevent the welcome screen from loading.
- [x] Implement welcome, requirements, editable database settings and connection checks, mail/app settings, connection diagnostics, review, and completion.
- [x] Validate approved domains, endpoints, ports, TLS modes, theme, branding, and attachment policy.
- [x] Retrieve existing database settings in step 3; provide separate Save and Test and continue actions. Save writes validated settings to `.env` and stays on step 3; only a successful connection test permits proceeding. Preserve APP_KEY and unrelated settings; never flash the database password into old input.
- [x] Separate connectivity diagnostics from authenticated protocol verification; do not claim TCP alone proves mail compatibility.
- [x] Share CLI/browser finalization; use a deployment filesystem mutex, safe repeatable migrations, private atomic configuration writes, and a permanent installation lock.
- [x] Preserve existing application keys and records; create a separate administrator during browser setup without creating a mailbox/default account.
- [x] Apply saved settings with explicit environment overrides taking priority, including when Laravel configuration is cached.
- [x] Provide a non-secret CLI template for read-only deployment configuration; never expose configuration downloads with credentials.
- [x] Verify token-free first-run access, permanent setup lockout, insecure configuration, database failure, concurrency, retries, existing-data preservation, successful completion, and post-install setup lockout.
- [ ] **Pending target deployment verification:** MySQL/MariaDB and production filesystem/HTTPS configuration. Automated migration and installation tests used isolated SQLite databases. The configured development database was not migrated.

### Installation quick reference

Configure `APP_KEY`, database access, HTTPS, private writable storage, and built assets through deployment operations. If the key is absent, generate it once with `php artisan key:generate`; never replace an existing key.

For browser setup, open the application. If its mail server is unconfigured, Kmail redirects to `/install` and presents the welcome screen. Select **Set up your mail server** to continue. No installation token or enable flag is required. Step 3 loads the current database settings into an editable form, including a masked password with a Lucide show/hide control. Save atomically writes validated DB_* settings to .env without testing and stays on step 3. Test and continue verifies the submitted connection before saving and advancing; failed tests block progress. Finalization writes a permanent installation lock and closes setup routes.

For headless setup with approved profiles configured:

```sh
php artisan webmail:config:validate
php artisan webmail:install --force
```

To inspect a non-secret deployment template:

```sh
php artisan webmail:install --template
```

Store reviewed deployment JSON outside the public document root and point `WEBMAIL_DEPLOYMENT_PATH` to it. Explicit environment settings win over saved values. Runtime schema installation remains an explicit installer action.

For protocol diagnostics after profiles are configured:

```sh
php artisan webmail:probe default --connectivity-only
php artisan webmail:probe default --username=you@example.com
```

The second command requires an interactive hidden password prompt. OAuth flows and remote mailbox sign-in remain subsequent implementation work.

## Verification

- Default PHPUnit suite: 169 tests passed, 436 assertions. Includes preservation checks for the class attributes in all eight supplied screen templates.
- Disposable live IMAP/SMTP suite: 8 tests passed, 21 assertions.
- Vite production build: passed; fonts and icons are local assets.
- Laravel configuration, route, and Blade caching: passed with temporary configuration/route cache paths.
- PHP formatting: passed on changed files. `--dirty` is unavailable because this workspace has no Git repository, so explicit paths were formatted.
- Dependency installation audits: no reported vulnerabilities.

## Next workstream

Build folder browsing and safe message reading using the existing contracts. Password-based remote IMAP login, automatic provisioning, encrypted session credentials, throttling, and logout are implemented. OAuth and mailbox reading/sending adapters remain pending.

## Step 4 preset actions

All seven preset buttons update the existing supplied form and selected state. Presets are defined in `config/mailpresets.php`; Alpine behavior is in `resources/js/mail-server-presets.js`.

- Dovecot / Postfix applies secure default ports and supports manually entered deployment hostnames.
- DirectAdmin suggests `mail.<mailbox-domain>` with IMAP TLS and SMTP STARTTLS. Confirm the actual certificate hostname and ports from the hosting configuration.
- cPanel suggests `mail.<mailbox-domain>` with IMAP and SMTP implicit TLS. Confirm the Connect Devices settings; suggestions are not verified discoveries.
- Gmail fills its fixed IMAP/SMTP endpoints; its note explains app-password or OAuth requirements. [Google server settings](https://developers.google.com/workspace/gmail/imap/imap-smtp).
- Microsoft 365 fills its Exchange Online endpoints and selects OAuth 2.0. A password downgrade for this preset is rejected. Authorization setup remains separate. [Microsoft settings](https://learn.microsoft.com/en-us/exchange/clients-and-mobile-in-exchange-online/pop3-and-imap4/pop3-and-imap4).
- Zoho fills personal/free US account defaults and explains the organization/data-center alternatives. [Zoho settings](https://www.zoho.com/mail/help/imap-access.html).
- Custom keeps the current field values editable.

Provider selection and authentication mode are saved and restored. Detection recognizes known providers from domain/hostname information and reports unknown providers without guessing MX-based endpoints or claiming a successful connection. ManageSieve remains disabled until its integration is implemented.

Run preset behavior checks with `npm run test:presets` (14 Node tests), alongside the PHP installation tests.

## Optional mailbox domains

Mailbox domains is optional. A blank value saves an empty list and permits any email domain to use the default configured server, while still requiring valid credentials. If domains are entered, login accepts only exact case-insensitive matches; subdomains are not implicitly included. Duplicate entries are normalized. Public registration and local password/profile routes are unavailable, preventing alternate login paths.

Explicit profile mappings take priority. Unmatched addresses may use only an unrestricted default profile; other unrestricted profiles cannot bypass a restricted default. Installation and CLI validation accept empty domain lists. The saved installer policy is not silently overwritten by an old or empty environment domain value.


## Administration and mailbox access

- [x] Create a separate administrator account during final browser setup and keep the installation lock permanent.
- [x] Add `/admin/login`, `/admin/settings`, separate session guard, login throttling, password confirmation, and AJAX form states.
- [x] Reuse the supplied server form for presets, IMAP/SMTP endpoints, optional domains, appearance, and attachment limits.
- [x] Test submitted endpoints without saving; save validated settings atomically with private file permissions and an update mutex.
- [x] Make admin-managed settings authoritative over old environment values, including when configuration is cached.
- [x] Authenticate mailbox users remotely against configured endpoints; ignore client-supplied hosts and never store mailbox passwords as local account passwords.
- [x] Expire mailbox sessions after server/access-policy changes and bind local identities, preferences, contacts, and mailbox metadata to their original server fingerprint.
- [x] Disable public local registration, password-reset/verification, and profile mutations.

For existing or CLI-installed deployments, run `php artisan migrate` and `php artisan kmail:admin-create`; the command prompts privately for the administrator password. Fresh browser installations create the administrator on the final review screen. Administrator accounts do not grant mailbox access.

The mailbox landing screen now restores the full supplied vertical-split inbox as an explicitly identified design preview, with authenticated identity, local Alpine controls, and AJAX sign-out. Example messages are not real mailbox data. Folder/message loading, reading, composing, sending, and organization remain subsequent work; the reference previews are not live mailbox workflows.

Verification for the administration change: PHP feature/unit suite, Node form/preset tests, Vite build, and Blade compilation. The disposable mail fixture also verifies the production authenticator with implicit TLS, STARTTLS, wrong passwords, and untrusted certificates.


## Mail and admin routes

Mailbox routes use the `/mail` prefix and `mail.*` route names. Sign in at `/mail/sign-in`, open the mailbox at `/mail/inbox`, and submit logout to `/mail/sign-out`. Account endpoints live under `/mail/accounts`. The old `/login`, `/logout`, `/dashboard`, and `/webmail/*` endpoints have been removed. The application root redirects to mail sign-in or the authenticated inbox.

Administration remains under `/admin`, with sign-in at `/admin/login`. Mail and admin sign-in cards do not link to one another. HTML page redirects and JSON account error responses remain separate.


## Exact inbox design and AJAX roadmap

- [x] Restore `design-system/webmail_inbox_vertical_split/code.html` in `/mail/inbox` with its exact classes, labels, example list, reading pane, attachments, and inline composer.
- [x] Bind real account identity, sidebar/selection/account controls, existing theme persistence, and AJAX sign-out.
- [x] Identify the example content and make pending controls report unavailable status without simulating mailbox mutations.
- [x] Map every feature, endpoint, dependency, AJAX requirement, and acceptance gate in [INBOX_IMPLEMENTATION_PLAN.md](INBOX_IMPLEMENTATION_PLAN.md).
- [ ] Next: production transport factory, account-scoped AJAX bootstrap, real folders/quota, and live message pagination.


## Floating composer and attachment upload

- [x] Pin Compose above sidebar scrolling and hide the navigation scrollbar.
- [x] Remove the inline reply box; Compose/Reply use the supplied floating editor presentation.
- [x] Install Tiptap; wire formatting, links, text color, lists, undo/redo, and alignment.
- [x] Preserve a single editor and draft across floating/full-screen/minimized states.
- [x] Save encrypted local drafts through AJAX with revisions and preserve text on save failures.
- [x] Upload private attachments with progress, account/draft authorization, total limits, and AJAX removal.
- [ ] Add live-message threading, reload/recovery UI, remote Drafts synchronization, and scanning.
- [ ] Complete SMTP delivery before enabling Send or scheduling.


## Sidebar pages and AJAX navigation

All sidebar links now have named `mail.*` routes under `/mail`, defined by `config/mailpages.php`. HTML requests render the shared inbox shell; AJAX requests return a page payload. Alpine replaces only the content pane, updates browser history/title, supports Back/Forward, cancels obsolete requests, and keeps the composer mounted. No Inertia dependency was added to the existing Blade/Alpine stack.

Drafts shows the current account’s encrypted saved draft subjects. Other mailbox pages disclose pending functionality instead of claiming live retrieval. Contacts management, settings forms, remote folders/labels, and opening saved drafts for editing remain pending.


## Live mailbox lists, draft editing, and sending

- [x] Remove reference messages, subjects, senders, and invented quota/count values from production mailbox pages. Source design previews remain unchanged.
- [x] Reuse the three-pane inbox design for folder, draft, and delivery-state pages.
- [x] Load the signed-in mailbox’s configured IMAP folders through account-scoped AJAX, 25 messages per page, newest first.
- [x] Persist opaque message references scoped by account/folder/UIDVALIDITY/UID; verify UIDVALIDITY before reading.
- [x] Read plain-text email safely, with a 20 MiB message limit and bounded displayed body. Remote HTML does not execute and images are not fetched.
- [x] Click a saved draft to restore revision, recipients, subject, rich text, and private attachments into the existing composer.
- [x] Submit saved drafts through configured authenticated TLS SMTP. Force the authenticated mailbox as From, validate recipients and draft revision, sanitize outgoing HTML, and attach uploaded files.
- [x] Use durable submission records and idempotency keys. Preserve failed drafts; block automatic resending after uncertain acceptance. Attempt the Sent-folder copy without resending the message if copying fails.
- [x] Show real local Outbox delivery records and account-scoped contacts; expose working browser appearance choices on Settings.
- [ ] Complete provider-aware special-folder configuration, account-wide aggregate search, keyword/local-label views, mailbox mutations, HTML reader isolation, attachment streaming, quota, notification workflows, and Sent-copy recovery controls.

Verification includes a disposable SMTP → IMAP list → message read round trip, account isolation, draft resume, safe rich-text sanitization, stale revisions, idempotency, and uncertainty handling. The supplied configured mailbox also passed authentication and real Inbox listing; its Inbox returned zero messages at test time. No message was sent to an external recipient during verification.


## Inbox design function audit

Current complete inventory: [INBOX_FEATURE_STATUS.md](INBOX_FEATURE_STATUS.md). Stars now persist through IMAP with optimistic updates and rollback; bulk Mark as read reuses the confirmed read-update path. Next: single/bulk archive, spam, and trash, followed by real folders and labels.

## Inbox audit implementation queue

See [the full inbox TODO](INBOX_FEATURE_TODO.md) for every remaining audited feature and current completion state. Archive, Spam and Move to Trash now have real single/bulk AJAX actions. Trash restore to Inbox and separately confirmed UID-targeted permanent deletion are also implemented and verified. SPECIAL-USE folder resolution and safe UIDPLUS fallback are implemented. Explicit folder preferences, dynamic folder navigation and uncertain-move recovery UI remain.
