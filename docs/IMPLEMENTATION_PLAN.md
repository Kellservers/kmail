# Kmail implementation plan

Status: Base architecture, design system, protocol spike, installer, separate administration, and password-based remote mailbox login implemented. Live folder listing, plain-text reading, saved-draft editing, and authenticated SMTP sending are implemented. Mail organization, advanced MIME/attachment reading, background workflows, and OAuth remain planned.

Current task status and verification limits: [Implementation TODO](IMPLEMENTATION_TODO.md).

Exact inbox restoration and the complete AJAX feature map: [Inbox implementation plan](INBOX_IMPLEMENTATION_PLAN.md).

The foundation includes domain types, transport and authentication contracts, approved server profiles, encrypted session credential storage, account authorization, core and extension schemas/models/factories, delivery transitions, safe UIDVALIDITY cache invalidation, installation status checks, and account metadata endpoints. The subsequent work added a shared UI system, a real-library protocol probe with disposable integration fixtures, and CLI/browser installation. The IMAP mailbox authenticator now verifies approved server credentials, provisions local mailbox records, and encrypts credentials in server-side sessions. A separate administrator guard manages deployment settings. The live mailbox gateway now lists real server messages and reads bounded plain-text bodies. Saved drafts reopen in Tiptap with attachments and submit through authenticated SMTP with duplicate-request protection and explicit uncertainty handling. General transport-contract adapters and advanced mailbox workflows remain pending.

Configuration validation: `php artisan webmail:config:validate` (checks configuration only; no network authentication).

Schema changes must be applied to the target database with `php artisan migrate` after reviewing deployment configuration. Tests use an isolated database.

Technical baseline: [Webmail architecture](WEBMAIL_ARCHITECTURE.md).

Build complete user workflows, with **Kmail** as the application name throughout. Resolve conflicts between the architecture and design references before implementing those screens. The architecture remains authoritative for security, account boundaries, and capability constraints.

## Phases

| Phase | Implementation scope | Completion criteria |
|---|---|---|
| 1. Foundation and specification | Unify Kmail branding. Resolve installer, authentication, TLS, and capability conflicts. Define account ownership, credential storage, durable message references, and delivery states. Establish the implementation checklist. | Core decisions documented; scope and acceptance criteria established for each phase. |
| 2. Design system | Integrate Inter, JetBrains Mono, Lucide, color tokens, spacing, typography, and light/dark themes. Standardize the Tailwind toolchain. Build reusable Blade buttons, inputs, dropdowns, modals, notifications, and layouts. Bundle assets locally. | Components work on desktop and mobile, including focus, disabled, loading, and error states. |
| 3. Mail protocol validation | Evaluate the IMAP library against a disposable mail environment. Verify authentication, TLS, UID operations, folder discovery, MIME streaming, and capability detection. Validate account-specific SMTP submission. | Real IMAP and SMTP round trips succeed; important failure cases are reproducible. |
| 4. Installation and configuration | Build CLI setup and a token-free first-run wizard: requirements, database, approved mail profiles, branding, policies, review, and completion. Add installation locking and diagnostic commands. | Fresh and interrupted installations work safely. Setup is inaccessible after completion. Browser setup creates a separate administrator account; authenticated admins can change server settings afterward. |
| 5. Mailbox authentication | Replace Breeze registration and local password flows. Authenticate against approved remote profiles, provision local identities after success, and manage encrypted session credentials. Add throttling, session rotation, logout, and account-scoped authorization. | Valid mailbox users can sign in; invalid credentials, TLS failures, expiration, and cross-account access are handled correctly. |
| 6. Mailbox and safe reading | Build the responsive shell, folders, counts, pagination, polling, reading pane, message details, and attachment downloads. Add bounded metadata caching, UIDVALIDITY handling, isolated HTML rendering, and remote-image blocking. | Users can browse and read real mail safely; changes from another mail client reconcile correctly. |
| 7. Composer and delivery | Implement recipients, authorized sending identities, editor, attachments, draft recovery, remote draft synchronization, reply, reply-all, forward, and SMTP submission. Track idempotency, partial acceptance, uncertain delivery, and Sent-copy recovery. | Users can compose and send without duplicate submission. Failed or uncertain delivery preserves recoverable state. |
| 8. Mail organization | Implement read/unread, stars, archive, spam, trash, restore, move/copy, folder management, bulk actions, and local/native labels. | Operations remain correct after refresh, external changes, moves, and partial failures. |
| 9. Search, contacts, and preferences | Implement validated search operators and remote search with explicit scope. Add contacts, groups, recipient suggestions, signatures, identities, templates, and user preferences. | Search accurately reports its coverage; settings persist; contacts integrate with composition. |
| 10. Advanced capabilities | Add independently authenticated accounts, unified inbox, provider OAuth, Sieve filters, vacation responses, scheduled sending, snooze, and undo delay. Gate features on provider support, credentials, and deployment capability. | Supported features work end to end; unavailable features are explained accurately. |
| 11. Hardening and release | Complete security, accessibility, mobile, performance, installation, upgrade, and backup/restore testing. Add CI, operator documentation, release packaging, and compiled assets for shared hosting. | Release acceptance checks pass in supported deployment environments. |

These phases group the detailed P0–P12 roadmap in the architecture document; they do not replace its requirements. Security and authorization apply throughout, with final release validation in phase 11.

## Milestones

- **First usable milestone — phases 1–6:** Install Kmail, authenticate with a real mailbox, browse folders, and read messages safely.
- **Core MVP — phases 1–8:** Add reliable sending, draft recovery, and everyday mailbox organization.
- **Expanded functionality — phases 9–10:** Add search, contacts, preferences, multiple accounts, and supported automation.
- **Release — phase 11:** Verify supported deployments and complete release acceptance checks.

## Rules for every phase

- Implement backend, UI, validation, authorization, loading, empty, and failure states together.
- Test against a real disposable IMAP/SMTP environment where protocol behavior matters.
- Track individual tasks in `docs/IMPLEMENTATION_TODO.md` using pending, in-progress, verified, or blocked statuses when that checklist is created.
- Mark features complete only after their acceptance criteria pass.
- Keep sample data and unsupported controls out of completed production workflows.
- Establish multi-account ownership boundaries early, even though account linking arrives later.
- Enable background automation only when durable execution and valid credential access are available.

## Starting sequence

Shared UI components, password/TLS protocol validation, and installation are implemented. Continue with phase 6 folder browsing and safe message reading; retain the provider-specific protocol and visual verification follow-ups in the TODO.
