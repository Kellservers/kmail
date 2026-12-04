# Kmail — Full Architecture and Implementation Specification

**Status:** Proposed implementation baseline  
**Stack:** Laravel 13, PHP 8.4+, Blade, Alpine.js, Tailwind CSS, Vite, AJAX  
**Product:** Independently deployable, provider-neutral webmail client  
**Design reference:** Original Google Stitch screens for installation, sign-in, mailbox, composer, contacts and settings.

## 1. Product boundaries and non-negotiable decisions

Build a modern self-hosted webmail client with familiar Gmail-class productivity features and Roundcube-style deployment configuration. It is not a mail server, hosting control panel, SaaS billing platform, or identity provider.

- **Separate administrator accounts and an administrator guard manage deployment settings. Mailbox users cannot access administration. No public registration, billing, or license enforcement.**
- The deployment operator configures initial settings through environment variables, configuration files, the one-time installation wizard and Artisan commands. After setup, administrators manage settings through `/admin/settings`; administrator authentication is independent from mailbox authentication.
- Mailbox users authenticate with their existing mailbox credentials or supported OAuth provider. Local profiles are provisioned automatically only after successful remote authentication.
- IMAP is authoritative for mailbox content, flags, folders and remote state. SMTP submission sends outgoing email; optional ManageSieve and provider adapters enable additional functions.
- Local MySQL/MariaDB storage holds user preferences, operational records, contacts, optional labels and bounded caches, not a duplicate permanent mail server.
- Support any standards-compatible server, including DirectAdmin/Dovecot, cPanel, generic IMAP/SMTP and OAuth-enabled providers. Provider branding is optional and configurable.
- No React, Vue, Inertia, Livewire requirement or client-side SPA router. Blade owns markup, Alpine owns interaction and Fetch owns asynchronous requests.
- No mandatory Redis, external SaaS service, paid API or proprietary plugin. Shared-hosting installation must work; persistent workers are recommended for advanced functionality.
- All external features are capability-gated. Never show successful execution of an unsupported operation.

## 2. Architecture overview

```mermaid
flowchart TD
    B["Browser: Blade, Alpine, Fetch"] --> W["Laravel routes and middleware"]
    W --> A["Application actions"]
    A --> D["Domain services and contracts"]
    D --> P["Protocol adapters"]
    D --> R["Repositories and cache"]
    P --> I["IMAP servers"]
    P --> S["SMTP submission"]
    P --> V["ManageSieve and provider APIs"]
    R --> DB[("SQL database")]
    R --> FS[("Private file storage")]
    A --> Q["Queue and scheduler"]
    Q --> D
```

Use a modular monolith; split transport, application rules and persistence. Do not build microservices or write a custom MIME parser or SMTP/IMAP implementation.

| Layer | Responsibility |
|---|---|
| Presentation | Blade layouts, partials, localization, AJAX controllers, Alpine stores |
| Application | Use-case orchestration, transactions, authorization, idempotency |
| Domain | Message references, capabilities, folder mapping, delivery and sync state |
| Infrastructure | Protocol clients, encryption, cache, database, storage, provider integration |

Dependencies point inward. Protocol libraries are replaceable behind interfaces. Controllers never connect directly to IMAP or SMTP. Services receive an authorized account context rather than the browser supplying arbitrary hostnames or account credentials.

### Technology choices

| Concern | Proposed implementation |
|---|---|
| Framework | Laravel 13, PHP 8.4+ |
| UI | Blade components, Alpine.js, Tailwind CSS, Lucide-compatible icons |
| HTTP | Native Fetch wrapper with CSRF, abort signals and error handling |
| Editor | Tiptap core or equivalent framework-independent editor |
| SMTP/MIME | Symfony Mailer and Mime through account-specific transports |
| IMAP | Maintained protocol library selected by integration spike; do not assume PHP IMAP is bundled |
| Sieve | Optional standards-compatible ManageSieve library |
| HTML safety | Maintained allowlist sanitizer plus isolated message rendering |
| Database | MySQL/MariaDB; optional SQLite for small installations after compatibility testing |
| Cache/queue | Database defaults; optional Redis |
| Tests | PHPUnit or Pest, browser tests, local mail integration fixtures |
| Notifications | Polling baseline; optional SSE/Reverb on capable deployments |

Pin tested dependencies in lockfiles, review licenses and security status before adoption. The IMAP spike must prove UID operations, TLS validation, OAuth, MIME streaming, special-use folders and capability discovery.

## 3. Repository layout

