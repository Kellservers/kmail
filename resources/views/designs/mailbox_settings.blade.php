<x-template-layout title="Mailbox Settings">
<div class="min-h-[1024px] flex flex-col bg-light-background dark:bg-dark-background" data-stitch-vh="min-h-[1024px]===min-h-screen">

    <!-- Persistent Top Navigation -->
    <header class="h-[52px] shrink-0 bg-light-surface dark:bg-dark-surface border-b border-light-outline-variant dark:border-dark-outline-variant px-md flex items-center justify-between gap-md sticky top-0 z-30">
      <div class="flex items-center gap-md">
        <a href="#inbox" class="inline-flex items-center gap-xs px-sm py-xs rounded text-light-on-surface-variant hover:bg-light-surface-container">
          <i data-lucide="arrow-left" class="w-4 h-4"></i>
          <span class="font-label text-label-md" data-design-text-token="label-md">Back to Mail</span>
        </a>
        <span class="w-px h-4 bg-light-outline-variant"></span>
        <span class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="title-md">Mailbox Settings</span>
      </div>
      <div class="flex items-center gap-xs">
        <button type="button" aria-label="Toggle theme" onclick="document.documentElement.classList.toggle(&#39;dark&#39;)" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant hover:bg-light-surface-container"><i data-lucide="moon" class="w-4 h-4"></i></button>
        <div class="flex items-center gap-sm pl-xs pr-sm py-xs rounded border border-light-outline-variant bg-light-surface dark:bg-dark-surface">
          <span class="w-6 h-6 rounded-full bg-light-primary-container text-light-on-primary-container font-label text-label-sm inline-flex items-center justify-center" data-design-text-token="label-sm">AM</span>
          <span class="hidden md:inline font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">alex@northstar.io</span>
        </div>
      </div>
    </header>

    <!-- Categorized Vertical Settings Navigation + Content -->
    <div class="flex-1 w-full max-w-6xl mx-auto p-xl grid grid-cols-1 md:grid-cols-12 gap-xl items-start">

      <!-- Left Vertical Settings Nav (12 Categories) -->
      <aside class="md:col-span-3 rounded-md bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant p-sm">
        <nav aria-label="Settings categories" class="flex flex-col gap-0.5">
          <a href="#general" aria-current="page" class="flex items-center gap-sm px-md py-xs rounded bg-light-surface-container-high text-light-primary font-label text-label-md" data-design-text-token="label-md"><i data-lucide="sliders" class="w-4 h-4"></i><span>General</span></a>
          <a href="#appearance" class="flex items-center gap-sm px-md py-xs rounded text-light-on-surface-variant hover:bg-light-surface-container font-label text-label-md" data-design-text-token="label-md"><i data-lucide="palette" class="w-4 h-4"></i><span>Appearance</span></a>
          <a href="#accounts" class="flex items-center gap-sm px-md py-xs rounded text-light-on-surface-variant hover:bg-light-surface-container font-label text-label-md" data-design-text-token="label-md"><i data-lucide="server" class="w-4 h-4"></i><span>Mailbox Accounts</span></a>
          <a href="#identities" class="flex items-center gap-sm px-md py-xs rounded text-light-on-surface-variant hover:bg-light-surface-container font-label text-label-md" data-design-text-token="label-md"><i data-lucide="user-check" class="w-4 h-4"></i><span>Sending Identities</span></a>
          <a href="#signatures" class="flex items-center gap-sm px-md py-xs rounded text-light-on-surface-variant hover:bg-light-surface-container font-label text-label-md" data-design-text-token="label-md"><i data-lucide="pen-line" class="w-4 h-4"></i><span>Signatures</span></a>
          <a href="#compose" class="flex items-center gap-sm px-md py-xs rounded text-light-on-surface-variant hover:bg-light-surface-container font-label text-label-md" data-design-text-token="label-md"><i data-lucide="square-pen" class="w-4 h-4"></i><span>Compose Preferences</span></a>
          <a href="#filters" class="flex items-center gap-sm px-md py-xs rounded text-light-on-surface-variant hover:bg-light-surface-container font-label text-label-md" data-design-text-token="label-md"><i data-lucide="filter" class="w-4 h-4"></i><span>Filters &amp; Rules</span></a>
          <a href="#spam" class="flex items-center gap-sm px-md py-xs rounded text-light-on-surface-variant hover:bg-light-surface-container font-label text-label-md" data-design-text-token="label-md"><i data-lucide="shield-ban" class="w-4 h-4"></i><span>Spam &amp; Blocked</span></a>
          <a href="#vacation" class="flex items-center gap-sm px-md py-xs rounded text-light-on-surface-variant hover:bg-light-surface-container font-label text-label-md" data-design-text-token="label-md"><i data-lucide="plane" class="w-4 h-4"></i><span>Vacation Responder</span></a>
          <a href="#security" class="flex items-center gap-sm px-md py-xs rounded text-light-on-surface-variant hover:bg-light-surface-container font-label text-label-md" data-design-text-token="label-md"><i data-lucide="lock" class="w-4 h-4"></i><span>Security &amp; Privacy</span></a>
          <a href="#storage" class="flex items-center gap-sm px-md py-xs rounded text-light-on-surface-variant hover:bg-light-surface-container font-label text-label-md" data-design-text-token="label-md"><i data-lucide="hard-drive" class="w-4 h-4"></i><span>Storage &amp; Quota</span></a>
          <a href="#import-export" class="flex items-center gap-sm px-md py-xs rounded text-light-on-surface-variant hover:bg-light-surface-container font-label text-label-md" data-design-text-token="label-md"><i data-lucide="arrow-up-down" class="w-4 h-4"></i><span>Import &amp; Export</span></a>
        </nav>
      </aside>

      <!-- Settings Form Panels -->
      <main class="md:col-span-9 flex flex-col gap-lg">

        <!-- General Settings -->
        <section class="rounded-md bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant p-lg flex flex-col gap-md">
          <div class="pb-sm border-b border-light-outline-variant dark:border-dark-outline-variant">
            <h1 class="font-headline text-headline-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="headline-md">General settings</h1>
            <p class="font-body text-body-sm text-light-on-surface-variant" data-design-text-token="body-sm">Regional preferences, mailbox behavior, and reading pane layout.</p>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-md">
            <label class="flex flex-col gap-xs">
              <span class="font-label text-label-md text-light-on-surface" data-design-text-token="label-md">Language</span>
              <select class="w-full px-md py-sm rounded bg-light-surface border border-light-outline-variant text-body-sm">
                <option>English (US)</option>
                <option>Deutsch</option>
                <option>Français</option>
              </select>
            </label>
            <label class="flex flex-col gap-xs">
              <span class="font-label text-label-md text-light-on-surface" data-design-text-token="label-md">Timezone</span>
              <select class="w-full px-md py-sm rounded bg-light-surface border border-light-outline-variant text-body-sm">
                <option>UTC (Coordinated Universal Time)</option>
                <option>America/Los_Angeles (PST)</option>
                <option>Europe/Berlin (CET)</option>
              </select>
            </label>
            <label class="flex flex-col gap-xs">
              <span class="font-label text-label-md text-light-on-surface" data-design-text-token="label-md">Messages per page</span>
              <select class="w-full px-md py-sm rounded bg-light-surface border border-light-outline-variant text-body-sm tabular-nums">
                <option>25 messages</option>
                <option>50 messages</option>
                <option>100 messages</option>
              </select>
            </label>
            <label class="flex flex-col gap-xs">
              <span class="font-label text-label-md text-light-on-surface" data-design-text-token="label-md">Reading pane position</span>
              <select class="w-full px-md py-sm rounded bg-light-surface border border-light-outline-variant text-body-sm">
                <option>Right (Vertical split)</option>
                <option>Bottom (Horizontal split)</option>
                <option>Off (Full-width list)</option>
              </select>
            </label>
          </div>

          <div class="flex flex-col gap-sm pt-xs">
            <label class="flex items-center justify-between gap-md">
              <span class="font-body text-body-sm text-light-on-surface" data-design-text-token="body-sm">Group messages into conversation threads</span>
              <input type="checkbox" checked class="rounded-sm border-light-outline text-light-primary-container">
            </label>
            <label class="flex items-center justify-between gap-md">
              <span class="font-body text-body-sm text-light-on-surface" data-design-text-token="body-sm">Enable keyboard shortcuts (j/k, e, r, c)</span>
              <input type="checkbox" checked class="rounded-sm border-light-outline text-light-primary-container">
            </label>
            <label class="flex items-center justify-between gap-md">
              <span class="font-body text-body-sm text-light-on-surface" data-design-text-token="body-sm">Desktop notifications for new mail</span>
              <input type="checkbox" checked class="rounded-sm border-light-outline text-light-primary-container">
            </label>
          </div>
        </section>

        <!-- Connected Mailbox Accounts -->
        <section class="rounded-md bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant p-lg flex flex-col gap-md">
          <div class="flex items-center justify-between pb-sm border-b border-light-outline-variant">
            <div>
              <h2 class="font-title text-title-md text-light-on-surface" data-design-text-token="title-md">Connected mailbox accounts</h2>
              <p class="font-body text-body-sm text-light-on-surface-variant" data-design-text-token="body-sm">Manage IMAP/SMTP accounts and unified inbox sync.</p>
            </div>
            <button type="button" class="px-md py-xs rounded border border-light-outline-variant bg-light-surface hover:bg-light-surface-container font-label text-label-md text-light-on-surface shrink-0" data-design-text-token="label-md">Add account</button>
          </div>

          <div class="rounded border border-light-outline-variant divide-y divide-light-outline-variant">
            <div class="px-md py-sm flex flex-wrap items-center justify-between gap-md">
              <div class="flex items-center gap-sm">
                <span class="w-7 h-7 rounded-full bg-light-primary-container text-light-on-primary-container font-label text-label-sm inline-flex items-center justify-center" data-design-text-token="label-sm">AM</span>
                <div>
                  <p class="font-title text-title-sm text-light-on-surface" data-design-text-token="title-sm">alex@northstar.io (Primary)</p>
                  <p class="font-mono text-mono-sm text-light-on-surface-variant" data-design-text-token="mono-sm">imap.northstar.io:993 · TLS</p>
                </div>
              </div>
              <div class="flex items-center gap-sm shrink-0">
                <span class="inline-flex items-center gap-xs px-sm py-0.5 rounded-sm bg-success-container text-on-success-container font-label text-label-sm" data-design-text-token="label-sm">Connected</span>
                <button type="button" class="font-label text-label-sm text-light-on-surface-variant hover:text-light-primary" data-design-text-token="label-sm">Edit</button>
              </div>
            </div>
            <div class="px-md py-sm flex flex-wrap items-center justify-between gap-md">
              <div class="flex items-center gap-sm">
                <span class="w-7 h-7 rounded-full bg-light-secondary-container text-light-on-secondary-container font-label text-label-sm inline-flex items-center justify-center" data-design-text-token="label-sm">NS</span>
                <div>
                  <p class="font-title text-title-sm text-light-on-surface" data-design-text-token="title-sm">security@northstar.io</p>
                  <p class="font-mono text-mono-sm text-light-on-surface-variant" data-design-text-token="mono-sm">eu-imap.northstar.io:993 · TLS</p>
                </div>
              </div>
              <div class="flex items-center gap-sm shrink-0">
                <span class="inline-flex items-center gap-xs px-sm py-0.5 rounded-sm bg-success-container text-on-success-container font-label text-label-sm" data-design-text-token="label-sm">Connected</span>
                <button type="button" class="font-label text-label-sm text-light-on-surface-variant hover:text-light-primary" data-design-text-token="label-sm">Edit</button>
              </div>
            </div>
          </div>
        </section>

        <!-- Save Footer -->
        <div class="flex items-center justify-end gap-sm">
          <button type="button" class="px-lg py-sm rounded border border-light-outline-variant bg-light-surface font-label text-label-lg text-light-on-surface shrink-0" data-design-text-token="label-lg">Reset</button>
          <button data-component-id="button-primary" data-component-type="button" data-component-variant="primary" type="button" class="px-lg py-sm rounded bg-light-primary-container text-light-on-primary-container hover:bg-light-primary font-label text-label-lg shrink-0">
            <span data-design-text-token="label-lg">Save preferences</span>
          </button>
        </div>
      </main>
    </div>
  </div>
</x-template-layout>
