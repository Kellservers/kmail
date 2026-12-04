import { notify } from './notifications.js';

export function contactsManager(config) {
    let controller;
    return {
        contacts: [], groups: [], query: '', page: 1, hasMore: false, total: 0, loading: false, action: '',
        contactId: null, name: '', emails: '', groupId: null, groupName: '', groupContacts: [],
        init() { this.load(); this.loadGroups(); }, destroy() { controller?.abort(); },
        async request(path, method = 'GET', payload = null) {
            const response = await fetch(config.base + path, { method, headers: { Accept: 'application/json', ...(payload instanceof FormData ? {} : { 'Content-Type': 'application/json' }), 'X-CSRF-TOKEN': config.csrf }, ...(payload ? { body: payload instanceof FormData ? payload : JSON.stringify(payload) } : {}) });
            const result = await response.json();
            if (!response.ok) throw new Error(result.errors?.[0]?.message || 'Contact action failed. Check the form and try again.');
            return result;
        },
        async load(page = 1) {
            controller?.abort(); controller = new AbortController(); const current = controller;
            this.loading = true;
            try {
                const response = await fetch(`${config.base}/contacts?q=${encodeURIComponent(this.query)}&page=${page}`, { signal: current.signal, headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error('Could not load contacts.');
                const result = await response.json(); if (current !== controller) return;
                this.contacts = result.data; this.page = result.meta.page; this.hasMore = result.meta.has_more; this.total = result.meta.total;
            } catch (error) { if (error.name !== 'AbortError') notify('error', error.message); }
            finally { if (current === controller) this.loading = false; }
        },
        async loadGroups() { try { this.groups = (await this.request('/contact-groups')).data; } catch (error) { notify('error', error.message); } },
        async save() {
            if (this.action) return; this.action = 'Saving contact…';
            try {
                await this.request(`/contacts${this.contactId ? '/' + this.contactId : ''}`, this.contactId ? 'PATCH' : 'POST', { name: this.name, emails: this.emails.split(',').map(value => value.trim()).filter(Boolean) });
                this.contactId = null; this.name = ''; this.emails = ''; await this.load(); notify('success', 'Contact saved.');
            } catch (error) { notify('error', error.message); } finally { this.action = ''; }
        },
        async remove(contact) {
            if (this.action || !window.confirm(`Delete contact "${contact.name}"?`)) return; this.action = 'Deleting contact…';
            try { await this.request(`/contacts/${contact.id}`, 'DELETE', { confirmed: true }); await this.load(); await this.loadGroups(); notify('success', 'Contact deleted.'); }
            catch (error) { notify('error', error.message); } finally { this.action = ''; }
        },
        async importContacts(file) {
            if (!file || this.action) return; this.action = 'Importing contacts…';
            try { const data = new FormData(); data.append('file', file); await this.request('/contacts/import', 'POST', data); await this.load(); notify('success', 'Contacts imported.'); }
            catch (error) { notify('error', error.message); } finally { this.action = ''; }
        },
        async exportContacts() {
            if (this.action) return; this.action = 'Exporting contacts…';
            try { const response = await fetch(config.base + '/contacts/export'); if (!response.ok) throw new Error('Could not export contacts.'); const url = URL.createObjectURL(await response.blob()); const link = document.createElement('a'); link.href = url; link.download = 'kmail-contacts.csv'; link.click(); setTimeout(() => URL.revokeObjectURL(url), 1000); }
            catch (error) { notify('error', error.message); } finally { this.action = ''; }
        },
        async saveGroup() {
            if (this.action) return; this.action = 'Saving group…';
            try { await this.request('/contact-groups', 'POST', { id: this.groupId, name: this.groupName, contacts: this.groupContacts }); this.groupId = null; this.groupName = ''; this.groupContacts = []; await this.loadGroups(); notify('success', 'Group saved.'); }
            catch (error) { notify('error', error.message); } finally { this.action = ''; }
        },
        async deleteGroup(group) {
            if (this.action || !window.confirm(`Delete group "${group.name}"? Contacts will remain.`)) return; this.action = 'Deleting group…';
            try { await this.request(`/contact-groups/${group.id}`, 'DELETE', { confirmed: true }); await this.loadGroups(); notify('success', 'Group deleted.'); }
            catch (error) { notify('error', error.message); } finally { this.action = ''; }
        },
    };
}
