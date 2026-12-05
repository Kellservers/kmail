import { Editor } from '@tiptap/core';
import { mailEditorExtensions, editorControls } from './mail-editor.js';
import { notify } from './notifications.js';
import { replyContent, documentPlainText } from './email-quotes.js';

export function composerSize(bytes) {
    return bytes < 1024 ? `${bytes} B` : bytes < 1048576 ? `${(bytes / 1024).toFixed(1)} KB` : `${(bytes / 1048576).toFixed(1)} MB`;
}

export function mailComposer(config, dependencies = {}) {
    let editor;
    let recipientController;
    let saveTimer;
    let pendingSave;
    const remoteKeys = new Map();
    let version = 0;
    let sendingKey;
    let sendingRequest = false;
    const makeEditor = dependencies.makeEditor || (options => new Editor(options));
    const requests = new Map();
    return {
        references: [],
        identities: [], identityId: '',
        templates: [], selectedTemplate: '',
        recipientSuggestions: [],
        signatureText: config.signature || '', signatureHtml: config.signatureHtml || '',
        open: false, fullscreen: false, minimized: false, showCc: false, showBcc: false,
        to: '', cc: '', bcc: '', subject: '', html: '', text: '', draftId: null, revision: 0,
        status: 'Draft not saved', saving: false, dirty: false, conflict: false, sending: false, attachments: [], uploading: false,
        syncingRemote: false, remoteConflict: false,
        discarding: false, plainTextMode: false,
        scheduling: false, scheduledAt: '',
        mode: 'compose', replyReference: null, linkOpen: false, linkUrl: '', previousFocus: null, formatVersion: 0,
        init() {
            this.$nextTick(() => {
                const mount = this.$refs.editor.querySelector('[data-editor-mount]');
                editor = makeEditor({ element: mount, editable: true,
                    extensions: mailEditorExtensions({ inlineImages: true }),
                    content: '<p></p>',
                    editorProps: { transformPastedHTML: html => this.plainTextMode ? html.replace(/<[^>]*>/g, '') : html, attributes: { class: 'km-mail-editor', tabindex: '0', role: 'textbox', 'aria-label': 'Message body', 'aria-multiline': 'true' } },
                    onUpdate: ({ editor: current }) => { this.html = current.getHTML(); this.text = current.getJSON ? documentPlainText(current.getJSON()) : current.getText(); this.changed(); },
                    onSelectionUpdate: () => { this.formatVersion++; },
                    onTransaction: () => { this.formatVersion++; },
                });
            });
        },
        destroy() { recipientController?.abort(); clearTimeout(saveTimer); requests.forEach(request => request.abort()); editor?.destroy(); },
        async openComposer(detail = {}) {
            if (detail.draft) {
                if (detail.draft.id === this.draftId) { this.open = true; this.minimized = false; this.$nextTick(() => editor?.commands.focus('end')); return; }
                if (this.uploading || this.sending) { notify('warning', 'Wait for the current operation before opening a draft.'); return; }
                if (detail.draft.id !== this.draftId && this.dirty && !await this.save()) return;
                clearTimeout(saveTimer);
                const draft = detail.draft; const content = draft.content || {};
                this.draftId = draft.id; this.revision = draft.revision; this.references = content.references || []; this.identityId = content.identity_id || ''; this.loadIdentities(); this.plainTextMode = Boolean(content.plain_text); this.mode = content.mode || 'compose'; this.replyReference = content.reply_reference || null;
                this.to = content.to || ''; this.cc = content.cc || ''; this.bcc = content.bcc || ''; this.subject = content.subject || '';
                this.html = content.html || ''; this.text = content.text || '';
                editor?.commands.setContent(this.html || '<p></p>', { emitUpdate: false });
                this.attachments = (draft.attachments || []).map(file => ({ ...file, clientId: file.id, state: 'uploaded', progress: 100 }));
                if (!dependencies.makeEditor) this.hydrateInlineImages();
                this.dirty = false; this.conflict = false; this.status = 'Draft saved'; this.showCc = !!this.cc; this.showBcc = !!this.bcc; sendingKey = undefined;
            }
            this.previousFocus = document.activeElement;
            if (!this.draftId && !this.dirty && !this.to && !this.subject) {
                this.references = detail.references || []; this.mode = detail.mode || 'compose'; this.replyReference = detail.reply_reference || null;
                if (['reply', 'reply-all'].includes(detail.mode)) {
                    this.to = detail.to || '';
                    this.subject = detail.subject ? `Re: ${detail.subject.replace(/^Re:\s*/i, '')}` : '';
                } else if (detail.mode === 'forward') {
                    this.subject = detail.subject ? `Fwd: ${detail.subject.replace(/^Fwd:\s*/i, '')}` : '';
                }
            }
            const insertSignature = !detail.draft && !this.text && !this.html && !this.draftId && this.signatureText;
            if (detail.quote && !this.text && !detail.draft) {
                const content = replyContent(detail.quote);
                this.text = content.text; this.html = content.html;
                editor?.commands.setContent(this.html, { emitUpdate: false }); this.changed();
            }
            if (insertSignature) {
                const escaped = this.signatureText.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;').replaceAll("'", '&#39;').replaceAll('\n', '<br>');
                const signature = this.signatureHtml ? '<p>-- </p>' + this.signatureHtml : `<p>-- <br>${escaped}</p>`;
                this.html = this.html ? this.html.replace('<p></p>', '<p></p>' + signature) : '<p></p>' + signature;
                this.text = '\n\n-- \n' + this.signatureText + (this.text || '');
                editor?.commands.setContent(this.html, { emitUpdate: false });
                this.changed();
            }
            this.open = true; this.minimized = false;
            this.$nextTick(() => { if (detail.mode === 'compose') this.$refs.to.focus(); else editor?.commands.focus(detail.draft ? 'end' : 'start'); });
        },
        async lookupRecipients(value) {
            if (!config.contactsUrl) return;
            recipientController?.abort(); recipientController = new AbortController();
            const parts = value.split(','); const term = parts.pop().trim();
            if (!term) { this.recipientSuggestions = []; return; }
            try {
                const response = await fetch(`${config.contactsUrl}?q=${encodeURIComponent(term)}`, { signal: recipientController.signal, headers: { Accept: 'application/json' } });
                if (!response.ok) return;
                const result = await response.json(); const prefix = parts.length ? parts.join(',') + ', ' : '';
                this.recipientSuggestions = result.data.flatMap(contact => contact.emails.map(email => ({ value: prefix + email, name: contact.name })));
            } catch (error) { if (error.name !== 'AbortError') this.recipientSuggestions = []; }
        },
        async prepareAccountSwitch(done) {
            if (this.uploading || this.sending || this.syncingRemote) { notify('warning', 'Wait for sending, syncing and uploads to finish before switching mailboxes.'); done(false); return; }
            done(!this.dirty || await this.save());
        },
        async loadIdentities() { if (!config.identitiesUrl) return; try { const response = await fetch(config.identitiesUrl, { headers: { Accept: 'application/json' } }); if (response.ok) this.identities = (await response.json()).data; } catch {} },
        insertIdentitySignature() { const identity = this.identities.find(item => item.id === this.identityId); if (!identity) return; const content = this.plainTextMode ? '<p>' + identity.signature_text.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('\n', '<br>') + '</p>' : identity.signature_html; if (content) editor?.chain().focus().insertContent(content).run(); },
        async loadTemplates() { if (!config.templatesUrl) return; try { const response = await fetch(config.templatesUrl, { headers: { Accept: 'application/json' } }); if (response.ok) this.templates = (await response.json()).data; } catch {} },
        async insertTemplate() {
            if (!this.selectedTemplate || this.sending) return;
            try { const response = await fetch(`${config.templatesUrl}/${this.selectedTemplate}`, { headers: { Accept: 'application/json' } }); if (!response.ok) throw new Error('Could not load this template.'); const template = (await response.json()).data; const content = this.plainTextMode ? '<p>' + template.text.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('\n', '<br>') + '</p>' : template.html; editor?.chain().focus().insertContent(content).run(); this.selectedTemplate = ''; }
            catch (error) { notify('error', error.message); }
        },
        hydrateInlineImages() {
            if (!editor || !this.draftId) return;
            const transaction = editor.state.tr;
            editor.state.doc.descendants((node, position) => {
                if (node.type.name !== 'mailImage') return;
                const id = String(node.attrs.src || '').replace('cid:kmail-', '').replace('@kmail.local', '');
                if (this.attachments.some(file => file.id === id)) transaction.setNodeMarkup(position, undefined, { ...node.attrs, preview: `${config.base}/${this.draftId}/attachments/${id}/preview` });
            });
            editor.view.dispatch(transaction);
        },
        async insertInlineImage(file) {
            if (!file || this.sending || this.uploading) return;
            if (!['image/png', 'image/jpeg', 'image/gif', 'image/webp'].includes(file.type)) { notify('warning', 'Choose a PNG, JPEG, GIF or WebP image.'); return; }
            const previous = new Set(this.attachments.map(item => item.id));
            await this.addFiles([file]);
            const attachment = this.attachments.filter(item => item.state === 'uploaded' && item.filename === file.name && !previous.has(item.id)).at(-1);
            if (!attachment || !['image/png', 'image/jpeg', 'image/gif', 'image/webp'].includes(attachment.mime_type)) return;
            editor?.chain().focus().insertContent({ type: 'mailImage', attrs: { src: 'cid:kmail-' + attachment.id + '@kmail.local', alt: attachment.filename, preview: `${config.base}/${this.draftId}/attachments/${attachment.id}/preview` } }).run();
        },
        focusEditor() { if (editor && !editor.isFocused) editor.commands.focus(); },
        toggleFullscreen() { this.fullscreen = !this.fullscreen; this.minimized = false; this.$nextTick(() => editor?.commands.focus()); },
        minimize() { this.minimized = !this.minimized; this.fullscreen = false; },
        async close() {
            if (this.uploading || this.sending) { notify('warning', 'Wait for uploads to finish before closing.'); return; }
            if (this.dirty && !await this.save()) return;
            this.open = false; this.previousFocus?.focus();
        },
        changed() {
            version++; this.dirty = true; this.status = 'Draft not saved';
            clearTimeout(saveTimer);
            saveTimer = setTimeout(() => { if (!this.linkOpen) this.save(); }, 1000);
        },
        async request(url, method, payload) {
            const response = await fetch(url, { method, credentials: 'same-origin', headers: {
                Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf,
            }, body: JSON.stringify(payload) });
            const result = response.headers.get('content-type')?.includes('application/json') ? await response.json() : {};
            const draftConflict = response.status === 409 && method === 'PATCH' && url === `${config.base}/${this.draftId}`;
            if (draftConflict) this.conflict = true;
            if (!response.ok) throw new Error(draftConflict ? 'This draft changed elsewhere. Keep this window open and copy your changes before reloading.'
                : [401, 419].includes(response.status) ? 'Your session expired. Keep this draft open and sign in again.'
                    : Object.values(result.errors || {}).flat().map(error => typeof error === 'string' ? error : error.message).filter(Boolean).join('\n') || 'The request failed. Your draft remains in this editor.');
            return result;
        },
        async save() {
            clearTimeout(saveTimer);
            if (this.conflict) { notify('warning', 'Resolve this draft conflict before saving. Your text remains in the editor.'); return false; }
            if (pendingSave) {
                const succeeded = await pendingSave;
                return succeeded && this.dirty ? this.save() : succeeded;
            }
            if (!config.account) { notify('error', 'No connected mailbox is available. Sign in again.'); return false; }
            if (!this.dirty && this.draftId) return true;
            const snapshot = version;
            const payload = { references: this.references, identity_id: this.identityId || null, plain_text: this.plainTextMode, mode: this.mode, reply_reference: this.replyReference, to: this.to, cc: this.cc, bcc: this.bcc, subject: this.subject, html: this.html, text: this.text, revision: this.revision };
            this.saving = true; this.status = 'Saving…';
            pendingSave = (async () => {
                try {
                    const result = await this.request(this.draftId ? `${config.base}/${this.draftId}` : config.base, this.draftId ? 'PATCH' : 'POST', payload);
                    this.draftId = result.data.id; this.revision = result.data.revision;
                    this.dirty = version !== snapshot;
                    this.status = this.dirty ? 'Draft not saved' : 'Draft saved';
                    return true;
                } catch (error) { this.status = 'Draft not saved'; notify('error', error.message); return false; }
                finally { this.saving = false; }
            })();
            const success = await pendingSave;
            pendingSave = null;
            if (success && this.dirty) return this.save();
            return success;
        },
        ...editorControls(() => editor),
        async addFiles(files) {
            if (this.uploading || this.sending) return;
            const list = [...files];
            if (!list.length) return;
            const total = this.attachments.reduce((sum, attachment) => sum + attachment.size, 0) + list.reduce((sum, file) => sum + file.size, 0);
            if (total > config.maxBytes || this.attachments.length + list.length > 20) { notify('error', 'These attachments exceed the draft attachment limit.'); return; }
            this.uploading = true;
            try {
                if (!await this.save()) return;
                for (const file of list) await this.upload(file);
            } finally { this.uploading = false; if (this.$refs.files) this.$refs.files.value = ''; }
        },
        upload(file) {
            const id = crypto.randomUUID();
            this.attachments.push({ id, clientId: id, filename: file.name, size: file.size, progress: 0, state: 'uploading' });
            return new Promise(resolve => {
                const xhr = new XMLHttpRequest(); requests.set(id, xhr);
                const find = () => this.attachments.find(item => item.id === id);
                const finish = () => { requests.delete(id); resolve(); };
                xhr.open('POST', `${config.base}/${this.draftId}/attachments`);
                xhr.setRequestHeader('Accept', 'application/json'); xhr.setRequestHeader('X-CSRF-TOKEN', config.csrf);
                xhr.upload.onprogress = event => { if (event.lengthComputable && find()) find().progress = Math.min(99, Math.round(event.loaded / event.total * 100)); };
                xhr.onload = () => {
                    let result = {}; try { result = JSON.parse(xhr.responseText); } catch {}
                    const item = find();
                    if (xhr.status >= 200 && xhr.status < 300 && result.data && item) Object.assign(item, result.data, { state: 'uploaded', progress: 100 });
                    else { if (item) item.state = 'failed'; notify('error', 'Attachment upload failed. Remove the failed item and choose the file again.'); }
                    finish();
                };
                xhr.onerror = () => { if (find()) find().state = 'failed'; notify('error', 'Attachment upload failed. Check your connection.'); finish(); };
                xhr.onabort = () => { if (find()) find().state = 'failed'; notify('warning', 'Upload interrupted.'); finish(); };
                const body = new FormData(); body.append('file', file); xhr.send(body);
            });
        },
        async removeAttachment(item) {
            if (this.sending || this.discarding || this.syncingRemote) return;
            if (item.state === 'uploading' || item.state === 'removing') return;
            if (item.state === 'uploaded') {
                item.state = 'removing';
                try { await this.request(`${config.base}/${this.draftId}/attachments/${item.id}`, 'DELETE'); }
                catch (error) { item.state = 'uploaded'; notify('error', error.message); return; }
            }
            this.attachments = this.attachments.filter(attachment => attachment.id !== item.id);
                if (editor?.state) {
                    const positions = []; editor.state.doc.descendants((node, position) => { if (node.type.name === 'mailImage' && node.attrs.src === 'cid:kmail-' + item.id + '@kmail.local') positions.push([position, node.nodeSize]); });
                    const transaction = editor.state.tr; for (const [position, size] of positions.reverse()) transaction.delete(position, position + size); if (positions.length) editor.view.dispatch(transaction);
                }
        },
        async syncRemote(newCopy = false) {
            if (this.syncingRemote || this.sending || this.uploading || this.discarding) return;
            if (newCopy && !window.confirm('Save a new server draft and leave existing server copies untouched? Review the old copies to avoid duplicate drafts.')) return;
            this.syncingRemote = true;
            try {
                if (!await this.save()) return;
                const fingerprint = `${this.draftId}:${this.revision}:${this.attachments.map(item => item.id).sort().join(',')}:${newCopy}`;
                if (!remoteKeys.has(fingerprint)) remoteKeys.set(fingerprint, crypto.randomUUID());
                const response = await fetch(`${config.base}/${this.draftId}/sync`, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf }, body: JSON.stringify({ revision: this.revision, idempotency_key: remoteKeys.get(fingerprint), new_copy: newCopy, ...(newCopy ? { confirmed: true } : {}) }) });
                const result = await response.json();
                if (!response.ok) { this.remoteConflict = response.status === 409; throw new Error(result.errors?.[0]?.message || 'Server sync could not be confirmed. Your local draft remains saved.'); }
                this.remoteConflict = false;
                this.status = result.data.revision === this.revision ? 'Server draft synced' : 'Server copy saved; newer edits remain local';
                notify(result.data.state === 'cleanup_pending' ? 'warning' : 'success', result.data.state === 'cleanup_pending' ? 'New server draft saved. The previous copy needs manual cleanup; do not resubmit it.' : 'Draft synced to the server.');
            } catch (error) { notify('error', error.message); } finally { this.syncingRemote = false; }
        },
        async discardDraft() {
            if (this.sending || this.uploading || this.syncingRemote || this.discarding || !window.confirm('Discard this draft and its attachments?')) return;
            this.discarding = true; editor?.setEditable(false, false); clearTimeout(saveTimer);
            try {
                if (this.draftId || this.dirty) {
                    if (!await this.save()) return;
                    await this.request(`${config.base}/${this.draftId}`, 'DELETE', { revision: this.revision, confirmed: true });
                }
                this.resetComposer(); notify('success', 'Draft discarded.'); window.dispatchEvent(new CustomEvent('mail-sent'));
            } catch (error) { notify('error', error.message); } finally { this.discarding = false; editor?.setEditable(true, false); }
        },
        togglePlainText() {
            if (!this.plainTextMode && this.html && !window.confirm('Switch to plain text and remove formatting?')) return;
            this.plainTextMode = !this.plainTextMode;
            if (this.plainTextMode) {
                const escaped = this.text.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('\n', '<br>');
                this.html = `<p>${escaped}</p>`; editor?.commands.setContent(this.html, { emitUpdate: false }); this.changed();
            }
        },
        resetComposer() {
            clearTimeout(saveTimer);
            this.remoteConflict = false; this.selectedTemplate = ''; this.open = false; this.mode = 'compose'; this.replyReference = null; this.draftId = null; this.revision = 0; this.to = ''; this.cc = ''; this.bcc = ''; this.subject = ''; this.html = ''; this.text = ''; this.attachments = []; this.scheduling = false; this.scheduledAt = ''; this.plainTextMode = false; this.identityId = ''; this.references = [];
            editor?.commands.setContent('<p></p>', { emitUpdate: false }); this.dirty = false; this.status = 'Draft not saved'; sendingKey = undefined;
        },
        async queueDraft(undo = false) {
            if (this.sending || this.uploading) return;
            const date = undo ? new Date(Date.now() + 10000) : new Date(this.scheduledAt);
            if (!Number.isFinite(date.getTime()) || date.getTime() <= Date.now()) { notify('warning', 'Choose a future send date and time.'); return; }
            this.sending = true; editor?.setEditable(false, false);
            try {
                if (!await this.save()) return;
                sendingKey ||= crypto.randomUUID();
                const response = await fetch(`${config.base}/${this.draftId}/schedule`, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf }, body: JSON.stringify({ revision: this.revision, idempotency_key: sendingKey, send_at: date.toISOString(), undo }) });
                const result = await response.json(); if (!response.ok) throw new Error(result.errors?.[0]?.message || 'Could not schedule mail. Enable background access in Settings and check background processing.');
                const id = result.data.id; this.resetComposer();
                notify('success', 'Message queued. It has not been sent yet.');
                window.dispatchEvent(new CustomEvent('mail-queued', { detail: { id, undo } })); window.dispatchEvent(new CustomEvent('mail-sent'));
            } catch (error) { notify('error', error.message); }
            finally { this.sending = false; editor?.setEditable(true, false); }
        },
        async send() {
            if (sendingRequest || this.sending || this.uploading) return;
            sendingRequest = true; this.sending = true; editor?.setEditable(false, false);
            try {
                if (!await this.save()) return;
                sendingKey ||= crypto.randomUUID();
                const response = await fetch(`${config.base}/${this.draftId}/send`, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf }, body: JSON.stringify({ idempotency_key: sendingKey, revision: this.revision }) });
                const result = await response.json();
                if (!response.ok) {
                    if (result.data?.state === 'failed') sendingKey = undefined;
                    const details = Object.values(result.errors || {}).flat().map(error => typeof error === 'string' ? error : error.message).filter(Boolean).join(' ');
                    notify('error', result.message || details || 'Sending failed. Your draft has been preserved.'); return;
                }
                notify(result.data.state === 'sent_copy_pending' ? 'warning' : 'success', result.message);
                this.resetComposer();
                window.dispatchEvent(new CustomEvent('mail-sent'));
            } catch { notify('error', 'Delivery could not be confirmed. Keep this draft and check Sent before retrying.'); }
            finally { sendingRequest = false; this.sending = false; editor?.setEditable(true, false); }
        },
        size: composerSize,
        unavailable(feature) { notify('info', `${feature} is not connected yet. Your draft has not been sent.`); },
    };
}
