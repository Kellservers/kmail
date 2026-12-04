import { createIcons, AlertCircle, AlertTriangle, CheckCircle2, Info, X } from 'lucide';

const types = ['success', 'info', 'warning', 'error'];

export function createToastStore() {
    let nextId = 0;
    const timers = new Map();
    return {
        items: [],
        add(type, message) {
            if (typeof message !== 'string' || !message.trim()) return null;
            type = types.includes(type) ? type : 'info';
            const existing = this.items.find(item => item.type === type && item.message === message);
            if (existing) return existing.id;
            const toast = { id: ++nextId, type, message, visible: false, hovered: false, focused: false,
                remaining: type === 'error' ? 0 : type === 'warning' ? 10000 : 6000, startedAt: 0 };
            this.items.push(toast);
            // Bound the stack without discarding errors that need attention.
            const transient = this.items.filter(item => item.type !== 'error');
            if (transient.length > 5) this.dismiss(transient[0].id);
            return toast.id;
        },
        show(id) {
            const toast = this.items.find(item => item.id === id);
            if (!toast) return;
            toast.visible = true;
            this.resume(id);
        },
        pause(id, reason) {
            const toast = this.items.find(item => item.id === id);
            if (!toast) return;
            toast[reason] = true;
            if (timers.has(id)) {
                clearTimeout(timers.get(id));
                timers.delete(id);
                toast.remaining = Math.max(1, toast.remaining - (Date.now() - toast.startedAt));
            }
        },
        resume(id, reason) {
            const toast = this.items.find(item => item.id === id);
            if (!toast) return;
            if (reason) toast[reason] = false;
            if (!toast.visible || toast.hovered || toast.focused || !toast.remaining || timers.has(id)) return;
            toast.startedAt = Date.now();
            timers.set(id, setTimeout(() => this.dismiss(id), toast.remaining));
        },
        dismiss(id) {
            clearTimeout(timers.get(id));
            timers.delete(id);
            this.items = this.items.filter(item => item.id !== id);
        },
    };
}

export function notify(type, message) {
    if (typeof window !== 'undefined') window.Alpine?.store('toasts')?.add(type, message);
}

export function toastNotifications(initial = []) {
    return {
        init() { initial.forEach(toast => this.$store.toasts.add(toast.type, toast.message)); },
        mount(element, id) {
            this.$nextTick(() => {
                createIcons({ root: element, icons: { AlertCircle, AlertTriangle, CheckCircle2, Info, X }, attrs: { 'stroke-width': 1.75, 'aria-hidden': 'true' } });
                this.$store.toasts.show(id);
            });
        },
    };
}
