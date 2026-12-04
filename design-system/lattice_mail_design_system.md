---
name: "Kmail — Design System"
description: "Compact, high-density, indigo-and-slate SaaS design system for a self-hosted Laravel, Blade, Tailwind CSS, and Alpine.js webmail application."
---

## Overview

**Kmail** is a self-hosted, commercially distributable webmail client combining Roundcube's configurability, Gmail's keyboard-driven productivity, and the crisp polish of modern SaaS tools. Designed for engineering teams, agencies, and organizations running their own mail infrastructure, the interface prioritizes speed, scannability, and information density over decorative flair.

The visual language is **Corporate / Modern Minimalist**: neutral slate surfaces, sharp 1px structural borders, moderate corner radii, and an indigo primary accent reserved for primary actions, active states, and focus rings. Both light and dark modes are first-class citizens, calibrated for long reading and triage sessions without eye strain.

## Colors

The palette pairs an Indigo primary (`#3525CD` in light mode, `#A5B4FC` in dark mode, with `#4F46E5` primary container) against neutral slate-tinted surfaces and crisp semantic status indicators for server diagnostics, authentication checks, and delivery states.

- **Primary:** Indigo (`#3525CD` / `#4F46E5`) for primary buttons (Compose, Sign In, Send, Save), active folder indicators, unread markers, and focus rings.
- **Surfaces:** Neutral cool-slate tiers (`surface`, `surface-container-low`, `surface-container`, `surface-container-high`) create clear pane separation between sidebar, message list, and reading pane without heavy drop shadows.
- **Semantic Status:** Emerald for verified connections and passing checks, Amber for warnings and snoozed states, and Crimson for errors, spam, and destructive actions. Never used decoratively.

```yaml
colors:
  success: "#15803D"
  on-success: "#FFFFFF"
  success-container: "#DCFCE7"
  on-success-container: "#14532D"
  warning: "#B45309"
  on-warning: "#FFFFFF"
  warning-container: "#FEF3C7"
  on-warning-container: "#78350F"
  info: "#1D4ED8"
  on-info: "#FFFFFF"
  info-container: "#DBEAFE"
  on-info-container: "#1E3A8A"
  light:
    primary: "#3525CD"
    on-primary: "#FFFFFF"
    primary-container: "#4F46E5"
    on-primary-container: "#FFFFFF"
    secondary: "#475569"
    on-secondary: "#FFFFFF"
    secondary-container: "#E2E8F0"
    on-secondary-container: "#1E293B"
    tertiary: "#7E3000"
    on-tertiary: "#FFFFFF"
    tertiary-container: "#FFDBCC"
    on-tertiary-container: "#571F00"
    error: "#BA1A1A"
    on-error: "#FFFFFF"
    error-container: "#FFDAD6"
    on-error-container: "#93000A"
    background: "#F8FAFC"
    on-background: "#0F172A"
    surface: "#FFFFFF"
    surface-dim: "#E2E8F0"
    surface-bright: "#FFFFFF"
    surface-container-lowest: "#FFFFFF"
    surface-container-low: "#F8FAFC"
    surface-container: "#F1F5F9"
    surface-container-high: "#E2E8F0"
    surface-container-highest: "#CBD5E1"
    on-surface: "#0F172A"
    surface-variant: "#F1F5F9"
    on-surface-variant: "#475569"
    outline: "#64748B"
    outline-variant: "#CBD5E1"
    inverse-surface: "#1E293B"
    inverse-on-surface: "#F8FAFC"
    inverse-primary: "#C3C0FF"
    shadow: "#0F172A"
    scrim: "#0F172A"
  dark:
    primary: "#A5B4FC"
    on-primary: "#1E1B4B"
    primary-container: "#4F46E5"
    on-primary-container: "#FFFFFF"
    secondary: "#94A3B8"
    on-secondary: "#0F172A"
    secondary-container: "#334155"
    on-secondary-container: "#E2E8F0"
    tertiary: "#FFB695"
    on-tertiary: "#571F00"
    tertiary-container: "#7B2F00"
    on-tertiary-container: "#FFDBCC"
    error: "#FCA5A5"
    on-error: "#450A0A"
    error-container: "#7F1D1D"
    on-error-container: "#FEE2E2"
    background: "#0B0F19"
    on-background: "#F1F5F9"
    surface: "#111827"
    surface-dim: "#0B0F19"
    surface-bright: "#1F2937"
    surface-container-lowest: "#0B0F19"
    surface-container-low: "#111827"
    surface-container: "#1E293B"
    surface-container-high: "#273549"
    surface-container-highest: "#334155"
    on-surface: "#F1F5F9"
    surface-variant: "#1E293B"
    on-surface-variant: "#94A3B8"
    outline: "#64748B"
    outline-variant: "#334155"
    inverse-surface: "#F1F5F9"
    inverse-on-surface: "#0F172A"
    inverse-primary: "#4F46E5"
    shadow: "#000000"
    scrim: "#000000"
```

