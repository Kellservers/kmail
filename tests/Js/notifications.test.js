import test from 'node:test';
import assert from 'node:assert/strict';
import { createToastStore } from '../../resources/js/notifications.js';

test('notifications support four tones, deduplicate messages and dismiss individually', () => {
    const store = createToastStore();
    for (const type of ['success', 'info', 'warning', 'error']) store.add(type, `${type} message`);
    assert.deepEqual(store.items.map(item => item.type), ['success', 'info', 'warning', 'error']);
    const id = store.add('error', 'error message');
    assert.equal(store.items.length, 4);
    store.dismiss(id);
    assert.equal(store.items.length, 3);
    assert.equal(store.add('info', '  '), null);
    store.add('unrecognized', 'A message');
    assert.equal(store.items.at(-1).type, 'info');
});

test('messages remain plain text and the transient stack is bounded without hiding errors', () => {
    const store = createToastStore();
    const message = '<img src=x onerror=alert(1)>';
    store.add('error', message);
    for (let index = 0; index < 7; index++) store.add('info', `Notice ${index}`);
    assert.equal(store.items.length, 6);
    assert.equal(store.items[0].message, message);
    assert.equal(store.items[1].message, 'Notice 2');
});

test('success notifications auto-dismiss after six seconds while errors remain', t => {
    t.mock.timers.enable({ apis: ['setTimeout', 'Date'] });
    const store = createToastStore();
    const success = store.add('success', 'Settings saved.');
    const error = store.add('error', 'Connection failed.');
    store.show(success);
    store.show(error);
    t.mock.timers.tick(5999);
    assert.equal(store.items.length, 2);
    t.mock.timers.tick(1);
    assert.deepEqual(store.items.map(item => item.id), [error]);
    t.mock.timers.tick(100000);
    assert.equal(store.items.length, 1);
});

test('warnings remain visible longer and dismissal clears their timer', t => {
    t.mock.timers.enable({ apis: ['setTimeout', 'Date'] });
    const store = createToastStore();
    const warning = store.add('warning', 'STARTTLS has not been verified.');
    store.show(warning);
    t.mock.timers.tick(6000);
    assert.equal(store.items.length, 1);
    store.dismiss(warning);
    t.mock.timers.tick(10000);
    assert.equal(store.items.length, 0);
});

test('timers pause until both hover and keyboard focus leave the notification', t => {
    t.mock.timers.enable({ apis: ['setTimeout', 'Date'] });
    const store = createToastStore();
    const id = store.add('info', 'Review this information.');
    store.show(id);
    t.mock.timers.tick(1000);
    store.pause(id, 'hovered');
    store.pause(id, 'focused');
    store.resume(id, 'hovered');
    t.mock.timers.tick(20000);
    assert.equal(store.items.length, 1);
    store.resume(id, 'focused');
    t.mock.timers.tick(4999);
    assert.equal(store.items.length, 1);
    t.mock.timers.tick(1);
    assert.equal(store.items.length, 0);
});
