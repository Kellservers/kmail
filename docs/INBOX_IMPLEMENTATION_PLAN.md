# Kmail inbox: exact design and AJAX implementation plan

Authoritative template: [`design-system/webmail_inbox_vertical_split/code.html`](../design-system/webmail_inbox_vertical_split/code.html).

Application page: `/mail/inbox`, implemented in [`resources/views/mail/inbox.blade.php`](../resources/views/mail/inbox.blade.php). This document supplements the [application plan](IMPLEMENTATION_PLAN.md) and [architecture](WEBMAIL_ARCHITECTURE.md).

## Current delivery and limits

- The production inbox now copies the source body, including its three panes, exact utility classes, widths, typography, labels, example messages, reading pane, attachments, and inline reply composer.
- The account avatar/address bind to the authenticated mailbox. The account popover adds AJAX sign-out using the existing form helper. Existing theme persistence and the moon/sun behavior are preserved.
- Sidebar visibility, message selection, select-all/indeterminate state, keyboard interaction, and the account popover work in Alpine. Editing the example reply changes its draft indicator to “Draft not saved”; it never claims an actual save.
- A toast identifies the screen as a design preview. The example senders, message contents, counts, quota, authentication badges, and initial “Draft saved” text come from the template; they are not fetched from IMAP.
- Every source control has an explicit action binding. Pending actions explain that they are unavailable and never modify the server, pretend to send, download example files, or report false success. Source reference rows are not real message identifiers.
- Real mailbox sign-in works. `MailClientFactory` is still bound to `UnavailableMailClientFactory`; folder loading, message reading, mutations, and SMTP delivery are pending. This UI delivery does not mark those workflows complete.

## Implementation rules for every feature

1. Preserve the supplied layout and wording. Replace example values with real values in the same elements as each feature becomes operational. Keep the source previews unchanged for comparison. The desktop pane widths remain the baseline; the inbox occupies the viewport, each pane scrolls independently, and the sidebar Contacts/Settings/Storage footer stays pinned while its navigation uses a custom scrollbar; mobile behavior must follow the supplied mobile template rather than an invented layout.
2. Keep mailbox pages and operations under `/mail` and administration under `/admin`. User controls never accept arbitrary mail server hosts or grant admin access. Additional mailbox accounts must also use approved configured profiles.
3. All server reads and writes use a shared Fetch client and Alpine state. No normal form submission, anchor navigation, or full-page reload for mailbox operations. Local panel toggles and checkbox selection remain local Alpine operations; persistent preferences save through AJAX.
4. Reuse the existing `ajaxForm`, Lucide icons, and global toast layer. Use `Accept: application/json`, same-origin credentials, and CSRF protection for mutations. Show action-specific spinner text on submit controls, icon spinners on icon controls, and disable only conflicting actions while pending.
5. Use account-scoped API routes below `/mail/accounts/{account}`. Resolve account ownership and the current server fingerprint on every request, then resolve opaque folder/message/attachment references within that account. Never trust remote paths, UIDs, sender addresses, or account IDs from the browser directly.
6. Every action needs loading, empty, success, validation, unavailable, expired-session, offline, and failure handling. Keep typed replies and selections when requests fail. Use the fixed success/info/warning/error toast backgrounds, with field-level `aria-invalid` and focus where applicable.
7. GET is read-only. Use POST/PATCH/DELETE for mutations. Return authoritative updated state and per-item results for bulk actions. Roll back optimistic updates after failure; do not report aggregate success if some items failed.
8. Abort obsolete reads when account/folder/search changes. Apply responses only to their originating account and view generation. Support browser back/forward through Alpine state and the History API without reloading the shell.
9. Handle 401/419 by preserving recoverable draft state and requesting sign-in/reload, 403 as denied, 409 as stale state requiring reconciliation, 422 as validation, 429 with backoff, and transport failures as recoverable warnings/errors. Never expose transport credentials, debug traces, or raw SQL in toasts.
10. Do not automatically retry sending or destructive mutations. Sending requires an idempotency key and explicit handling of uncertain SMTP acceptance. Background features remain gated until durable credentials and workers are available.

## Complete design-to-feature map

All endpoints below are **planned**, except the existing account index, capabilities endpoint, sign-in, and sign-out. `{a}`, `{f}`, `{m}`, and `{part}` are authorized opaque references, not client-supplied remote identifiers.

