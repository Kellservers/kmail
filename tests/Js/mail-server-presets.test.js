import test from 'node:test';
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { mailServerPresets } from '../../resources/js/mail-server-presets.js';

const presets = JSON.parse(execFileSync('php', ['-r', "echo json_encode(require 'config/mailpresets.php');"], { encoding: 'utf8' }));
const make = () => mailServerPresets({ preset: 'custom', domains: 'example.test, other.test', imap_host: '', imap_port: 993, imap_encryption: 'implicit_tls', smtp_host: '', smtp_port: 587, smtp_encryption: 'starttls', auth_method: 'password' }, presets);

for (const [preset, imap, smtp, port, encryption, auth] of [
    ['dovecot', '', '', 587, 'starttls', 'password'],
    ['directadmin', 'mail.example.test', 'mail.example.test', 587, 'starttls', 'password'],
    ['cpanel', 'mail.example.test', 'mail.example.test', 465, 'implicit_tls', 'password'],
    ['gmail', 'imap.gmail.com', 'smtp.gmail.com', 587, 'starttls', 'password'],
    ['microsoft365', 'outlook.office365.com', 'smtp.office365.com', 587, 'starttls', 'oauth2'],
    ['zoho', 'imap.zoho.com', 'smtp.zoho.com', 465, 'implicit_tls', 'password'],
    ['custom', '', '', 587, 'starttls', 'password'],
]) {
    test(`${preset} applies its designated server settings`, () => {
        const state = make();
        state.select(preset);
        assert.equal(state.preset, preset);
        assert.equal(state.imap_host, imap);
        assert.equal(state.imap_port, 993);
        assert.equal(state.imap_encryption, 'implicit_tls');
        assert.equal(state.smtp_host, smtp);
        assert.equal(state.smtp_port, port);
        assert.equal(state.smtp_encryption, encryption);
        assert.equal(state.auth_method, auth);
        assert.equal(state.domains, 'example.test, other.test');
    });
}

test('switching from Microsoft to a hosting preset resets OAuth and cloud hostnames', () => {
    const state = make();
    state.select('microsoft365');
    state.select('dovecot');
    assert.equal(state.imap_host, '');
    assert.equal(state.smtp_host, '');
    assert.equal(state.auth_method, 'password');
});

test('Custom preserves manually adjusted settings', () => {
    const state = make();
    state.select('gmail');
    state.smtp_host = 'custom.example.test';
    state.smtp_port = 465;
    state.select('custom');
    assert.equal(state.smtp_host, 'custom.example.test');
    assert.equal(state.smtp_port, 465);
    assert.equal(state.preset, 'custom');
});

test('hosting suggestions follow changed domains but preserve manual host edits', () => {
    const state = make();
    state.select('cpanel');
    state.imap_host = 'certificate-host.example.test';
    state.domains = 'updated.test';
    state.refreshSuggestedHost();
    assert.equal(state.imap_host, 'certificate-host.example.test');
    assert.equal(state.smtp_host, 'mail.updated.test');
});

test('hosting presets do not invent a hostname when no domain has been supplied', () => {
    const state = make();
    state.domains = '';
    state.select('directadmin');
    assert.equal(state.imap_host, '');
    assert.match(state.notice, /Enter your mailbox domain/);
    state.domains = 'example.test';
    state.refreshSuggestedHost();
    assert.equal(state.imap_host, 'mail.example.test');
    assert.equal(state.notice, '');
});

test('auto-detect identifies Gmail without replacing approved domains', () => {
    const state = make();
    state.domains = 'gmail.com';
    state.detect();
    assert.equal(state.preset, 'gmail');
    assert.equal(state.domains, 'gmail.com');
});

test('auto-detect reports unknown providers without replacing user settings', () => {
    const state = make();
    state.imap_host = 'private.example.test';
    state.detect();
    assert.equal(state.imap_host, 'private.example.test');
    assert.equal(state.preset, 'custom');
    assert.match(state.notice, /No provider preset could be identified/);
});

test('unknown preset identifiers cannot alter form settings', () => {
    const state = make();
    state.select('__proto__');
    assert.equal(state.preset, 'custom');
});
