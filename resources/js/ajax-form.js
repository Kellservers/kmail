import { createElement, LoaderCircle } from 'lucide';
import { notify } from './notifications.js';

export function loadingText(label) {
    const text = label.trim().replace(/\s+/g, ' ').toLowerCase();
    if (/log out|logout|sign out/.test(text)) return 'Logging out…';
    if (/log in|login/.test(text)) return 'Logging in…';
    if (/sign in/.test(text)) return 'Signing in…';
    if (/register/.test(text)) return 'Creating account…';
    if (/reset password/.test(text)) return 'Resetting password…';
    if (/password reset/.test(text)) return 'Sending reset link…';
    if (/verification|re-send/.test(text)) return 'Sending verification…';
    if (/delete/.test(text)) return 'Deleting…';
    if (/test/.test(text)) return 'Testing…';
    if (/verify/.test(text)) return 'Verifying…';
    if (/finish/.test(text)) return 'Finishing installation…';
    if (/confirm/.test(text)) return 'Confirming…';
    if (/save/.test(text)) return 'Saving…';
    if (/update/.test(text)) return 'Updating…';
    return 'Submitting…';
}

export function responseErrors(payload, status) {
    if (status === 419) return ['Your session expired. Reload the page and try again.'];
    if (status === 429) return ['Too many attempts. Please wait and try again.'];
    if (status >= 500) return ['Kmail could not complete this request. Please try again.'];
    const errors = Object.values(payload.errors ?? {}).flat().map(error => typeof error === 'string' ? error : error.message).filter(Boolean);
    return errors.length ? errors : [payload.message || 'The request failed. Please try again.'];
}

export function ajaxForm(state = {}) {
    return Object.defineProperties({
        submitting: false,
        formErrors: [],
        async submitForm(event) {
            if (this.submitting) return;
            const form = event.currentTarget;
            const button = event.submitter ?? [...form.elements].find(element => element.matches('button:not([type="button"]), input[type="submit"]'));
            const body = new FormData(form);
            if (button?.name) body.append(button.name, button.value);
            const controls = [...form.elements].filter(element => element.matches('button, input[type="submit"], input[type="image"]'));
            // Associated buttons can live outside the form (email verification).
            if (button && !controls.includes(button)) controls.push(button);
            const disabled = controls.map(control => control.disabled);
            const original = button ? [...button.childNodes] : [];
            const oldBusy = button?.getAttribute('aria-busy');
            for (const field of form.querySelectorAll?.('[data-ajax-invalid]') ?? []) {
                field.removeAttribute('aria-invalid');
                field.removeAttribute('data-ajax-invalid');
            }
            let errorType = 'error';
            this.formErrors = [];
            this.submitting = true;
            if (button) {
                const text = button.dataset.loadingText || loadingText(button.textContent || button.value);
                button.replaceChildren(createElement(LoaderCircle, { class: 'inline-block align-middle h-4 w-4 animate-spin shrink-0', 'aria-hidden': 'true', 'stroke-width': 1.75 }), document.createTextNode(` ${text}`));
                button.setAttribute('aria-busy', 'true');
            }
            controls.forEach(control => { control.disabled = true; });
            try {
                const response = await fetch(form.action, {
                    method: form.method.toUpperCase(), body,
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-Kmail-Form': 'true' },
                });
                const payload = response.headers.get('content-type')?.includes('application/json') ? await response.json() : {};
                if (!response.ok) {
                    this.formErrors = responseErrors(payload, response.status);
                    errorType = [419, 429].includes(response.status) ? 'warning' : 'error';
                    for (const name of Object.keys(payload.errors ?? {})) {
                        const field = form.elements.namedItem?.(name);
                        field?.setAttribute?.('aria-invalid', 'true');
                        field?.setAttribute?.('data-ajax-invalid', 'true');
                    }
                } else if (payload.redirect) {
                    const destination = new URL(payload.redirect, window.location.href);
                    if (destination.origin !== window.location.origin) throw new Error('Unexpected redirect');
                    window.location.assign(destination.href);
                    return;
                } else if (typeof payload.message === 'string') {
                    notify(payload.type || 'success', payload.message);
                } else {
                    this.formErrors = ['Unexpected server response. Reload the page before trying again.'];
                }
            } catch {
                this.formErrors = ['Unable to complete the request. Check your connection and try again.'];
            } finally {
                controls.forEach((control, index) => { control.disabled = disabled[index]; });
                if (button) {
                    button.replaceChildren(...original);
                    if (oldBusy === null) button.removeAttribute('aria-busy');
                    else button.setAttribute('aria-busy', oldBusy);
                }
                this.submitting = false;
            }
            if (this.formErrors.length) notify(errorType, this.formErrors.join('\n'));
            this.$nextTick(() => form.querySelector('[aria-invalid="true"]')?.focus());
        },
    }, Object.getOwnPropertyDescriptors(state));
}
