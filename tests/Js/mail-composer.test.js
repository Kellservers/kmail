import test from 'node:test';
import assert from 'node:assert/strict';
import { mailComposer, composerSize } from '../../resources/js/mail-composer.js';

function fixture(t, emitEditableUpdates = false) {
    const previous = globalThis.document;
    globalThis.document = { activeElement: { focus() {} } };
    t.after(() => { if (previous === undefined) delete globalThis.document; else globalThis.document = previous; });
    let instances = 0;
    let options;
    let focusCount = 0;
    const focusPositions = [];
    let loadedHtml;
    let editable = true;
    const editor = { commands: { focus(position) { focusCount++; focusPositions.push(position); }, setContent(html) { loadedHtml = html; } }, setEditable(value, emitUpdate = true) { editable = value; if (emitEditableUpdates && emitUpdate) options.onUpdate({ editor: { getHTML: () => loadedHtml || '<p></p>', getText: () => '' } }); }, destroy() {} };
    const state = mailComposer({ account: 'account', base: '/mail/accounts/account/drafts', csrf: 'token', maxBytes: 1024 }, {
        makeEditor: input => { instances++; options = input; return editor; },
    });
    state.$nextTick = callback => callback();
    const mount = {};
    state.$refs = { editor: { querySelector: () => mount }, to: { focus() {} } };
    state.init();
    t.after(() => state.destroy());
    return { state, options, mount, focusPositions, loadedHtml: () => loadedHtml, editable: () => editable, focusCount: () => focusCount, instances: () => instances };
}

test('reply and fullscreen use one editor and preserve recipients, subject, content and attachments', t => {
    const { state, options, instances } = fixture(t);
    state.openComposer({ mode: 'reply', to: 'sender@example.test', subject: 'A subject' });
    options.onUpdate({ editor: { getHTML: () => '<p>Typed <strong>reply</strong></p>', getText: () => 'Typed reply' } });
    state.attachments = [{ id: 'file', filename: 'report.pdf' }];
    state.toggleFullscreen();
    assert.equal(state.fullscreen, true);
    state.toggleFullscreen();
    assert.equal(state.fullscreen, false);
    assert.equal(state.to, 'sender@example.test');
    assert.equal(state.subject, 'Re: A subject');
    assert.equal(state.html, '<p>Typed <strong>reply</strong></p>');
    assert.equal(state.attachments[0].id, 'file');
    assert.equal(instances(), 1);
    state.openComposer({ mode: 'compose' });
    assert.equal(state.html, '<p>Typed <strong>reply</strong></p>');
});

test('AJAX saves create a draft once and use revisions for subsequent edits', async t => {
    const { state } = fixture(t);
    const requests = [];
    t.mock.method(globalThis, 'fetch', async (url, options) => {
        requests.push({ url, options, payload: JSON.parse(options.body) });
        return { ok: true, headers: new Headers({ 'content-type': 'application/json' }), json: async () => ({ data: { id: 'draft', revision: requests.length } }) };
    });
    state.to = 'person@example.test'; state.text = 'Message'; state.html = '<p>Message</p>'; state.changed();
    assert.equal(await state.save(), true);
    state.subject = 'Changed'; state.changed();
    assert.equal(await state.save(), true);
    assert.equal(requests[0].options.method, 'POST');
    assert.equal(requests[1].options.method, 'PATCH');
    assert.equal(requests[1].payload.revision, 1);
    assert.equal(requests[1].options.headers['X-CSRF-TOKEN'], 'token');
    assert.equal(state.status, 'Draft saved');
});

test('failed saves retain the open editor and its unsaved contents', async t => {
    const { state } = fixture(t);
    t.mock.method(globalThis, 'fetch', async () => { throw new Error('Network unavailable'); });
    state.open = true; state.text = 'Recoverable message'; state.changed();
    await state.close();
    assert.equal(state.open, true);
    assert.equal(state.text, 'Recoverable message');
    assert.equal(state.dirty, true);
    assert.equal(state.status, 'Draft not saved');
});

test('oversized attachments are refused before requests and keep existing uploads', async t => {
    const { state } = fixture(t);
    state.attachments = [{ id: 'existing', size: 512 }];
    await state.addFiles([{ name: 'oversized.pdf', size: 1024 }]);
    assert.equal(state.attachments.length, 1);
    assert.equal(state.uploading, false);
    assert.equal(composerSize(1048576), '1.0 MB');
});

