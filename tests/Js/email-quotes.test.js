import test from 'node:test';
import assert from 'node:assert/strict';
import { quotedTextHtml, replyContent, documentPlainText } from '../../resources/js/email-quotes.js';

test('quote prefixes become grouped blockquotes and preserve line breaks', () => {
    assert.equal(quotedTextHtml('New reply\n\n> Original line\n> Another line\n>\n> Last line'), '<p>New reply\n</p><blockquote><p>Original line\nAnother line\n\nLast line</p></blockquote>');
});

test('nested quotes remain nested and normal greater-than text remains text', () => {
    assert.equal(quotedTextHtml('> Outer\n>> Inner\n> Back\nValue > 3'), '<blockquote><p>Outer</p><blockquote><p>Inner</p></blockquote><p>Back</p></blockquote><p>Value &gt; 3</p>');
});

test('untrusted markup is escaped in plain and quoted lines', () => {
    const html = quotedTextHtml('<script>alert(1)</script>\n> <img src=x onerror=alert(1)>');
    assert.equal(html.includes('<script>'), false);
    assert.equal(html.includes('<img'), false);
    assert.ok(html.includes('&lt;img'));
});

test('reply begins with an empty paragraph above the original conversation', () => {
    const reply = replyContent('Latest message\n> Earlier message');
    assert.equal(reply.html, '<p></p><blockquote><p>Latest message</p><blockquote><p>Earlier message</p></blockquote></blockquote>');
    assert.equal(reply.text, '\n\n> Latest message\n> > Earlier message');
});

test('outgoing plain text preserves quote depth below the reply text', () => {
    const doc = { type: 'doc', content: [{ type: 'paragraph', content: [{ type: 'text', text: 'My reply' }] }, { type: 'blockquote', content: [{ type: 'paragraph', content: [{ type: 'text', text: 'Original' }] }, { type: 'blockquote', content: [{ type: 'paragraph', content: [{ type: 'text', text: 'Earlier' }] }] }] }] };
    assert.equal(documentPlainText(doc), 'My reply\n\n> Original\n> \n> > Earlier');
});