| Design element / exact control | Application behavior | AJAX contract / implementation | Dependency |
|---|---|---|---|
| Three-pane shell; Toggle sidebar | Preserve navigation, message list, and reading-pane geometry; show/hide sidebar with keyboard and focus support | Alpine immediately; `PATCH /mail/accounts/{a}/preferences` for saved layout preference | Shell |
| Kmail / Inbox navigation | Return to the current account inbox and reconcile folder/list/reader state | Alpine state plus folder/message GETs; update browser history | Folders + list |
| Search mail (`from:`, `has:attachment`, `label:`) | Enter/debounce search; return accurate matching messages and scope/coverage | `GET /mail/accounts/{a}/search?q=...&cursor=...`; validate operators; cancel stale reads | IMAP search |
| Advanced search filters | Open the supplied advanced-search UI; combine sender, recipient, subject, dates, flags, attachment and label filters | Same search endpoint with structured validated filters | Search |
| Header quota (`4.2 / 15 GB`) | Display actual used/limit data in consistent units | `GET /mail/accounts/{a}/quota`; capability-gated IMAP QUOTA | IMAP adapter |
| Storage used (`28%`) and progress bar | Derive percentage from the same quota response; unavailable must not look like zero usage | Shared quota state; update both locations together | Quota |
| Refresh mailbox | Reconcile folders, counts, current page, flags, and selected message without losing a typed reply | `POST /mail/accounts/{a}/sync`; then bounded folder/list reads; busy icon | Sync |
| Notifications and dot badge | Show real delivery/background events; acknowledge them independently of email read flags | `GET .../notifications`; `PATCH .../notifications/{notification}` | Event records |
| Toggle theme | Keep icon-only moon in light mode and sun in dark mode, existing persistence, and theme-independent toast colors | Apply locally immediately; persist preference with `PATCH .../preferences` | Preferences |
| Mailbox settings / footer Settings | Open user mailbox preferences using the supplied settings design; no server administration | `GET/PATCH .../preferences`; capability-specific forms use AJAX | User settings |
| Account avatar/address and dropdown | Display the active mailbox; show connected accounts; independently authenticate additional approved accounts | Existing `GET /mail/accounts`; planned `POST /mail/accounts`, `POST .../activate`, `DELETE ...` | Account isolation |
| Log out in account popover | Revoke session mailbox credentials and leave mailbox UI | Existing AJAX `POST /mail/sign-out`, then redirect `/mail/sign-in` | Implemented |
| Compose | Open the supplied composer without replacing the inbox; support pop-out and draft recovery | `POST /mail/accounts/{a}/drafts`, then revision-aware `PATCH` autosave | Composer |
| Inbox / Sent / Drafts / Archive / Spam / Trash | Resolve SPECIAL-USE folders and operator-approved fallbacks, not English folder-name guesses | `GET .../folders`, then `GET .../folders/{f}/messages` | Folders |
| Unread and draft/spam badges (`12`, `3`, `5`) | Use real server counts and local draft state; reconcile after mutations and external changes | Folder/bootstrap responses; targeted refresh after writes | Counts |
| Starred (`4`) | Filter `\\Flagged` messages; reconcile count with server changes | `GET .../search?flag=flagged`; star mutation endpoint below | Flags + search |
| Important | Use a supported server keyword or clearly scoped local marker | Capability-backed filter and `POST .../messages/actions` | Keywords/local markers |
| Snoozed (`2`) | Defer and restore messages safely; preserve durable mailbox references | `POST .../messages/{m}/snooze`; `DELETE` to cancel; background worker | Durable jobs/credentials |
| Outbox | Show queued, submitting, failed, uncertain, and Sent-copy-recovery records accurately | `GET .../outbox`; explicit safe retry/cancel endpoints | Delivery state machine |
| Scheduled | List, edit and cancel scheduled deliveries; store UTC and display user timezone | `GET .../scheduled`; validated schedule/cancel mutations | Background delivery |
| All Mail | Show supported account-wide results without double-counting virtual/special folders; disclose partial coverage | `GET .../search?scope=all`; return coverage/partial metadata | Account-wide search |
| Folder tree: Infrastructure / Billing & Alerts | Fetch actual remote folders, hierarchy, subscriptions, unread counts, and Unicode names | `GET .../folders`; resolve opaque folder IDs | Folder discovery |
| Manage folders | Create, rename, subscribe/unsubscribe, and delete with explicit confirmations and server constraints | `POST .../folders`; `PATCH/DELETE .../folders/{f}` | Folder mutations |
| Labels: Security / Engineering / Finance | List actual labels with colors and membership; use native keywords where supported, otherwise account-scoped metadata | `GET .../labels`; `GET .../search?label=...` | Labels + reference integrity |
| Create label | Validate names/colors, create, edit and remove labels without changing message ownership | `POST .../labels`; `PATCH/DELETE .../labels/{label}` | Label persistence |
| Contacts | Open contact/group management; recipient lookup, CRUD, and permitted imports/exports | `GET/POST/PATCH/DELETE .../contacts`; validated import endpoint | Contacts |
| Select all messages / row checkboxes | Select visible real references; expose indeterminate state; keep selection scoped to account/folder/query | Alpine state; any “all results” scope needs a server-issued selection token | List state |
| Archive selected / Archive | Move selected or active messages into the resolved Archive folder | `POST .../messages/actions` with `action=archive`; per-item outcomes | Safe move |
| Report spam (bulk and reader) | Move to the resolved Junk folder; train only if provider support actually exists | Same actions endpoint with `action=spam`; optional explicit provider training result | Junk mapping |
| Delete selected / Delete | Move to Trash by default; permanently remove only through confirmed, safe UID-targeted deletion | Same actions endpoint with `action=trash`; separate confirmed permanent-delete action | Safe deletion |
| Mark as read | Set `\\Seen`; return flags and updated counts for all selected targets | Same actions endpoint with `action=mark_read` | Flags |
| Apply label | Open label picker and add/remove labels for selected real messages | Same actions endpoint with validated label IDs and add/remove operation | Labels |
| Previous page / Next page / `1–25 of 148` | Stable cursor pagination; real totals; disable controls when cursors do not exist | `GET .../folders/{f}/messages?cursor=...`; never infer identity from page position | Message list |
| Message rows, avatars, senders, subject, snippets and timestamps | Fetch bounded metadata; escape remote text; distinguish unread, selected and active-reader states | Message-list DTOs; `GET .../messages/{m}` on activation | IMAP metadata |
| Stars in message rows | Toggle server `\\Flagged`, preserve keyboard access, and roll back after failure | `POST .../messages/actions` with `action=star` or `unstar` | Flags |
| Paperclip, Security/Engineering badges, Snoozed/Scheduled indicators | Derive attachment and workflow indicators from actual metadata and authorized local state | List/details DTOs; no example badges after live loading is enabled | Metadata + workflow state |
| Reply / Reply all / Forward | Start the correct authorized draft, filter own identities from reply-all, set threading headers and recipient rules | `POST .../drafts` with source reference and mode | Drafts + MIME |
| Print | Print an authorized message-only view with escaped headers and sanitized content, not the whole application | Fetch `GET .../messages/{m}/print`; invoke browser printing after the read | Safe reading |
| More message actions | Expose supported move, unread, star, source/download, snooze, and similar operations; explain unavailable items | Existing action/search/download contracts; no unsupported successful actions | Capabilities |
| Reading pane subject, labels, sender and date | Bind to the selected authorized real message; reconcile stale/deleted references | `GET .../messages/{m}`; return opaque attachment references and metadata | Safe reading |
| “Remote images are blocked…” / Load images | Keep remote requests blocked by default; opt in per message; never silently trust sender HTML or tracking URLs | `POST .../messages/{m}/image-permission`, then re-fetch isolated body | Sanitizer + privacy policy |
| SPF / DKIM Pass badge | Display only trusted delivery Authentication-Results; show unknown when unavailable; do not trust arbitrary forged message headers | Message-details DTO plus configured trusted MTA policy | Trusted header parsing |
| To: Alex Mercer, Infra Team / Details | Show real From/To/Cc/Reply-To, dates, Message-ID and authentication details safely | Details DTO or `GET .../messages/{m}/headers`; escaped text only | Header parsing |
| Email body and thread | Parse MIME safely; render text or sanitized HTML in a sandboxed iframe with restrictive CSP; preserve quotes/thread order | `GET .../messages/{m}/body` and thread metadata; bounded streaming | MIME + isolation |
| Attachment count and size (`2 Attachments (2.6 MB)`) | Display actual decoded filenames, MIME types and sizes; enforce limits | Message metadata DTO | MIME metadata |
| Q4_Relay_Audit.pdf / dovecot-chain.pem cards and download buttons | Download only the authorized selected part; stream without buffering large attachments; treat active content as attachments | Fetch `GET .../messages/{m}/parts/{part}` as a blob/stream; revoke object URLs afterward | Part streaming |
| Inline “Reply to Elena Rostova…” | Use the selected message's validated reply target and authorized sending identity | Create reply draft through `POST .../drafts`; show recipients from server DTO | Reply composition |
| Write your reply… / Draft saved | Debounce autosave with revisions; show “Saving…” / “Draft saved” only after acknowledgment; preserve text on offline/error | `PATCH .../drafts/{draft}` with revision; handle stale drafts as 409 | Draft persistence |
| Pop out composer | Move the same draft into the supplied floating/full composer; do not duplicate drafts or lose attachments | Alpine layout state; shared draft ID and AJAX autosave | Shared composer state |
| Attach file | Select/upload with per-file progress, size validation, cancel/removal, and session/account ownership | Multipart `POST .../drafts/{draft}/attachments`; `DELETE` for removal | Upload pipeline |
| Insert template | Open the user's templates; insert escaped/plain or sanitized HTML content and autosave the changed draft | `GET .../templates`; normal draft PATCH afterward | Templates + sanitizer |
| Send reply | Validate recipients and authorized From, persist the draft, submit MIME once, and show actual delivery/recovery state | `POST .../drafts/{draft}/send` with idempotency key; preserve draft on failure | SMTP + durable delivery |