```text
app/
  Domain/
    Mail/                  # MessageRef, FolderRef, capabilities, flags
    Delivery/              # Delivery state machine and scheduling
    Identity/
    Contacts/
    Organization/
  Application/
    Auth/
    Mailbox/
    Messages/
    Composer/
    Search/
    Contacts/
    Settings/
    Filters/
    Sync/
    Installation/
  Contracts/
    Mail/                  # ImapClient, SmtpClient, SieveClient
    Credentials/
    Providers/
  Infrastructure/
    Mail/Imap/
    Mail/Smtp/
    Mail/Sieve/
    Mail/Providers/
    Credentials/
    Persistence/
  Http/
    Controllers/{Auth,Install,Webmail,Settings,Contacts}/
    Middleware/
    Requests/
    Resources/
  Models/
  Policies/
  Jobs/
  Events/
  Console/Commands/
  Exceptions/
  Providers/
config/
  webmail.php
  mailservers.php
  features.php
  security.php
database/
  migrations/
resources/
  views/
    layouts/
    components/
    install/
    auth/
    mail/{partials,composer,dialogs}/
    contacts/
    settings/
  js/
    app.js
    api.js
    stores/{mailbox,selection,composer,notifications,preferences}.js
    components/
  css/app.css
lang/
routes/
  web.php
  install.php
  webmail.php
console/
tests/
  Unit/
  Feature/
  Integration/
  Browser/
docs/
  ARCHITECTURE.md
  INSTALLATION.md
  CONFIGURATION.md
  SECURITY.md
  CONTRIBUTING.md
  IMPLEMENTATION_TODO.md
```

Use Composer PSR-4 autoloading. Register adapters in a service provider and select by deployment profile. Keep feature tests aligned with module boundaries.

## 4. Installation and administrator configuration

### 4.1 Deployment workflow

1. Deploy code, install dependencies, point document root at public, prepare writable storage/bootstrap cache and HTTPS.
2. A fresh deployment opens the installation welcome screen automatically when its mail server is not configured. No installation token or enable flag is required.
3. Start the server configuration wizard from the welcome screen, or use headless CLI installation.
4. Verify PHP/runtime requirements, required extensions, filesystem permissions, HTTPS, database and storage.
5. Test database configuration, define default mail server or approved domain profile, test DNS/TCP/TLS separately from authenticated tests.
6. Configure branding, locale, attachment limits, authentication policy and optional features.
7. Run migrations, create application key if absent, atomically persist validated configuration and write installation lock.
8. Write the permanent installation lock and disable setup routes. Create the administrator account during final review and offer separate administrator and mailbox sign-in links.

Interrupted installation must be retryable without wiping data or replacing an existing encryption key. Concurrent installers must acquire a deployment-level lock. If configuration is read-only, generate a deployment configuration template with no secrets and instruct the operator to install it outside web access. Configuration is never downloadable with live credentials.

### 4.2 Configuration priority

Administrator-managed configuration > initial explicit environment overrides > installer-owned configuration > packaged safe defaults. After an administrator saves settings, those values remain authoritative across requests and configuration caching. The installer-saved Mailbox domains policy is authoritative, including an intentionally empty list; environment domain defaults apply only before a saved policy exists. Never let mailbox settings override server security policy. Use config caching normally; clear/rebuild only through deployment operations. No arbitrary .env editing via a normal mailbox session.

```dotenv
APP_NAME=Kmail
APP_ENV=production
APP_DEBUG=false
APP_URL=https://webmail.example.com
WEBMAIL_DEFAULT_PROFILE=default
WEBMAIL_IMAP_HOST=mail.example.com
WEBMAIL_IMAP_PORT=993
WEBMAIL_IMAP_ENCRYPTION=implicit_tls
WEBMAIL_SMTP_HOST=mail.example.com
WEBMAIL_SMTP_PORT=587
WEBMAIL_SMTP_ENCRYPTION=starttls
WEBMAIL_SMTP_AUTH=true
WEBMAIL_SIEVE_ENABLED=false
WEBMAIL_SIEVE_HOST=mail.example.com
WEBMAIL_SIEVE_PORT=4190
WEBMAIL_ALLOW_CUSTOM_HOSTS=false
WEBMAIL_ALLOW_MULTI_ACCOUNT=true
WEBMAIL_ALLOW_PERSISTENT_CREDENTIALS=false
WEBMAIL_MAX_ATTACHMENT_BYTES=26214400
WEBMAIL_DEFAULT_THEME=system
WEBMAIL_POLL_SECONDS=60
WEBMAIL_CACHE_RETENTION_DAYS=7
WEBMAIL_BACKGROUND_ENABLED=false
QUEUE_CONNECTION=database
CACHE_STORE=database
SESSION_DRIVER=database
```

Define profiles as structured config: profile ID, trusted domain mappings, approved IMAP/SMTP/Sieve endpoints, allowed authentication modes, TLS requirements, username mapping, folder overrides, optional provider adapter and feature flags. Mailbox domains are optional per server profile: an empty list allows any email domain to use that server, subject to successful mailbox authentication. A non-empty list restricts sign-in to exact, case-insensitive matches from that list. Prefer explicit domain mappings; otherwise use the configured default profile only when its domain list is empty. Never fall back to another unrestricted profile to bypass the default server’s restrictions. Do not assume MX records describe submission endpoints. Account-specific host entry is off by default. If enabled, enforce egress and endpoint policy.

### 4.3 Operator commands

Proposed Artisan commands: webmail:install, webmail:doctor, webmail:config:validate, webmail:sync, webmail:prune, webmail:reconcile, webmail:credentials:rotate. Artisan migrate, schedule:run and queue:work remain standard operations. All destructive pruning requires explicit scope and confirmation or operator-provided noninteractive flag. No browser-based updater or arbitrary code installation.

## 5. Authentication, session and account boundaries

