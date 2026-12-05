import test from 'node:test';
import assert from 'node:assert/strict';
import { signatureEditor } from '../../resources/js/signature-editor.js';

function fixture(t) {
    let options;
    let loaded;
    let editable = true;
    let destroyed = false;
    const editor = { getHTML: () => '<p><strong>Regards</strong></p>', commands: { setContent(html) { loaded = html; }, focus() {} }, setEditable(value) { editable = value; }, destroy() { destroyed = true; } };
    const state = signatureEditor({ url: '/mail/accounts/a/signature', csrf: 'token', sentFromName: 'Customer support', text: 'Old signature' }, { makeEditor: config => { options = config; return editor; } });
    state.$nextTick = callback => callback();
    state.$refs = { editor: { querySelector: () => ({}) } };
    state.init();
    t.after(() => state.destroy());
    return { state, options, editable: () => editable, loaded: () => loaded, destroyed: () => destroyed };
}

test('signature editor updates rich and plain content and saves sanitized server output through AJAX', async t => {
    const { state, options, loaded, editable } = fixture(t);
    const previousWindow = globalThis.window;
    const events = [];
    globalThis.window = { dispatchEvent: event => events.push(event) };
    t.after(() => { globalThis.window = previousWindow; });
    options.onUpdate({ editor: { getHTML: () => '<p><strong>Regards</strong></p>', getJSON: () => ({ type: 'doc', content: [{ type: 'paragraph', content: [{ type: 'text', text: 'Regards' }] }] }) } });
    assert.equal(state.text, 'Regards');
    t.mock.method(globalThis, 'fetch', async (url, request) => {
        assert.equal(url, '/mail/accounts/a/signature');
        assert.equal(request.method, 'PUT');
        assert.equal(request.headers['X-CSRF-TOKEN'], 'token');
        assert.equal(JSON.parse(request.body).sent_from_name, 'Customer support');
        assert.equal(JSON.parse(request.body).html, '<p><strong>Regards</strong></p>');
        assert.equal(editable(), false);
        return { ok: true, json: async () => ({ data: { text: 'Regards', html: '<p><strong>Regards</strong></p>' } }) };
    });
    await state.saveSignature();
    assert.equal(loaded(), '<p><strong>Regards</strong></p>');
    assert.equal(events[0].type, 'signature-saved');
    assert.equal(editable(), true);
    assert.equal(state.saving, false);
});

test('failed signature save preserves edits and restores editing', async t => {
    const { state, editable } = fixture(t);
    state.html = '<p>Unsaved changes</p>'; state.text = 'Unsaved changes';
    t.mock.method(globalThis, 'fetch', async () => { throw new Error('Offline'); });
    await state.saveSignature();
    assert.equal(state.text, 'Unsaved changes');
    assert.equal(state.html, '<p>Unsaved changes</p>');
    assert.equal(state.saving, false);
    assert.equal(editable(), true);
});
