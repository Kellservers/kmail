import test from 'node:test';
import assert from 'node:assert/strict';
import { inboxDesign, pendingInboxActions } from '../../resources/js/inbox-design.js';

test('select all and clear selection stay scoped to reference rows', () => {
    const state = inboxDesign();
    state.messages = [{ id: 'real-a' }, { id: 'real-b' }];
    state.selectAll(true);
    assert.equal(state.selected.length, 2);
    state.selectAll(false);
    assert.deepEqual(state.selected, []);
});

test('pending mailbox controls report unavailable without sending mutations', () => {
    const state = inboxDesign();
    assert.ok(pendingInboxActions.send);
    assert.ok(pendingInboxActions.download);
    state.unavailable('send');
    assert.equal(state.replyText, '');
});

test('input interaction does not activate its containing reference message row', () => {
    const state = inboxDesign();
    let prevented = false;
    state.handleClick({ target: { closest: () => ({}) }, preventDefault: () => { prevented = true; } });
    assert.equal(prevented, false);
});

test('AJAX navigation updates content and URL without replacing the shared composer', async t => {
    const previousWindow = globalThis.window;
    const previousDocument = globalThis.document;
    const history = [];
    globalThis.window = { location: { origin: 'https://kmail.test' }, history: { pushState: (...args) => history.push(args) } };
    globalThis.document = { title: '' };
    t.after(() => { globalThis.window = previousWindow; globalThis.document = previousDocument; });
    t.mock.method(globalThis, 'fetch', async (url, options) => {
        assert.equal(url, 'https://kmail.test/mail/sent');
        assert.equal(options.headers.Accept, 'application/json');
        return { ok: true, json: async () => ({ page: { key: 'sent', title: 'Sent', html: '<h1>Sent</h1>' } }) };
    });
    const state = inboxDesign();
    state.$nextTick = callback => callback();
    state.$refs = { pageContent: { querySelector: () => null } };
    await state.navigate('/mail/sent');
    assert.equal(state.page, 'sent');
    assert.equal(state.pageHtml, '<h1>Sent</h1>');
    assert.equal(state.navigating, false);
    assert.equal(history[0][2], '/mail/sent');
    assert.equal(document.title, 'Sent — Kmail');
});


test('inbox badge uses server unread count rather than total or visible message count', async t => {
    const state = inboxDesign({ key: 'inbox', title: 'Inbox', html: '' }, { account: 'a', base: '/mail/accounts/a' });
    t.mock.method(globalThis, 'fetch', async () => ({ ok: true, json: async () => ({ data: { messages: [], total: 80, page: 1, has_more: true, inbox_unread: 3 } }) }));
    await state.loadMessages();
    assert.equal(state.inboxUnread, 3);
    assert.equal(state.total, 80);
    t.mock.method(globalThis, 'fetch', async () => ({ ok: true, json: async () => ({ data: { messages: [], total: 80, page: 1, has_more: true, inbox_unread: 0 } }) }));
    await state.loadMessages();
    assert.equal(state.inboxUnread, 0);
});

test('opening a message marks it read through POST and uses the server unread count', async t => {
    const state = inboxDesign({ key: 'inbox', title: 'Inbox', html: '' }, { account: 'a', base: '/mail/accounts/a', csrf: 'token' });
    const message = { id: 'message', unread: true };
    state.messages = [message]; state.inboxUnread = 9;
    const calls = [];
    t.mock.method(globalThis, 'fetch', async (url, options) => {
        calls.push(url);
        if (url.endsWith('/unread') || url.endsWith('/quota')) return { ok: true, json: async () => ({ data: { unread: 4 } }) };
        if (url.endsWith('/read')) {
            assert.equal(options.method, 'POST');
            assert.equal(options.headers['X-CSRF-TOKEN'], 'token');
            return { ok: true, json: async () => ({ data: { unread: false, inbox_unread: 4 } }) };
        }
        return { ok: true, json: async () => ({ data: { id: 'message', unread: true, body: 'Opened body' } }) };
    });
    await state.openMessage(message);
    assert.equal(calls.length, 3);
    assert.equal(state.activeMessage.body, 'Opened body');
    assert.equal(message.unread, false);
    assert.equal(state.inboxUnread, 4);
});

