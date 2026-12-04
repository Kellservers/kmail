# Inbox implementation TODO

Source: [feature audit](INBOX_FEATURE_STATUS.md). Implement in listed priority order. A task is complete only after server effects, authorization, AJAX busy/error states and regression checks work.

## Priority queue

- [ ] **Archive / Archive selected** — Resolve the account's Archive folder, execute UID-safe move, map changed references, reconcile list/reader/counts, and report partial bulk failures. Single/bulk UID MOVE is implemented; SPECIAL-USE mapping and safe non-MOVE support are implemented; recovery UI for uncertain outcomes remains.
- [ ] **Report spam, in both toolbars** — Resolve Junk, move safely, reconcile state, and expose provider training only where supported.
- [x] **Delete / Delete selected** — Move to Trash, restore to Inbox and confirmed single/bulk UID-targeted permanent deletion. Account-scoped, UIDVALIDITY checked, no blanket EXPUNGE. Server capability and alias-mapping limitations are tracked separately.
- [ ] **Apply label / Create label** — Label picker, CRUD, colors, message associations, IMAP keyword support or explicitly local metadata.
- [ ] **Manage folders** — Discover real folder tree; create, rename, subscribe/unsubscribe and delete with authorization and confirmations.
- [ ] **Search mail** — Implement validated operators and server search, cancellation, scope reporting, pagination and history. Enter currently reports unavailable.
- [ ] **Advanced search filters** — Use the supplied advanced-search design and connect fields to the same search contract.
- [ ] **Attachment indicators and reader cards** — Parse actual attachment metadata; restore cards using real filenames, types and sizes. Draft attachment uploading/removal already works.
- [ ] **Download attachment** — Authorized part download/stream, appropriate Content-Disposition, private access, bounded memory and download progress. Reader downloads are not implemented.
- [ ] **Message Details** — Expand real From/To/Cc/Reply-To, Message-ID, dates and safe headers. The reader currently shows only basic sender/recipient/date information.
- [ ] **Incoming HTML and thread presentation** — Sanitized sandboxed HTML, MIME alternatives and actual conversation grouping. Plain-text reading and `>` quote rendering are implemented.
- [ ] **Remote-image notice / Load images** — Per-message consent and safe remote-image handling; current plain-text reader fetches no images.
- [ ] **SPF / DKIM Pass** — Parse Authentication-Results only from configured trusted delivery servers; never show a success badge for untrusted or unknown headers.
- [ ] **Print** — Restore the print control and fetch an authorized message-only print view without the application shell.
- [ ] **More message actions** — Restore the menu and connect move, unread, source/download and other supported actions. It is currently absent from the live reader.
- [x] **Header quota and Storage used bar** — Authenticated IMAP GETQUOTAROOT, STORAGE KiB-to-byte conversion, real used/limit/percentage in both indicators, session snapshot fetched only at successful login; page loads read cached values and mail actions/manual refresh do not refetch IMAP quota. Unavailable/error states remain cached until the next login. Multiple roots use the most restrictive quota without summing shared usage.
- [ ] **Notifications / unread dot** — Real delivery events, notification list, acknowledgments and accurate badge state. The header icon is not connected.
- [ ] **Contacts** — Contact/group CRUD, imports/exports and composer recipient lookup. The page only lists existing account-owner contacts.
- [ ] **Mailbox settings** — Complete the supplied preference forms, server-persisted preferences, identities and signatures. Existing browser theme switching works. Admin server settings are separate and already protected.
- [ ] **Account-switch dropdown** — Connect independent approved mailbox authentication, account switching/disconnect and request cancellation. The current popover only shows the signed-in account and AJAX logout.
- [ ] **Snoozed** — Scheduling, durable credentials/worker support, wake-up/restore and cancellation. A route and empty styled page do not implement snoozing.
- [ ] **Scheduled** — Schedule-send controls, UTC/timezone validation, durable execution and cancellation/rescheduling. Current page only lists existing scheduled delivery records.
- [ ] **Outbox actions** — Safe retry/cancel and uncertain-delivery review. Delivery states are listed, but their recovery controls are not implemented.
- [ ] **Sent-copy recovery** — Retry only the IMAP append after SMTP acceptance; never send the message again. `sent_copy_pending` is already recorded.
- [ ] **Starred** — Search across all eligible account folders with correct scope reporting.
- [ ] **Important** — Capability-aware provider keyword mapping or a clearly defined local marker, plus a toggle action.
- [ ] **All Mail** — Account-wide aggregation where the server provides no such folder; avoid duplicate messages and disclose partial coverage.
- [ ] **Standard folders** — SPECIAL-USE/provider mapping and real dynamic folder tree instead of design example folder names.
- [ ] **Labels in sidebar** — Populate actual account labels and retrieve their real message membership.
- [ ] **Message selection** — Explicit server-issued “all search results” selection when implementing large bulk operations.
- [ ] **Refresh** — Controlled polling, external-client reconciliation and wider folder-count refresh.
- [ ] **Reader** — Full MIME/HTML display, attachments, trustworthy delivery details, threads and source view.
- [ ] **Reply / Reply all / Forward** — Forward-original attachment handling, extended threading, and richer recipient editing.
- [ ] **Drafts and inline/floating/full-screen editor** — Remote IMAP Drafts sync, cross-device conflict recovery, draft search/pagination, attachment scanning/cleanup and discard controls.
- [ ] **Composer extras from supplied designs** — Signatures, templates, sending-identity selection, inline image insertion, scheduling, plain-text mode and draft discard.
- [ ] **Undo-send toast in floating design** — Delayed delivery and an actual cancellable queue; never simulate undo after SMTP acceptance.

## Current work

- [x] Archive / Spam / Trash: single and visible-page bulk UID MOVE, per-item outcomes and unread reconciliation. Verified against the disposable mail server. Requires MOVE or UIDPLUS/IMAP4rev2 and an existing matching destination folder; no unsafe EXPUNGE fallback.
- [x] Trash restore to Inbox and separately confirmed single/bulk permanent deletion. Requires UIDPLUS or IMAP4rev2; UID EXPUNGE targets each selected UID only. Verified unrelated deleted messages remain on the server.
- [x] SPECIAL-USE folder resolution with deterministic alias fallback; ambiguous mappings return an error.
- [x] Non-MOVE server support using UID COPY + selected UID EXPUNGE when UIDPLUS/IMAP4rev2 is available. Atomic reference claims block duplicate moves; uncertain outcomes remain blocked for manual reconciliation.
- [x] Account-scoped folder-mapping preferences with live server validation and AJAX save/refresh.
- [x] Real selectable server folders in the sidebar, nested indentation, account-scoped routes and AJAX message pagination.
- [x] Interrupted-move review in mailbox settings: durable move intent, server inspection, explicit safe unlock/acknowledgment, account authorization, UIDVALIDITY checks and ambiguity blocking. No blind copy retry.
- [ ] Recovery for legacy uncertain references without a recorded destination, and abandoned pending operations after process crashes: manual review required.
- [x] Folder create/rename/confirmed empty-folder deletion and subscribe/unsubscribe actions in Settings. System/mapped folders and folders with children are protected; nonempty deletion is refused. Subscription changes are sent to IMAP; external subscription-state reconciliation remains pending.
- [x] Mailbox default signature setting, AJAX save/disable, safe insertion into new messages/replies before quoted text, and draft preservation.
- [x] Rich-text signatures use the shared composer editor and toolbar. Sanitized HTML and plain-text alternatives are saved; colors/alignment use a restricted safe style allowlist.
- [ ] Multiple identities/signatures and external subscription-state discovery.
