import { notify } from './notifications.js';
import { createIcons, Star, LoaderCircle, Folder } from 'lucide';
import { quotedTextHtml } from './email-quotes.js';

export const pendingInboxActions = {
    search: 'Mail search',
    'advanced-search': 'Advanced search filters',
    refresh: 'Mailbox refresh',
    notifications: 'Mailbox notifications',
    settings: 'Mailbox settings',
    compose: 'Compose',
    folder: 'Folder navigation',
    'manage-folders': 'Folder management',
    'create-label': 'Label management',
    label: 'Label filtering',
    contacts: 'Contacts',
    'apply-label': 'Apply label',
    pagination: 'Message pagination',
    'open-message': 'Message loading',
    reply: 'Reply',
    'reply-all': 'Reply all',
    forward: 'Forward',
    print: 'Message printing',
    'more-actions': 'Additional message actions',
    'load-images': 'Remote image loading',
    details: 'Message details',
    download: 'Attachment downloads',
    'pop-out': 'Pop-out composer',
    attach: 'File attachments',
    template: 'Reply templates',
    send: 'Sending replies',
};

export function inboxDesign(initial = { key: 'inbox', html: '', title: 'Inbox' }, config = {}) {
    let navigationController;
    let generation = 0;
    let listController;
    let readController;
    let listGeneration = 0;
    let readGeneration = 0;
    const pendingReads = new Map();
    const locallyRead = new Set();
    return {
        page: initial.key, pageTitle: initial.title, pageHtml: initial.html, navigating: false,
        messages: initial.drafts || [], total: 0, pageNumber: 1, hasMore: false, loading: false, loadError: '', notice: '', reading: false, activeMessage: null,
        inboxUnread: 0, markingRead: false, moving: false, moveAction: '',
        folders: [], loadingFolders: false, savingFolders: false, folderMapping: { sent: '', archive: '', spam: '', trash: '', 'all-mail': '' },
        signatureText: initial.signature || '', signatureHtml: initial.signature_html || '', folderAction: '', newFolderName: '', newFolderParent: '',
        recoveryMoves: [], loadingRecovery: false, checkingMove: null,
        quota: null, loadingQuota: false, quotaError: '',
        labels: [], labelTitle: '', labelColor: '#3525CD', labelId: null, savingLabel: false, labelPicker: false, applyingLabel: false,
        advancedOpen: false, advanced: { from: '', to: '', subject: '', text: '', after: '', before: '', larger: '', folder: '', unread: false, starred: false },
        showDetails: false, showHtml: false, loadingImages: false, downloadingPart: null, downloadProgress: null, printing: false,
        preferences: initial.preferences || { timezone: 'UTC', page_size: 25, keyboard: false, html: false }, savingPreferences: false, pageSize: 25,
        linkedAccounts: [], linkingAccount: false, switchingAccount: false, linkEmail: '', linkPassword: '', showLinkPassword: false,
        backgroundAccess: { enabled: false, worker_running: false }, backgroundBusy: false, queuedUndo: null, cancellingScheduled: false,
        recoveringDelivery: null,
        sidebarOpen: true,
        accountOpen: false,
        selected: [],
        referenceIds: [],
        query: initial.search || '', searchTerm: initial.search || '',
        replyText: '',
        init() {
            this.loadFolders();
            this.loadLabels();
            this.loadLinkedAccounts();
            this.loadQuota();
            if (this.page === 'settings') { this.loadMoveRecovery(); this.loadBackgroundAccess(); }
            if (this.page !== 'inbox') this.refreshUnread();
            if (['drafts', 'outbox', 'scheduled', 'snoozed'].includes(this.page)) { this.messages = initial.drafts || []; this.total = this.messages.length; }
            else this.loadMessages();
        },
        destroy() { navigationController?.abort(); listController?.abort(); readController?.abort(); },
        async navigate(url, push = true) {
            const destination = new URL(url, window.location.origin);
            if (destination.origin !== window.location.origin) return;
            navigationController?.abort();
            navigationController = new AbortController();
            const current = ++generation;
            this.navigating = true;
            try {
                const response = await fetch(destination.href, { credentials: 'same-origin', signal: navigationController.signal, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                if (!response.ok) throw new Error([401, 419].includes(response.status) ? 'Your session expired. Sign in again to continue.' : 'This page could not be loaded. Please try again.');
                const result = await response.json();
                if (current !== generation) return;
                if (!result.page || typeof result.page.html !== 'string') throw new Error('Unexpected page response.');
                listController?.abort(); readController?.abort(); readGeneration++; this.reading = false;
                this.searchTerm = destination.searchParams.get('q') || ''; this.query = this.searchTerm;
                this.page = result.page.key; this.pageTitle = result.page.title; this.pageHtml = result.page.html;
                if (this.page === 'settings') { this.loadMoveRecovery(); this.loadBackgroundAccess(); }
                this.activeMessage = null; this.messages = []; this.loadError = ''; this.notice = ''; this.total = 0; this.pageNumber = 1;
                if (['drafts', 'outbox', 'scheduled', 'snoozed'].includes(this.page)) { this.messages = result.page.drafts || []; this.total = this.messages.length; this.hasMore = false; } else this.loadMessages();
                this.selected = []; this.accountOpen = false;
                document.title = `${result.page.title} — Kmail`;
                if (push) window.history.pushState({ mailPage: this.page }, '', destination.pathname + destination.search);
                this.$nextTick(() => this.$refs.pageContent?.querySelector('[data-page-heading]')?.focus());
            } catch (error) {
                if (error.name !== 'AbortError' && current === generation) notify('error', error.message);
            } finally { if (current === generation) this.navigating = false; }
        },
        resetAdvanced() { this.advanced = { from: '', to: '', subject: '', text: '', after: '', before: '', larger: '', folder: '', unread: false, starred: false }; },
        async submitAdvanced() {
            const filters = [];
            for (const key of ['from', 'to', 'subject', 'text', 'after', 'before', 'larger']) {
                const value = this.advanced[key].trim();
                if (value.includes('"') || /[\r\n]/.test(value)) { notify('warning', 'Remove quotes and line breaks from filter values.'); return; }
                if (value) filters.push(`${key}:"${value}"`);
            }
            if (this.advanced.unread) filters.push('is:unread');
            if (this.advanced.starred) filters.push('is:starred');
            const query = filters.join(' ');
            this.advancedOpen = false;
            if (this.advanced.folder) {
                const url = new URL(`/mail/folder/${this.advanced.folder}`, window.location.origin);
                url.searchParams.set('q', query);
                await this.navigate(url.href);
            } else { this.query = query; this.searchMail(); }
        },
        messageDocument() {
            const dark = document.documentElement.classList.contains('dark');
            const imagePolicy = this.activeMessage?.imagesAllowed ? 'https:' : "'none'";
            return `<!doctype html><html><head><meta charset="utf-8"><meta http-equiv="Content-Security-Policy" content="default-src 'none'; style-src 'unsafe-inline'; img-src ${imagePolicy}; base-uri 'none'; form-action 'none'"><meta name="referrer" content="no-referrer"><style>body{font:15px/1.6 system-ui,sans-serif;overflow-wrap:anywhere;color:${dark ? '#e2e8f0' : '#172033'};background:${dark ? '#111827' : '#ffffff'}}blockquote{border-left:3px solid #cbd5e1;padding-left:16px;margin-left:0}img{max-width:100%;height:auto}a{color:#7264ef}</style></head><body>${this.activeMessage?.html || ''}</body></html>`;
        },
        async loadMessageImages() {
            if (!this.activeMessage || this.loadingImages) return;
            const id = this.activeMessage.id;
            this.loadingImages = true;
            try {
                const result = await this.api(`${config.base}/messages/${id}?images=1`);
                if (this.activeMessage?.id === id) { this.activeMessage.html = result.data.html; this.activeMessage.imagesAllowed = true; this.showHtml = true; }
            } catch (error) { notify('error', error.message); }
            finally { this.loadingImages = false; }
        },
        async downloadPart(part) {
            if (!this.activeMessage || this.downloadingPart) return;
            this.downloadingPart = part.id; this.downloadProgress = null;
            try {
                const response = await fetch(`${config.base}/messages/${this.activeMessage.id}/parts/${part.id}`, { headers: { Accept: 'application/octet-stream' } });
                if (!response.ok) throw new Error('Could not download this attachment. Refresh the message and try again.');
                const reader = response.body.getReader(); const chunks = []; let received = 0;
                const total = Number(response.headers.get('Content-Length')) || part.size;
                while (true) {
                    const { done, value } = await reader.read(); if (done) break;
                    received += value.byteLength; if (received > 30 * 1024 * 1024) { await reader.cancel(); throw new Error('This download exceeds the size limit.'); }
                    chunks.push(value); if (total) this.downloadProgress = Math.min(100, Math.round(received / total * 100));
                }
                const url = URL.createObjectURL(new Blob(chunks)); const link = document.createElement('a');
                link.href = url; link.download = part.name; document.body.append(link); link.click(); link.remove(); setTimeout(() => URL.revokeObjectURL(url), 1000);
            } catch (error) { notify('error', error.message); }
            finally { this.downloadingPart = null; this.downloadProgress = null; }
        },
        async printMessage() {
            if (!this.activeMessage || this.printing) return;
            const popup = window.open('', '_blank'); if (!popup) { notify('warning', 'Allow popups to print this message.'); return; }
            this.printing = true;
            try {
                const response = await fetch(`${config.base}/messages/${this.activeMessage.id}/print`, { headers: { Accept: 'text/html' } });
                if (!response.ok) throw new Error('Could not prepare this message for printing.');
                const html = await response.text(); popup.document.open(); popup.document.write(html); popup.document.close(); popup.focus(); popup.print();
            } catch (error) { popup.close(); notify('error', error.message); }
            finally { this.printing = false; }
        },
        searchMail() {
            this.searchTerm = this.query.trim();
            this.activeMessage = null;
            const url = new URL(window.location.href);
            if (this.searchTerm) url.searchParams.set('q', this.searchTerm); else url.searchParams.delete('q');
            window.history.pushState({ mailPage: this.page }, '', url.pathname + url.search);
            this.loadMessages(1);
        },
        async savePreferences() {
            if (this.savingPreferences) return; this.savingPreferences = true;
            try {
                const response = await fetch(`${config.base}/preferences`, { method: 'PUT', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf }, body: JSON.stringify(this.preferences) });
                const result = await response.json(); if (!response.ok) throw new Error('Could not save preferences. Use a valid timezone and page size.');
                this.preferences = result.data; notify('success', 'Preferences saved.');
            } catch (error) { notify('error', error.message); } finally { this.savingPreferences = false; }
        },
        messageDate(message) {
            if (!message?.date_iso) return message?.date || message?.updated || '';
            try { return new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short', timeZone: this.preferences.timezone }).format(new Date(message.date_iso)); }
            catch { return message.date || ''; }
        },
        async loadBackgroundAccess() {
            try { this.backgroundAccess = (await this.api(`${config.base}/background-access`)).data; }
            catch (error) { notify('error', error.message); }
        },
        async setBackgroundAccess(enabled) {
            if (this.backgroundBusy) return;
            if (enabled && !window.confirm('Allow Kmail to store encrypted mailbox credentials for up to 7 days so scheduled sending and snooze can run after logout?')) return;
            this.backgroundBusy = true;
            try {
                const response = await fetch(`${config.base}/background-access`, { method: 'PUT', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf }, body: JSON.stringify({ enabled, confirmed: true }) });
                const result = await response.json(); if (!response.ok) throw new Error('Could not change background mailbox access. Sign in again if your credentials expired.');
                this.backgroundAccess = result.data; notify('success', enabled ? 'Background access enabled for up to 7 days.' : 'Background access revoked.');
            } catch (error) { notify('error', error.message); } finally { this.backgroundBusy = false; }
        },
        async updateScheduled(id, cancel = true) {
            if (this.cancellingScheduled) return;
            let sendAt = null;
            if (!cancel) { const value = window.prompt('New send date and time, including timezone (for example 2026-12-05T14:00:00Z)'); if (!value) return; sendAt = value; }
            this.cancellingScheduled = true;
            try {
                const response = await fetch(`${config.base}/scheduled/${id}`, { method: 'PATCH', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf }, body: JSON.stringify({ cancel, ...(sendAt ? { send_at: sendAt } : {}) }) });
                if (!response.ok) throw new Error('Delivery has started or the schedule is invalid. Refresh to see the current state.');
                this.queuedUndo = null; notify('success', cancel ? 'Scheduled delivery cancelled. The draft is available again.' : 'Send time updated.'); await this.navigate(window.location.href, false);
            } catch (error) { notify('error', error.message); } finally { this.cancellingScheduled = false; }
        },
        async recoverDelivery(message, action) {
            if (this.recoveringDelivery) return;
            const review = action.startsWith('review-');
            if (!window.confirm(review ? 'Confirm you reviewed the delivery with the recipient or mail server. This action does not send mail. Marking it not delivered makes the draft editable again.' : action === 'retry' ? 'Retry this confirmed outgoing connection failure? Only one retry will be submitted.' : 'Apply this delivery recovery action? Sent-copy recovery never sends the message again.')) return;
            this.recoveringDelivery = message.id;
            message.retryKey ||= crypto.randomUUID();
            try {
                const response = await fetch(`${config.base}/deliveries/${message.id}/recovery`, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf }, body: JSON.stringify({ action, confirmed: true, ...(action === 'retry' ? { idempotency_key: message.retryKey } : {}) }) });
                const result = await response.json(); if (!response.ok) throw new Error(result.errors?.[0]?.message || 'Recovery could not be confirmed. Refresh before trying again.');
                notify('success', 'Delivery state: ' + result.data.state); await this.navigate(window.location.href, false);
            } catch (error) { notify('error', error.message); } finally { this.recoveringDelivery = null; }
        },
        async loadLinkedAccounts() {
            if (!config.account) return;
            try { this.linkedAccounts = (await this.api(`${config.base}/linked`)).data; }
            catch (error) { notify('error', error.message); }
        },
        async linkAccount() {
            if (this.linkingAccount) return; this.linkingAccount = true;
            try {
                const response = await fetch(`${config.base}/linked`, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf }, body: JSON.stringify({ email: this.linkEmail, password: this.linkPassword }) });
                if (!response.ok) throw new Error('Could not authenticate the mailbox on the configured server.');
                this.linkEmail = ''; await this.loadLinkedAccounts(); notify('success', 'Mailbox linked for this session.');
            } catch (error) { notify('error', error.message); }
            finally { this.linkPassword = ''; this.linkingAccount = false; }
        },
        async switchAccount(account) {
            if (account.active || this.switchingAccount) return;
            const ready = await new Promise(resolve => window.dispatchEvent(new CustomEvent('prepare-account-switch', { detail: { done: resolve } })));
            if (!ready) return;
            this.switchingAccount = true;
            try {
                const response = await fetch(`${config.base}/linked/${account.id}/switch`, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': config.csrf } });
                const result = await response.json(); if (!response.ok) throw new Error('The mailbox session expired. Authenticate it again in Settings.');
                navigationController?.abort(); listController?.abort(); readController?.abort(); window.location.assign(result.data.redirect);
            } catch (error) { notify('error', error.message); this.switchingAccount = false; }
        },
        async disconnectAccount(account) {
            if (account.active || !window.confirm(`Disconnect ${account.address} from this session?`)) return;
            try { const response = await fetch(`${config.base}/linked/${account.id}`, { method: 'DELETE', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': config.csrf } }); if (!response.ok) throw new Error('Could not disconnect this mailbox.'); await this.loadLinkedAccounts(); notify('success', 'Mailbox disconnected.'); }
            catch (error) { notify('error', error.message); }
        },
        async loadLabels() {
            if (!config.account) return;
            try { this.labels = (await this.api(`${config.base}/labels`)).data; }
            catch (error) { notify('error', error.message); }
        },
        async saveLabel() {
            if (this.savingLabel) return;
            this.savingLabel = true;
            try {
                const response = await fetch(`${config.base}/labels${this.labelId ? '/' + this.labelId : ''}`, { method: this.labelId ? 'PATCH' : 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf }, body: JSON.stringify({ title: this.labelTitle, color: this.labelColor }) });
                if (!response.ok) throw new Error('Could not save label. Use a unique name and valid color.');
                this.labelTitle = ''; this.labelId = null; await this.loadLabels(); notify('success', 'Label saved.');
            } catch (error) { notify('error', error.message); }
            finally { this.savingLabel = false; }
        },
        async deleteLabel(label) {
            if (this.savingLabel || !window.confirm(`Delete label "${label.title}"? Messages will remain in their folders.`)) return;
            this.savingLabel = true;
            try {
                const response = await fetch(`${config.base}/labels/${label.id}`, { method: 'DELETE', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf }, body: JSON.stringify({ confirmed: true }) });
                if (!response.ok) throw new Error('Could not delete label.');
                await this.loadLabels(); notify('success', 'Label deleted.');
                if (this.page === 'label:' + label.id) this.navigate('/mail/inbox');
            } catch (error) { notify('error', error.message); }
            finally { this.savingLabel = false; }
        },
        async applyLabel(label, apply = true) {
            const ids = this.selected.length ? [...this.selected] : this.activeMessage ? [this.activeMessage.id] : [];
            if (this.applyingLabel || !ids.length) return;
            this.applyingLabel = true;
            try {
                const response = await fetch(`${config.base}/labels/${label.id}/messages`, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf }, body: JSON.stringify({ messages: ids, apply }) });
                if (!response.ok) throw new Error('Could not update labels. Refresh the selected messages and try again.');
                this.labelPicker = false; notify('success', apply ? 'Label applied.' : 'Label removed.');
                if (this.page.startsWith('label:')) this.loadMessages(this.pageNumber);
            } catch (error) { notify('error', error.message); }
            finally { this.applyingLabel = false; }
        },
        async loadQuota() {
            if (!config.account || this.loadingQuota) return;
            this.loadingQuota = true; this.quotaError = '';
            try { this.quota = (await this.api(`${config.base}/quota`)).data; }
            catch { this.quota = null; this.quotaError = 'Cached storage usage could not be loaded.'; }
            finally { this.loadingQuota = false; }
        },
        storageSize(bytes) {
            if (!Number.isFinite(bytes)) return '';
            const units = ['B', 'KiB', 'MiB', 'GiB', 'TiB'];
            let index = 0;
            while (bytes >= 1024 && index < units.length - 1) { bytes /= 1024; index++; }
            return `${Number(bytes.toFixed(index ? 1 : 0))} ${units[index]}`;
        },
        get quotaLabel() {
            if (this.loadingQuota) return 'Loading storage usage…';
            return this.quota?.supported ? `${this.storageSize(this.quota.used_bytes)} / ${this.storageSize(this.quota.limit_bytes)}` : 'Quota unavailable';
        },
        get quotaPercent() { return this.quota?.supported ? Math.max(0, Math.min(100, Number(this.quota.percent) || 0)) : 0; },
        async manageFolder(action, folder = null) {
            if (this.folderAction) return;
            let name = action === 'create' ? this.newFolderName : null;
            if (action === 'rename') { name = window.prompt('New folder name', folder.name); if (!name) return; }
            if (action === 'delete' && !window.confirm(`Delete empty folder "${folder.path}"? This cannot be undone.`)) return;
            this.folderAction = { create: 'Creating folder…', rename: 'Renaming folder…', delete: 'Deleting folder…', subscribe: 'Subscribing to folder…', unsubscribe: 'Unsubscribing from folder…' }[action];
            try {
                const response = await fetch(`${config.base}/folder-actions`, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf }, body: JSON.stringify({ action, folder: folder?.id || null, parent: this.newFolderParent || null, name, ...(action === 'delete' ? { confirmed: true } : {}) }) });
                const result = await response.json();
                if (!response.ok) throw new Error(result.errors?.[0]?.message || 'Folder action could not be confirmed. Refresh before trying again.');
                this.newFolderName = ''; notify('success', 'Folder action completed.'); await this.loadFolders(); 
            } catch (error) { notify('error', error.message); }
            finally { this.folderAction = ''; }
        },
        async loadMoveRecovery() {
            if (!config.account || this.loadingRecovery) return;
            this.loadingRecovery = true;
            try { this.recoveryMoves = (await this.api(`${config.base}/move-recovery`)).data; }
            catch (error) { notify('error', error.message); }
            finally { this.loadingRecovery = false; }
        },
        async checkMove(operation, resolve = false) {
            if (this.checkingMove) return;
            this.checkingMove = operation.id;
            try {
                const response = await fetch(`${config.base}/move-recovery/${operation.id}`, {
                    method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf },
                    body: JSON.stringify({ resolve }),
                });
                const result = await response.json();
                if (!response.ok) throw new Error(result.errors?.[0]?.message || 'Could not check the move.');
                operation.review = result.data.state;
                if (resolve) {
                    notify('success', result.data.state === 'retry_available' ? 'The source message is available again. You can retry the move from its folder.' : 'Move acknowledged. Refresh the destination folder to see the message.');
                    await this.loadMoveRecovery();
                }
            } catch (error) { notify('error', error.message); }
            finally { this.checkingMove = null; }
        },
        async loadFolders() {
            if (!config.account || this.loadingFolders) return;
            this.loadingFolders = true;
            try {
                const result = await this.api(`${config.base}/folders`);
                this.folders = result.data;
                for (const role of Object.keys(this.folderMapping)) this.folderMapping[role] = this.folders.find(folder => folder.role === role)?.id || '';
            } catch (error) { notify('error', error.message); }
            finally { this.loadingFolders = false; }
        },
        async saveFolderMapping() {
            if (this.savingFolders) return;
            this.savingFolders = true;
            try {
                const response = await fetch(`${config.base}/folder-mapping`, {
                    method: 'PUT', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf },
                    body: JSON.stringify({ mapping: Object.fromEntries(Object.entries(this.folderMapping).map(([role, id]) => [role, id || null])) }),
                });
                const result = await response.json();
                if (!response.ok) throw new Error(result.errors?.[0]?.message || 'Could not save folder settings.');
                notify('success', 'Folder settings saved.');
                await this.loadFolders();
            } catch (error) { notify('error', error.message); }
            finally { this.savingFolders = false; }
        },
        async refreshUnread() {
            if (!config.account) return;
            try { const result = await this.api(`${config.base}/unread`); if (pendingReads.size) return; this.inboxUnread = Math.max(0, Number(result.data.unread) || 0); } catch {}
        },
        async api(url) {
            const response = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error([401, 419].includes(response.status) ? 'Your mailbox session expired. Sign in again.' : 'Could not load this mailbox item.');
            return response.json();
        },
        async loadMessages(page = 1) {
            if (['contacts', 'settings', 'drafts'].includes(this.page)) return;
            const supported = ['inbox', 'sent', 'archive', 'trash', 'spam', 'starred', 'important', 'clients', 'clients-aws', 'all-mail'];
            this.messages = []; this.total = 0; this.loadError = ''; this.notice = ''; this.hasMore = false;
            if (!supported.includes(this.page) && !this.page.startsWith('folder:') && !this.page.startsWith('label:')) { this.notice = 'This view is not connected to a server folder yet.'; this.loading = false; return; }
            if (!config.account) { this.loadError = 'Sign in again to connect this mailbox.'; this.loading = false; return; }
            listController?.abort(); listController = new AbortController();
            const current = ++listGeneration; const section = this.page;
            this.loading = true;
            try {
                const response = await fetch(`${config.base}/messages?section=${encodeURIComponent(section)}&page=${page}&q=${encodeURIComponent(this.searchTerm)}`, { credentials: 'same-origin', signal: listController.signal, headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error(response.status === 401 ? 'Your mailbox session expired. Sign in again.' : 'Messages could not be loaded from the server. Try Refresh.');
                const result = await response.json();
                if (current !== listGeneration || section !== this.page) return;
                if (!pendingReads.size && Number.isInteger(result.data.inbox_unread)) this.inboxUnread = Math.max(0, result.data.inbox_unread);
                this.messages = result.data.messages.map(message => {
                    if (pendingReads.has(message.id)) return { ...message, unread: false };
                    locallyRead.delete(message.id); return message;
                }); this.pageSize = result.data.page_size || 25; this.total = result.data.total; this.pageNumber = result.data.page; this.hasMore = result.data.has_more; this.notice = result.data.notice || ''; this.selected = [];
            } catch (error) { if (error.name !== 'AbortError' && current === listGeneration && section === this.page) { this.loadError = error.message; notify('error', error.message); } }
            finally { if (current === listGeneration) this.loading = false; }
        },
        async openMessage(message) {
            this.showDetails = false; this.showHtml = Boolean(this.preferences.html);
            if (message.delivery) { notify('info', 'Delivery state: ' + message.sender + '. Do not resend an uncertain delivery.'); return; }
            if (this.page === 'drafts') {
                try { const result = await this.api(`${config.base}/drafts/${message.id}`); window.dispatchEvent(new CustomEvent('open-composer', { detail: { draft: result.data } })); }
                catch (error) { notify('error', error.message); }
                return;
            }
            const readUpdate = message.unread ? this.markOpenedRead(message) : pendingReads.get(message.id);
            readController?.abort(); readController = new AbortController(); const current = ++readGeneration;
            this.reading = true; this.activeMessage = null;
            try {
                const response = await fetch(`${config.base}/messages/${message.id}`, { credentials: 'same-origin', signal: readController.signal, headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error('This message could not be loaded. Refresh the folder and try again.');
                const result = await response.json();
                if (current !== readGeneration) return;
                this.activeMessage = { ...result.data, unread: locallyRead.has(message.id) ? false : result.data.unread };
                this.reading = false;
                await readUpdate;
            } catch (error) { if (error.name !== 'AbortError') notify('error', error.message); }
            finally { if (current === readGeneration) this.reading = false; }
        },
        async moveMessages(action, ids = this.selected) {
            if (this.moving || !ids.length) return;
            const permanent = action === 'permanent-delete';
            if (permanent && (this.page !== 'trash' || !window.confirm(`Permanently delete ${ids.length} message${ids.length === 1 ? '' : 's'}? This cannot be undone.`))) return;
            const destination = action === 'delete' ? 'trash' : action === 'restore' ? 'inbox' : action;
            const originalPage = this.page;
            const movingIds = [...ids];
            this.moveAction = {
                archive: 'Archiving messages…',
                spam: 'Moving messages to Spam…',
                delete: 'Moving messages to Trash…',
                restore: 'Restoring messages to Inbox…',
                'permanent-delete': 'Permanently deleting messages…',
            }[action];
            this.moving = true;
            const succeeded = [];
            const failed = [];
            try {
                for (const id of movingIds) {
                    try {
                        const response = await fetch(`${config.base}/messages/${id}${permanent ? '' : '/move'}`, {
                            method: permanent ? 'DELETE' : 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf },
                            body: JSON.stringify(permanent ? { confirmed: true } : { destination }),
                        });
                        if (!response.ok) {
                            const result = await response.json();
                            throw new Error(result.errors?.[0]?.message || 'The action could not be confirmed. Refresh before trying again.');
                        }
                        succeeded.push(id);
                    } catch (error) { failed.push(error.message); }
                }
                if (this.page === originalPage) {
                    this.messages = this.messages.filter(message => !succeeded.includes(message.id));
                    this.selected = this.selected.filter(id => !succeeded.includes(id));
                    this.total = Math.max(0, this.total - succeeded.length);
                    if (succeeded.includes(this.activeMessage?.id)) { readGeneration++; readController?.abort(); this.activeMessage = null; this.reading = false; }
                }
                await this.refreshUnread();
                
                if (succeeded.length) notify('success', permanent ? `${succeeded.length} message${succeeded.length === 1 ? '' : 's'} permanently deleted.` : `${succeeded.length} message${succeeded.length === 1 ? '' : 's'} moved to ${destination === 'inbox' ? 'Inbox' : destination === 'spam' ? 'Spam' : destination === 'trash' ? 'Trash' : 'Archive'}.`);
                if (failed.length) notify('error', `${failed.length} message${failed.length === 1 ? '' : 's'} could not be updated. ${failed[0]}`);
            } finally { this.moving = false; this.moveAction = ''; }
        },
        async markSelectedRead() {
            if (this.markingRead) return;
            const unread = this.messages.filter(message => this.selected.includes(message.id) && message.unread && !message.delivery);
            if (!unread.length) { notify('info', 'No unread messages selected.'); return; }
            this.markingRead = true;
            try { await Promise.all(unread.map(message => this.markOpenedRead(message))); }
            finally { this.markingRead = false; }
        },
        markOpenedRead(message) {
            const id = message.id;
            if (pendingReads.has(id)) return pendingReads.get(id);
            if (locallyRead.has(id)) return Promise.resolve();
            const affectsInbox = ['inbox', 'starred', 'important'].includes(this.page) || this.folders.some(folder => this.page === 'folder:' + folder.id && folder.path.toLowerCase() === 'inbox');
            locallyRead.add(id); message.unread = false;
            if (this.activeMessage?.id === id) this.activeMessage.unread = false;
            if (affectsInbox) this.inboxUnread = Math.max(0, this.inboxUnread - 1);
            const operation = (async () => {
                try {
                    const response = await fetch(`${config.base}/messages/${id}/read`, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': config.csrf } });
                    if (!response.ok) throw new Error('Could not mark this message as read. Refresh and try again.');
                    const result = await response.json();
                    return result.data.inbox_unread;
                } catch (error) {
                    locallyRead.delete(id); message.unread = true;
                    const row = this.messages.find(row => row.id === id);
                    if (row) row.unread = true;
                    if (this.activeMessage?.id === id) this.activeMessage.unread = true;
                    if (affectsInbox) this.inboxUnread++;
                    notify('warning', error.message);
                    return null;
                }
            })();
            pendingReads.set(id, operation);
            const settled = operation.then(async count => {
                pendingReads.delete(id);
                if (!pendingReads.size && count !== null) {
                    this.inboxUnread = Math.max(0, Number(count) || 0);
                    await this.refreshUnread();
                }
            });
            pendingReads.set(id, settled);
            return settled;
        },
        mountSettings(element) { createIcons({ root: element, icons: { LoaderCircle }, attrs: { 'stroke-width': 1.75, 'aria-hidden': 'true' } }); },
        mountFolder(element) { createIcons({ root: element, icons: { Folder }, attrs: { 'stroke-width': 1.75, 'aria-hidden': 'true' } }); },
        mountStar(element) { createIcons({ root: element, icons: { Star, LoaderCircle }, attrs: { 'stroke-width': 1.75, 'aria-hidden': 'true' } }); },
        async toggleStar(message) {
            if (message.starring || message.delivery || this.page === 'drafts') return;
            const previous = !!message.starred;
            message.starred = !previous; message.starring = true;
            try {
                const response = await fetch(`${config.base}/messages/${message.id}/star`, { method: 'PATCH', credentials: 'same-origin', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf }, body: JSON.stringify({ starred: message.starred }) });
                if (!response.ok) throw new Error('Could not update the star. Please try again.');
                const result = await response.json();
                message.starred = result.data.starred;
                notify('success', message.starred ? 'Message starred.' : 'Star removed.');
                if (this.activeMessage?.id === message.id) this.activeMessage.starred = result.data.starred;
                if (this.page === 'starred' && !message.starred) {
                    this.messages = this.messages.filter(row => row.id !== message.id); this.total = Math.max(0, this.total - 1);
                    this.selected = this.selected.filter(id => id !== message.id);
                }
            } catch (error) { message.starred = previous; notify('error', error.message); }
            finally { message.starring = false; }
        },
        messageBodyHtml() { return quotedTextHtml(this.activeMessage?.body || ''); },
        composeFromMessage(mode) {
            if (!this.activeMessage) return;
            const message = this.activeMessage;
            const recipients = mode === 'reply-all' ? [...new Set([message.reply_to || message.address, ...(message.to || []), ...(message.cc || [])])].filter(address => address && address.toLowerCase() !== (config.address || '').toLowerCase()) : [message.reply_to || message.address];
            window.dispatchEvent(new CustomEvent('open-composer', { detail: { mode, reply_reference: message.id, to: mode === 'forward' ? '' : recipients.join(', '), subject: message.subject, quote: message.body || '' } }));
        },
        onPopState() { this.navigate(window.location.href, false); },
        selectAll(checked) {
            this.selected = checked ? this.messages.map(message => message.id) : [];
        },
        closeAccount() {
            this.accountOpen = false;
            this.$refs.accountTrigger.focus();
        },
        unavailable(action) {
            const label = pendingInboxActions[action];
            if (label) notify('info', `${label} is not connected yet. No mailbox changes were made.`);
        },
        handleClick(event) {
            if (event.target.closest('input, textarea, select, form')) return;
            const control = event.target.closest('[data-inbox-action]');
            if (!control || !this.$el.contains(control) || control.disabled) return;
            if (control.tagName === 'A' && (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button > 0)) return;
            event.preventDefault();
            const action = control.dataset.inboxAction;
            if (action === 'sidebar') {
                this.sidebarOpen = !this.sidebarOpen;
            } else if (action === 'account') {
                this.accountOpen = !this.accountOpen;
                if (this.accountOpen) this.$nextTick(() => this.$refs.accountMenu.querySelector('button')?.focus());
            } else if (action === 'compose') {
                window.dispatchEvent(new CustomEvent('open-composer', { detail: { mode: 'compose' } }));
            } else if (['reply', 'reply-all', 'forward'].includes(action)) {
                this.composeFromMessage(action);
            } else if (action === 'refresh') {
                
                if (this.page !== 'inbox') this.refreshUnread();
                if (['drafts', 'outbox', 'scheduled', 'snoozed'].includes(this.page)) this.navigate(window.location.href, false); else this.loadMessages(this.pageNumber);
            } else if (['home', 'folder', 'label', 'contacts', 'settings'].includes(action)) {
                const target = control.getAttribute('href') || '/mail/settings';
                this.navigate(target);
            } else {
                this.unavailable(action);
            }
        },
        handleKey(event) {
            if (event.defaultPrevented || event.target.closest('input, textarea, select, form')) return;
            if (this.preferences.keyboard && !event.ctrlKey && !event.metaKey && !event.altKey && !event.target.closest('[contenteditable="true"]')) {
                if (event.key === 'c') { event.preventDefault(); window.dispatchEvent(new CustomEvent('open-composer', { detail: { mode: 'compose' } })); return; }
                if (event.key === '/') { event.preventDefault(); this.$refs.search?.focus(); return; }
                if (['j', 'k'].includes(event.key) && this.messages.length) { event.preventDefault(); const index = this.messages.findIndex(message => message.id === this.activeMessage?.id); this.openMessage(this.messages[Math.max(0, Math.min(this.messages.length - 1, index + (event.key === 'j' ? 1 : -1)))]); return; }
                if (event.key === 'r' && this.activeMessage) { event.preventDefault(); this.composeFromMessage('reply'); return; }
            }
            if (!['Enter', ' '].includes(event.key)) return;
            const control = event.target.closest('[data-inbox-action]');
            if (control?.getAttribute('role') === 'button') this.handleClick(event);
        },
    };
}