## Delivery order and acceptance gates

### 0. Exact UI restoration — delivered

- [x] Copy the authoritative template into the authenticated inbox route.
- [x] Keep all source labels, panes, controls, and example reading/composer content.
- [x] Bind the signed-in identity, persist theme changes, enable sidebar/selection/account UI, and preserve AJAX sign-out.
- [x] Give every control an action hook; disclose pending actions and mark sample data as a preview.
- [x] Save this complete feature/endpoint plan and link it from the main plan/TODO.

Acceptance: rendered source classes and wording match the original, except authenticated identity and the added account popover; source reference views remain unchanged. No pending action mutates a mailbox or simulates success.

### 1. Account-scoped transport and AJAX foundation — next

- Implement production IMAP/Smtp adapters behind existing contracts, with bounded connections, certificate verification, approved server profiles, and encrypted credential-vault access.
- Add a shared mailbox Fetch client: CSRF, JSON envelopes, typed failures, cancellation, generation checks, per-action busy state, and toast reporting. Reuse existing helpers instead of creating inconsistent response handling.
- Add account-scoped bootstrap/folder/quota DTOs; keep JSON errors below `/mail/accounts` and HTML errors/redirects for `/mail/inbox` and `/mail/sign-in`.
- Resolve every account/folder/message through ownership and server fingerprint checks. Extend installation/session guards consistently for new routes.