test('failed read acknowledgment keeps the unread indicator and counter', async t => {
    const state = inboxDesign({ key: 'inbox', title: 'Inbox', html: '' }, { account: 'a', base: '/mail/accounts/a', csrf: 'token' });
    const message = { id: 'message', unread: true };
    state.messages = [message]; state.inboxUnread = 3;
    t.mock.method(globalThis, 'fetch', async url => url.endsWith('/read') ? { ok: false } : { ok: true, json: async () => ({ data: { id: 'message', unread: true, body: 'Read body' } }) });
    await state.openMessage(message);
    assert.equal(state.activeMessage.body, 'Read body');
    assert.equal(message.unread, true);
    assert.equal(state.inboxUnread, 3);
});


test('clicking unread mail updates its row and count before either network request completes', async t => {
    const state = inboxDesign({ key: 'inbox', title: 'Inbox', html: '' }, { account: 'a', base: '/mail/accounts/a', csrf: 'token' });
    const message = { id: 'message', unread: true };
    state.messages = [message]; state.inboxUnread = 2;
    let finishRead;
    let finishBody;
    let readPosts = 0;
    t.mock.method(globalThis, 'fetch', async url => {
        if (url.endsWith('/unread') || url.endsWith('/quota')) return { ok: true, json: async () => ({ data: { unread: 1 } }) };
        if (url.endsWith('/read')) { readPosts++; return new Promise(resolve => { finishRead = resolve; }); }
        return new Promise(resolve => { finishBody = resolve; });
    });
    const opened = state.openMessage(message);
    assert.equal(message.unread, false);
    assert.equal(state.inboxUnread, 1);
    assert.equal(readPosts, 1);
    finishBody({ ok: true, json: async () => ({ data: { id: 'message', unread: true, body: 'Body' } }) });
    finishRead({ ok: true, json: async () => ({ data: { inbox_unread: 1 } }) });
    await opened;
    assert.equal(state.activeMessage.unread, false);
    assert.equal(state.inboxUnread, 1);
});

test('star changes appear immediately, block duplicate clicks and persist with AJAX', async t => {
    const state = inboxDesign({ key: 'inbox', title: 'Inbox', html: '' }, { base: '/mail/accounts/a', csrf: 'token' });
    const message = { id: 'm', starred: false };
    let finish;
    let calls = 0;
    t.mock.method(globalThis, 'fetch', async (url, options) => {
        calls++;
        assert.equal(url, '/mail/accounts/a/messages/m/star');
        assert.equal(options.method, 'PATCH');
        assert.deepEqual(JSON.parse(options.body), { starred: true });
        return new Promise(resolve => { finish = resolve; });
    });
    const pending = state.toggleStar(message);
    assert.equal(message.starred, true);
    assert.equal(message.starring, true);
    await state.toggleStar(message);
    assert.equal(calls, 1);
    finish({ ok: true, json: async () => ({ data: { starred: true } }) });
    await pending;
    assert.equal(message.starring, false);
});

test('failed star update restores its previous state', async t => {
    const state = inboxDesign({ key: 'inbox', title: 'Inbox', html: '' }, { base: '/mail/accounts/a' });
    const message = { id: 'm', starred: true };
    t.mock.method(globalThis, 'fetch', async () => ({ ok: false }));
    await state.toggleStar(message);
    assert.equal(message.starred, true);
    assert.equal(message.starring, false);
});

