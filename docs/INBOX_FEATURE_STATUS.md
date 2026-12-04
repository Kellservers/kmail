# Inbox feature status and remaining implementation

Authoritative design: `design-system/webmail_inbox_vertical_split/code.html`.

This is the current audit of every incomplete function represented by that design. An accessible page is not counted as a completed feature when its mailbox action is still missing. All future server actions must use account-scoped AJAX, CSRF protection, busy states, recoverable errors, and the existing toast system.

Tracked checklist: [Inbox feature TODO](INBOX_FEATURE_TODO.md).

## Implemented in this update

- Live mailbox storage: account-scoped IMAP QUOTA/GETQUOTAROOT populates header used/limit and sidebar percentage/bar. STORAGE units convert from KiB; only roots attached to Inbox are considered, with the most restrictive root displayed rather than summing shared quotas. Unsupported/no-storage responses and connection failures show unavailable. Quota is fetched only during successful login and cached in the authenticated session. Startup reads the snapshot; sends, moves, folder operations and manual refresh never refetch IMAP quota. A failed quota fetch does not block login and remains unavailable until the next login.

- Folder management in Settings: create top-level/nested folders, rename leaf folders, subscribe/unsubscribe, and confirm deletion of empty leaf folders. Inbox, detected system folders and explicitly mapped folders are protected. No blanket EXPUNGE is used.
- Default mailbox signature: use the same rich-text editor and toolbar as Compose; sanitized formatting plus a plain-text alternative, automatic insertion before reply quotes, no duplication on reopen, and preserved existing drafts. Empty content disables it. Per-identity selection remains pending.

- Interrupted moves: persist destination intent before network mutation; expose account-scoped inspection in Settings. Source present/destination absent permits explicit unlock; source absent/one destination match permits acknowledgment. Both-present, missing/ambiguous matches, changed UIDVALIDITY and active/pending moves remain blocked. Recovery never copies or deletes a message. Legacy uncertain references without a recorded intent require manual review.

- Real folder directory/navigation replaces the Infrastructure/Billing sample entries. All selectable server folders use account-scoped opaque references and AJAX list loading. Mailbox settings offer explicit Sent/Archive/Spam/Trash/All Mail mapping, automatic-detection reset and folder refresh; server-side validation rejects missing/foreign/duplicate mappings and Inbox reassignment.

- Message-row stars: restored beside the selection checkbox. Clicking toggles immediately, persists `\\Flagged` through IMAP, and rolls back on failure. Starring does not open the message or change its unread state. Unstarring from Starred removes the row after confirmation.
- Trash restore/permanent deletion: Restore to Inbox and confirmed Delete permanently work for single and selected messages. The backend rejects non-Trash references, verifies UIDVALIDITY and requires UIDPLUS/IMAP4rev2 before UID EXPUNGE. The local mail-server test confirms unrelated messages with `\\Deleted` remain untouched.
- Archive / Spam / Move to Trash: single and visible-page bulk AJAX actions use direct UID MOVE with account ownership and UIDVALIDITY checks. Confirmed moves remove rows and close the selected reader; failures retain selection and show toasts. Resolves SPECIAL-USE flags before aliases; requires MOVE or UIDPLUS/IMAP4rev2 and an existing matching destination folder. New destination references are discovered on listing. No provider spam training is implied.
- Bulk Mark as read: selected unread messages use the same optimistic UI and server-confirmed unread-count reconciliation as opening a message. Failed updates restore unread state. Repeated clicks do not submit duplicate requests.

## Functions still placeholders or absent