test('a stale revision stops automatic saves and retains the unsaved draft', async t => {
    const { state } = fixture(t);
    let calls = 0;
    t.mock.method(globalThis, 'fetch', async () => {
        calls++;
        return { ok: false, status: 409, headers: new Headers({ 'content-type': 'application/json' }), json: async () => ({}) };
    });
    state.draftId = 'existing-draft'; state.revision = 1;
    state.text = 'Unsaved changes'; state.changed();
    assert.equal(await state.save(), false);
    assert.equal(state.conflict, true);
    assert.equal(await state.save(), false);
    assert.equal(calls, 1);
    assert.equal(state.text, 'Unsaved changes');
});


test('editor mounts to the visible ignored child and accepts focus and editing', t => {
    const { state, options, mount, focusCount } = fixture(t);
    assert.equal(options.element, mount);
    assert.equal(options.editable, true);
    assert.equal(options.editorProps.attributes.tabindex, '0');
    state.focusEditor();
    assert.equal(focusCount(), 1);
});

test('uploaded attachment removal uses AJAX and removes only the selected file after success', async t => {
    const { state } = fixture(t);
    state.draftId = 'draft';
    const first = { id: 'first', filename: 'first.pdf', state: 'uploaded' };
    state.attachments = [first, { id: 'second', filename: 'second.pdf', state: 'uploaded' }];
    let complete;
    t.mock.method(globalThis, 'fetch', async (url, options) => {
        assert.equal(url, '/mail/accounts/account/drafts/draft/attachments/first');
        assert.equal(options.method, 'DELETE');
        assert.equal(options.headers['X-CSRF-TOKEN'], 'token');
        return await new Promise(resolve => { complete = resolve; });
    });
    const removing = state.removeAttachment(first);
    assert.equal(first.state, 'removing');
    assert.equal(state.attachments.length, 2);
    complete({ ok: true, headers: new Headers({ 'content-type': 'application/json' }), json: async () => ({ message: 'Attachment removed.' }) });
    await removing;
    assert.deepEqual(state.attachments.map(item => item.id), ['second']);
});

test('failed attachment removal restores its remove action and preserves the file', async t => {
    const { state } = fixture(t);
    state.draftId = 'draft';
    const attachment = { id: 'file', state: 'uploaded' };
    state.attachments = [attachment];
    t.mock.method(globalThis, 'fetch', async () => { throw new Error('Offline'); });
    await state.removeAttachment(attachment);
    assert.equal(attachment.state, 'uploaded');
    assert.equal(state.attachments.length, 1);
});


test('opening an existing draft restores content, revision and uploaded attachments in the same editor', async t => {
    const { state, loadedHtml, instances } = fixture(t);
    await state.openComposer({ draft: { id: 'saved-draft', revision: 4, content: { to: 'real@example.test', subject: 'Resume', html: '<p>Saved body</p>', text: 'Saved body' }, attachments: [{ id: 'file', filename: 'report.pdf', size: 512 }] } });
    assert.equal(state.draftId, 'saved-draft');
    assert.equal(state.revision, 4);
    assert.equal(state.to, 'real@example.test');
    assert.equal(loadedHtml(), '<p>Saved body</p>');
    assert.equal(state.attachments[0].state, 'uploaded');
    state.toggleFullscreen();
    assert.equal(instances(), 1);
});

test('opening the same draft again does not overwrite unsaved typing', async t => {
    const { state } = fixture(t);
    state.draftId = 'draft'; state.text = 'New unsaved content'; state.changed();
    await state.openComposer({ draft: { id: 'draft', revision: 1, content: { text: 'Old content' } } });
    assert.equal(state.text, 'New unsaved content');
});

test('send preserves its idempotency key after an unconfirmed response and submits the saved revision', async t => {
    const { state, editable } = fixture(t);
    state.draftId = 'draft'; state.revision = 2; state.dirty = false;
    const keys = [];
    t.mock.method(globalThis, 'fetch', async (url, options) => {
        assert.equal(url, '/mail/accounts/account/drafts/draft/send');
        const payload = JSON.parse(options.body);
        assert.equal(payload.revision, 2);
        keys.push(payload.idempotency_key);
        throw new Error('Response lost');
    });
    await state.send();
    await state.send();
    assert.equal(keys.length, 2);
    assert.equal(keys[0], keys[1]);
    assert.equal(state.draftId, 'draft');
    assert.equal(editable(), true);
});


