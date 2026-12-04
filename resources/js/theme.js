import { createElement, Moon, Sun } from 'lucide';

const media = window.matchMedia('(prefers-color-scheme: dark)');
const read = () => { try { return document.documentElement.dataset.fixedTheme || localStorage.getItem('kmail.theme') || document.documentElement.dataset.defaultTheme || 'system'; } catch { return document.documentElement.dataset.defaultTheme || 'system'; } };
export function applyTheme(mode = read()) {
    document.documentElement.classList.toggle('dark', mode === 'dark' || (mode === 'system' && media.matches));
    document.documentElement.dataset.theme = mode;
    const dark = document.documentElement.classList.contains('dark');
    document.querySelectorAll('[data-theme-toggle]').forEach(button => {
        button.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
        button.setAttribute('aria-pressed', String(dark));
        if (button.hasAttribute('data-single-theme-icon')) {
            button.replaceChildren(createElement(dark ? Sun : Moon, { class: 'w-4 h-4', 'stroke-width': 1.75, 'aria-hidden': 'true' }));
        }
    });
}
export function setTheme(mode) {
    if (!['system', 'light', 'dark'].includes(mode)) return;
    try { localStorage.setItem('kmail.theme', mode); } catch { /* Preference storage may be unavailable. */ }
    applyTheme(mode);
}
applyTheme();
media.addEventListener('change', () => applyTheme());
window.addEventListener('storage', () => applyTheme());

window.addEventListener('kmail-theme', event => setTheme(event.detail?.mode));