Acceptance: real configured-server folder/quota reads work; invalid/expired credentials cannot expose metadata or cross an account/server boundary; no raw secrets appear in errors.

### 2. Live folders, counts and message list

- Resolve special folders; replace every example folder/count/quota value with real state or an honest unavailable state.
- Load bounded message pages, unread flags, avatars, attachment indicators, labels and cursors. Wire selection and folder changes to real references.
- Add refresh and visible-page polling with cancellation, stale response protection, bounded cache invalidation and external-client reconciliation.
- Implement basic/advanced search, Starred, Important and All Mail with accurate search coverage.

Acceptance: folder changes, search, pagination, and refresh run through AJAX; real data replaces example rows; source layout stays intact; no duplicate or stale cross-folder results are applied.

### 3. Safe reading, details, images and attachments

- Add message details, trustworthy authentication metadata, MIME parsing, isolated body rendering, image consent, attachments, and print view.
- Treat account + folder + UIDVALIDITY + UID as the durable identity. Invalidate stale caches when UIDVALIDITY changes; never reuse a raw UID from another folder/account.
- Select a maintained sanitizer before rendering remote HTML. Reject unsafe URLs and active content; do not build a regex-based HTML sanitizer.

Acceptance: selecting a message updates the reading pane without reloading the page; malicious mail cannot execute script, escape the iframe, leak credentials, or fetch blocked images; attachment requests enforce ownership and stream safely.

### 4. Flags, labels, moves and folder management

- Wire single/bulk read/unread, star, important, archive, spam, trash/restore, safe permanent deletion, label pickers and folder CRUD.
- Return partial results and reconcile counts/list/reader atomically from the user's perspective. Resolve move destinations server-side.
- Respect UIDPLUS/MOVE capabilities and map new UIDs after moves. Never run a blanket EXPUNGE that could delete messages another client marked for deletion.

Acceptance: operations survive refresh and external changes; failed items remain selected/recoverable; destructive actions have clear confirmation where required and never show false aggregate success.

### 5. Drafts, inline reply, composer and delivery

- Implement reply/reply-all/forward and Compose against a shared draft model, revision-aware autosave, attachment pipeline, templates, and authorized sender identities.
- Preserve the supplied inline, floating and full-screen composer designs. Keep the draft ID stable while changing presentation.
- Implement authenticated SMTP submission, idempotency, accepted/partial/failed/uncertain outcomes, and Sent-copy recovery. Only show successful save/send states after acknowledgment.

