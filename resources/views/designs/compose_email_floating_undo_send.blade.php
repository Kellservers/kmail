<x-template-layout title="Compose (Floating)">
<div class="min-h-[1024px] flex flex-col bg-light-background dark:bg-dark-background relative" data-stitch-vh="min-h-[1024px]===min-h-screen">

    <!-- Persistent Top Navigation -->
    <header class="h-[52px] shrink-0 bg-light-surface dark:bg-dark-surface border-b border-light-outline-variant dark:border-dark-outline-variant px-md flex items-center justify-between gap-md sticky top-0 z-30">
      <div class="flex items-center gap-md min-w-0">
        <button type="button" aria-label="Toggle sidebar" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container">
          <i data-lucide="panel-left" class="w-4 h-4"></i>
        </button>
        <a href="#inbox" class="flex items-center gap-sm shrink-0">
          <span class="w-7 h-7 rounded bg-light-primary-container dark:bg-dark-primary-container text-light-on-primary-container dark:text-dark-on-primary-container inline-flex items-center justify-center">
            <i data-lucide="mail" class="w-4 h-4"></i>
          </span>
          <span class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="title-md">Kmail</span>
        </a>
      </div>

      <div class="flex-1 max-w-xl">
        <div class="relative flex items-center">
          <span aria-hidden="true" class="absolute left-md text-light-on-surface-variant dark:text-dark-on-surface-variant pointer-events-none flex items-center">
            <i data-lucide="search" class="w-4 h-4"></i>
          </span>
          <input type="search" placeholder="Search mail (from:, has:attachment, label:)" aria-label="Search mail" class="w-full pl-2xl pr-2xl py-xs rounded bg-light-surface-container-low dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant text-body-sm font-body text-light-on-surface dark:text-dark-on-surface placeholder:text-light-outline focus:border-light-primary focus:ring-1 focus:ring-light-primary">
          <button type="button" aria-label="Advanced search filters" class="absolute right-xs inline-flex items-center justify-center w-7 h-7 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container-high">
            <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i>
          </button>
        </div>
      </div>

      <div class="flex items-center gap-xs shrink-0">
        <div class="hidden lg:flex items-center gap-sm px-md py-xs rounded bg-light-surface-container-low dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant mr-xs">
          <i data-lucide="hard-drive" class="w-3.5 h-3.5 text-light-on-surface-variant dark:text-dark-on-surface-variant"></i>
          <span class="font-label text-label-md text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums" data-design-text-token="label-md">4.2 / 15 GB</span>
        </div>
        <button type="button" aria-label="Refresh mailbox" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container">
          <i data-lucide="refresh-cw" class="w-4 h-4"></i>
        </button>
        <button type="button" aria-label="Notifications" class="relative inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container">
          <i data-lucide="bell" class="w-4 h-4"></i>
          <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-light-primary-container dark:bg-dark-primary"></span>
        </button>
        <button type="button" aria-label="Toggle theme" onclick="document.documentElement.classList.toggle(&#39;dark&#39;)" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container">
          <i data-lucide="moon" class="w-4 h-4"></i>
        </button>
        <button type="button" aria-label="Mailbox settings" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container">
          <i data-lucide="settings" class="w-4 h-4"></i>
        </button>
        <button type="button" class="ml-xs flex items-center gap-sm pl-xs pr-sm py-xs rounded border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface">
          <span class="w-6 h-6 rounded-full bg-light-primary-container dark:bg-dark-primary-container text-light-on-primary-container dark:text-dark-on-primary-container font-label text-label-sm inline-flex items-center justify-center" data-design-text-token="label-sm">AM</span>
          <span class="hidden md:inline font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">alex@northstar.io</span>
          <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-light-on-surface-variant dark:text-dark-on-surface-variant"></i>
        </button>
      </div>
    </header>

    <!-- Main 3-Pane Workspace (Background Context) -->
    <div class="flex-1 flex min-w-0">
      <aside class="w-[240px] shrink-0 min-h-[1024px] bg-light-surface-container-low dark:bg-dark-surface-container-low border-r border-light-outline-variant dark:border-dark-outline-variant p-md flex flex-col gap-md" data-stitch-vh="min-h-[1024px]===min-h-screen">
        <button data-component-id="button-with-icon" data-component-type="button" data-component-variant="with-icon" type="button" class="w-full inline-flex items-center justify-center gap-sm px-lg py-sm rounded bg-light-primary-container dark:bg-dark-primary-container text-light-on-primary-container dark:text-dark-on-primary-container shrink-0">
          <i data-lucide="square-pen" class="w-4 h-4" aria-hidden="true"></i>
          <span class="font-label text-label-lg" data-design-text-token="label-lg">Compose</span>
        </button>
        <nav class="flex flex-col gap-0.5">
          <a href="#inbox" class="flex items-center justify-between px-sm py-xs rounded bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-primary dark:text-dark-primary">
            <span class="flex items-center gap-sm"><i data-lucide="inbox" class="w-4 h-4"></i><span class="font-label text-label-lg" data-design-text-token="label-lg">Inbox</span></span>
            <span class="px-sm py-0.5 rounded-sm bg-light-primary-container text-light-on-primary-container font-label text-label-sm tabular-nums" data-design-text-token="label-sm">12</span>
          </a>
          <a href="#sent" class="flex items-center gap-sm px-sm py-xs rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container"><i data-lucide="send" class="w-4 h-4"></i><span class="font-label text-label-md" data-design-text-token="label-md">Sent</span></a>
          <a href="#drafts" class="flex items-center justify-between px-sm py-xs rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container">
            <span class="flex items-center gap-sm"><i data-lucide="file-text" class="w-4 h-4"></i><span class="font-label text-label-md" data-design-text-token="label-md">Drafts</span></span>
            <span class="font-label text-label-sm tabular-nums" data-design-text-token="label-sm">4</span>
          </a>
          <a href="#scheduled" class="flex items-center gap-sm px-sm py-xs rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container"><i data-lucide="calendar-clock" class="w-4 h-4"></i><span class="font-label text-label-md" data-design-text-token="label-md">Scheduled</span></a>
        </nav>
      </aside>

      <!-- Inbox Message List Preview -->
      <main class="flex-1 bg-light-surface dark:bg-dark-surface divide-y divide-light-outline-variant dark:divide-dark-outline-variant">
        <div class="px-lg py-md bg-light-surface-container-low dark:bg-dark-surface-container-low flex items-center justify-between">
          <span class="font-title text-title-sm text-light-on-surface dark:text-dark-on-surface" data-design-text-token="title-sm">Inbox · 148 conversations</span>
          <span class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums" data-design-text-token="label-sm">Synced just now</span>
        </div>
        <article class="px-lg py-md flex items-center justify-between gap-lg hover:bg-light-surface-container-low">
          <div class="flex items-center gap-md min-w-0">
            <input type="checkbox" aria-label="Select Elena Rostova" class="rounded-sm border-light-outline text-light-primary-container">
            <span class="font-title text-title-sm text-light-on-surface dark:text-dark-on-surface w-36 truncate shrink-0" data-design-text-token="title-sm">Elena Rostova</span>
            <span class="font-title text-title-sm text-light-on-surface dark:text-dark-on-surface truncate" data-design-text-token="title-sm">Q4 Dovecot TLS Rotation &amp; Relay Audit</span>
          </div>
          <span class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums shrink-0" data-design-text-token="label-sm">10:42 AM</span>
        </article>
        <article class="px-lg py-md flex items-center justify-between gap-lg hover:bg-light-surface-container-low">
          <div class="flex items-center gap-md min-w-0">
            <input type="checkbox" aria-label="Select Marcus Vance" class="rounded-sm border-light-outline text-light-primary-container">
            <span class="font-title text-title-sm text-light-on-surface dark:text-dark-on-surface w-36 truncate shrink-0" data-design-text-token="title-sm">Marcus Vance</span>
            <span class="font-title text-title-sm text-light-on-surface dark:text-dark-on-surface truncate" data-design-text-token="title-sm">Laravel Horizon Queue Spike on Worker-03</span>
          </div>
          <span class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums shrink-0" data-design-text-token="label-sm">9:18 AM</span>
        </article>
        <article class="px-lg py-md flex items-center justify-between gap-lg hover:bg-light-surface-container-low">
          <div class="flex items-center gap-md min-w-0">
            <input type="checkbox" aria-label="Select Stripe Billing" class="rounded-sm border-light-outline text-light-primary-container">
            <span class="font-label text-label-lg text-light-on-surface-variant dark:text-dark-on-surface-variant w-36 truncate shrink-0" data-design-text-token="label-lg">Stripe Billing</span>
            <span class="font-body text-body-sm text-light-on-surface dark:text-dark-on-surface truncate" data-design-text-token="body-sm">Invoice #NS-2026-1142 paid ($140.00)</span>
          </div>
          <span class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums shrink-0" data-design-text-token="label-sm">Yesterday</span>
        </article>
      </main>
    </div>

    <!-- Undo Send Toast Notification (Bottom-Left) -->
    <div role="status" class="fixed bottom-xl left-xl z-40 rounded-md bg-light-inverse-surface dark:bg-dark-inverse-surface text-light-inverse-on-surface dark:text-dark-inverse-on-surface px-lg py-md shadow-md flex items-center gap-lg border border-light-outline-variant dark:border-dark-outline-variant">
      <div class="flex items-center gap-sm">
        <i data-lucide="check-circle-2" class="w-4 h-4 text-success shrink-0"></i>
        <span class="font-body text-body-sm" data-design-text-token="body-sm">Message sent to <span class="font-title text-title-sm">Priya Nair</span></span>
      </div>
      <div class="flex items-center gap-md shrink-0">
        <button type="button" class="font-label text-label-md text-light-inverse-primary dark:text-dark-inverse-primary hover:underline" data-design-text-token="label-md">Undo (8s)</button>
        <button type="button" class="font-label text-label-md text-light-inverse-on-surface dark:text-dark-inverse-on-surface opacity-80 hover:opacity-100" data-design-text-token="label-md">View message</button>
      </div>
    </div>

    <!-- Floating Compose Window (Bottom-Right) -->
    <section aria-label="Compose message" class="fixed bottom-0 right-xl z-40 w-full max-w-[600px] rounded-t-md bg-light-surface dark:bg-dark-surface border border-b-0 border-light-outline-variant dark:border-dark-outline-variant shadow-xl flex flex-col">
      <!-- Window Header -->
      <header class="px-lg py-sm bg-light-surface-container dark:bg-dark-surface-container border-b border-light-outline-variant dark:border-dark-outline-variant rounded-t-md flex items-center justify-between gap-md">
        <div class="flex items-center gap-sm min-w-0">
          <span class="font-title text-title-sm text-light-on-surface dark:text-dark-on-surface truncate" data-design-text-token="title-sm">New message</span>
          <span class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant shrink-0" data-design-text-token="label-sm">· Draft saved 10:44 AM</span>
        </div>
        <div class="flex items-center gap-xs shrink-0">
          <button type="button" aria-label="Minimize composer" class="inline-flex items-center justify-center w-7 h-7 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container-high"><i data-lucide="minus" class="w-3.5 h-3.5"></i></button>
          <button type="button" aria-label="Expand to modal or full screen" class="inline-flex items-center justify-center w-7 h-7 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container-high"><i data-lucide="maximize-2" class="w-3.5 h-3.5"></i></button>
          <button type="button" aria-label="Save and close" class="inline-flex items-center justify-center w-7 h-7 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container-high"><i data-lucide="x" class="w-3.5 h-3.5"></i></button>
        </div>
      </header>

      <!-- From / To / CC / BCC / Subject -->
      <div class="divide-y divide-light-outline-variant dark:divide-dark-outline-variant text-body-sm">
        <div class="px-lg py-xs flex items-center gap-sm">
          <span class="font-label text-label-md text-light-on-surface-variant dark:text-dark-on-surface-variant w-14 shrink-0" data-design-text-token="label-md">From</span>
          <select aria-label="Sending identity" class="flex-1 border-0 bg-transparent py-xs font-body text-body-sm text-light-on-surface dark:text-dark-on-surface focus:ring-0">
            <option>Alex Mercer &lt;alex@northstar.io&gt;</option>
            <option>Northstar Security &lt;security@northstar.io&gt;</option>
          </select>
        </div>

        <div class="px-lg py-xs flex items-center justify-between gap-sm">
          <div class="flex items-center gap-sm flex-wrap flex-1 min-w-0">
            <span class="font-label text-label-md text-light-on-surface-variant dark:text-dark-on-surface-variant w-14 shrink-0" data-design-text-token="label-md">To</span>
            <!-- Recipient Chip -->
            <span class="inline-flex items-center gap-xs px-sm py-0.5 rounded-sm bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline-variant text-light-on-surface dark:text-dark-on-surface">
              <span class="w-4 h-4 rounded-full bg-light-primary-container text-light-on-primary-container font-label text-label-sm inline-flex items-center justify-center" data-design-text-token="label-sm">E</span>
              <span class="font-label text-label-sm" data-design-text-token="label-sm">elena.rostova@northstar.io</span>
              <button type="button" aria-label="Remove Elena Rostova" class="text-light-on-surface-variant hover:text-light-error"><i data-lucide="x" class="w-3 h-3"></i></button>
            </span>
            <input type="text" placeholder="Add recipient..." class="flex-1 min-w-[120px] border-0 bg-transparent py-xs font-body text-body-sm text-light-on-surface dark:text-dark-on-surface focus:ring-0">
          </div>
          <div class="flex items-center gap-xs shrink-0">
            <button type="button" class="font-label text-label-sm text-light-on-surface-variant hover:text-light-primary" data-design-text-token="label-sm">Cc</button>
            <button type="button" class="font-label text-label-sm text-light-on-surface-variant hover:text-light-primary" data-design-text-token="label-sm">Bcc</button>
          </div>
        </div>

        <div class="px-lg py-xs flex items-center gap-sm">
          <span class="font-label text-label-md text-light-on-surface-variant dark:text-dark-on-surface-variant w-14 shrink-0" data-design-text-token="label-md">Subject</span>
          <input type="text" value="Re: Q4 Dovecot TLS Rotation — Cutover Checklist" class="flex-1 border-0 bg-transparent py-xs font-title text-title-sm text-light-on-surface dark:text-dark-on-surface focus:ring-0">
        </div>
      </div>

      <!-- Rich Text Formatting Toolbar -->
      <div class="px-md py-xs bg-light-surface-container-low dark:bg-dark-surface-container-low border-y border-light-outline-variant dark:border-dark-outline-variant flex flex-wrap items-center gap-0.5">
        <button type="button" aria-label="Undo" class="w-7 h-7 rounded inline-flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container"><i data-lucide="undo-2" class="w-3.5 h-3.5"></i></button>
        <button type="button" aria-label="Redo" class="w-7 h-7 rounded inline-flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container"><i data-lucide="redo-2" class="w-3.5 h-3.5"></i></button>
        <span class="w-px h-4 bg-light-outline-variant mx-xs"></span>
        <button type="button" aria-label="Bold" class="w-7 h-7 rounded inline-flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container"><i data-lucide="bold" class="w-3.5 h-3.5"></i></button>
        <button type="button" aria-label="Italic" class="w-7 h-7 rounded inline-flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container"><i data-lucide="italic" class="w-3.5 h-3.5"></i></button>
        <button type="button" aria-label="Underline" class="w-7 h-7 rounded inline-flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container"><i data-lucide="underline" class="w-3.5 h-3.5"></i></button>
        <button type="button" aria-label="Text color" class="w-7 h-7 rounded inline-flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container"><i data-lucide="palette" class="w-3.5 h-3.5"></i></button>
        <span class="w-px h-4 bg-light-outline-variant mx-xs"></span>
        <button type="button" aria-label="Bulleted list" class="w-7 h-7 rounded inline-flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container"><i data-lucide="list" class="w-3.5 h-3.5"></i></button>
        <button type="button" aria-label="Numbered list" class="w-7 h-7 rounded inline-flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container"><i data-lucide="list-ordered" class="w-3.5 h-3.5"></i></button>
        <button type="button" aria-label="Insert link" class="w-7 h-7 rounded inline-flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container"><i data-lucide="link" class="w-3.5 h-3.5"></i></button>
        <button type="button" aria-label="Insert image" class="w-7 h-7 rounded inline-flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container"><i data-lucide="image" class="w-3.5 h-3.5"></i></button>
        <button type="button" aria-label="Insert table" class="w-7 h-7 rounded inline-flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container"><i data-lucide="table" class="w-3.5 h-3.5"></i></button>
        <button type="button" aria-label="Insert emoji" class="w-7 h-7 rounded inline-flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container"><i data-lucide="smile" class="w-3.5 h-3.5"></i></button>
      </div>

      <!-- Editor Body -->
      <div class="p-lg flex flex-col gap-md">
        <div class="font-body text-body-md text-light-on-surface dark:text-dark-on-surface flex flex-col gap-sm min-h-[120px]">
          <p data-design-text-token="body-md">Hi Elena,</p>
          <p data-design-text-token="body-md">Reviewed the ECDSA chain and ManageSieve port 4190 verification. We are cleared for the 06:00 UTC reload window.</p>
        </div>

        <!-- Attachment Upload Progress -->
        <div class="rounded bg-light-surface-container-low dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant px-md py-sm flex flex-col gap-xs">
          <div class="flex items-center justify-between gap-sm">
            <div class="flex items-center gap-sm min-w-0">
              <i data-lucide="file-check" class="w-4 h-4 text-light-primary shrink-0"></i>
              <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface truncate" data-design-text-token="label-md">cutover-runbook-v3.pdf</span>
              <span class="font-label text-label-sm text-light-on-surface-variant tabular-nums shrink-0" data-design-text-token="label-sm">1.1 MB · 72%</span>
            </div>
            <button type="button" aria-label="Cancel upload" class="text-light-on-surface-variant hover:text-light-error"><i data-lucide="x" class="w-3.5 h-3.5"></i></button>
          </div>
          <div class="w-full h-1 rounded-full bg-light-surface-container-high overflow-hidden">
            <div class="h-full w-[72%] bg-light-primary-container rounded-full"></div>
          </div>
        </div>
      </div>

      <!-- Composer Footer Actions -->
      <footer class="px-lg py-sm border-t border-light-outline-variant dark:border-dark-outline-variant bg-light-surface-container-low dark:bg-dark-surface-container-low flex flex-wrap items-center justify-between gap-sm">
        <div class="flex items-center gap-xs">
          <button data-component-id="button-primary" data-component-type="button" data-component-variant="primary" type="button" class="inline-flex items-center gap-sm px-lg py-xs rounded bg-light-primary-container dark:bg-dark-primary-container text-light-on-primary-container dark:text-dark-on-primary-container hover:bg-light-primary font-label text-label-lg shrink-0">
            <i data-lucide="send" class="w-3.5 h-3.5"></i>
            <span data-design-text-token="label-lg">Send</span>
          </button>
          <button type="button" aria-label="Schedule send" class="inline-flex items-center justify-center w-8 h-8 rounded border border-light-outline-variant bg-light-surface dark:bg-dark-surface text-light-on-surface-variant hover:bg-light-surface-container">
            <i data-lucide="calendar-clock" class="w-4 h-4"></i>
          </button>
          <button type="button" aria-label="Attach files" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant hover:bg-light-surface-container">
            <i data-lucide="paperclip" class="w-4 h-4"></i>
          </button>
          <button type="button" aria-label="Insert signature" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant hover:bg-light-surface-container">
            <i data-lucide="pen-line" class="w-4 h-4"></i>
          </button>
          <button type="button" aria-label="Insert template" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant hover:bg-light-surface-container">
            <i data-lucide="layout-template" class="w-4 h-4"></i>
          </button>
        </div>

        <div class="flex items-center gap-xs shrink-0">
          <button type="button" class="px-sm py-xs rounded font-label text-label-sm text-light-on-surface-variant hover:bg-light-surface-container" data-design-text-token="label-sm">Plain text</button>
          <button type="button" aria-label="Discard draft" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant hover:text-light-error hover:bg-light-surface-container">
            <i data-lucide="trash-2" class="w-4 h-4"></i>
          </button>
        </div>
      </footer>
    </section>
  </div>
</x-template-layout>