test('confirmed unstar removes the row and selection from Starred', async t => {
    const state = inboxDesign({ key: 'starred', title: 'Starred', html: '' }, { base: '/mail/accounts/a' });
    const message = { id: 'm', starred: true };
    state.messages = [message]; state.selected = ['m']; state.total = 1;
    t.mock.method(globalThis, 'fetch', async () => ({ ok: true, json: async () => ({ data: { starred: false } }) }));
    await state.toggleStar(message);
    assert.equal(state.messages.length, 0);
    assert.equal(state.selected.length, 0);
    assert.equal(state.total, 0);
});

test('bulk mark-read updates selected unread rows and leaves unselected messages alone', async t => {
    const state = inboxDesign({ key: 'inbox', title: 'Inbox', html: '' }, { base: '/mail/accounts/a', account: 'a', csrf: 'token' });
    state.messages = [{ id: 'a', unread: true }, { id: 'b', unread: true }, { id: 'c', unread: true }];
    state.selected = ['a', 'b']; state.inboxUnread = 3;
    const posts = [];
    t.mock.method(globalThis, 'fetch', async (url, options) => {
        if (url.endsWith('/unread') || url.endsWith('/quota')) return { ok: true, json: async () => ({ data: { unread: 1 } }) };
        posts.push(url);
        assert.equal(options.method, 'POST');
        return { ok: true, json: async () => ({ data: { inbox_unread: 1 } }) };
    });
    await state.markSelectedRead();
    assert.equal(posts.length, 2);
    assert.deepEqual(state.messages.map(message => message.unread), [false, false, true]);
    assert.equal(state.inboxUnread, 1);
    assert.equal(state.markingRead, false);
});


test('bulk moves remove only confirmed rows and retain failures for recovery', async t => {
    const state = inboxDesign({ key: 'inbox' }, { account: 'a', base: '/mail/accounts/a', csrf: 'token' });
    state.messages = [{ id: 'one' }, { id: 'two' }]; state.selected = ['one', 'two']; state.total = 2;
    state.activeMessage = { id: 'one' };
    t.mock.method(globalThis, 'fetch', async (url, options) => {
        if (url.endsWith('/unread') || url.endsWith('/quota')) return { ok: true, json: async () => ({ data: { unread: 3 } }) };
        assert.equal(options.method, 'POST');
        assert.equal(options.headers['X-CSRF-TOKEN'], 'token');
        assert.equal(JSON.parse(options.body).destination, 'trash');
        return { ok: url.includes('/one/'), json: async () => ({ errors: [{ message: 'Destination unavailable.' }] }) };
    });
    await state.moveMessages('delete');
    assert.deepEqual(state.messages, [{ id: 'two' }]);
    assert.deepEqual(state.selected, ['two']);
    assert.equal(state.activeMessage, null);
    assert.equal(state.total, 1);
    assert.equal(state.inboxUnread, 3);
    assert.equal(state.moving, false);
});


test('permanent deletion requires confirmation and uses DELETE with CSRF', async t => {
    const previousWindow = globalThis.window;
    t.after(() => { globalThis.window = previousWindow; });
    globalThis.window = { confirm: () => false };
    const state = inboxDesign({ key: 'trash' }, { account: 'a', base: '/mail/accounts/a', csrf: 'token' });
    state.messages = [{ id: 'one' }]; state.selected = ['one']; state.total = 1;
    let requests = 0;
    t.mock.method(globalThis, 'fetch', async (url, options) => {
        if (url.endsWith('/unread') || url.endsWith('/quota')) return { ok: true, json: async () => ({ data: { unread: 0 } }) };
        requests++;
        assert.equal(url, '/mail/accounts/a/messages/one');
        assert.equal(options.method, 'DELETE');
        assert.equal(options.headers['X-CSRF-TOKEN'], 'token');
        assert.deepEqual(JSON.parse(options.body), { confirmed: true });
        return { ok: true };
    });
    await state.moveMessages('permanent-delete');
    assert.equal(requests, 0);
    assert.equal(state.messages.length, 1);
    globalThis.window.confirm = () => true;
    await state.moveMessages('permanent-delete');
    assert.equal(requests, 1);
    assert.equal(state.messages.length, 0);
});