```mermaid
sequenceDiagram
    participant U as Browser
    participant L as Laravel
    participant I as IMAP
    participant D as Local profile
    U->>L: Email and password
    L->>L: Resolve approved profile and throttle
    L->>I: TLS authentication
    I-->>L: Auth result and capabilities
    L->>D: Upsert verified mailbox identity
    L-->>U: Rotated session and mailbox shell
```

Canonical identity keys for local users and mail accounts include immutable server endpoint/profile fingerprints and the exact remote username. Changing the server creates a separate local mailbox identity even when the display email is unchanged. Preserve mailbox username semantics; never merge accounts merely because display email addresses match. Separate local user identity from connected account identities. An additional account must authenticate independently and be explicitly linked within an existing authorized session.

Use Laravel session guard with custom remote authenticator and local User model without a local password login. Secure, HttpOnly, SameSite session cookies; regenerate session/CSRF after login; revoke and clear credential references at logout. Support session expiration and per-session revocation. Password reset is provider-dependent; no fake local password reset.

### Credential models

- **Default session-only:** passwords encrypted in server-side session credential storage, with expiration and no browser-visible secret. Workers cannot assume live session credentials after expiration.
- **Opt-in persistent mode:** per-account encrypted credentials or OAuth refresh tokens, explicitly consented, with key version and revocation. Separate credential vault from account metadata. Use appropriate authenticated encryption; isolate application secrets and document rotation/recovery.
- Never serialize raw credentials into job payloads, frontend responses, logs, cache keys or exception traces.
- A queue job references account ID and credential lease/record ID and validates account ownership, expiry and capability again on execution.
- Logout revokes session-only authority. Account disconnect invalidates credentials, queued operations and account access. Persistent account access may outlive login only when explicitly enabled and disclosed.
- OAuth: provider-specific authorization code flow with state, PKCE where supported, exact redirect URIs, minimum scopes, protected token refresh and refresh-lock coordination.
- Optional local TOTP can protect webmail access after remote authentication; it does not change mail server authentication. SSO from hosting panels requires a separate trusted, short-lived, audience-bound integration with replay protection, not a password in URLs.

## 6. Protocol contracts and provider capabilities

```php
interface ImapClient {
    public function capabilities(): MailCapabilities;
    public function folders(): array;
    public function select(FolderRef $folder): MailboxState;
    public function listMessages(FolderRef $folder, MessageQuery $query): MessagePage;
    public function fetch(MessageRef $message, FetchOptions $options): MessageData;
    public function streamPart(MessageRef $message, string $partId): ReadableStream;
    public function setFlags(array $messages, FlagMutation $mutation): MutationResult;
    public function move(array $messages, FolderRef $destination): MutationResult;
    public function append(FolderRef $folder, MimeStream $message, array $flags): AppendResult;
    public function search(FolderRef $folder, SearchQuery $query): SearchResult;
}
interface SmtpClient {
    public function submit(Envelope $envelope, MimeStream $message): SubmissionResult;
}
interface SieveClient {
    public function listScripts(): array;
    public function validate(string $script): ValidationResult;
    public function activate(string $name, string $script): void;
}
```

Illustrative interfaces; final DTO signatures follow library spike. Also expose folder create/rename/delete/subscribe, copy, safe expunge, quota and optional IDLE capabilities. Wrap network failures in typed exceptions. Open per-request/per-job bounded connections; close them in finally blocks. Never share authenticated connections across accounts.

| Capability | Native option | Fallback / constraint |
|---|---|---|
| Core mailbox | IMAP | Required |
| Sending | SMTP submission | Required |
| Special folders | SPECIAL-USE | Configured/detected folder mapping |
| Move | MOVE | COPY + verified destination + safe source deletion |
| Change sync | CONDSTORE/QRESYNC | Bounded UID/flag reconciliation |
| Push | IDLE/provider event | Polling |
| Labels | Provider labels or verified permanent keywords | Local labels |
| Folder quota | QUOTA/provider API | Display unavailable, never invent |
| Filters/vacation | ManageSieve/provider API | Client-side filters with background mode and explicit limitations |
| Threading | THREAD/provider API | References/In-Reply-To/Message-ID heuristics |
| Password change | Explicit provider integration | Hide feature |
| Recall | Provider-specific if available | Not guaranteed; delayed send only |
| Spam learning | Provider feedback integration | Move to Junk, do not claim learning |
| Read receipt | MDN request | Recipient can decline |
| Unified inbox | Local multi-account aggregation | Partial results clearly identified |

Capability discovery occurs after authentication and is cached with TTL. Refresh after configuration/authentication changes; distinguish unsupported from temporarily unavailable.

## 7. Mailbox identity and data model

Never address a remote message by sequential position or Message-ID alone. A stable remote reference is (account ID, folder ID, UIDVALIDITY, UID). UID changes when messages move; UIDVALIDITY changes invalidate cached references. Local opaque IDs are convenience handles, resolved through authorized account scope.