| Priority | Design control / function | Work remaining |
|---|---|---|
| 1 | Archive / Archive selected | Resolve the account's Archive folder, execute UID-safe move, map changed references, reconcile list/reader/counts, and report partial bulk failures. Single/bulk UID MOVE is implemented; SPECIAL-USE mapping and UIDPLUS fallback are implemented; explicit mapping preferences are implemented; interrupted-move review is implemented; legacy records without intent and abandoned pending operations require manual review. |
| 1 | Report spam, in both toolbars | Single/bulk moves to matching Junk/Spam are implemented; SPECIAL-USE mapping is implemented; explicit mapping preferences are implemented; supported provider training remains. |
| 1 | Delete / Delete selected | Move to Trash, restore to Inbox and separately confirmed UID-targeted permanent deletion are implemented, including bulk partial outcomes. Restore supports MOVE or UIDPLUS/IMAP4rev2; deletion requires UIDPLUS/IMAP4rev2. SPECIAL-USE mapping is implemented. |
| 1 | Apply label / Create label | Label picker, CRUD, colors, message associations, IMAP keyword support or explicitly local metadata. |
| 1 | Manage folders | Discover real folder tree; create, rename, subscribe/unsubscribe and delete with authorization and confirmations. |
| 2 | Search mail | Implement validated operators and server search, cancellation, scope reporting, pagination and history. Enter currently reports unavailable. |
| 2 | Advanced search filters | Use the supplied advanced-search design and connect fields to the same search contract. |
| 2 | Attachment indicators and reader cards | Parse actual attachment metadata; restore cards using real filenames, types and sizes. Draft attachment uploading/removal already works. |
| 2 | Download attachment | Authorized part download/stream, appropriate Content-Disposition, private access, bounded memory and download progress. Reader downloads are not implemented. |
| 2 | Message Details | Expand real From/To/Cc/Reply-To, Message-ID, dates and safe headers. The reader currently shows only basic sender/recipient/date information. |
| 2 | Incoming HTML and thread presentation | Sanitized sandboxed HTML, MIME alternatives and actual conversation grouping. Plain-text reading and `>` quote rendering are implemented. |
| 2 | Remote-image notice / Load images | Per-message consent and safe remote-image handling; current plain-text reader fetches no images. |
| 2 | SPF / DKIM Pass | Parse Authentication-Results only from configured trusted delivery servers; never show a success badge for untrusted or unknown headers. |
| 2 | Print | Restore the print control and fetch an authorized message-only print view without the application shell. |
| 2 | More message actions | Restore the menu and connect move, unread, source/download and other supported actions. It is currently absent from the live reader. |
| 3 | Notifications / unread dot | Real delivery events, notification list, acknowledgments and accurate badge state. The header icon is not connected. |
| 3 | Contacts | Contact/group CRUD, imports/exports and composer recipient lookup. The page only lists existing account-owner contacts. |
| 3 | Mailbox settings | Complete the supplied preference forms, server-persisted preferences, identities and signatures. Existing browser theme switching works. Admin server settings are separate and already protected. |
| 3 | Account-switch dropdown | Connect independent approved mailbox authentication, account switching/disconnect and request cancellation. The current popover only shows the signed-in account and AJAX logout. |
| 3 | Snoozed | Scheduling, durable credentials/worker support, wake-up/restore and cancellation. A route and empty styled page do not implement snoozing. |
| 3 | Scheduled | Schedule-send controls, UTC/timezone validation, durable execution and cancellation/rescheduling. Current page only lists existing scheduled delivery records. |
| 3 | Outbox actions | Safe retry/cancel and uncertain-delivery review. Delivery states are listed, but their recovery controls are not implemented. |
| 3 | Sent-copy recovery | Retry only the IMAP append after SMTP acceptance; never send the message again. `sent_copy_pending` is already recorded. |

## Working but limited

| Feature | Current behavior | Remaining work |
|---|---|---|
| Starred | Stars persist as IMAP `\\Flagged`; the Starred page filters Inbox. | Search across all eligible account folders with correct scope reporting. |
| Important | Searches `$Important` in Inbox. | Capability-aware provider keyword mapping or a clearly defined local marker, plus a toggle action. |
| All Mail | Opens an existing matching All Mail server folder. | Account-wide aggregation where the server provides no such folder; avoid duplicate messages and disclose partial coverage. |
| Standard folders | Inbox, Sent, Archive, Spam, Trash and two named custom folders resolve configured aliases. | SPECIAL-USE resolution is implemented for listing, moving and Trash guards. Explicit mappings and dynamic folder navigation are implemented. Folder lifecycle management and further provider-specific behavior remain. |
| Labels in sidebar | Security/Engineering/Finance have styled routes. | Populate actual account labels and retrieve their real message membership. |
| Message selection | Visible-page selection and select-all work. | Explicit server-issued “all search results” selection when implementing large bulk operations. |
| Refresh | Reloads active messages and reconciles unread state. | Controlled polling, external-client reconciliation and wider folder-count refresh. |
| Reader | Safe plain-text bodies, nested quoted blocks, read acknowledgment and optimistic unread state. | Full MIME/HTML display, attachments, trustworthy delivery details, threads and source view. |
| Reply / Reply all / Forward | Opens the same rich-text composer using the selected real message. Replies carry an account-validated source reference. | Forward-original attachment handling, extended threading, and richer recipient editing. |
| Drafts and inline/floating/full-screen editor | Local encrypted autosave, revisions, reopen, formatting, upload/remove, SMTP send and full-screen state preservation work. | Remote IMAP Drafts sync, cross-device conflict recovery, draft search/pagination, attachment scanning/cleanup and discard controls. |
| Composer extras from supplied designs | Rich editing, uploads, safe links and color/list controls work. | Signatures, templates, sending-identity selection, inline image insertion, scheduling, plain-text mode and draft discard. |
| Undo-send toast in floating design | Ordinary toasts and real delivery status work. | Delayed delivery and an actual cancellable queue; never simulate undo after SMTP acceptance. |

## Next implementation order

1. Archive, spam and trash mutations, with single/bulk controls and per-item outcomes.
2. Real folder discovery and label management, then connect their sidebar pages.
3. Search and advanced filters, then all-folder Starred/Important/All Mail coverage.
4. Safe attachments/HTML/details/print/source in the reading pane.
5. Contacts, mailbox preferences, signatures/templates and account switching.
6. Background notifications, scheduling, snooze, undo-send and recovery tooling.

Stars and bulk read are now the completed starting point. Remaining items above must not be labeled complete until their server effects, authorization, AJAX recovery and live-mail checks pass.
