<x-template-layout title="Advanced Search">
<div class="min-h-[1024px] flex flex-col bg-light-background dark:bg-dark-background" data-stitch-vh="min-h-[1024px]===min-h-screen">

    <!-- Persistent Top Navigation -->
    <header class="h-[52px] shrink-0 bg-light-surface dark:bg-dark-surface border-b border-light-outline-variant dark:border-dark-outline-variant px-md flex items-center justify-between gap-md sticky top-0 z-30">
      <div class="flex items-center gap-md shrink-0">
        <button type="button" aria-label="Toggle sidebar" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant hover:bg-light-surface-container"><i data-lucide="panel-left" class="w-4 h-4"></i></button>
        <a href="#inbox" class="flex items-center gap-sm">
          <span class="w-7 h-7 rounded bg-light-primary-container text-light-on-primary-container inline-flex items-center justify-center"><i data-lucide="mail" class="w-4 h-4"></i></span>
          <span class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="title-md">Kmail</span>
        </a>
      </div>

      <div class="flex-1 max-w-xl">
        <div class="relative flex items-center">
          <span aria-hidden="true" class="absolute left-md text-light-primary pointer-events-none flex items-center"><i data-lucide="search" class="w-4 h-4"></i></span>
          <input type="search" value="from:elena@northstar.io has:attachment" aria-label="Search mail" class="w-full pl-2xl pr-2xl py-xs rounded bg-light-surface dark:bg-dark-surface border border-light-primary text-body-sm font-mono text-light-on-surface dark:text-dark-on-surface focus:ring-1 focus:ring-light-primary">
          <button type="button" aria-label="Toggle advanced search panel" class="absolute right-xs inline-flex items-center justify-center w-7 h-7 rounded bg-light-surface-container text-light-primary"><i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i></button>
        </div>
      </div>

      <div class="flex items-center gap-xs shrink-0">
        <button type="button" aria-label="Toggle theme" onclick="document.documentElement.classList.toggle(&#39;dark&#39;)" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant hover:bg-light-surface-container"><i data-lucide="moon" class="w-4 h-4"></i></button>
        <button type="button" class="ml-xs flex items-center gap-sm pl-xs pr-sm py-xs rounded border border-light-outline-variant bg-light-surface dark:bg-dark-surface">
          <span class="w-6 h-6 rounded-full bg-light-primary-container text-light-on-primary-container font-label text-label-sm inline-flex items-center justify-center" data-design-text-token="label-sm">AM</span>
          <span class="hidden md:inline font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">alex@northstar.io</span>
        </button>
      </div>
    </header>

    <div class="flex-1 flex min-w-0">
      <!-- Left Sidebar -->
      <aside class="w-[240px] shrink-0 min-h-[1024px] bg-light-surface-container-low dark:bg-dark-surface-container-low border-r border-light-outline-variant dark:border-dark-outline-variant p-md flex flex-col gap-md" data-stitch-vh="min-h-[1024px]===min-h-screen">
        <button data-component-id="button-with-icon" data-component-type="button" data-component-variant="with-icon" type="button" class="w-full inline-flex items-center justify-center gap-sm px-lg py-sm rounded bg-light-primary-container text-light-on-primary-container shrink-0">
          <i data-lucide="square-pen" class="w-4 h-4" aria-hidden="true"></i>
          <span class="font-label text-label-lg" data-design-text-token="label-lg">Compose</span>
        </button>
        <nav class="flex flex-col gap-0.5">
          <a href="#inbox" class="flex items-center justify-between px-sm py-xs rounded text-light-on-surface-variant hover:bg-light-surface-container"><span class="flex items-center gap-sm"><i data-lucide="inbox" class="w-4 h-4"></i><span class="font-label text-label-md" data-design-text-token="label-md">Inbox</span></span><span class="font-label text-label-sm tabular-nums" data-design-text-token="label-sm">12</span></a>
          <a href="#all-mail" class="flex items-center gap-sm px-sm py-xs rounded bg-light-surface-container-high text-light-primary"><i data-lucide="search" class="w-4 h-4"></i><span class="font-label text-label-lg" data-design-text-token="label-lg">Search Results</span></a>
          <a href="#sent" class="flex items-center gap-sm px-sm py-xs rounded text-light-on-surface-variant hover:bg-light-surface-container"><i data-lucide="send" class="w-4 h-4"></i><span class="font-label text-label-md" data-design-text-token="label-md">Sent</span></a>
          <a href="#archive" class="flex items-center gap-sm px-sm py-xs rounded text-light-on-surface-variant hover:bg-light-surface-container"><i data-lucide="archive" class="w-4 h-4"></i><span class="font-label text-label-md" data-design-text-token="label-md">Archive</span></a>
        </nav>
      </aside>

      <!-- Main Search Workspace -->
      <main class="flex-1 min-w-0 p-xl flex flex-col gap-lg">

        <!-- Expandable Advanced Search Panel -->
        <section aria-label="Advanced search filters" class="rounded-md bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant p-lg flex flex-col gap-md">
          <div class="flex items-center justify-between pb-sm border-b border-light-outline-variant dark:border-dark-outline-variant">
            <h1 class="font-headline text-headline-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="headline-md">Advanced search</h1>
            <button type="button" class="font-label text-label-md text-light-primary hover:underline" data-design-text-token="label-md">Create filter from search</button>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-3 gap-md">
            <label class="flex flex-col gap-xs">
              <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">From</span>
              <input type="text" value="elena.rostova@northstar.io" class="w-full px-md py-xs rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant text-body-sm">
            </label>
            <label class="flex flex-col gap-xs">
              <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">To</span>
              <input type="text" placeholder="Any recipient" class="w-full px-md py-xs rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant text-body-sm">
            </label>
            <label class="flex flex-col gap-xs">
              <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Subject</span>
              <input type="text" value="Dovecot OR TLS" class="w-full px-md py-xs rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant text-body-sm">
            </label>

            <label class="flex flex-col gap-xs">
              <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Contains words</span>
              <input type="text" placeholder="e.g. certificate, relay" class="w-full px-md py-xs rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant text-body-sm">
            </label>
            <label class="flex flex-col gap-xs">
              <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Excludes words</span>
              <input type="text" placeholder="e.g. newsletter" class="w-full px-md py-xs rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant text-body-sm">
            </label>
            <label class="flex flex-col gap-xs">
              <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Folder</span>
              <select class="w-full px-md py-xs rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant text-body-sm">
                <option>All Mail</option>
                <option>Inbox</option>
                <option>Archive</option>
                <option>Infrastructure</option>
              </select>
            </label>

            <label class="flex flex-col gap-xs">
              <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Attachment type</span>
              <select class="w-full px-md py-xs rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant text-body-sm">
                <option>PDF Document (.pdf)</option>
                <option>Any attachment</option>
                <option>Spreadsheets (.csv, .xlsx)</option>
              </select>
            </label>
            <label class="flex flex-col gap-xs">
              <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Message size</span>
              <select class="w-full px-md py-xs rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant text-body-sm">
                <option>Greater than 1 MB</option>
                <option>Any size</option>
                <option>Greater than 5 MB</option>
              </select>
            </label>
            <label class="flex flex-col gap-xs">
              <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Date range</span>
              <select class="w-full px-md py-xs rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant text-body-sm">
                <option>Last 30 days</option>
                <option>Last 7 days</option>
                <option>Custom range</option>
              </select>
            </label>
          </div>

          <div class="flex flex-wrap items-center justify-between gap-md pt-xs">
            <div class="flex flex-wrap items-center gap-lg">
              <label class="inline-flex items-center gap-xs"><input type="checkbox" checked class="rounded-sm border-light-outline text-light-primary-container"><span class="font-body text-body-sm" data-design-text-token="body-sm">Has attachments</span></label>
              <label class="inline-flex items-center gap-xs"><input type="checkbox" class="rounded-sm border-light-outline text-light-primary-container"><span class="font-body text-body-sm" data-design-text-token="body-sm">Unread only</span></label>
              <label class="inline-flex items-center gap-xs"><input type="checkbox" checked class="rounded-sm border-light-outline text-light-primary-container"><span class="font-body text-body-sm" data-design-text-token="body-sm">Starred</span></label>
            </div>
            <div class="flex items-center gap-sm shrink-0">
              <button type="button" class="px-md py-xs rounded border border-light-outline-variant bg-light-surface font-label text-label-md text-light-on-surface-variant hover:bg-light-surface-container shrink-0" data-design-text-token="label-md">Reset filters</button>
              <button data-component-id="button-primary" data-component-type="button" data-component-variant="primary" type="button" class="px-lg py-xs rounded bg-light-primary-container text-light-on-primary-container hover:bg-light-primary font-label text-label-lg shrink-0">
                <span data-design-text-token="label-lg">Search</span>
              </button>
            </div>
          </div>
        </section>

        <!-- Active Filter Chips & Sort Bar -->
        <div class="flex flex-wrap items-center justify-between gap-md">
          <div class="flex flex-wrap items-center gap-xs">
            <span class="font-label text-label-md text-light-on-surface-variant mr-xs" data-design-text-token="label-md">14 results:</span>
            <span class="inline-flex items-center gap-xs px-sm py-0.5 rounded-sm bg-light-surface-container-high text-light-on-surface font-label text-label-sm" data-design-text-token="label-sm">From: elena.rostova@northstar.io <i data-lucide="x" class="w-3 h-3"></i></span>
            <span class="inline-flex items-center gap-xs px-sm py-0.5 rounded-sm bg-light-surface-container-high text-light-on-surface font-label text-label-sm" data-design-text-token="label-sm">Type: PDF <i data-lucide="x" class="w-3 h-3"></i></span>
            <span class="inline-flex items-center gap-xs px-sm py-0.5 rounded-sm bg-light-surface-container-high text-light-on-surface font-label text-label-sm" data-design-text-token="label-sm">Starred <i data-lucide="x" class="w-3 h-3"></i></span>
          </div>
          <select aria-label="Sort results" class="px-sm py-xs rounded border border-light-outline-variant bg-light-surface font-label text-label-sm text-light-on-surface">
            <option>Sort: Newest first</option>
            <option>Sort: Relevance</option>
            <option>Sort: Largest size</option>
          </select>
        </div>

        <!-- Search Results List -->
        <div class="rounded-md bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant divide-y divide-light-outline-variant dark:divide-dark-outline-variant">
          <article class="px-lg py-md flex items-center justify-between gap-lg hover:bg-light-surface-container-low">
            <div class="flex items-center gap-md min-w-0">
              <i data-lucide="star" class="w-4 h-4 text-warning fill-warning shrink-0"></i>
              <span class="font-title text-title-sm text-light-on-surface w-36 truncate shrink-0" data-design-text-token="title-sm">Elena Rostova</span>
              <span class="px-sm py-0.5 rounded-sm bg-light-surface-container font-label text-label-sm text-light-on-surface-variant shrink-0" data-design-text-token="label-sm">Inbox</span>
              <span class="font-title text-title-sm text-light-on-surface truncate" data-design-text-token="title-sm">Q4 Dovecot TLS Rotation &amp; Relay Audit</span>
            </div>
            <div class="flex items-center gap-md shrink-0">
              <i data-lucide="paperclip" class="w-3.5 h-3.5 text-light-on-surface-variant"></i>
              <span class="font-label text-label-sm text-light-on-surface-variant tabular-nums" data-design-text-token="label-sm">10:42 AM</span>
            </div>
          </article>
          <article class="px-lg py-md flex items-center justify-between gap-lg hover:bg-light-surface-container-low">
            <div class="flex items-center gap-md min-w-0">
              <i data-lucide="star" class="w-4 h-4 text-warning fill-warning shrink-0"></i>
              <span class="font-label text-label-lg text-light-on-surface-variant w-36 truncate shrink-0" data-design-text-token="label-lg">Elena Rostova</span>
              <span class="px-sm py-0.5 rounded-sm bg-light-surface-container font-label text-label-sm text-light-on-surface-variant shrink-0" data-design-text-token="label-sm">Archive</span>
              <span class="font-body text-body-sm text-light-on-surface truncate" data-design-text-token="body-sm">Postfix TLS 1.3 Cipher Suite Benchmark Report</span>
            </div>
            <div class="flex items-center gap-md shrink-0">
              <i data-lucide="paperclip" class="w-3.5 h-3.5 text-light-on-surface-variant"></i>
              <span class="font-label text-label-sm text-light-on-surface-variant tabular-nums" data-design-text-token="label-sm">Nov 24</span>
            </div>
          </article>
        </div>
      </main>
    </div>
  </div>
</x-template-layout>