| Table | Key fields and purpose |
|---|---|
| users | id, canonical primary account identity, locale, timestamps; no local password |
| mail_accounts | id, user_id, profile_key, remote_login, display_address, auth_type, status, capabilities JSON |
| account_credentials | account_id, credential kind, encrypted secret/token, key version, expiry, revoked_at; optional |
| mail_folders | account_id, remote path, delimiter, special role, subscribed, uidvalidity, uidnext, highest_modseq, counts |
| cached_messages | account_id, folder_id, uidvalidity, uid, message_id, references, sender/recipient metadata, subject, sent/received date, size, flags, attachment indicator, cache timestamp |
| labels | user_id, account_id nullable, parent_id, title, color, remote mapping, order |
| message_labels | label_id, cached/local reference, optional provider stable ID, sync status |
| mail_identities | account_id, display name, verified/allowed sender, reply-to, organization |
| signatures | user_id, identity_id, sanitized HTML/text, defaults |
| contacts | user_id, display name, structured details, favorite, timestamps |
| contact_addresses | contact_id, type, normalized address |
| contact_groups | user_id, name |
| contact_group_members | group_id, contact_id |
| drafts | account_id, identity_id, revision, remote draft reference, content, status |
| private_attachments | draft/outbox reference, owner, disk key, filename, MIME, size, checksum, scan status, expiry |
| outbound_messages | account_id, draft snapshot, message_id, idempotency_key, state, scheduled_at, attempt info, SMTP response class, lease |
| delivery_recipients | outbound ID, address, submission state, sanitized diagnostic |
| snoozed_messages | account_id, message reference, wake_at, origin, recovery state |
| mail_filters | account_id, condition/action JSON, priority, enabled, remote script mapping |
| blocked_senders | account_id, normalized address/domain |
| mail_templates | user_id, optional account scope, subject/body |
| user_preferences | user_id, versioned validated preference JSON |
| sync_states | account/folder, strategy, cursor, last success/error, lease |
| mutation_operations | account_id, operation ID, target reference, state, reconciliation data |
| security_events | user/account IDs, event type, minimal redacted context, retention expiry |
| sessions, jobs, failed_jobs, cache | Standard Laravel infrastructure tables |

Unique indexes on account/folder/UIDVALIDITY/UID, account/profile identity, account/idempotency key, group/contact and label membership; indexes on account/folder/date, unread flags, due outbox/snooze states, sync due timestamps. Enforce ownership with foreign keys and scoped queries. Use UTC timestamps; user timezone only for display and schedule conversion.

Cache content only when necessary; metadata has retention limit. Never cache raw message bodies by default. Preserve user-managed data independently of disposable cache rows; reconcile label/snooze references on move or UIDVALIDITY change and surface unresolved entries without silently assigning them to another message. Require explicit deletion for permanent data; cache cleanup must not delete labels, contacts or unsent messages.

## 8. Synchronization engine

1. Authenticate and discover folder hierarchy, roles and server capabilities.
2. Fetch folder counts and recent envelope metadata in bounded pages, not full inbox download.
3. Compare UIDVALIDITY and UIDNEXT; invalidate stale references and rebuild affected caches if validity changes.
4. Use QRESYNC/CONDSTORE when available; otherwise compare bounded UID sets and flags with rotating reconciliation windows.
5. Fetch message parts only on demand. Update unread counts from confirmed remote state; do not count only the local page.
6. Use account/folder locks with fencing or version checks. Apply checkpoints only after completed batches.
7. Detect external changes from other clients; reconcile deletes, moves, renames and flag updates. Show age of cached data.
8. Poll active views with visibility-aware intervals and backoff; optionally run background synchronization if credentials and deployment support it.

A folder move needs source-to-destination UID mapping when available; otherwise retrieve candidate metadata and reconcile conservatively. Never globally EXPUNGE unrelated deleted messages. If safe targeted expunge is unavailable, use conservative soft-delete behavior or explain limitation. Queue partial bulk results per message with retry scope. Distinguish network timeout from confirmed failure.

## 9. Sending, drafts, attachments and outbox

### Drafts

Use optimistic revision numbers and debounce autosave. Local drafts provide immediate recovery; append/update remote Drafts periodically or on explicit save, avoiding duplicates. Reconcile concurrent device edits instead of overwriting silently. Preserve remote draft with an unresolved conflict until user chooses. Multiple compose windows use separate draft IDs.

### Delivery lifecycle

```mermaid
stateDiagram-v2
    [*] --> Draft
    Draft --> Scheduled
    Draft --> Queued
    Scheduled --> Queued: Due
    Queued --> Cancelled: Undo before claim
    Queued --> Submitting
    Submitting --> Accepted: SMTP accepted
    Submitting --> Retryable: Confirmed transient rejection
    Submitting --> Failed: Permanent rejection
    Submitting --> Uncertain: Ambiguous submission
    Retryable --> Queued
    Accepted --> SentCopyPending
    SentCopyPending --> Complete
```

Freeze message snapshot and generate stable Message-ID plus idempotency key before submission. Validate header fields against CRLF injection; use authorized From identity only. Validate total encoded message size, recipient limits, attachment scan and permissions. Generate correct multipart/alternative, mixed and related bodies. BCC is envelope-only, not sent in recipient-visible headers.