test('restore explicitly moves Trash messages to Inbox', async t => {
    const state = inboxDesign({ key: 'trash' }, { account: 'a', base: '/mail/accounts/a' });
    state.messages = [{ id: 'one' }]; state.selected = ['one']; state.total = 1;
    t.mock.method(globalThis, 'fetch', async (url, options) => {
        if (url.endsWith('/unread') || url.endsWith('/quota')) return { ok: true, json: async () => ({ data: { unread: 1 } }) };
        assert.equal(options.method, 'POST');
        assert.deepEqual(JSON.parse(options.body), { destination: 'inbox' });
        return { ok: true };
    });
    await state.moveMessages('restore');
    assert.equal(state.messages.length, 0);
    assert.equal(state.inboxUnread, 1);
});


test('folder discovery populates real navigation and saved role selections', async t => {
    const state = inboxDesign({ key: 'inbox' }, { account: 'a', base: '/mail/accounts/a' });
    t.mock.method(globalThis, 'fetch', async () => ({ ok: true, json: async () => ({ data: [{ id: 'folder-one', name: 'Projects', path: 'Projects', depth: 0, role: 'archive' }] }) }));
    await state.loadFolders();
    assert.equal(state.folders[0].name, 'Projects');
    assert.equal(state.folderMapping.archive, 'folder-one');
    assert.equal(state.folderMapping.trash, '');
    assert.equal(state.loadingFolders, false);
});


test('move recovery checks server state without automatically resolving or resending', async t => {
    const state = inboxDesign({ key: 'settings' }, { account: 'a', base: '/mail/accounts/a', csrf: 'token' });
    const operation = { id: 'move-one' };
    t.mock.method(globalThis, 'fetch', async (url, options) => {
        assert.equal(url, '/mail/accounts/a/move-recovery/move-one');
        assert.equal(options.method, 'POST');
        assert.equal(options.headers['X-CSRF-TOKEN'], 'token');
        assert.deepEqual(JSON.parse(options.body), { resolve: false });
        return { ok: true, json: async () => ({ data: { state: 'manual_review' } }) };
    });
    await state.checkMove(operation);
    assert.equal(operation.review, 'manual_review');
    assert.equal(state.checkingMove, null);
});


test('storage indicators display real quota values and clamp only the progress bar', async t => {
    const state = inboxDesign({ key: 'inbox' }, { account: 'a', base: '/mail/accounts/a' });
    t.mock.method(globalThis, 'fetch', async url => {
        assert.equal(url, '/mail/accounts/a/quota');
        return { ok: true, json: async () => ({ data: { supported: true, used_bytes: 3 * 1024 ** 3, limit_bytes: 2 * 1024 ** 3, percent: 150 } }) };
    });
    await state.loadQuota();
    assert.equal(state.quotaLabel, '3 GiB / 2 GiB');
    assert.equal(state.quotaPercent, 100);
    assert.equal(state.quota.percent, 150);
    assert.equal(state.loadingQuota, false);
});

test('quota failure clears stale usage and shows an unavailable state', async t => {
    const state = inboxDesign({ key: 'inbox' }, { account: 'a', base: '/mail/accounts/a' });
    state.quota = { supported: true, used_bytes: 100, limit_bytes: 1000, percent: 10 };
    t.mock.method(globalThis, 'fetch', async () => { throw new Error('Offline'); });
    await state.loadQuota();
    assert.equal(state.quotaLabel, 'Quota unavailable');
    assert.equal(state.quotaPercent, 0);
    assert.equal(state.quota, null);
    assert.ok(state.quotaError);
});


test('mailbox refresh leaves the login quota snapshot unchanged', () => {
    const state = inboxDesign({ key: 'inbox' });
    let quotaLoads = 0; let messageLoads = 0;
    state.loadQuota = () => { quotaLoads++; };
    state.refreshMessages = () => { messageLoads++; };
    state.$el = { contains: () => true };
    const control = { tagName: 'BUTTON', dataset: { inboxAction: 'refresh' } };
    state.handleClick({ target: { closest: selector => selector.startsWith('input') ? null : control }, preventDefault() {} });
    assert.equal(messageLoads, 1);
    assert.equal(quotaLoads, 0);
});

