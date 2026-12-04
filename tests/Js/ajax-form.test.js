import test from 'node:test';
import assert from 'node:assert/strict';
import { ajaxForm, loadingText, responseErrors } from '../../resources/js/ajax-form.js';
import { mailServerPresets } from '../../resources/js/mail-server-presets.js';

test('loading labels describe the selected action', () => {
    for (const [label, expected] of Object.entries({ Login: 'Logging in…', 'Sign in': 'Signing in…', Save: 'Saving…', 'Test and continue': 'Testing…', 'Finish installation': 'Finishing installation…', 'Log Out': 'Logging out…' })) {
        assert.equal(loadingText(label), expected);
    }
});

test('wrapping an existing Alpine component preserves reactive getters', () => {
    const state = ajaxForm(mailServerPresets({ preset: 'custom' }, { custom: { note: 'Custom server' }, microsoft365: { note: 'OAuth' } }));
    assert.equal(state.note, 'Custom server');
    state.preset = 'microsoft365';
    assert.equal(state.note, 'OAuth');
    assert.equal(state.requiresOAuth, true);
});

test('errors handle validation, expired sessions and safe server failures', () => {
    assert.deepEqual(responseErrors({ errors: { email: ['Email is required.'] } }, 422), ['Email is required.']);
    assert.match(responseErrors({}, 419)[0], /session expired/);
    assert.match(responseErrors({}, 429)[0], /Too many/);
    assert.equal(responseErrors({ message: 'secret exception trace' }, 500)[0].includes('secret'), false);
});

function fixture(t) {
    const node = () => ({ setAttribute() {}, appendChild() {} });
    t.mock.method(globalThis, 'fetch', async () => { throw new Error('Network unavailable'); });
    const previousWindow = globalThis.window;
    const notifications = [];
    globalThis.window = { Alpine: { store: () => ({ add: (type, message) => notifications.push({ type, message }) }) } };
    t.after(() => { if (previousWindow === undefined) delete globalThis.window; else globalThis.window = previousWindow; });
    const previousDocument = globalThis.document;
    globalThis.document = { createElementNS: node, createTextNode: text => text };
    t.after(() => { if (previousDocument === undefined) delete globalThis.document; else globalThis.document = previousDocument; });
    class FormBody {
        entries = [];
        append(name, value) { this.entries.push([name, value]); }
    }
    t.mock.property(globalThis, 'FormData', FormBody);
    const button = { name: 'db_action', value: 'test', dataset: {}, disabled: false, textContent: 'Test and continue', childNodes: ['Original'],
        matches: () => true, getAttribute: () => null, setAttribute() {}, removeAttribute() {}, replaceChildren(...children) { this.childNodes = children; } };
    const form = { action: '/install/database', method: 'post', elements: [button], querySelector: () => ({ focus() {} }) };
    const state = ajaxForm();
    state.$nextTick = callback => callback();
    return { state, button, notifications, event: { currentTarget: form, submitter: button } };
}

test('AJAX preserves the clicked action and blocks duplicate requests while showing a spinner', async t => {
    const { state, button, event, notifications } = fixture(t);
    let finish;
    globalThis.fetch = async (url, options) => {
        assert.equal(url, '/install/database');
        assert.deepEqual(options.body.entries, [['db_action', 'test']]);
        assert.equal(options.headers.Accept, 'application/json');
        assert.equal(options.credentials, 'same-origin');
        return await new Promise(resolve => { finish = resolve; });
    };
    const pending = state.submitForm(event);
    assert.equal(state.submitting, true);
    assert.equal(button.disabled, true);
    assert.equal(button.childNodes[1], ' Testing…');
    await state.submitForm(event);
    finish({ ok: false, status: 422, headers: new Headers({ 'content-type': 'application/json' }), json: async () => ({ errors: { db_host: ['Connection failed.'] } }) });
    await pending;
    assert.equal(state.submitting, false);
    assert.equal(button.disabled, false);
    assert.deepEqual(button.childNodes, ['Original']);
    assert.deepEqual(state.formErrors, ['Connection failed.']);
    assert.deepEqual(notifications, [{ type: 'error', message: 'Connection failed.' }]);
});

test('network failures restore the form for another attempt', async t => {
    const { state, button, event, notifications } = fixture(t);
    await state.submitForm(event);
    assert.equal(state.submitting, false);
    assert.equal(button.disabled, false);
    assert.match(state.formErrors[0], /Check your connection/);
    assert.equal(notifications[0].type, 'error');
});


test('session expiry uses a warning toast and JSON success uses a success toast', async t => {
    const { state, event, notifications } = fixture(t);
    globalThis.fetch = async () => ({ ok: false, status: 419, headers: new Headers(), json: async () => ({}) });
    await state.submitForm(event);
    assert.equal(notifications[0].type, 'warning');
    assert.match(notifications[0].message, /session expired/);
    globalThis.fetch = async () => ({ ok: true, status: 200, headers: new Headers({ 'content-type': 'application/json' }), json: async () => ({ message: 'Settings saved.' }) });
    await state.submitForm(event);
    assert.deepEqual(notifications[1], { type: 'success', message: 'Settings saved.' });
});

test('validation errors identify and focus the affected input without clearing its value', async t => {
    const { state, event, notifications } = fixture(t);
    const attributes = new Map();
    let focused = false;
    const field = { value: 'entered-host.test', setAttribute: (key, value) => attributes.set(key, value),
        removeAttribute: key => attributes.delete(key), focus: () => { focused = true; } };
    const form = event.currentTarget;
    form.elements.namedItem = name => name === 'db_host' ? field : null;
    form.querySelector = () => attributes.has('aria-invalid') ? field : null;
    form.querySelectorAll = () => attributes.has('data-ajax-invalid') ? [field] : [];
    globalThis.fetch = async () => ({ ok: false, status: 422, headers: new Headers({ 'content-type': 'application/json' }), json: async () => ({ errors: { db_host: ['Check the database host.'] } }) });
    await state.submitForm(event);
    assert.equal(attributes.get('aria-invalid'), 'true');
    assert.equal(focused, true);
    assert.equal(field.value, 'entered-host.test');
    assert.deepEqual(notifications[0], { type: 'error', message: 'Check the database host.' });
    globalThis.fetch = async () => ({ ok: true, status: 200, headers: new Headers({ 'content-type': 'application/json' }), json: async () => ({ message: 'Saved.' }) });
    await state.submitForm(event);
    assert.equal(attributes.has('aria-invalid'), false);
});
