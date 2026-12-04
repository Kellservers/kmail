<x-template-layout title="Installation Wizard — Mail Server Configuration">
<div class="min-h-[1024px] flex flex-col p-xl max-w-4xl mx-auto gap-xl" data-stitch-vh="min-h-[1024px]===min-h-screen">

    <!-- Wizard Header + 7-Step Progress -->
    <header class="flex flex-col gap-lg">
      <div class="flex items-center justify-between">
        <div class="flex items-center gap-sm">
          <span class="w-7 h-7 rounded bg-light-primary-container dark:bg-dark-primary-container text-light-on-primary-container dark:text-dark-on-primary-container inline-flex items-center justify-center">
            <i data-lucide="mail" class="w-4 h-4"></i>
          </span>
          <span class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="title-md">Kmail Installer</span>
        </div>
        <span class="font-label text-label-md text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums" data-design-text-token="label-md">Step 4 of 7</span>
      </div>

      <!-- 7-Step Progress Bar -->
      <nav aria-label="Installation steps" class="grid grid-cols-7 gap-xs">
        <div class="flex flex-col gap-xs">
          <div class="h-1.5 rounded-full bg-success"></div>
          <span class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant truncate" data-design-text-token="label-sm">1. Welcome</span>
        </div>
        <div class="flex flex-col gap-xs">
          <div class="h-1.5 rounded-full bg-success"></div>
          <span class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant truncate" data-design-text-token="label-sm">2. System</span>
        </div>
        <div class="flex flex-col gap-xs">
          <div class="h-1.5 rounded-full bg-success"></div>
          <span class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant truncate" data-design-text-token="label-sm">3. Database</span>
        </div>
        <div class="flex flex-col gap-xs">
          <div class="h-1.5 rounded-full bg-light-primary-container dark:bg-dark-primary-container"></div>
          <span class="font-title text-title-sm text-light-primary dark:text-dark-primary truncate" data-design-text-token="title-sm">4. Mail</span>
        </div>
        <div class="flex flex-col gap-xs">
          <div class="h-1.5 rounded-full bg-light-surface-container-high dark:bg-dark-surface-container-high"></div>
          <span class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant truncate" data-design-text-token="label-sm">5. App</span>
        </div>
        <div class="flex flex-col gap-xs">
          <div class="h-1.5 rounded-full bg-light-surface-container-high dark:bg-dark-surface-container-high"></div>
          <span class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant truncate" data-design-text-token="label-sm">6. Review</span>
        </div>
        <div class="flex flex-col gap-xs">
          <div class="h-1.5 rounded-full bg-light-surface-container-high dark:bg-dark-surface-container-high"></div>
          <span class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant truncate" data-design-text-token="label-sm">7. Done</span>
        </div>
      </nav>
    </header>

    <!-- Main Configuration Form -->
    <main class="flex flex-col gap-lg">
      <div class="flex flex-wrap items-center justify-between gap-md">
        <div class="flex flex-col gap-xs">
          <h1 class="font-headline text-headline-lg text-light-on-surface dark:text-dark-on-surface" data-design-text-token="headline-lg">Mail server configuration</h1>
          <p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant" data-design-text-token="body-sm">
            Select a server preset or configure IMAP, SMTP, and ManageSieve endpoints manually.
          </p>
        </div>
        <button type="button" class="inline-flex items-center gap-xs px-md py-sm rounded border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-low font-label text-label-md text-light-on-surface dark:text-dark-on-surface shrink-0" data-design-text-token="label-md">
          <i data-lucide="wand-2" class="w-4 h-4"></i>
          <span>Auto-detect settings</span>
        </button>
      </div>

      <!-- Server Presets -->
      <div class="rounded-md bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant p-lg flex flex-col gap-sm">
        <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Mail server presets</span>
        <div class="flex flex-wrap gap-sm">
          <button type="button" class="px-md py-xs rounded border border-light-primary dark:border-dark-primary bg-light-surface-container dark:bg-dark-surface-container text-light-primary dark:text-dark-primary font-label text-label-md" data-design-text-token="label-md">Dovecot / Postfix</button>
          <button type="button" class="px-md py-xs rounded border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container-low font-label text-label-md" data-design-text-token="label-md">DirectAdmin</button>
          <button type="button" class="px-md py-xs rounded border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container-low font-label text-label-md" data-design-text-token="label-md">cPanel</button>
          <button type="button" class="px-md py-xs rounded border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container-low font-label text-label-md" data-design-text-token="label-md">Gmail</button>
          <button type="button" class="px-md py-xs rounded border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container-low font-label text-label-md" data-design-text-token="label-md">Microsoft 365</button>
          <button type="button" class="px-md py-xs rounded border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container-low font-label text-label-md" data-design-text-token="label-md">Zoho Mail</button>
          <button type="button" class="px-md py-xs rounded border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container-low font-label text-label-md" data-design-text-token="label-md">Custom</button>
        </div>
      </div>

      <!-- Incoming Mail (IMAP) -->
      <section class="rounded-md bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant p-lg flex flex-col gap-md">
        <div class="flex flex-wrap items-center justify-between gap-sm pb-sm border-b border-light-outline-variant dark:border-dark-outline-variant">
          <div class="flex items-center gap-sm">
            <i data-lucide="inbox" class="w-4 h-4 text-light-primary dark:text-dark-primary"></i>
            <h2 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="title-md">Incoming mail (IMAP)</h2>
          </div>
          <span data-component-id="badge-success" data-component-type="badge" data-component-variant="success" class="inline-flex items-center gap-xs px-sm py-0.5 rounded-sm bg-success-container text-on-success-container shrink-0">
            <i data-lucide="check-circle-2" class="w-3.5 h-3.5" aria-hidden="true"></i>
            <span class="font-label text-label-sm" data-design-text-token="label-sm">TLS verification required</span>
          </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-md">
          <label class="md:col-span-2 flex flex-col gap-xs">
            <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Server hostname</span>
            <input type="text" value="imap.northstar.io" class="w-full px-md py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant font-mono text-mono-sm text-light-on-surface dark:text-dark-on-surface">
          </label>
          <label class="flex flex-col gap-xs">
            <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Port</span>
            <input type="number" value="993" class="w-full px-md py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant font-mono text-mono-sm text-light-on-surface dark:text-dark-on-surface tabular-nums">
          </label>
          <label class="flex flex-col gap-xs">
            <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Encryption</span>
            <select class="w-full px-md py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant text-body-sm font-body text-light-on-surface dark:text-dark-on-surface">
              <option>SSL / TLS</option>
              <option>STARTTLS</option>
              
            </select>
          </label>
          <label class="md:col-span-2 flex flex-col gap-xs">
            <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Username format</span>
            <select class="w-full px-md py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant text-body-sm font-body text-light-on-surface dark:text-dark-on-surface">
              <option>Full email address (user@domain.com)</option>
              <option>Local part only (user)</option>
            </select>
          </label>
          <label class="md:col-span-2 flex flex-col gap-xs">
            <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Authentication method</span>
            <select class="w-full px-md py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant text-body-sm font-body text-light-on-surface dark:text-dark-on-surface">
              <option>AUTO (PLAIN / LOGIN)</option>
              <option>CRAM-MD5</option>
              <option>XOAUTH2</option>
            </select>
          </label>
        </div>

        <label class="inline-flex items-center gap-sm cursor-pointer">
          <input type="checkbox" disabled checked class="rounded-sm border-light-outline dark:border-dark-outline text-light-primary-container focus:ring-light-primary">
          <span class="font-body text-body-sm text-light-on-surface dark:text-dark-on-surface" data-design-text-token="body-sm">Certificate verification is required</span>
        </label>
      </section>

      <!-- Outgoing Mail (SMTP) -->
      <section class="rounded-md bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant p-lg flex flex-col gap-md">
        <div class="flex flex-wrap items-center justify-between gap-sm pb-sm border-b border-light-outline-variant dark:border-dark-outline-variant">
          <div class="flex items-center gap-sm">
            <i data-lucide="send" class="w-4 h-4 text-light-primary dark:text-dark-primary"></i>
            <h2 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="title-md">Outgoing mail (SMTP)</h2>
          </div>
          <span class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant" data-design-text-token="label-sm">Ready to test</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-md">
          <label class="md:col-span-2 flex flex-col gap-xs">
            <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Server hostname</span>
            <input type="text" value="smtp.northstar.io" class="w-full px-md py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant font-mono text-mono-sm text-light-on-surface dark:text-dark-on-surface">
          </label>
          <label class="flex flex-col gap-xs">
            <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Port</span>
            <input type="number" value="587" class="w-full px-md py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant font-mono text-mono-sm text-light-on-surface dark:text-dark-on-surface tabular-nums">
          </label>
          <label class="flex flex-col gap-xs">
            <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Encryption</span>
            <select class="w-full px-md py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant text-body-sm font-body text-light-on-surface dark:text-dark-on-surface">
              <option>STARTTLS</option>
              <option>SSL / TLS</option>
              
            </select>
          </label>
        </div>

        <div class="flex flex-wrap items-center gap-lg">
          <label class="inline-flex items-center gap-sm cursor-pointer">
            <input type="checkbox" checked class="rounded-sm border-light-outline dark:border-dark-outline text-light-primary-container focus:ring-light-primary">
            <span class="font-body text-body-sm text-light-on-surface dark:text-dark-on-surface" data-design-text-token="body-sm">Require SMTP authentication</span>
          </label>
          <label class="inline-flex items-center gap-sm cursor-pointer">
            <input type="checkbox" checked class="rounded-sm border-light-outline dark:border-dark-outline text-light-primary-container focus:ring-light-primary">
            <span class="font-body text-body-sm text-light-on-surface dark:text-dark-on-surface" data-design-text-token="body-sm">Use incoming IMAP credentials</span>
          </label>
        </div>
      </section>

      <!-- ManageSieve (Optional) -->
      <section class="rounded-md bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant p-lg flex flex-col gap-md">
        <div class="flex flex-wrap items-center justify-between gap-sm pb-sm border-b border-light-outline-variant dark:border-dark-outline-variant">
          <div class="flex items-center gap-sm">
            <i data-lucide="filter" class="w-4 h-4 text-light-on-surface-variant dark:text-dark-on-surface-variant"></i>
            <h2 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="title-md">ManageSieve (optional)</h2>
          </div>
          <label class="inline-flex items-center gap-sm cursor-pointer">
            <input type="checkbox" checked class="rounded-sm border-light-outline dark:border-dark-outline text-light-primary-container focus:ring-light-primary">
            <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Enable server-side filters</span>
          </label>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-md">
          <label class="md:col-span-2 flex flex-col gap-xs">
            <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">ManageSieve hostname</span>
            <input type="text" value="imap.northstar.io" class="w-full px-md py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant font-mono text-mono-sm text-light-on-surface dark:text-dark-on-surface">
          </label>
          <label class="flex flex-col gap-xs">
            <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Port</span>
            <input type="number" value="4190" class="w-full px-md py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant font-mono text-mono-sm text-light-on-surface dark:text-dark-on-surface tabular-nums">
          </label>
          <label class="flex flex-col gap-xs">
            <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Encryption</span>
            <select class="w-full px-md py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant text-body-sm font-body text-light-on-surface dark:text-dark-on-surface">
              <option>STARTTLS</option>
              <option>SSL / TLS</option>
              
            </select>
          </label>
        </div>
      </section>

      <!-- Footer Navigation -->
      <footer class="flex flex-col sm:flex-row sm:items-center justify-between gap-sm pt-sm">
        <button data-component-id="button-secondary" data-component-type="button" data-component-variant="secondary" type="button" class="inline-flex items-center justify-center gap-sm px-lg py-sm rounded bg-light-surface dark:bg-dark-surface text-light-on-surface dark:text-dark-on-surface border border-light-outline-variant dark:border-dark-outline-variant hover:bg-light-surface-container shrink-0">
          <i data-lucide="arrow-left" class="w-4 h-4"></i>
          <span class="font-label text-label-lg" data-design-text-token="label-lg">Back</span>
        </button>

        <div class="flex flex-col sm:flex-row sm:items-center gap-sm">
          <button data-component-id="button-secondary" data-component-type="button" data-component-variant="secondary" type="button" class="inline-flex items-center justify-center gap-sm px-lg py-sm rounded bg-light-surface dark:bg-dark-surface text-light-on-surface dark:text-dark-on-surface border border-light-outline-variant dark:border-dark-outline-variant hover:bg-light-surface-container shrink-0">
            <i data-lucide="plug-zap" class="w-4 h-4"></i>
            <span class="font-label text-label-lg" data-design-text-token="label-lg">Test connections</span>
          </button>
          <button data-component-id="button-primary" data-component-type="button" data-component-variant="primary" type="button" class="inline-flex items-center justify-center gap-sm px-lg py-sm rounded bg-light-primary-container dark:bg-dark-primary-container text-light-on-primary-container dark:text-dark-on-primary-container hover:bg-light-primary dark:hover:bg-dark-primary shrink-0">
            <span class="font-label text-label-lg" data-design-text-token="label-lg">Save &amp; Continue</span>
            <i data-lucide="arrow-right" class="w-4 h-4"></i>
          </button>
        </div>
      </footer>
    </main>
  </div>
</x-template-layout>