test('a new reply focuses above the quoted conversation and expanding does not move it below', async t => {
    const { state, focusPositions, loadedHtml } = fixture(t);
    await state.openComposer({ mode: 'reply', to: 'sender@example.test', subject: 'Update', quote: 'Original message\n> Earlier reply' });
    assert.equal(focusPositions.at(-1), 'start');
    assert.ok(loadedHtml().startsWith('<p></p><blockquote>'));
    assert.ok(loadedHtml().includes('<blockquote><p>Earlier reply</p></blockquote>'));
    state.toggleFullscreen();
    assert.equal(focusPositions.at(-1), undefined);
});


test('signature is escaped, inserted before quoted text, and never duplicated on reopen', async t => {
    const { state } = fixture(t);
    state.signatureText = 'Regards, <team>';
    await state.openComposer({ mode: 'reply', quote: 'Original message' });
    assert.ok(state.html.includes('&lt;team&gt;'));
    assert.ok(state.html.indexOf('&lt;team&gt;') < state.html.indexOf('<blockquote>'));
    assert.ok(state.text.indexOf('Regards, <team>') < state.text.indexOf('> Original message'));
    const html = state.html;
    await state.openComposer({ mode: 'compose' });
    assert.equal(state.html, html);
});

test('opening a saved draft preserves its stored signature and body', async t => {
    const { state } = fixture(t);
    state.signatureText = 'New signature';
    await state.openComposer({ draft: { id: 'saved', revision: 1, content: { html: '<p>Old signature</p>', text: 'Old signature' }, attachments: [] } });
    assert.equal(state.html, '<p>Old signature</p>');
    assert.equal(state.text, 'Old signature');
});


test('saved rich signature formatting is inserted above the reply quote', async t => {
    const { state } = fixture(t);
    state.signatureText = 'Regards';
    state.signatureHtml = '<p><strong>Regards</strong></p>';
    await state.openComposer({ mode: 'reply', quote: 'Original' });
    assert.ok(state.html.includes('<strong>Regards</strong>'));
    assert.ok(state.html.indexOf('<strong>Regards</strong>') < state.html.indexOf('<blockquote>'));
});

test('a freshly composed message saves once and sends without reopening Drafts', async t => {
    const { state } = fixture(t);
    const previousWindow = globalThis.window;
    globalThis.window = { dispatchEvent() {} };
    t.after(() => { globalThis.window = previousWindow; });
    state.open = true; state.to = 'recipient@example.test'; state.subject = 'New message'; state.text = 'Fresh body'; state.changed();
    const calls = [];
    t.mock.method(globalThis, 'fetch', async (url, options) => {
        calls.push(url);
        if (url.endsWith('/send')) {
            assert.deepEqual(JSON.parse(options.body).revision, 1);
            return { ok: true, json: async () => ({ data: { state: 'complete' }, message: 'Message sent.' }) };
        }
        assert.equal(JSON.parse(options.body).text, 'Fresh body');
        return { ok: true, headers: new Headers({ 'content-type': 'application/json' }), json: async () => ({ data: { id: 'fresh', revision: 1 } }) };
    });
    await state.send();
    assert.deepEqual(calls, ['/mail/accounts/account/drafts', '/mail/accounts/account/drafts/fresh/send']);
    assert.equal(state.open, false);
});


test('editor locking during send never dirties the cleared composer or queues another draft', async t => {
    const { state } = fixture(t, true);
    const previousWindow = globalThis.window;
    globalThis.window = { dispatchEvent() {} };
    t.after(() => { globalThis.window = previousWindow; });
    state.draftId = 'ready'; state.revision = 1; state.dirty = false; state.open = true;
    t.mock.method(globalThis, 'fetch', async () => ({ ok: true, headers: new Headers({ 'content-type': 'application/json' }), json: async () => ({ data: { id: 'ready', revision: 2, state: 'complete' }, message: 'Sent' }) }));
    await state.send();
    assert.equal(state.open, false);
    assert.equal(state.dirty, false);
    assert.equal(state.draftId, null);
});