Undo send is cancellation during a configurable pre-submission delay. It is not recall. If SMTP acceptance is ambiguous after DATA, do not automatically resend; mark uncertain and offer explicit reconciliation. Track partial recipient acceptance to avoid resending to successful recipients. SMTP acceptance is not proof of final delivery; show bounce separately if received. If SMTP succeeds but IMAP Sent append fails, retry only the append, not delivery. Some providers save Sent automatically; avoid duplicate copies using profile behavior and reconciliation.

Shared hosting without reliable scheduler uses immediate sending and local outbox reporting; scheduled sending and undo delay require a working durable worker/scheduler and valid credentials. Do not rely on a browser timer for delayed send.

### Attachments

Upload to private storage outside public root; validate size, actual content and ownership; sanitize filenames and stream with safe Content-Disposition. Optional antivirus adapter (e.g. ClamAV) reports clean, infected or unavailable; policy determines whether unavailable permits sending. Never execute uploaded content. Separate temporary upload data from immutable queued snapshots. Preview safe types only; risky HTML/SVG/downloadable files should be attachments. Stream large content with limits; support inline CID images and ZIP download with safe entry names.

## 10. Complete feature modules

| Module | Required workflows |
|---|---|
| Inbox | List, refresh, read/unread, counts, pagination, sorting, search, multi-select, hover actions |
| Sent | Read sent copies, forward, search, delivery status for locally sent mail |
| Outbox | Queued, submitting, failed, uncertain, cancel, eligible retry, detailed diagnostics |
| Drafts | Create, autosave, reopen, edit, discard, concurrent revisions |
| Spam | Move/report, not spam, bulk empty with confirmation; provider training optional |
| Trash | Soft delete, restore/move, permanent deletion, empty with explicit scope |
| Archive | Move to configured archive; create if permitted |
| Starred/Important | Virtual views, flags/keywords, bulk changes |
| Snoozed | Schedule wake, reschedule, cancel, restore original location; background-dependent |
| Scheduled | List, edit, cancel, reschedule, timezone conversion |
| All Mail | Deduplicated virtual view where practical; exclude trash/spam by default; provider semantics disclosed |
| Folders | Create, nested create, rename, delete, subscribe, special-role mapping |
| Labels | Create/color/rename/nest/delete, multi-apply, bulk removal, filters, visibility |
| Reading | HTML/plain, thread, headers, source, print, EML download, attachment preview/download |
| Composer | To/CC/BCC, autocomplete, rich/plain editor, signatures, templates, reply/all, forward/attachment, inline media |
| Contacts | CRUD, favorites/groups, recents, autocomplete, dedupe, CSV/vCard import/export |
| Identities | Allowed From aliases, display name, Reply-To, signatures, default selection |
| Search | Structured operators, advanced filters, saved searches, pagination, scope and partial-result status |
| Rules | Conditions/actions, priority, enable/disable, validation, safe server synchronization |
| Preferences | Appearance, density, reading pane, locale, timezone, refresh, keyboard shortcuts, notifications |
| Accounts | Add independently authenticated mailbox, switch, unified inbox, disconnect, reconnect |
| Security | Sessions, optional TOTP, external images preference, blocked sender/domain, supported password change |
| Storage | Quota where available, folder usage, large message finder, trash/spam cleanup |
| Import/export | EML import via IMAP append, scoped message export, contacts/preferences |
| Vacation | Sieve/provider autoresponder schedule and message; unsupported state |
| Optional extensions | CardDAV, CalDAV, LDAP, PGP/S/MIME and provider integrations following separate capability/security reviews |

Label strategy: native provider adapter if available; else only verified supported IMAP keywords with safe reversible mapping; otherwise local labels. Local labels are visible in this webmail only. Folder labels are not automatically identical to IMAP folders. Thread by references and verified provider identifiers; avoid joining unrelated messages solely by subject.

### Search

Parse text operators from:, to:, subject:, has:attachment, is:unread, is:starred, label:, in:, before:, after:, larger:, smaller: into a validated AST. Translate to IMAP criteria using library escaping; use local metadata only for supported cached scopes. For hybrid filters, intersect remote results with local label references. Show searched folders/accounts and whether results are partial. Never pretend cached-only search is exhaustive. Bound result counts, server calls and elapsed time; paginate deterministically.

### Filters

Condition builder supports sender, recipient, subject, content, size and attachments; actions include move, label, mark read, archive, delete, forward and supported reject. Generate Sieve from structured validated AST; preserve unrelated user scripts, validate before activation, and back up previous script. Client-side rules run only with active background synchronization and explicit consent; keep per-message processing markers to prevent loops. Reject cannot be emulated by deleting mail after delivery. Forwarding requires explicit user intent and loop prevention.

## 11. HTTP routes and frontend contracts

All mailbox routes use authenticated session, CSRF for mutations, account ownership checks and installed middleware. GET must not trigger destructive changes. IDs are opaque local references; never trust account ID, remote folder names or UID from the browser without resolution.

