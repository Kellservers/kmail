import { notify } from './notifications.js';

const serverFields = ['imap_host', 'imap_port', 'imap_encryption', 'smtp_host', 'smtp_port', 'smtp_encryption', 'auth_method'];

export function mailServerPresets(initial, presets) {
    return {
        ...initial,
        preset: Object.hasOwn(presets, initial.preset) ? initial.preset : 'custom',
        notice: '',
        suggestedHost: '',
        get selectedPreset() { return presets[this.preset]; },
        get note() { return this.selectedPreset.note; },
        get requiresOAuth() { return this.preset === 'microsoft365'; },
        init() {
            this.$watch('notice', message => { if (message) notify('info', message); });
            this.$watch('domains', () => this.refreshSuggestedHost());
        },
        domain() {
            const domain = String(this.domains || '').split(',')[0].trim().toLowerCase();
            return /^(?=.{1,253}$)[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?$/.test(domain) ? domain : '';
        },
        select(key) {
            if (!Object.hasOwn(presets, key)) return;
            const preset = presets[key];
            const wasHosting = ['dovecot', 'directadmin', 'cpanel', 'custom'].includes(this.preset);
            const previousHosts = { imap_host: this.imap_host, smtp_host: this.smtp_host };
            this.preset = key;
            this.notice = '';
            this.suggestedHost = '';
            if (preset.host_mode === 'custom') return;
            for (const field of serverFields) this[field] = preset[field];
            if (preset.host_mode === 'manual' && wasHosting) Object.assign(this, previousHosts);
            if (preset.host_mode === 'domain') {
                const host = this.domain() ? `mail.${this.domain()}` : '';
                this.imap_host = host;
                this.smtp_host = host;
                this.suggestedHost = host;
                if (!host) this.notice = 'Enter your mailbox domain to suggest a hosting hostname, or enter the exact server hostnames yourself.';
            }
        },
        refreshSuggestedHost() {
            if (this.selectedPreset.host_mode !== 'domain') return;
            const next = this.domain() ? `mail.${this.domain()}` : '';
            for (const field of ['imap_host', 'smtp_host']) {
                if (!this[field] || this[field] === this.suggestedHost) this[field] = next;
            }
            this.suggestedHost = next;
            if (next && this.notice.startsWith('Enter your mailbox domain')) this.notice = '';
        },
        detect() {
            const domain = this.domain();
            if (['gmail.com', 'googlemail.com'].includes(domain)) return this.select('gmail');
            if (['zoho.com', 'zohomail.com'].includes(domain)) return this.select('zoho');
            if (String(this.imap_host).toLowerCase() === 'imap.gmail.com') return this.select('gmail');
            if (String(this.imap_host).toLowerCase() === 'outlook.office365.com') return this.select('microsoft365');
            this.notice = 'No provider preset could be identified from this domain and hostname. Choose a hosting preset or enter the server settings manually. No connection has been tested.';
        },
    };
}
