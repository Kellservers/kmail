import '@fontsource/inter/400.css';
import '@fontsource/inter/500.css';
import '@fontsource/inter/600.css';
import '@fontsource/inter/700.css';
import '@fontsource/jetbrains-mono/400.css';
import '@fontsource/jetbrains-mono/500.css';
import Alpine from 'alpinejs';
import { ajaxForm } from './ajax-form';
import { contactsManager } from './contacts-manager.js';
Alpine.data('contactsManager', contactsManager);
import { signatureEditor } from './signature-editor.js';
Alpine.data('signatureEditor', signatureEditor);
import { mailComposer } from './mail-composer.js';
Alpine.data('mailComposer', mailComposer);
import { inboxDesign } from './inbox-design.js';
Alpine.data('inboxDesign', inboxDesign);
import { createToastStore, toastNotifications } from './notifications';
Alpine.store('toasts', createToastStore());
Alpine.data('toastNotifications', toastNotifications);
Alpine.data('ajaxForm', ajaxForm);
import { mailServerPresets } from './mail-server-presets';
Alpine.data('mailServerPresets', mailServerPresets);
import { createIcons, AlertTriangle, Info, AlertCircle, AlignLeft, Archive, ArrowLeft, ArrowRight, ArrowUpDown, Bell, Bold, Bookmark, Building2, CalendarClock, Check, CheckCircle2, ChevronDown, ChevronLeft, ChevronRight, Clock, Download, Eye, EyeOff, FileCheck, FileCode, FilePlus2, FileText, Filter, Folder, FolderCog, FolderOpen, Forward, HardDrive, Image, ImageOff, Inbox, Italic, KeyRound, LayoutTemplate, Link, List, ListOrdered, LoaderCircle, Lock, Mail, MailOpen, Mails, Maximize2, Menu, Minimize2, Minus, Moon, MoreVertical, Palette, PanelLeft, Paperclip, PenLine, Plane, PlugZap, Plus, Printer, Redo2, RefreshCw, Reply, ReplyAll, Save, Search, Send, SendHorizontal, Server, Settings, ShieldAlert, ShieldBan, ShieldCheck, Sliders, SlidersHorizontal, Smile, SquarePen, Star, Strikethrough, Sun, SunMoon, Table, Tag, Trash2, Underline, Undo2, UploadCloud, UserCheck, Users, Wand2, X } from 'lucide';
import { applyTheme, setTheme } from './theme';
Alpine.data('dialog', () => ({ open: false, previous: null,
    show() { this.previous = document.activeElement; this.open = true; this.$nextTick(() => this.$refs.panel.querySelector('button, input, a, select')?.focus()); },
    close() { this.open = false; this.previous?.focus(); },
    trap(event) { const items = [...this.$refs.panel.querySelectorAll('button, input, a, select, textarea, [tabindex="0"]')].filter(el => !el.disabled && el.offsetParent !== null); if (!items.length) { event.preventDefault(); return; } const first = items[0], last = items.at(-1); if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); } else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); } },
}));
window.Alpine = Alpine;
applyTheme();
Alpine.start();
createIcons({ icons: { AlertTriangle, Info, AlertCircle, AlignLeft, Archive, ArrowLeft, ArrowRight, ArrowUpDown, Bell, Bold, Bookmark, Building2, CalendarClock, Check, CheckCircle2, ChevronDown, ChevronLeft, ChevronRight, Clock, Download, Eye, EyeOff, FileCheck, FileCode, FilePlus2, FileText, Filter, Folder, FolderCog, FolderOpen, Forward, HardDrive, Image, ImageOff, Inbox, Italic, KeyRound, LayoutTemplate, Link, List, ListOrdered, LoaderCircle, Lock, Mail, MailOpen, Mails, Maximize2, Menu, Minimize2, Minus, Moon, MoreVertical, Palette, PanelLeft, Paperclip, PenLine, Plane, PlugZap, Plus, Printer, Redo2, RefreshCw, Reply, ReplyAll, Save, Search, Send, SendHorizontal, Server, Settings, ShieldAlert, ShieldBan, ShieldCheck, Sliders, SlidersHorizontal, Smile, SquarePen, Star, Strikethrough, Sun, SunMoon, Table, Tag, Trash2, Underline, Undo2, UploadCloud, UserCheck, Users, Wand2, X }, attrs: { 'stroke-width': 1.75, 'aria-hidden': 'true' } });

document.querySelectorAll('[data-theme-toggle]').forEach(button => button.addEventListener('click', () => setTheme(document.documentElement.classList.contains('dark') ? 'light' : 'dark')));
