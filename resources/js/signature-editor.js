import { Editor } from '@tiptap/core';
import { mailEditorExtensions, editorControls } from './mail-editor.js';
import { documentPlainText } from './email-quotes.js';
import { notify } from './notifications.js';
import { createIcons, Undo2, Redo2, Bold, Italic, Underline, Strikethrough, List, ListOrdered, AlignLeft, Palette, Link, X, LoaderCircle } from 'lucide';

export function signatureEditor(config, dependencies = {}) {
    let editor;
    const makeEditor = dependencies.makeEditor || (options => new Editor(options));
    return {
        title: config.title || '', sentFromName: config.sentFromName || '',
        text: config.text || '', html: config.html || '', saving: false, linkOpen: false, linkUrl: '', formatVersion: 0,
        init() {
            this.$nextTick(() => {
                const plain = this.text.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('\n', '<br>');
                editor = makeEditor({
                    element: this.$refs.editor.querySelector('[data-editor-mount]'), extensions: mailEditorExtensions(),
                    content: this.html || (plain ? `<p>${plain}</p>` : '<p></p>'),
                    editorProps: { attributes: { class: 'km-mail-editor', tabindex: '0', role: 'textbox', 'aria-label': 'Email signature', 'aria-multiline': 'true' } },
                    onUpdate: ({ editor: current }) => { this.html = current.getHTML(); this.text = documentPlainText(current.getJSON()); },
                    onSelectionUpdate: () => { this.formatVersion++; }, onTransaction: () => { this.formatVersion++; },
                });
                if (!dependencies.makeEditor) createIcons({ root: this.$el, icons: { Undo2, Redo2, Bold, Italic, Underline, Strikethrough, List, ListOrdered, AlignLeft, Palette, Link, X, LoaderCircle }, attrs: { 'stroke-width': 1.75, 'aria-hidden': 'true' } });
            });
        },
        destroy() { editor?.destroy(); },
        focusEditor() { editor?.commands.focus(); },
        ...editorControls(() => editor),
        async saveSignature() {
            if (this.saving) return;
            this.saving = true; editor?.setEditable(false, false);
            try {
                const payload = { ...(Object.hasOwn(config, 'sentFromName') ? { sent_from_name: this.sentFromName } : {}), ...(config.identityId ? { identity_id: config.identityId } : {}), ...(config.kind === 'template' ? { title: this.title } : {}), text: this.text, html: editor?.getHTML() || this.html };
                if (payload.text.length > 10000 || payload.html.length > 50000) throw new Error('Your signature is too long. Shorten it before saving.');
                const response = await fetch(config.url, { method: config.kind === 'template' ? (config.id ? 'PATCH' : 'POST') : 'PUT', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf }, body: JSON.stringify(payload) });
                const result = await response.json();
                if (!response.ok) throw new Error(result.errors?.[0]?.message || 'Could not save signature.');
                this.text = result.data.text; this.html = result.data.html;
                if (Object.hasOwn(result.data, 'sent_from_name')) this.sentFromName = result.data.sent_from_name;
                editor?.commands.setContent(this.html || '<p></p>', { emitUpdate: false });
                window.dispatchEvent(new CustomEvent(config.kind === 'template' ? 'template-saved' : 'signature-saved', { detail: result.data }));
                notify('success', config.kind === 'template' ? 'Template saved.' : 'Signature saved.');
            } catch (error) { notify('error', error.message); }
            finally { this.saving = false; editor?.setEditable(true, false); }
        },
    };
}