## Typography

**Inter** is used for all interface headings, navigation, message lists, and email body copy due to its high x-height, crisp screen rendering at 12px–14px, and built-in `tabular-nums` support for timestamps, quotas, and port numbers. **JetBrains Mono** is reserved for email headers, raw message source, IMAP/SMTP hostnames, ports, and server logs.

Icons: Lucide

```yaml
typography:
  headline-lg:
    fontFamily: "Inter"
    fontSize: 24px
    fontWeight: 600
    lineHeight: 32px
    letterSpacing: -0.3px
  headline-lg-mobile:
    fontFamily: "Inter"
    fontSize: 20px
    fontWeight: 600
    lineHeight: 28px
    letterSpacing: -0.2px
  headline-md:
    fontFamily: "Inter"
    fontSize: 18px
    fontWeight: 600
    lineHeight: 26px
    letterSpacing: -0.2px
  headline-md-mobile:
    fontFamily: "Inter"
    fontSize: 16px
    fontWeight: 600
    lineHeight: 24px
    letterSpacing: -0.1px
  title-md:
    fontFamily: "Inter"
    fontSize: 15px
    fontWeight: 600
    lineHeight: 22px
    letterSpacing: -0.1px
  title-sm:
    fontFamily: "Inter"
    fontSize: 13px
    fontWeight: 600
    lineHeight: 18px
    letterSpacing: 0px
  body-md:
    fontFamily: "Inter"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 20px
    letterSpacing: 0px
  body-sm:
    fontFamily: "Inter"
    fontSize: 13px
    fontWeight: 400
    lineHeight: 18px
    letterSpacing: 0px
  label-lg:
    fontFamily: "Inter"
    fontSize: 13px
    fontWeight: 500
    lineHeight: 18px
    letterSpacing: 0px
  label-md:
    fontFamily: "Inter"
    fontSize: 12px
    fontWeight: 500
    lineHeight: 16px
    letterSpacing: 0px
  label-sm:
    fontFamily: "Inter"
    fontSize: 11px
    fontWeight: 500
    lineHeight: 14px
    letterSpacing: 0.2px
  mono-sm:
    fontFamily: "JetBrains Mono"
    fontSize: 12px
    fontWeight: 400
    lineHeight: 18px
    letterSpacing: 0px
```

## Layout & Spacing

The application uses a **Fluid Workspace Grid** for the main webmail shell (persistent 240px collapsible sidebar + fluid message list + reading pane) and a **Centered Single-Column Container** (`max-w-3xl` for the Installation Wizard, `max-w-md` for Login, `max-w-5xl` for Settings).

Spacing follows a strict **4px base unit** (`4px`, `8px`, `12px`, `16px`, `20px`, `24px`, `32px`) tuned for compact, high-density productivity. Message rows use tight vertical padding (`10px`–`12px`) in comfortable mode and `6px`–`8px` in compact mode so 12–16 messages fit comfortably above the fold on a 1280×1024 desktop viewport.

```yaml
spacing:
  xs: 4px
  sm: 8px
  md: 12px
  lg: 16px
  xl: 24px
  2xl: 32px
  sidebar: 240px
  topbar: 52px
```

## Elevation & Depth