Acceptance: no duplicate send after retries; network failures retain the draft and attachments; From cannot be spoofed; threading headers are correct; explicit SMTP uncertainty is recoverable.

### 6. Contacts, user preferences, notifications and connected accounts

- Wire contacts/groups, template management, preferences, notification acknowledgments, independent account authentication and account switching.
- Persist user theme/layout preferences through AJAX while applying local changes immediately. Keep toast colors independent of page theme.
- Switching accounts cancels old reads and changes credentials/context atomically. Mailbox settings never expose admin server settings or arbitrary host entry.

Acceptance: preferences persist, contacts populate composer suggestions, notification badges reflect real events, and cross-account authorization tests pass.

### 7. Outbox, Scheduled and Snoozed

- Enable only after durable encrypted credentials, explicit consent, workers/leases, recovery handling and deployment feature flags are ready.
- Implement UTC scheduling, cancellation/rescheduling, snooze restoration, safe outbox retries and delivery notifications.
- Explain unsupported features accurately. Session-only passwords must never be serialized into jobs or reused after session expiry.

Acceptance: jobs execute once within their leases, handle expired/revoked credentials, and never treat uncertain SMTP acceptance as a safe automatic retry.

### 8. Design, accessibility and release verification

- Compare the live page against the source template for desktop spacing, pane widths, wording, typography, icons and theme behavior. Keep theme-independent toasts.
- Apply the supplied mobile design when adding responsive navigation/reading; support keyboard navigation, focus restoration, reduced motion and accessible busy/error states.
- Test account isolation, malicious MIME/HTML, stale references, partial bulk failures, offline draft recovery, retries, polling cancellation, large attachments and external-client updates.
- Extend the disposable real-mail fixture for folder/list/read/mutation/send round trips. Browser layout/interaction checks must supplement PHP and Node checks before declaring the live inbox complete.

## Verification checklist per feature PR

- Source control and wording remain present; loading/empty/error states do not redesign the page.
- The intended AJAX request is sent with the correct method, account context and CSRF protection; no unrelated full-page navigation occurs.
- Server authorization, validation and real side effects are tested; network behavior uses the disposable mail fixture when relevant.
- Alpine state preserves the draft/selection on failure and ignores stale responses.
- User-visible messages use the shared toasts. Raw HTML errors and credentials are never inserted into the page.
- Record whether the feature is UI-only, integrated, or verified. Update this plan and the implementation TODO when its acceptance gate passes.


## Floating composer update

Implemented the supplied floating-window presentation with Tiptap rich-text editing. Compose, Reply, Reply all, and Forward open one shared editor. Full-screen/minimize transitions resize the same instance, preserving its content, recipients, subject, draft ID, editor history, and attachment state. The reading pane no longer contains an inline reply box. Compose stays pinned above the independently scrollable sidebar navigation; the navigation scrollbar is hidden.

Local encrypted drafts now save through AJAX (`POST /mail/accounts/{account}/drafts`, revision-checked `PATCH /mail/accounts/{account}/drafts/{draft}`). Attachments upload to private storage with progress, total size/count limits, account/draft authorization, and AJAX removal. Save-and-close preserves the editor if a save fails. Reopening within the same page resumes the draft; cross-page draft recovery, remote IMAP Drafts synchronization, and malware scanning remain future work. Uploaded files are marked scan-pending, never publicly served, and are not sent.

The reading pane still shows reference messages: reply recipients and subjects currently come from that reference. Real message threading and sender/recipient resolution must replace those values when live reading is implemented. Sending remains explicitly unavailable, and the composer never reports a message as sent. Signatures, templates, scheduling, and sender switching remain planned.


## Live workflow update

Production pages no longer display the source’s example mail. The source previews remain available for comparison. Folder pages and Drafts now share the inbox’s three-pane layout; live IMAP lists paginate at 25 messages, and the reader displays bounded safe plain text. Draft rows reopen the same rich-text composer with saved attachments. Send validates the saved revision and recipients, forces authenticated From, sanitizes outgoing HTML with Symfony HtmlSanitizer, records submission state, and handles failed/uncertain acceptance without blind retries. Sent copying is attempted separately after SMTP acceptance; failures remain visible as `sent_copy_pending` in Outbox.

The current reader has a 20 MiB per-message limit. Incoming HTML layout, inline images, attachment downloads, advanced message operations, quota, provider folder mapping UI, account-wide aggregation, and background workflow controls remain to be implemented. Starred/Important currently filter Inbox and disclose that scope; All Mail requires an existing matching server folder. Custom folder/label routes without integrated mapping show an honest empty/unavailable view rather than sample data.