test('deleting selected drafts uses draft revisions and retains conflicts without touching IMAP', async t => {
    const state = inboxDesign({ key: 'drafts' }, { account: 'a', base: '/mail/accounts/a', csrf: 'token' });
    state.messages = [{ id: 'one', revision: 3 }, { id: 'two', revision: 5 }, { id: 'three', revision: 1 }];
    state.selected = ['one', 'two']; state.total = 3;
    const previousWindow = globalThis.window;
    t.after(() => { globalThis.window = previousWindow; });
    globalThis.window = { confirm: () => true };
    const requests = [];
    t.mock.method(globalThis, 'fetch', async (url, options) => {
        requests.push(url);
        assert.equal(state.moveAction, 'Deleting drafts…');
        assert.equal(options.method, 'DELETE');
        assert.equal(options.headers['X-CSRF-TOKEN'], 'token');
        assert.deepEqual(JSON.parse(options.body), { revision: url.endsWith('/one') ? 3 : 5, confirmed: true });
        return { ok: url.endsWith('/one'), status: url.endsWith('/one') ? 200 : 409 };
    });
    await state.moveMessages('delete');
    assert.deepEqual(requests, ['/mail/accounts/a/drafts/one', '/mail/accounts/a/drafts/two']);
    assert.deepEqual(state.messages.map(draft => draft.id), ['two', 'three']);
    assert.deepEqual(state.selected, ['two']);
    assert.equal(state.total, 2);
    assert.equal(state.moving, false);
});

test('cancelling draft deletion and message-only draft actions send no requests', async t => {
    const state = inboxDesign({ key: 'drafts' }, { account: 'a', base: '/mail/accounts/a' });
    state.messages = [{ id: 'one', revision: 1 }]; state.selected = ['one'];
    const previousWindow = globalThis.window;
    t.after(() => { globalThis.window = previousWindow; });
    globalThis.window = { confirm: () => false };
    t.mock.method(globalThis, 'fetch', () => { assert.fail('No request expected'); });
    await state.moveMessages('delete');
    await state.moveMessages('archive');
    assert.equal(state.messages.length, 1);
    assert.equal(state.moving, false);
});


test('browser title follows unread count, mailbox address and AJAX page changes', () => {
    const state = inboxDesign({ key: 'inbox', title: 'Inbox' }, { address: 'support@gaffer.net' });
    state.inboxUnread = 200;
    assert.equal(state.browserTitle, '200 Inbox (support@gaffer.net) — Kmail');
    state.inboxUnread = 199;
    assert.equal(state.browserTitle, '199 Inbox (support@gaffer.net) — Kmail');
    state.inboxUnread = 0;
    assert.equal(state.browserTitle, '0 Inbox (support@gaffer.net) — Kmail');
    state.page = 'sent'; state.pageTitle = 'Sent';
    assert.equal(state.browserTitle, 'Sent (support@gaffer.net) — Kmail');
});

test('mobile layout collapses navigation and the reader back control cancels pending reads', async t => {
    const state = inboxDesign({ key: 'inbox', title: 'Inbox' }, { base: '/mail/accounts/a' });
    state.setMobileLayout(true);
    assert.equal(state.sidebarOpen, false);
    assert.equal(state.isMobile, true);
    let complete;
    t.mock.method(globalThis, 'fetch', () => new Promise(resolve => { complete = resolve; }));
    const pending = state.openMessage({ id: 'one', unread: false });
    assert.equal(state.mobileReaderOpen, true);
    assert.equal(state.reading, true);
    state.closeMobileReader();
    complete({ ok: true, json: async () => ({ data: { id: 'one', unread: false } }) });
    await pending;
    assert.equal(state.mobileReaderOpen, false);
    assert.equal(state.activeMessage, null);
    assert.equal(state.reading, false);
    state.setMobileLayout(false);
    assert.equal(state.sidebarOpen, true);
    assert.equal(state.isMobile, false);
});

