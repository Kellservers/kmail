const escapeText = value => value.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;').replaceAll("'", '&#39;');

// Build markup only from escaped plain text; never render the original email as HTML.
export function quotedTextHtml(text = '') {
    const lines = String(text).replace(/\r\n?/g, '\n').split('\n');
    let depth = 0;
    let pending = [];
    let html = '';
    const flush = () => {
        if (pending.length) { html += `<p>${pending.map(escapeText).join('\n')}</p>`; pending = []; }
    };
    for (const line of lines) {
        const match = line.match(/^([\t ]*(?:>[\t ]*)+)(.*)$/);
        const nextDepth = match ? Math.min(32, match[1].match(/>/g).length) : 0;
        if (nextDepth !== depth) {
            flush();
            while (depth > nextDepth) { html += '</blockquote>'; depth--; }
            while (depth < nextDepth) { html += '<blockquote>'; depth++; }
        }
        pending.push(match ? match[2] : line);
    }
    flush();
    while (depth > 0) { html += '</blockquote>'; depth--; }
    return html;
}

export function replyContent(quote) {
    const normalized = String(quote).replace(/\r\n?/g, '\n');
    return {
        html: `<p></p><blockquote>${quotedTextHtml(normalized)}</blockquote>`,
        text: '\n\n' + normalized.split('\n').map(line => `> ${line}`).join('\n'),
    };
}

export function documentPlainText(node) {
    if (node.type === 'text') return node.text || '';
    if (node.type === 'hardBreak') return '\n';
    const children = node.content || [];
    const inline = ['paragraph', 'heading'].includes(node.type);
    const text = children.map(documentPlainText).join(inline ? '' : '\n\n');
    return node.type === 'blockquote' ? text.split('\n').map(line => `> ${line}`).join('\n') : text;
}