| Method and route | Purpose |
|---|---|
| GET /install | Token-free first-run installation wizard, disabled after success |
| POST /install/check, /install/database, /install/mail, /install/finalize | Validated setup steps |
| GET /mail/sign-in; POST /mail/sign-in; POST /mail/sign-out | Mailbox authentication |
| GET /oauth/{provider}/redirect, /callback | Configured OAuth |
| GET /mail; GET /mail/{account}/folder/{folder} | Blade shell/deep link |
| GET /mail/inbox | Authenticated mailbox landing page |
| GET /mail/accounts | Authorized account list |
| POST /mail/accounts; DELETE /mail/accounts/{account} | Connect/disconnect |
| GET /mail/accounts/{account}/capabilities | Capability status |
| GET /mail/accounts/{account}/folders | Folder tree/counts |
| POST /mail/accounts/{account}/folders | Create folder |
| PATCH/DELETE /mail/folders/{folder} | Rename/delete/subscribe |
| GET /mail/folders/{folder}/messages | Paginated list |
| GET /mail/messages/{message} | Safe message detail |
| GET /mail/messages/{message}/body | Isolated sanitized content |
| GET /mail/messages/{message}/source | Authorized raw EML/source download |
| GET /mail/messages/{message}/parts/{part} | Stream authorized attachment |
| POST /mail/messages/actions | Bulk read/star/archive/move/trash/spam/restore/delete |
| GET /mail/search | Structured search |
| POST /mail/sync | Bounded refresh request |
| POST /mail/drafts; PATCH/DELETE /mail/drafts/{draft} | Draft lifecycle |
| POST /mail/drafts/{draft}/attachments | Upload |
| DELETE /mail/attachments/{attachment} | Remove draft attachment |
| POST /mail/drafts/{draft}/send | Send/schedule with idempotency key |
| GET /mail/outbox | Delivery records |
| POST /mail/outbox/{id}/cancel, /retry | State-gated operations |
| POST /mail/messages/{message}/snooze | Snooze |
| DELETE /mail/snoozes/{id} | Unsnooze |
| GET/POST /mail/labels; PATCH/DELETE /mail/labels/{id} | Label CRUD |
| POST /mail/messages/labels | Bulk label assignment |
| GET /contacts; GET/POST /mail/contacts | Address book and API |
| PATCH/DELETE /mail/contacts/{id} | Contact update/delete |
| GET /mail/contacts/suggest | Recipient autocomplete |
| GET /settings/{section} | Blade settings section |
| GET/PATCH /mail/preferences | Preferences |
| GET/POST /mail/identities, /signatures, /templates, /filters, /blocked-senders | Collection operations |
| PATCH/DELETE corresponding collection/{id} | Individual operations |
| GET/PATCH /mail/accounts/{id}/vacation | Responder |
| GET /mail/accounts/{id}/quota | Quota |
| GET /mail/sessions; DELETE /mail/sessions/{id} | Own sessions |

Each endpoint has Form Request validation, policy, resource serialization and feature tests. Add explicit endpoints for imports, exports, group membership, folder emptying and supported provider actions. Use signed short-lived download tickets only where necessary; still enforce ownership. Return HTTP 202 for truly queued operations, not completed mutations.

Example JSON response:
```json
{
  "data": {"operation_id":"opaque-id","state":"partial"},
  "meta": {"request_id":"opaque-correlation-id","next_cursor":null},
  "errors": [{"code":"REMOTE_UID_CHANGED","message":"This message changed on the mail server. Refresh the folder and try again.","retryable":false}]
}
```

Map 401 session expiry, 403 denied, 404 absent/foreign reference, 409 stale revision/state, 422 validation, 429 rate limit, 502 remote rejection/unavailable and 503 temporary service failure as appropriate. Never expose raw server credentials, host internals or stack traces. User-facing diagnostics should distinguish authentication, TLS validation, timeout, folder permission, quota, invalid recipient and partial/uncertain delivery.

## 12. Blade/Alpine UI architecture

### Screen inventory

- Installation wizard: welcome, requirements, database, mail configuration, branding/policies, summary, completion. Create a separate administrator account in the final review step.
- Login: email/password, optional approved profile, OAuth, MFA, expired session and connection error.
- Mail shell: persistent sidebar, top search/account toolbar, list pane, configurable reading pane.
- Every system folder uses a reusable mailbox-list view parameterized by role; dedicated outbox/scheduled/draft state components.
- Message detail, conversation, source dialog, attachments, print layout.
- Floating/minimized/fullscreen/inline composer; recipients, rich editor, upload progress, schedule picker.
- Advanced search, label/folder modals, context menus, bulk toolbar.
- Contacts and groups.
- Settings sections: general, appearance, accounts, identities, signatures, compose, filters, spam, vacation, sessions/privacy, storage, import/export, keyboard shortcuts.
- Mobile variants: drawer, single-pane inbox/read/compose; accessible touch actions.

Use Stitch as visual source, convert repeated markup into Blade components: app-shell, sidebar, toolbar, mailbox-row, message-card, thread, composer, recipient-input, attachment, select, modal, dropdown, toast, label, empty-state and skeleton. No visual placeholders marked complete. Design visual identity independently.

### State and async navigation

Alpine stores: account context, folders and counters, selected folder/query, message list and pagination cursor, selection, opened message, composer drafts, preferences, notifications. Initial Blade renders functional layout and serializes only non-secret bootstrap data. AJAX loads JSON or Blade partials through consistent helpers; use safe DOM bindings, never x-html for arbitrary email markup.

