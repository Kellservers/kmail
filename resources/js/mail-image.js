import { Node } from '@tiptap/core';

export const MailImage = Node.create({
    name: 'mailImage', group: 'block', atom: true, draggable: true,
    addAttributes() { return { src: { default: null }, alt: { default: '' }, preview: { default: null, rendered: false } }; },
    parseHTML() { return [{ tag: 'img[src^="cid:kmail-"]' }]; },
    renderHTML({ HTMLAttributes }) { return ['img', HTMLAttributes]; },
    addNodeView() {
        return ({ node }) => {
            const image = document.createElement('img');
            const render = current => { image.alt = current.attrs.alt || 'Inline image'; image.style.maxWidth = '100%'; image.style.height = 'auto'; const preview = current.attrs.preview; try { if (preview && new URL(preview, window.location.origin).origin === window.location.origin) image.src = preview; else image.removeAttribute('src'); } catch { image.removeAttribute('src'); } };
            render(node);
            return { dom: image, update(current) { if (current.type.name !== 'mailImage') return false; render(current); return true; } };
        };
    },
});
