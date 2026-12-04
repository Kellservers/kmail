<x-template-layout title="Inbox">
<div class="min-h-[1024px] flex flex-col bg-light-background dark:bg-dark-background" data-stitch-vh="min-h-[1024px]===min-h-screen">

    <!-- Persistent Top Navigation -->
    <header class="h-[52px] shrink-0 bg-light-surface dark:bg-dark-surface border-b border-light-outline-variant dark:border-dark-outline-variant px-md flex items-center justify-between gap-md sticky top-0 z-30">
      <div class="flex items-center gap-md min-w-0">
        <button data-component-id="button-icon" data-component-type="button" data-component-variant="icon" type="button" aria-label="Toggle sidebar" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container hover:text-light-on-surface dark:hover:text-dark-on-surface transition-colors duration-state-change">
          <i data-lucide="panel-left" class="w-4 h-4"></i>
        </button>

        <a href="#inbox" class="flex items-center gap-sm shrink-0">
          <span class="w-7 h-7 rounded bg-light-primary-container dark:bg-dark-primary-container text-light-on-primary-container dark:text-dark-on-primary-container inline-flex items-center justify-center">
            <i data-lucide="mail" class="w-4 h-4"></i>
          </span>
          <span class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="title-md">Kmail</span>
        </a>
      </div>

      <!-- Global Email Search with Advanced Search Trigger -->
      <div class="flex-1 max-w-xl">
        <div class="relative flex items-center">
          <span aria-hidden="true" class="absolute left-md text-light-outline dark:text-dark-outline pointer-events-none flex items-center">
            <i data-lucide="search" class="w-4 h-4"></i>
          </span>
          <input type="search" placeholder="Search mail (from:, has:attachment, label:)" aria-label="Search mail" class="w-full pl-2xl pr-2xl py-xs rounded bg-light-surface-container-low dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant text-body-sm font-body text-light-on-surface dark:text-dark-on-surface placeholder:text-light-outline dark:placeholder:text-dark-outline focus:bg-light-surface dark:focus:bg-dark-surface focus:border-light-primary dark:focus:border-dark-primary focus:ring-1 focus:ring-light-primary dark:focus:ring-dark-primary">
          <button type="button" aria-label="Advanced search filters" class="absolute right-xs inline-flex items-center justify-center w-7 h-7 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container-high dark:hover:bg-dark-surface-container-high transition-colors duration-state-change">
            <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i>
          </button>
        </div>
      </div>

      <!-- Global Toolbar Actions -->
      <div class="flex items-center gap-xs shrink-0">
        <!-- Storage Quota Indicator -->
        <div class="hidden lg:flex items-center gap-sm px-md py-xs rounded bg-light-surface-container-low dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant mr-xs">
          <i data-lucide="hard-drive" class="w-3.5 h-3.5 text-light-on-surface-variant dark:text-dark-on-surface-variant" aria-hidden="true"></i>
          <span class="font-label text-label-md text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums" data-design-text-token="label-md">4.2 / 15 GB</span>
        </div>

        <button type="button" aria-label="Refresh mailbox" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container transition-colors duration-state-change">
          <i data-lucide="refresh-cw" class="w-4 h-4"></i>
        </button>

        <button type="button" aria-label="Notifications" class="relative inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container transition-colors duration-state-change">
          <i data-lucide="bell" class="w-4 h-4"></i>
          <span data-component-id="badge-dot" data-component-type="badge" data-component-variant="dot" class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-light-primary-container dark:bg-dark-primary"></span>
        </button>

        <button type="button" aria-label="Toggle theme" onclick="document.documentElement.classList.toggle(&#39;dark&#39;)" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container transition-colors duration-state-change">
          <i data-lucide="moon" class="w-4 h-4"></i>
        </button>

        <button type="button" aria-label="Mailbox settings" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container transition-colors duration-state-change">
          <i data-lucide="settings" class="w-4 h-4"></i>
        </button>

        <!-- Account Switching Dropdown Trigger -->
        <button type="button" class="ml-xs flex items-center gap-sm pl-xs pr-sm py-xs rounded border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-low transition-colors duration-state-change">
          <span class="w-6 h-6 rounded-full bg-light-primary-container dark:bg-dark-primary-container text-light-on-primary-container dark:text-dark-on-primary-container font-label text-label-sm inline-flex items-center justify-center" data-design-text-token="label-sm">AM</span>
          <span class="hidden md:inline font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">alex@northstar.io</span>
          <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-light-outline dark:text-dark-outline"></i>
        </button>
      </div>
    </header>

    <!-- Main 3-Pane Workspace -->
    <div class="flex-1 flex min-w-0">

      <!-- Left Sidebar -->
      <aside class="w-[240px] shrink-0 min-h-[1024px] bg-light-surface-container-low dark:bg-dark-surface-container-low border-r border-light-outline-variant dark:border-dark-outline-variant flex flex-col justify-between p-md gap-lg" data-stitch-vh="min-h-[1024px]===min-h-screen">
        <div class="flex flex-col gap-md">
          <!-- Prominent Compose Button -->
          <button data-component-id="button-with-icon" data-component-type="button" data-component-variant="with-icon" type="button" class="w-full inline-flex items-center justify-center gap-sm px-lg py-sm rounded bg-light-primary-container dark:bg-dark-primary-container text-light-on-primary-container dark:text-dark-on-primary-container hover:bg-light-primary dark:hover:bg-dark-primary dark:hover:text-dark-on-primary transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary dark:focus-visible:ring-dark-primary">
            <i data-lucide="square-pen" class="w-4 h-4" aria-hidden="true"></i>
            <span class="font-label text-label-lg" data-design-text-token="label-lg">Compose</span>
          </button>

          <!-- Primary Folders -->
          <nav aria-label="Mailboxes" class="flex flex-col gap-0.5">
            <a href="#inbox" aria-current="page" class="flex items-center justify-between px-sm py-xs rounded bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-primary dark:text-dark-primary">
              <span class="flex items-center gap-sm">
                <i data-lucide="inbox" class="w-4 h-4"></i>
                <span class="font-label text-label-lg" data-design-text-token="label-lg">Inbox</span>
              </span>
              <span data-component-id="badge-numeric" data-component-type="badge" data-component-variant="numeric" class="inline-flex items-center justify-center px-sm py-0.5 rounded-sm bg-light-primary-container dark:bg-dark-primary-container text-light-on-primary-container dark:text-dark-on-primary-container tabular-nums">
                <span class="font-label text-label-sm" data-design-text-token="label-sm">12</span>
              </span>
            </a>

            <a href="#starred" class="flex items-center justify-between px-sm py-xs rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container hover:text-light-on-surface dark:hover:text-dark-on-surface">
              <span class="flex items-center gap-sm">
                <i data-lucide="star" class="w-4 h-4"></i>
                <span class="font-label text-label-md" data-design-text-token="label-md">Starred</span>
              </span>
              <span class="font-label text-label-sm text-light-outline dark:text-dark-outline tabular-nums" data-design-text-token="label-sm">4</span>
            </a>

            <a href="#important" class="flex items-center justify-between px-sm py-xs rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container hover:text-light-on-surface dark:hover:text-dark-on-surface">
              <span class="flex items-center gap-sm">
                <i data-lucide="bookmark" class="w-4 h-4"></i>
                <span class="font-label text-label-md" data-design-text-token="label-md">Important</span>
              </span>
            </a>

            <a href="#snoozed" class="flex items-center justify-between px-sm py-xs rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container hover:text-light-on-surface dark:hover:text-dark-on-surface">
              <span class="flex items-center gap-sm">
                <i data-lucide="clock" class="w-4 h-4"></i>
                <span class="font-label text-label-md" data-design-text-token="label-md">Snoozed</span>
              </span>
              <span class="font-label text-label-sm text-light-outline dark:text-dark-outline tabular-nums" data-design-text-token="label-sm">2</span>
            </a>

            <a href="#sent" class="flex items-center justify-between px-sm py-xs rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container hover:text-light-on-surface dark:hover:text-dark-on-surface">
              <span class="flex items-center gap-sm">
                <i data-lucide="send" class="w-4 h-4"></i>
                <span class="font-label text-label-md" data-design-text-token="label-md">Sent</span>
              </span>
            </a>

            <a href="#outbox" class="flex items-center justify-between px-sm py-xs rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container hover:text-light-on-surface dark:hover:text-dark-on-surface">
              <span class="flex items-center gap-sm">
                <i data-lucide="send-horizontal" class="w-4 h-4"></i>
                <span class="font-label text-label-md" data-design-text-token="label-md">Outbox</span>
              </span>
            </a>

            <a href="#drafts" class="flex items-center justify-between px-sm py-xs rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container hover:text-light-on-surface dark:hover:text-dark-on-surface">
              <span class="flex items-center gap-sm">
                <i data-lucide="file-text" class="w-4 h-4"></i>
                <span class="font-label text-label-md" data-design-text-token="label-md">Drafts</span>
              </span>
              <span class="font-label text-label-sm text-light-outline dark:text-dark-outline tabular-nums" data-design-text-token="label-sm">3</span>
            </a>

            <a href="#scheduled" class="flex items-center justify-between px-sm py-xs rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container hover:text-light-on-surface dark:hover:text-dark-on-surface">
              <span class="flex items-center gap-sm">
                <i data-lucide="calendar-clock" class="w-4 h-4"></i>
                <span class="font-label text-label-md" data-design-text-token="label-md">Scheduled</span>
              </span>
            </a>

            <a href="#archive" class="flex items-center justify-between px-sm py-xs rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container hover:text-light-on-surface dark:hover:text-dark-on-surface">
              <span class="flex items-center gap-sm">
                <i data-lucide="archive" class="w-4 h-4"></i>
                <span class="font-label text-label-md" data-design-text-token="label-md">Archive</span>
              </span>
            </a>

            <a href="#spam" class="flex items-center justify-between px-sm py-xs rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container hover:text-light-on-surface dark:hover:text-dark-on-surface">
              <span class="flex items-center gap-sm">
                <i data-lucide="shield-alert" class="w-4 h-4"></i>
                <span class="font-label text-label-md" data-design-text-token="label-md">Spam</span>
              </span>
              <span class="font-label text-label-sm text-light-outline dark:text-dark-outline tabular-nums" data-design-text-token="label-sm">5</span>
            </a>

            <a href="#trash" class="flex items-center justify-between px-sm py-xs rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container hover:text-light-on-surface dark:hover:text-dark-on-surface">
              <span class="flex items-center gap-sm">
                <i data-lucide="trash-2" class="w-4 h-4"></i>
                <span class="font-label text-label-md" data-design-text-token="label-md">Trash</span>
              </span>
            </a>

            <a href="#all-mail" class="flex items-center justify-between px-sm py-xs rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container hover:text-light-on-surface dark:hover:text-dark-on-surface">
              <span class="flex items-center gap-sm">
                <i data-lucide="mails" class="w-4 h-4"></i>
                <span class="font-label text-label-md" data-design-text-token="label-md">All Mail</span>
              </span>
            </a>
          </nav>

          <!-- Custom Nested Folders -->
          <div class="pt-sm border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-xs">
            <div class="flex items-center justify-between px-sm">
              <span class="font-label text-label-sm text-light-outline dark:text-dark-outline" data-design-text-token="label-sm">Folders</span>
              <button type="button" aria-label="Manage folders" class="text-light-outline dark:text-dark-outline hover:text-light-on-surface dark:hover:text-dark-on-surface">
                <i data-lucide="folder-cog" class="w-3.5 h-3.5"></i>
              </button>
            </div>
            <div class="flex flex-col gap-0.5">
              <a href="#clients" class="flex items-center justify-between px-sm py-xs rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container">
                <span class="flex items-center gap-sm">
                  <i data-lucide="folder-open" class="w-4 h-4"></i>
                  <span class="font-label text-label-md" data-design-text-token="label-md">Infrastructure</span>
                </span>
                <span class="font-label text-label-sm text-light-outline dark:text-dark-outline tabular-nums" data-design-text-token="label-sm">3</span>
              </a>
              <a href="#clients-aws" class="flex items-center justify-between pl-xl pr-sm py-xs rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container">
                <span class="flex items-center gap-sm">
                  <i data-lucide="folder" class="w-3.5 h-3.5"></i>
                  <span class="font-label text-label-md" data-design-text-token="label-md">Billing &amp; Alerts</span>
                </span>
              </a>
            </div>
          </div>

          <!-- Labels Section -->
          <div class="pt-sm border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-xs">
            <div class="flex items-center justify-between px-sm">
              <span class="font-label text-label-sm text-light-outline dark:text-dark-outline" data-design-text-token="label-sm">Labels</span>
              <button type="button" aria-label="Create label" class="text-light-outline dark:text-dark-outline hover:text-light-on-surface dark:hover:text-dark-on-surface">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
              </button>
            </div>
            <div class="flex flex-col gap-0.5">
              <a href="#label-security" class="flex items-center gap-sm px-sm py-xs rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container">
                <span class="w-2.5 h-2.5 rounded-full bg-light-error dark:bg-dark-error shrink-0"></span>
                <span class="font-label text-label-md" data-design-text-token="label-md">Security</span>
              </a>
              <a href="#label-eng" class="flex items-center gap-sm px-sm py-xs rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container">
                <span class="w-2.5 h-2.5 rounded-full bg-info shrink-0"></span>
                <span class="font-label text-label-md" data-design-text-token="label-md">Engineering</span>
              </a>
              <a href="#label-finance" class="flex items-center gap-sm px-sm py-xs rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container">
                <span class="w-2.5 h-2.5 rounded-full bg-success shrink-0"></span>
                <span class="font-label text-label-md" data-design-text-token="label-md">Finance</span>
              </a>
            </div>
          </div>
        </div>

        <!-- Bottom Shortcuts & Storage Bar -->
        <div class="pt-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-sm">
          <div class="flex items-center justify-between gap-xs">
            <a href="#contacts" class="flex-1 flex items-center justify-center gap-xs py-xs rounded border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface text-light-on-surface-variant dark:text-dark-on-surface-variant hover:text-light-on-surface dark:hover:text-dark-on-surface">
              <i data-lucide="users" class="w-3.5 h-3.5"></i>
              <span class="font-label text-label-sm" data-design-text-token="label-sm">Contacts</span>
            </a>
            <a href="#settings" class="flex-1 flex items-center justify-center gap-xs py-xs rounded border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface text-light-on-surface-variant dark:text-dark-on-surface-variant hover:text-light-on-surface dark:hover:text-dark-on-surface">
              <i data-lucide="sliders" class="w-3.5 h-3.5"></i>
              <span class="font-label text-label-sm" data-design-text-token="label-sm">Settings</span>
            </a>
          </div>
          <div class="flex flex-col gap-xs px-xs">
            <div class="flex items-center justify-between">
              <span class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant" data-design-text-token="label-sm">Storage used</span>
              <span class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums" data-design-text-token="label-sm">28%</span>
            </div>
            <div class="w-full h-1.5 rounded-full bg-light-surface-container-high dark:bg-dark-surface-container-high overflow-hidden">
              <div class="h-full w-[28%] bg-light-primary-container dark:bg-dark-primary-container rounded-full"></div>
            </div>
          </div>
        </div>
      </aside>

      <!-- Middle Pane: Inbox Message List -->
      <section aria-label="Message list" class="w-[400px] xl:w-[430px] shrink-0 bg-light-surface dark:bg-dark-surface border-r border-light-outline-variant dark:border-dark-outline-variant flex flex-col">
        <!-- List Toolbar & Bulk Actions -->
        <div class="px-md py-sm border-b border-light-outline-variant dark:border-dark-outline-variant flex items-center justify-between gap-sm bg-light-surface-container-low dark:bg-dark-surface-container-low">
          <div class="flex items-center gap-xs">
            <input type="checkbox" aria-label="Select all messages" class="rounded-sm border-light-outline dark:border-dark-outline text-light-primary-container focus:ring-light-primary">
            <button type="button" aria-label="Archive selected" class="inline-flex items-center justify-center w-7 h-7 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container">
              <i data-lucide="archive" class="w-3.5 h-3.5"></i>
            </button>
            <button type="button" aria-label="Report spam" class="inline-flex items-center justify-center w-7 h-7 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container">
              <i data-lucide="shield-alert" class="w-3.5 h-3.5"></i>
            </button>
            <button type="button" aria-label="Delete selected" class="inline-flex items-center justify-center w-7 h-7 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container">
              <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
            </button>
            <button type="button" aria-label="Mark as read" class="inline-flex items-center justify-center w-7 h-7 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container">
              <i data-lucide="mail-open" class="w-3.5 h-3.5"></i>
            </button>
            <button type="button" aria-label="Apply label" class="inline-flex items-center justify-center w-7 h-7 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container">
              <i data-lucide="tag" class="w-3.5 h-3.5"></i>
            </button>
          </div>

          <div class="flex items-center gap-sm">
            <span class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums" data-design-text-token="label-sm">1–25 of 148</span>
            <div class="flex items-center gap-0.5">
              <button type="button" aria-label="Previous page" disabled class="inline-flex items-center justify-center w-6 h-6 rounded text-light-outline dark:text-dark-outline opacity-50">
                <i data-lucide="chevron-left" class="w-3.5 h-3.5"></i>
              </button>
              <button type="button" aria-label="Next page" class="inline-flex items-center justify-center w-6 h-6 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container">
                <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
              </button>
            </div>
          </div>
        </div>

        <!-- Message Rows -->
        <div class="divide-y divide-light-outline-variant dark:divide-dark-outline-variant flex-1">

          <!-- Active Selected Thread (Unread) -->
          <article aria-selected="true" class="px-md py-md bg-light-surface-container dark:bg-dark-surface-container border-l-2 border-light-primary-container dark:border-dark-primary flex items-start gap-sm cursor-pointer">
            <div class="pt-0.5 flex flex-col items-center gap-xs shrink-0">
              <input type="checkbox" checked aria-label="Select message from Elena Rostova" class="rounded-sm border-light-outline dark:border-dark-outline text-light-primary-container focus:ring-light-primary">
              <i data-lucide="star" class="w-3.5 h-3.5 text-warning fill-warning"></i>
            </div>
            <div class="w-8 h-8 rounded-full bg-light-primary-container dark:bg-dark-primary-container text-light-on-primary-container dark:text-dark-on-primary-container font-label text-label-sm inline-flex items-center justify-center shrink-0" data-design-text-token="label-sm">ER</div>
            <div class="min-w-0 flex-1 flex flex-col gap-0.5">
              <div class="flex items-center justify-between gap-sm">
                <span class="font-title text-title-sm text-light-on-surface dark:text-dark-on-surface truncate" data-design-text-token="title-sm">Elena Rostova</span>
                <span class="font-label text-label-sm text-light-primary dark:text-dark-primary tabular-nums shrink-0" data-design-text-token="label-sm">10:42 AM</span>
              </div>
              <div class="flex items-center justify-between gap-xs">
                <span class="font-title text-title-sm text-light-on-surface dark:text-dark-on-surface truncate" data-design-text-token="title-sm">Q4 Dovecot TLS Rotation &amp; Relay Audit</span>
                <i data-lucide="paperclip" class="w-3.5 h-3.5 text-light-outline dark:text-dark-outline shrink-0"></i>
              </div>
              <p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant truncate" data-design-text-token="body-sm">
                Attached the updated certificate chain and SPF alignment report for eu-west-1...
              </p>
              <div class="flex items-center gap-xs pt-xs">
                <span class="inline-flex items-center px-sm py-0.5 rounded-sm bg-light-error-container dark:bg-dark-error-container text-light-on-error-container dark:text-dark-on-error-container font-label text-label-sm" data-design-text-token="label-sm">Security</span>
                <span class="inline-flex items-center px-sm py-0.5 rounded-sm bg-info-container text-on-info-container font-label text-label-sm" data-design-text-token="label-sm">Engineering</span>
              </div>
            </div>
          </article>

          <!-- Unread Message 2 -->
          <article class="group px-md py-md bg-light-surface dark:bg-dark-surface hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-low flex items-start gap-sm cursor-pointer transition-colors duration-state-change">
            <div class="pt-0.5 flex flex-col items-center gap-xs shrink-0">
              <input type="checkbox" aria-label="Select message from Marcus Vance" class="rounded-sm border-light-outline dark:border-dark-outline text-light-primary-container focus:ring-light-primary">
              <i data-lucide="star" class="w-3.5 h-3.5 text-light-outline dark:text-dark-outline"></i>
            </div>
            <div class="w-8 h-8 rounded-full bg-light-secondary-container dark:bg-dark-secondary-container text-light-on-secondary-container dark:text-dark-on-secondary-container font-label text-label-sm inline-flex items-center justify-center shrink-0" data-design-text-token="label-sm">MV</div>
            <div class="min-w-0 flex-1 flex flex-col gap-0.5">
              <div class="flex items-center justify-between gap-sm">
                <span class="flex items-center gap-xs min-w-0">
                  <span class="w-2 h-2 rounded-full bg-light-primary-container dark:bg-dark-primary shrink-0"></span>
                  <span class="font-title text-title-sm text-light-on-surface dark:text-dark-on-surface truncate" data-design-text-token="title-sm">Marcus Vance</span>
                </span>
                <span class="font-label text-label-sm text-light-on-surface dark:text-dark-on-surface tabular-nums shrink-0" data-design-text-token="label-sm">9:18 AM</span>
              </div>
              <span class="font-title text-title-sm text-light-on-surface dark:text-dark-on-surface truncate" data-design-text-token="title-sm">Laravel Horizon Queue Spike on Worker-03</span>
              <p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant truncate" data-design-text-token="body-sm">
                IMAP IDLE listeners reconnected cleanly after the 06:00 UTC maintenance window.
              </p>
            </div>
          </article>

          <!-- Read Message 3 -->
          <article class="group px-md py-md bg-light-surface dark:bg-dark-surface hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-low flex items-start gap-sm cursor-pointer transition-colors duration-state-change">
            <div class="pt-0.5 flex flex-col items-center gap-xs shrink-0">
              <input type="checkbox" aria-label="Select message from Stripe Billing" class="rounded-sm border-light-outline dark:border-dark-outline text-light-primary-container focus:ring-light-primary">
              <i data-lucide="star" class="w-3.5 h-3.5 text-light-outline dark:text-dark-outline"></i>
            </div>
            <div class="w-8 h-8 rounded-full bg-success-container text-on-success-container font-label text-label-sm inline-flex items-center justify-center shrink-0" data-design-text-token="label-sm">SB</div>
            <div class="min-w-0 flex-1 flex flex-col gap-0.5">
              <div class="flex items-center justify-between gap-sm">
                <span class="font-label text-label-lg text-light-on-surface-variant dark:text-dark-on-surface-variant truncate" data-design-text-token="label-lg">Stripe Billing</span>
                <span class="font-label text-label-sm text-light-outline dark:text-dark-outline tabular-nums shrink-0" data-design-text-token="label-sm">Yesterday</span>
              </div>
              <div class="flex items-center justify-between gap-xs">
                <span class="font-body text-body-sm text-light-on-surface dark:text-dark-on-surface truncate" data-design-text-token="body-sm">Invoice #NS-2026-1142 paid ($140.00)</span>
                <i data-lucide="paperclip" class="w-3.5 h-3.5 text-light-outline dark:text-dark-outline shrink-0"></i>
              </div>
              <p class="font-body text-body-sm text-light-outline dark:text-dark-outline truncate" data-design-text-token="body-sm">
                Your payment for Northstar Cloud Infrastructure has been processed...
              </p>
              <div class="flex items-center gap-xs pt-xs">
                <span class="inline-flex items-center px-sm py-0.5 rounded-sm bg-success-container text-on-success-container font-label text-label-sm" data-design-text-token="label-sm">Finance</span>
              </div>
            </div>
          </article>

          <!-- Read Message 4 -->
          <article class="group px-md py-md bg-light-surface dark:bg-dark-surface hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-low flex items-start gap-sm cursor-pointer transition-colors duration-state-change">
            <div class="pt-0.5 flex flex-col items-center gap-xs shrink-0">
              <input type="checkbox" aria-label="Select message from Priya Nair" class="rounded-sm border-light-outline dark:border-dark-outline text-light-primary-container focus:ring-light-primary">
              <i data-lucide="star" class="w-3.5 h-3.5 text-warning fill-warning"></i>
            </div>
            <div class="w-8 h-8 rounded-full bg-warning-container text-on-warning-container font-label text-label-sm inline-flex items-center justify-center shrink-0" data-design-text-token="label-sm">PN</div>
            <div class="min-w-0 flex-1 flex flex-col gap-0.5">
              <div class="flex items-center justify-between gap-sm">
                <span class="font-label text-label-lg text-light-on-surface-variant dark:text-dark-on-surface-variant truncate" data-design-text-token="label-lg">Priya Nair</span>
                <span class="font-label text-label-sm text-light-outline dark:text-dark-outline tabular-nums shrink-0" data-design-text-token="label-sm">Dec 1</span>
              </div>
              <span class="font-body text-body-sm text-light-on-surface dark:text-dark-on-surface truncate" data-design-text-token="body-sm">Re: Alpine.js keyboard shortcut bindings</span>
              <p class="font-body text-body-sm text-light-outline dark:text-dark-outline truncate" data-design-text-token="body-sm">
                Confirmed j/k navigation and e-to-archive work without conflicting with input focus.
              </p>
            </div>
          </article>

          <!-- Read Message 5 -->
          <article class="group px-md py-md bg-light-surface dark:bg-dark-surface hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-low flex items-start gap-sm cursor-pointer transition-colors duration-state-change">
            <div class="pt-0.5 flex flex-col items-center gap-xs shrink-0">
              <input type="checkbox" aria-label="Select message from Cloudflare" class="rounded-sm border-light-outline dark:border-dark-outline text-light-primary-container focus:ring-light-primary">
              <i data-lucide="star" class="w-3.5 h-3.5 text-light-outline dark:text-dark-outline"></i>
            </div>
            <div class="w-8 h-8 rounded-full bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface dark:text-dark-on-surface font-label text-label-sm inline-flex items-center justify-center shrink-0" data-design-text-token="label-sm">CF</div>
            <div class="min-w-0 flex-1 flex flex-col gap-0.5">
              <div class="flex items-center justify-between gap-sm">
                <span class="font-label text-label-lg text-light-on-surface-variant dark:text-dark-on-surface-variant truncate" data-design-text-token="label-lg">Cloudflare DMARC</span>
                <span class="font-label text-label-sm text-light-outline dark:text-dark-outline tabular-nums shrink-0" data-design-text-token="label-sm">Nov 30</span>
              </div>
              <span class="font-body text-body-sm text-light-on-surface dark:text-dark-on-surface truncate" data-design-text-token="body-sm">Weekly Aggregate Report — northstar.io</span>
              <p class="font-body text-body-sm text-light-outline dark:text-dark-outline truncate" data-design-text-token="body-sm">
                100% DMARC pass across 1,420 outbound messages. Zero unauthorized relay attempts.
              </p>
            </div>
          </article>
        </div>
      </section>

      <!-- Right Pane: Email Reading Interface (Vertical Split) -->
      <main class="flex-1 min-w-0 bg-light-surface dark:bg-dark-surface flex flex-col">
        <!-- Reading Action Bar -->
        <div class="px-xl py-sm border-b border-light-outline-variant dark:border-dark-outline-variant flex items-center justify-between gap-md bg-light-surface-container-low dark:bg-dark-surface-container-low">
          <div class="flex items-center gap-xs">
            <button type="button" class="inline-flex items-center gap-xs px-md py-xs rounded border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-container dark:hover:bg-dark-surface-container font-label text-label-md" data-design-text-token="label-md">
              <i data-lucide="reply" class="w-3.5 h-3.5"></i>
              <span>Reply</span>
            </button>
            <button type="button" class="inline-flex items-center gap-xs px-md py-xs rounded border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-container dark:hover:bg-dark-surface-container font-label text-label-md" data-design-text-token="label-md">
              <i data-lucide="reply-all" class="w-3.5 h-3.5"></i>
              <span>Reply all</span>
            </button>
            <button type="button" class="inline-flex items-center gap-xs px-md py-xs rounded border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-container dark:hover:bg-dark-surface-container font-label text-label-md" data-design-text-token="label-md">
              <i data-lucide="forward" class="w-3.5 h-3.5"></i>
              <span>Forward</span>
            </button>
          </div>

          <div class="flex items-center gap-xs">
            <button type="button" aria-label="Archive" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container">
              <i data-lucide="archive" class="w-4 h-4"></i>
            </button>
            <button type="button" aria-label="Report spam" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container">
              <i data-lucide="shield-alert" class="w-4 h-4"></i>
            </button>
            <button type="button" aria-label="Delete" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container">
              <i data-lucide="trash-2" class="w-4 h-4"></i>
            </button>
            <button type="button" aria-label="Print" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container">
              <i data-lucide="printer" class="w-4 h-4"></i>
            </button>
            <button type="button" aria-label="More message actions" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container">
              <i data-lucide="more-vertical" class="w-4 h-4"></i>
            </button>
          </div>
        </div>

        <!-- Message Body & Thread -->
        <div class="p-xl flex flex-col gap-lg max-w-4xl">
          <!-- Subject + Labels -->
          <div class="flex flex-wrap items-center justify-between gap-md">
            <h1 class="font-headline text-headline-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="headline-md">
              Q4 Dovecot TLS Rotation &amp; Relay Audit
            </h1>
            <div class="flex items-center gap-xs">
              <span class="inline-flex items-center px-sm py-0.5 rounded-sm bg-light-error-container dark:bg-dark-error-container text-light-on-error-container dark:text-dark-on-error-container font-label text-label-sm" data-design-text-token="label-sm">Security</span>
              <span class="inline-flex items-center px-sm py-0.5 rounded-sm bg-info-container text-on-info-container font-label text-label-sm" data-design-text-token="label-sm">Engineering</span>
            </div>
          </div>

          <!-- Remote Image Blocking Notice -->
          <div class="px-md py-sm rounded bg-warning-container text-on-warning-container flex items-center justify-between gap-md">
            <div class="flex items-center gap-sm">
              <i data-lucide="image-off" class="w-4 h-4 shrink-0" aria-hidden="true"></i>
              <span class="font-body text-body-sm" data-design-text-token="body-sm">Remote images are blocked to protect your privacy.</span>
            </div>
            <button type="button" class="font-label text-label-md underline shrink-0" data-design-text-token="label-md">Load images</button>
          </div>

          <!-- Collapsed Previous Message in Thread -->
          <div class="rounded-md border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface-container-low dark:bg-dark-surface-container-low px-lg py-sm flex items-center justify-between gap-md cursor-pointer hover:bg-light-surface-container dark:hover:bg-dark-surface-container">
            <div class="flex items-center gap-sm min-w-0">
              <span class="w-6 h-6 rounded-full bg-light-secondary-container dark:bg-dark-secondary-container text-light-on-secondary-container dark:text-dark-on-secondary-container font-label text-label-sm inline-flex items-center justify-center shrink-0" data-design-text-token="label-sm">AM</span>
              <span class="font-title text-title-sm text-light-on-surface dark:text-dark-on-surface shrink-0" data-design-text-token="title-sm">Alex Mercer</span>
              <span class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant truncate" data-design-text-token="body-sm">Can you share the updated cert chain before Friday&#39;s cutover?</span>
            </div>
            <span class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums shrink-0" data-design-text-token="label-sm">9:05 AM</span>
          </div>

          <!-- Active Expanded Message -->
          <div class="flex flex-col gap-lg">
            <!-- Sender Metadata -->
            <div class="flex items-start justify-between gap-md pb-md border-b border-light-outline-variant dark:border-dark-outline-variant">
              <div class="flex items-start gap-md">
                <div class="w-9 h-9 rounded-full bg-light-primary-container dark:bg-dark-primary-container text-light-on-primary-container dark:text-dark-on-primary-container font-label text-label-md inline-flex items-center justify-center shrink-0" data-design-text-token="label-md">ER</div>
                <div class="flex flex-col gap-0.5">
                  <div class="flex flex-wrap items-center gap-sm">
                    <span class="font-title text-title-sm text-light-on-surface dark:text-dark-on-surface" data-design-text-token="title-sm">Elena Rostova</span>
                    <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant" data-design-text-token="mono-sm">&lt;elena.rostova@northstar.io&gt;</span>
                    <span data-component-id="badge-success" data-component-type="badge" data-component-variant="success" class="inline-flex items-center gap-xs px-sm py-0.5 rounded-sm bg-success-container text-on-success-container">
                      <i data-lucide="shield-check" class="w-3 h-3" aria-hidden="true"></i>
                      <span class="font-label text-label-sm" data-design-text-token="label-sm">SPF / DKIM Pass</span>
                    </span>
                  </div>
                  <div class="flex items-center gap-xs text-light-on-surface-variant dark:text-dark-on-surface-variant">
                    <span class="font-body text-body-sm" data-design-text-token="body-sm">To: Alex Mercer, Infra Team</span>
                    <button type="button" class="inline-flex items-center gap-0.5 font-label text-label-sm text-light-primary dark:text-dark-primary" data-design-text-token="label-sm">
                      <span>Details</span>
                      <i data-lucide="chevron-down" class="w-3 h-3"></i>
                    </button>
                  </div>
                </div>
              </div>
              <span class="font-label text-label-md text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums shrink-0" data-design-text-token="label-md">Dec 3, 2026 · 10:42 AM</span>
            </div>

            <!-- Email Content -->
            <div class="flex flex-col gap-md max-w-prose font-body text-body-md text-light-on-surface dark:text-dark-on-surface">
              <p class="text-pretty" data-design-text-token="body-md">Hi Alex,</p>
              <p class="text-pretty" data-design-text-token="body-md">
                Attached the updated Let&#39;s Encrypt ECDSA certificate chain and the Postfix/Dovecot relay audit for <span class="font-mono text-mono-sm bg-light-surface-container dark:bg-dark-surface-container px-xs py-0.5 rounded-sm">eu-west-1</span>.
              </p>
              <p class="text-pretty" data-design-text-token="body-md">
                All IMAP IDLE listeners and ManageSieve endpoints on port 4190 passed strict TLS 1.3 handshake verification. Please review the attached PDF before we schedule the production reload.
              </p>
              <p class="text-pretty" data-design-text-token="body-md">
                Best,<br>Elena Rostova · Principal Infrastructure Engineer
              </p>
            </div>

            <!-- Attachment Cards -->
            <div class="flex flex-col gap-sm pt-sm">
              <span class="font-label text-label-md text-light-on-surface-variant dark:text-dark-on-surface-variant" data-design-text-token="label-md">2 Attachments (2.6 MB)</span>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-md">
                <div class="rounded-md border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface-container-low dark:bg-dark-surface-container-low p-md flex items-center justify-between gap-md">
                  <div class="flex items-center gap-sm min-w-0">
                    <span class="w-8 h-8 rounded bg-light-error-container dark:bg-dark-error-container text-light-on-error-container dark:text-dark-on-error-container inline-flex items-center justify-center shrink-0">
                      <i data-lucide="file-text" class="w-4 h-4"></i>
                    </span>
                    <div class="min-w-0">
                      <p class="font-title text-title-sm text-light-on-surface dark:text-dark-on-surface truncate" data-design-text-token="title-sm">Q4_Relay_Audit.pdf</p>
                      <p class="font-label text-label-sm text-light-outline dark:text-dark-outline tabular-nums" data-design-text-token="label-sm">2.4 MB · PDF</p>
                    </div>
                  </div>
                  <button type="button" aria-label="Download Q4_Relay_Audit.pdf" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container-high dark:hover:bg-dark-surface-container-high shrink-0">
                    <i data-lucide="download" class="w-4 h-4"></i>
                  </button>
                </div>

                <div class="rounded-md border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface-container-low dark:bg-dark-surface-container-low p-md flex items-center justify-between gap-md">
                  <div class="flex items-center gap-sm min-w-0">
                    <span class="w-8 h-8 rounded bg-info-container text-on-info-container inline-flex items-center justify-center shrink-0">
                      <i data-lucide="file-code" class="w-4 h-4"></i>
                    </span>
                    <div class="min-w-0">
                      <p class="font-title text-title-sm text-light-on-surface dark:text-dark-on-surface truncate" data-design-text-token="title-sm">dovecot-chain.pem</p>
                      <p class="font-label text-label-sm text-light-outline dark:text-dark-outline tabular-nums" data-design-text-token="label-sm">184 KB · PEM</p>
                    </div>
                  </div>
                  <button type="button" aria-label="Download dovecot-chain.pem" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container-high dark:hover:bg-dark-surface-container-high shrink-0">
                    <i data-lucide="download" class="w-4 h-4"></i>
                  </button>
                </div>
              </div>
            </div>

            <!-- Inline Reply Composer -->
            <div class="rounded-md border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface p-md flex flex-col gap-md">
              <div class="flex items-center justify-between text-light-on-surface-variant dark:text-dark-on-surface-variant">
                <span class="font-label text-label-md" data-design-text-token="label-md">Reply to Elena Rostova &lt;elena.rostova@northstar.io&gt;</span>
                <button type="button" aria-label="Pop out composer" class="inline-flex items-center justify-center w-6 h-6 rounded hover:bg-light-surface-container dark:hover:bg-dark-surface-container">
                  <i data-lucide="maximize-2" class="w-3.5 h-3.5"></i>
                </button>
              </div>
              <textarea rows="3" placeholder="Write your reply..." class="w-full p-sm rounded bg-light-surface-container-low dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant text-body-sm font-body text-light-on-surface dark:text-dark-on-surface placeholder:text-light-outline dark:placeholder:text-dark-outline focus:border-light-primary dark:focus:border-dark-primary focus:ring-1 focus:ring-light-primary"></textarea>
              <div class="flex flex-wrap items-center justify-between gap-md">
                <div class="flex items-center gap-xs">
                  <button type="button" aria-label="Attach file" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container">
                    <i data-lucide="paperclip" class="w-4 h-4"></i>
                  </button>
                  <button type="button" aria-label="Insert template" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container">
                    <i data-lucide="file-plus-2" class="w-4 h-4"></i>
                  </button>
                </div>
                <div class="flex items-center gap-sm shrink-0">
                  <span class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant shrink-0" data-design-text-token="label-sm">Draft saved</span>
                  <button data-component-id="button-primary" data-component-type="button" data-component-variant="primary" type="button" class="inline-flex items-center justify-center gap-sm px-lg py-xs rounded bg-light-primary-container dark:bg-dark-primary-container text-light-on-primary-container dark:text-dark-on-primary-container hover:bg-light-primary dark:hover:bg-dark-primary font-label text-label-lg shrink-0">
                    <span data-design-text-token="label-lg">Send reply</span>
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </main>
    </div>
  </div>
</x-template-layout>