Use AbortController and request generation IDs to prevent stale responses during fast folder switches. Update URL using history.pushState and handle popstate. Optimistic flags may update immediately with rollback; irreversible operations wait for server result. Selection scope distinguishes current page from all results, with explicit confirmation. Preserve drafts and scroll where appropriate. Pause polling when hidden; backoff on errors. Show session expiry and unsaved draft warning. Use keyboard shortcuts only outside editable controls. Accessibility: semantic controls, focus trap/return, visible focus, ARIA status, contrast, reduced motion, keyboard-only workflows and RTL support.

## 13. Security and threat model

| Threat | Required control |
|---|---|
| Credential theft | TLS, authenticated encryption, server-side secrets, short leases, rotation, redaction |
| Cross-account access / IDOR | Scoped policy checks for every folder, message, attachment, draft and job |
| Stored XSS / hostile email | Allowlist sanitizer, isolated sandboxed iframe, restrictive CSP, no scripts/forms/active embeds |
| Tracking pixels | Remote resources blocked by default; explicit allow per message/sender preference |
| SSRF/DNS rebinding | Approved profiles, validated DNS/IPs, no arbitrary redirects, egress firewall, private/link-local address controls unless explicitly operator-approved |
| Header injection | Structured MIME library and CRLF validation |
| Malicious uploads | Private storage, limits, scan integration, safe streaming and download headers |
| CSRF/session fixation | Laravel CSRF, rotate IDs, SameSite cookies and secure auth flows |
| Brute force | IP + mailbox throttling, generic login failures without account enumeration |
| Queue abuse/duplicates | Leases, state guards, idempotency, bounded retries and reconciliation |
| Unsafe installer | CSRF protection, rate limiting, deployment lock, disabled routes after install, no browser shell |
| Plugin compromise | Trusted deployment-installed Composer packages only; no arbitrary user code |
| Log leakage | Structured redaction, metadata minimization, bounded retention |
| Supply chain | Locked dependencies, automated audits, reviewed release artifacts |

Render email bodies in a sandboxed iframe without allow-scripts or allow-same-origin; enforce message-specific restrictive CSP and prevent parent DOM access. Sanitize external links, disallow javascript URLs and strip active content, including SVG hazards. If remote-image proxy is introduced, isolate it with strict SSRF protections, bandwidth limits, no user cookies and no credential forwarding; otherwise do not bypass image blocking.

Require HTTPS in production, certificate hostname verification for IMAP/SMTP/Sieve, no plaintext fallback. No secret values in frontend telemetry. Restrict filesystem permissions and prevent directory traversal, zip bombs, oversized MIME and recursive parsing. Add per-user and global quotas for uploads, searches, mail connections and bulk operations. Document responsible disclosure and incident recovery.

## 14. Deployment, scheduling and performance

### Deployment profiles

- Shared hosting: PHP-FPM/Apache, MySQL/MariaDB, database sessions/cache, private storage, request-driven sync, immediate SMTP. Cron each minute when available; bounded queue drains only if supported. Advanced background features disabled without reliable execution.
- VPS/container: Nginx/PHP-FPM, SQL, optional Redis, supervised workers, scheduler, optional isolated IDLE workers. TLS termination, health checks and resource limits.
- Development: local mail fixture environment, seeded local preferences only, fake addresses; never require live production credentials.

Scheduler tasks: process due sends, wake snoozes, sync opted-in accounts, prune stale cache/uploads/sessions, reconcile pending sent-copy and uncertain operations where evidence permits, health reporting. Apply non-overlap locks and bounded batches. Queue classes hold references only, retry transient failures with backoff and jitter; no automatic ambiguous SMTP resends.

Performance targets are engineering goals, not promises: render mailbox shell quickly, fetch recent metadata in pages of 25–50, avoid N+1 DB and IMAP calls, stream attachments, use cursor pagination, cap concurrent connections per account/server, lazy-fetch opened messages, cache folder counts briefly. Measure p95 latency, connection utilization, error rate, queue age, memory and sync duration with representative big mailboxes. Never require caching entire mailbox to log in.

Use health endpoints exposing only minimal liveness/readiness to authorized infrastructure. Structured operational logs and CLI webmail:doctor replace a dashboard. Backup SQL, configuration, keys and private unsent files together; test restoring them. Mail server backups are external responsibility. Document safe upgrades, rollback limitations, migration strategy and key rotation. Configure document root to public and prohibit access to .env, storage, vendor, logs and installer secrets.

## 15. Open-source extensibility and distribution

MIT is a proposed default license; confirm ownership and dependency compatibility before release. Include LICENSE, README, CONTRIBUTING, SECURITY, CODE_OF_CONDUCT, changelog, installation and configuration examples, capability matrix, version compatibility and translated strings.

Extensions are operator-installed code, registered through service providers, not a browser plugin marketplace. Define versioned contracts and hooks: auth.completed, mailbox.loaded, message.before_submit, message.submitted, message.synced, navigation.register, settings.register. Validate hook inputs; extensions receive least necessary data. Trusted extensions execute with application privileges; do not claim sandboxing. Keep core features functional without plugins.

