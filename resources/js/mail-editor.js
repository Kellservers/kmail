import StarterKit from '@tiptap/starter-kit';
import { TextStyle, Color } from '@tiptap/extension-text-style';
import TextAlign from '@tiptap/extension-text-align';
import { MailImage } from './mail-image.js';
import { notify } from './notifications.js';

export function mailEditorExtensions(options = {}) {
    return [StarterKit.configure({ link: { openOnClick: false, protocols: ['https', 'http', 'mailto'] } }), TextStyle, Color, TextAlign.configure({ types: ['paragraph', 'heading'] }), ...(options.inlineImages ? [MailImage] : [])];
}

export function editorControls(getEditor) {
    return {
        format(command) {
            const editor = getEditor();
            if (!editor) return;
            const commands = { undo: 'undo', redo: 'redo', bold: 'toggleBold', italic: 'toggleItalic', underline: 'toggleUnderline', strike: 'toggleStrike', bulletList: 'toggleBulletList', orderedList: 'toggleOrderedList' };
            if (commands[command]) editor.chain().focus()[commands[command]]().run();
            else if (command === 'align') editor.chain().focus().setTextAlign(editor.isActive({ textAlign: 'center' }) ? 'left' : 'center').run();
        },
        active(name) { void this.formatVersion; return getEditor()?.isActive(name) || false; },
        setColor(color) { getEditor()?.chain().focus().setColor(color).run(); },
        applyLink() {
            const url = this.linkUrl.trim();
            if (url && !/^(https?:\/\/|mailto:)/i.test(url)) { notify('warning', 'Use an https://, http://, or mailto: link.'); return; }
            if (url) getEditor()?.chain().focus().extendMarkRange('link').setLink({ href: url }).run();
            else getEditor()?.chain().focus().unsetLink().run();
            this.linkOpen = false; this.linkUrl = '';
        },
    };
}