test('responsive breakpoint changes update navigation and detach on component destruction', t => {
    const previousWindow = globalThis.window;
    t.after(() => { globalThis.window = previousWindow; });
    let listener; let detached = false;
    globalThis.window = { matchMedia: query => {
        assert.equal(query, '(max-width: 1023px)');
        return { matches: true, addEventListener: (event, callback) => { listener = callback; }, removeEventListener: (event, callback) => { detached = callback === listener; } };
    } };
    const state = inboxDesign();
    for (const method of ['loadFolders', 'loadLabels', 'pollNotifications', 'loadLinkedAccounts', 'loadQuota', 'loadMessages']) state[method] = () => {};
    state.init();
    assert.equal(state.isMobile, true);
    assert.equal(state.sidebarOpen, false);
    listener({ matches: false });
    assert.equal(state.isMobile, false);
    assert.equal(state.sidebarOpen, true);
    state.destroy();
    assert.equal(detached, true);
});


test('quiet refresh updates the visible page without replacing the reader or existing rows', async t => {
    const state = inboxDesign({ key: 'sent', title: 'Sent', html: '' }, { account: 'a', base: '/mail/accounts/a' });
    const existing = { id: 'existing', subject: 'Before', unread: false };
    const reading = { id: 'existing', html: '<html>Original email</html>', body: 'Original email' };
    state.messages = [existing]; state.activeMessage = reading; state.selected = ['existing']; state.pageNumber = 2; state.total = 26; state.searchTerm = 'subject:report';
    let resolve;
    t.mock.method(globalThis, 'fetch', (url) => {
        assert.match(url, /section=sent&page=2&q=subject%3Areport/);
        return new Promise(done => { resolve = done; });
    });
    const refresh = state.refreshMessages();
    assert.equal(state.loading, false);
    assert.equal(state.refreshing, true);
    assert.equal(state.messages[0], existing);
    assert.equal(state.activeMessage, reading);
    resolve({ ok: true, json: async () => ({ data: { messages: [{ id: 'new', subject: 'New email' }, { id: 'existing', subject: 'After', unread: false }], total: 27, page: 2, has_more: true } }) });
    await refresh;
    assert.deepEqual(state.messages.map(message => message.id), ['new', 'existing']);
    assert.equal(state.messages[1], existing);
    assert.equal(existing.subject, 'After');
    assert.equal(state.activeMessage, reading);
    assert.equal(state.activeMessage.html, '<html>Original email</html>');
    assert.deepEqual(state.selected, ['existing']);
    assert.equal(state.total, 27);
    assert.equal(state.pageNumber, 2);
    assert.equal(state.refreshing, false);
});

test('background refresh failures leave visible mail and reader intact', async t => {
    const state = inboxDesign({ key: 'inbox' }, { account: 'a', base: '/mail/accounts/a' });
    const messages = [{ id: 'old' }]; const reading = { id: 'old', body: 'Keep reading' };
    state.messages = messages; state.activeMessage = reading; state.total = 10;
    t.mock.method(globalThis, 'fetch', async () => { throw new Error('Network unavailable'); });
    await state.refreshMessages();
    assert.equal(state.messages, messages);
    assert.equal(state.activeMessage, reading);
    assert.equal(state.total, 10);
    assert.equal(state.loading, false);
    assert.equal(state.loadError, '');
    assert.equal(state.refreshing, false);
});

test('late refresh responses cannot populate a different folder', async t => {
    const state = inboxDesign({ key: 'inbox' }, { account: 'a', base: '/mail/accounts/a' });
    let resolve;
    t.mock.method(globalThis, 'fetch', () => new Promise(done => { resolve = done; }));
    const refresh = state.refreshMessages();
    state.page = 'sent'; state.messages = [{ id: 'sent-message' }];
    resolve({ ok: true, json: async () => ({ data: { messages: [{ id: 'stale-inbox-message' }], total: 1, page: 1 } }) });
    await refresh;
    assert.deepEqual(state.messages, [{ id: 'sent-message' }]);
});