Release source, lockfiles, compiled assets for shared hosting, checksums and optional Docker Compose. CI should test supported PHP/SQL versions, build assets, lint, static analysis, migrations, unit/feature/integration tests and dependency scans. Never ship default accounts or deployment credentials.

## 16. Testing and acceptance

Integration fixtures: local Dovecot/SMTP submission server plus optional Sieve; disposable test accounts; mocked provider OAuth and failure injection. A mail catcher alone is not an IMAP integration test.

Critical scenarios:
- Fresh install, failed requirements/database checks, retry/resume, one-time lock, separate administrator provisioning, admin/mailbox isolation, and no accessible post-install setup.
- Correct/incorrect mailbox login, TLS failure, revoked token, rate limits, multi-account isolation and session expiration.
- Read/unread changes from another client, UIDVALIDITY rollover, deleted and moved messages, custom/nested folders, large mailboxes and interrupted sync.
- Compose, reply, forward, MIME/CID attachments, BCC privacy, remote drafts and concurrent saves.
- SMTP temporary/permanent errors, partial recipient acceptance, ambiguous acceptance, duplicate HTTP submits, cancellation races, Sent append failure without resubmission.
- Label persistence after refresh/move, keyword/local fallback, search over uncached folders, thread collisions, unsupported capabilities.
- XSS payloads in email/attachment names, SSRF through server selection and remote content, CSRF, path traversal, IDOR and cross-account job execution.
- Scheduled jobs across timezone/DST, credential loss, worker outage, snooze restore conflicts and cleanup retention.
- Keyboard/mobile/RTL usability, accessibility and browser back/forward navigation.
- Upgrade preserving preferences and queue/draft state; backup restore including credential key.

Each module is complete only when routes, backend, database, UI, authorization, validation, loading/error/empty states, tests and documentation are implemented. Optional features must be accurately capability-gated. Test fixtures or placeholder buttons do not count as implementation.

## 17. Implementation roadmap and continuous checklist

Progress starts at 0%; this is a plan, not implemented code. Track tasks in docs/IMPLEMENTATION_TODO.md with statuses pending/in-progress/verified/blocked. A phase may be accepted only after its integration criteria pass.

| Phase | Deliverables and exit criteria |
|---|---|
| P0 Foundation | Scaffold Laravel, choose dependencies via spikes, establish UI tokens and contracts; build/lint passes; architecture decisions recorded |
| P1 Installation | Token-free first-run wizard and CLI, requirements/config/migrations/lock; fresh and repeated installs safe; separate admin model/guard and protected server-settings routes |
| P2 Auth | Remote IMAP login, local identity, sessions, account isolation, credential lifecycle; TLS and auth negative tests |
| P3 Mail transport | IMAP adapter, capabilities, folder mapping, reference model, sync engine; verified against real test server |
| P4 Mailbox UI | Sidebar, inbox, loading/pagination/counts, reader, safe MIME and attachments; responsive and account-scoped |
| P5 Composer | SMTP, drafts, editor, upload, reply/forward, sent reconciliation, outbox; duplicate and ambiguous send tests |
| P6 Organization | All mailbox roles, flags, move/copy/trash/restore, folder and label management; native/fallback correctness |
| P7 Search | Advanced AST, remote search, local hybrid labels, threading, saved searches; partial scope disclosed |
| P8 Contacts/settings | Address book, groups, import/export, identities, signatures, templates, user preferences |
| P9 Automation | Sieve rules, blocking, vacation, scheduler, scheduled send, snooze and undo; capability/credential gates |
| P10 Multi-account | Independent linking, unified inbox, OAuth, optional SSO adapters; isolation and token refresh |
| P11 Extensions | Provider hooks, optional CardDAV/LDAP or other reviewed plugins, notifications, localization |
| P12 Hardening/release | Threat tests, performance, installation matrix, accessibility, docs, CI and release packaging |

### Continuous implementation instructions

- Build complete vertical slices; avoid implementing dozens of disconnected endpoints before UI and authorization.
- Start with installer/auth and real IMAP round-trip before exotic UI features.
- Commit each verified module, update checklist and move to the next. Do not inflate progress.
- Design gates: strict separation between administrators and mailbox users, no unnecessary data duplication, no unsupported feature masquerading as functional.
- If a dependency or provider is blocked, record exact cause and leave feature pending; complete independent modules.
- Release MVP only after P1–P6 core user workflows and security gates pass. Complete remaining features in documented order; call the final product complete only after all required capability-aware workflows are verified.

## 18. Architecture decisions to preserve

1. Remote mail server remains authoritative.
2. Deployment configuration is outside mailbox user control; a separate administrator panel manages global settings.
3. Session-only credentials by default; persistent credentials/background mail features explicitly opt in.
4. Message references include UIDVALIDITY; moves are not assumed to preserve UID.
5. SMTP is not exactly-once; ambiguous acceptance prevents automatic resend.
6. Local labels and filters are honestly distinguished from server-native operations.
7. Blade + Alpine + AJAX is the sole primary UI architecture.
8. Shared-hosting baseline does not pretend to offer always-on background services.
9. No untrusted HTML executes in the webmail origin.
10. All account operations are capability-aware and independently authorized.