Kmail uses **Crisp 1px Structural Borders** (`border-light-outline-variant dark:border-dark-outline-variant`) combined with subtle **Tonal Surface Stepping** (`surface-container-low` for sidebars and toolbars, `surface` for primary reading and list panes) rather than heavy shadows or translucent blurs. Ambient shadows (`shadow-sm` or `shadow-md`) are reserved strictly for floating elements: dropdown menus, tooltips, the floating compose window, and modal dialogs.

## Shapes

Corner radii are **moderate and utilitarian**—sharp enough to feel precise and technical, soft enough to remain approachable. Buttons, inputs, and sidebar items use `6px` (`DEFAULT`); cards, modals, and compose windows use `8px` (`md`); tiny badges and checkboxes use `4px` (`sm`); avatars and status dots use `9999px` (`full`).

```yaml
rounded:
  sm: 4px
  DEFAULT: 6px
  md: 8px
  lg: 10px
  full: 9999px
```

## Motion & Micro-interaction

Interactions are **crisp and immediate** so keyboard navigation, bulk selection, and folder switching never feel sluggish. Hover states and checkbox toggles resolve in `100ms`; dropdowns, tooltips, and toast notifications enter in `150ms`; slide-out mobile drawers and modal sheets enter in `200ms`. Nothing animates purely for decoration, and `prefers-reduced-motion` is respected.

```yaml
motion:
  state-change:
    duration: 100ms
    delay: 0ms
    timingFunction: ease-out
  surface-enter:
    duration: 150ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
  drawer-slide:
    duration: 200ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
```

## Voice & Content Strategy

- **Tone:** Direct, technical, and calm—like a well-maintained developer tool. Never chatty or promotional.
- **Capitalisation:** Sentence case for all labels, navigation items, settings descriptions, and toast messages ("Move to folder", "Test connection", "Empty trash").
- **Action Labels:** Explicit verb-noun phrases ("Send message", "Save draft", "Test IMAP connection", "Revoke session") rather than generic "OK" or "Submit".
- **Formatting:** Timestamps, unread counts, storage quotas, and port numbers always use `tabular-nums`. Relative times use compact format (`10:42 AM`, `Yesterday`, `Dec 1`).

## Components

The supplied `*/code.html` screen files are the visual source of truth. Preserve their markup, layout, utility classes, colors, typography, spacing, and icon placement when converting them to Blade. Do not replace them with a newly designed shell or component gallery.

- `webmail_login/code.html`: authentication card and utility bar.
- `installation_wizard_step_4_mail_server/code.html`: installer shell and mail configuration form.
- `webmail_inbox_vertical_split/code.html`: desktop mailbox shell and reader.
- `mobile_inbox_dark_mode/code.html`: mobile dark inbox.
- `mailbox_settings/code.html`: settings layout.
- `advanced_email_search_results/code.html`: search results.
- `compose_email_full_screen_composer/code.html`: fullscreen composer.
- `compose_email_floating_undo_send/code.html`: floating composer and undo notification.

`resources/views/designs/` contains direct Blade conversions for local reference. `/design-system` displays the supplied inbox; `/design-system/{screen-directory}` displays a specific reference in local/testing environments. Sample data on these reference routes is not live mailbox content.

`resources/js/design-tokens.js` copies the Tailwind configuration from the supplied HTML. Fonts and icons are bundled locally through Vite. Backend bindings, validation messages, Kmail branding, and capability restrictions may be added while preserving the supplied presentation. Where a screen has no supplied template, reuse the supplied installer or authentication shell and controls.

There is no application administrator account. Production mail connections require TLS and certificate verification. Unimplemented provider actions must not appear functional.

## Do's and Don'ts

- **DO** keep layouts compact, scannable, and information-dense with clear 1px borders.
- **DO** support both light and dark mode classes (`bg-light-surface dark:bg-dark-surface`) on every surface and text element.
- **DO** use Lucide-style 1.75px stroke outline icons consistently at `16px`–`18px` for UI controls.
- **DON'T** use oversized headings (`> 24px`), excessive whitespace, or decorative dashboard cards.
- **DON'T** use gradients, glassmorphism (`backdrop-blur`), neon glows, or pill-shaped (`rounded-full`) containers on cards or buttons.