test('a move cancels a background snapshot so moved mail is not resurrected', async t => {
    const state = inboxDesign({ key: 'inbox' }, { account: 'a', base: '/mail/accounts/a' });
    state.messages = [{ id: 'message' }]; state.selected = ['message']; state.total = 1;
    state.refreshUnread = async () => {};
    let resolve; let signal;
    t.mock.method(globalThis, 'fetch', (url, options) => {
        if (options.method === 'POST') return Promise.resolve({ ok: true });
        signal = options.signal;
        return new Promise(done => { resolve = done; });
    });
    const refresh = state.refreshMessages();
    await state.moveMessages('archive');
    assert.equal(signal.aborted, true);
    resolve({ ok: true, json: async () => ({ data: { messages: [{ id: 'message' }], total: 1, page: 1 } }) });
    await refresh;
    assert.deepEqual(state.messages, []);
    assert.equal(state.total, 0);
});

test('quiet updates cover folders, labels and drafts and retain selections only for remaining mail', async t => {
    for (const page of ['inbox', 'sent', 'trash', 'spam', 'archive', 'starred', 'important', 'all-mail', 'folder:folder-id', 'label:label-id', 'drafts']) {
        const state = inboxDesign({ key: page }, { account: 'a', base: '/mail/accounts/a' });
        state.messages = [{ id: 'keep' }, { id: 'removed' }]; state.selected = ['keep', 'removed'];
        t.mock.method(globalThis, 'fetch', async url => {
            assert.match(url, page === 'drafts' ? /\/drafts\?/ : /\/messages\?/);
            return { ok: true, json: async () => ({ data: { messages: [{ id: 'keep' }, { id: 'new' }], total: 2, page: 1, has_more: false } }) };
        });
        await state.refreshMessages();
        assert.deepEqual(state.messages.map(message => message.id), ['keep', 'new']);
        assert.deepEqual(state.selected, ['keep']);
        assert.equal(state.loading, false);
    }
});

test('quiet refresh retains the visible scroll anchor when new messages are inserted above it', async t => {
    const state = inboxDesign({ key: 'inbox' }, { account: 'a', base: '/mail/accounts/a' });
    let top = 20; let afterRender;
    const row = { getAttribute: () => 'anchor', getBoundingClientRect: () => ({ top, bottom: top + 40 }) };
    const list = { scrollTop: 100, isConnected: true, querySelectorAll: () => [row], getBoundingClientRect: () => ({ top: 0 }) };
    state.$refs = { messageList: list }; state.$nextTick = callback => { afterRender = callback; };
    state.messages = [{ id: 'anchor' }];
    t.mock.method(globalThis, 'fetch', async () => ({ ok: true, json: async () => ({ data: { messages: [{ id: 'new' }, { id: 'anchor' }], total: 2, page: 1 } }) }));
    await state.refreshMessages();
    top = 80; afterRender();
    assert.equal(list.scrollTop, 160);
});

test('a quiet list refresh does not stop an in-progress message read or hide the active reader', async t => {
    const state = inboxDesign({ key: 'inbox' }, { account: 'a', base: '/mail/accounts/a' });
    state.reading = true; state.mobileReaderOpen = true;
    t.mock.method(globalThis, 'fetch', async () => ({ ok: true, json: async () => ({ data: { messages: [{ id: 'new' }], total: 1, page: 1 } }) }));
    await state.refreshMessages();
    assert.equal(state.reading, true);
    assert.equal(state.mobileReaderOpen, true);
    assert.equal(state.loading, false);
});

test('refresh pauses in hidden tabs and during message mutations', async t => {
    const originalDocument = globalThis.document;
    t.after(() => { globalThis.document = originalDocument; });
    globalThis.document = { hidden: true };
    const state = inboxDesign({ key: 'inbox' }, { account: 'a', base: '/mail/accounts/a' });
    let requests = 0;
    t.mock.method(globalThis, 'fetch', async () => { requests++; });
    await state.refreshMessages();
    globalThis.document.hidden = false;
    state.moving = true; await state.refreshMessages();
    state.moving = false; state.messages = [{ id: 'star', starring: true }]; await state.refreshMessages();
    assert.equal(requests, 0);
});

test('background refresh schedules after completion and stops when the component is destroyed', async t => {
    const timers = [];
    t.mock.method(globalThis, 'setTimeout', (callback, delay) => { timers.push({ callback, delay }); return timers.length; });
    t.mock.method(globalThis, 'clearTimeout', () => {});
    const state = inboxDesign({ key: 'inbox' }, { account: 'a', base: '/mail/accounts/a' });
    let refreshed = 0; state.refreshMessages = async () => { refreshed++; };
    state.scheduleMessageRefresh();
    assert.equal(timers[0].delay, 30000);
    await timers[0].callback();
    assert.equal(refreshed, 1); assert.equal(timers.length, 2);
    state.destroy();
    await timers[1].callback();
    assert.equal(timers.length, 2);
});


test('quiet queue updates refresh only list data and never replace page or reader HTML', async t => {
    const previousWindow = globalThis.window;
    t.after(() => { globalThis.window = previousWindow; });
    for (const page of ['outbox', 'scheduled', 'snoozed']) {
        globalThis.window = { location: { href: 'https://mail.test/mail/' + page } };
        const state = inboxDesign({ key: page, html: '<section>Existing pane</section>' }, { account: 'a', base: '/mail/accounts/a' });
        const reader = { id: 'opened', html: '<p>Keep this email</p>' }; state.activeMessage = reader;
        t.mock.method(globalThis, 'fetch', async url => {
            assert.equal(url, window.location.href);
            return { ok: true, json: async () => ({ page: { key: page, html: '<section>Do not replace this pane</section>', drafts: [{ id: 'updated', state: 'complete' }] } }) };
        });
        await state.refreshMessages();
        assert.equal(state.messages[0].id, 'updated');
        assert.equal(state.pageHtml, '<section>Existing pane</section>');
        assert.equal(state.activeMessage, reader);
    }
});

test('quiet refresh acknowledges confirmed read flags and then respects later external unread changes', async t => {
    const state = inboxDesign({ key: 'inbox' }, { account: 'a', base: '/mail/accounts/a' });
    const message = { id: 'opened', unread: true }; state.messages = [message];
    t.mock.method(globalThis, 'fetch', async () => ({ ok: true, json: async () => ({ data: { inbox_unread: 0 } }) }));
    await state.markOpenedRead(message);
    let serverUnread = true;
    t.mock.method(globalThis, 'fetch', async () => ({ ok: true, json: async () => ({ data: { messages: [{ id: 'opened', unread: serverUnread }], total: 1, page: 1 } }) }));
    await state.refreshMessages();
    assert.equal(state.messages[0].unread, false);
    serverUnread = false; await state.refreshMessages();
    serverUnread = true; await state.refreshMessages();
    assert.equal(state.messages[0].unread, true);
});

test('an expired aggregate snapshot does not send a background refresh back to page one', async t => {
    const state = inboxDesign({ key: 'all-mail' }, { account: 'a', base: '/mail/accounts/a' });
    state.aggregateCursor = 'old-snapshot'; state.pageNumber = 3; state.messages = [{ id: 'keep-reading' }];
    t.mock.method(globalThis, 'fetch', async () => ({ ok: false, status: 409 }));
    await state.refreshMessages();
    assert.equal(state.pageNumber, 3);
    assert.deepEqual(state.messages, [{ id: 'keep-reading' }]);
    assert.equal(state.loadError, '');
});
