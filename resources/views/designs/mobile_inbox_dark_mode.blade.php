<x-template-layout title="Mobile Inbox" :force-dark="true">
<div class="min-h-[884px] flex flex-col bg-light-background dark:bg-dark-background relative" data-stitch-vh="min-h-[884px]===min-h-screen">

    <!-- Mobile Top App Bar -->
    <header class="px-lg py-md bg-light-surface dark:bg-dark-surface border-b border-light-outline-variant dark:border-dark-outline-variant flex items-center justify-between gap-sm sticky top-0 z-20">
      <div class="flex items-center gap-md">
        <button type="button" aria-label="Open mailbox navigation" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container">
          <i data-lucide="menu" class="w-5 h-5"></i>
        </button>
        <div class="flex items-center gap-sm">
          <h1 class="font-headline text-headline-md-mobile text-light-on-surface dark:text-dark-on-surface" data-design-text-token="headline-md-mobile">Inbox</h1>
          <span data-component-id="badge-numeric" data-component-type="badge" data-component-variant="numeric" class="inline-flex items-center justify-center px-sm py-0.5 rounded-sm bg-light-primary-container dark:bg-dark-primary-container text-light-on-primary-container dark:text-dark-on-primary-container tabular-nums">
            <span class="font-label text-label-sm" data-design-text-token="label-sm">12</span>
          </span>
        </div>
      </div>

      <div class="flex items-center gap-xs">
        <button type="button" aria-label="Search mail" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container">
          <i data-lucide="search" class="w-4 h-4"></i>
        </button>
        <button type="button" aria-label="Switch account" class="w-7 h-7 rounded-full bg-light-primary-container dark:bg-dark-primary-container text-light-on-primary-container dark:text-dark-on-primary-container font-label text-label-sm inline-flex items-center justify-center" data-design-text-token="label-sm">AM</button>
      </div>
    </header>

    <!-- Quick Filter Chips -->
    <div class="px-lg py-sm bg-light-surface-container-low dark:bg-dark-surface-container-low border-b border-light-outline-variant dark:border-dark-outline-variant flex items-center gap-sm overflow-x-auto">
      <button type="button" class="px-md py-xs rounded bg-light-primary-container dark:bg-dark-primary-container text-light-on-primary-container dark:text-dark-on-primary-container font-label text-label-md shrink-0" data-design-text-token="label-md">All</button>
      <button type="button" class="px-md py-xs rounded border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface text-light-on-surface-variant dark:text-dark-on-surface-variant font-label text-label-md shrink-0" data-design-text-token="label-md">Unread</button>
      <button type="button" class="px-md py-xs rounded border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface text-light-on-surface-variant dark:text-dark-on-surface-variant font-label text-label-md shrink-0" data-design-text-token="label-md">Starred</button>
      <button type="button" class="px-md py-xs rounded border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface text-light-on-surface-variant dark:text-dark-on-surface-variant font-label text-label-md shrink-0" data-design-text-token="label-md">Attachments</button>
    </div>

    <!-- Mobile Message List -->
    <main class="flex-1 divide-y divide-light-outline-variant dark:divide-dark-outline-variant bg-light-surface dark:bg-dark-surface pb-2xl">

      <!-- Swipe-Revealed Action Example Row -->
      <div class="relative overflow-hidden bg-light-surface-container-high dark:bg-dark-surface-container-high flex items-stretch">
        <div class="flex-1 px-lg py-md bg-light-surface dark:bg-dark-surface flex items-start gap-md -translate-x-16 border-r border-light-outline-variant dark:border-dark-outline-variant">
          <div class="w-9 h-9 rounded-full bg-light-primary-container dark:bg-dark-primary-container text-light-on-primary-container dark:text-dark-on-primary-container font-label text-label-sm inline-flex items-center justify-center shrink-0" data-design-text-token="label-sm">ER</div>
          <div class="min-w-0 flex-1 flex flex-col gap-0.5">
            <div class="flex items-center justify-between gap-sm">
              <span class="font-title text-title-sm text-light-on-surface dark:text-dark-on-surface truncate" data-design-text-token="title-sm">Elena Rostova</span>
              <span class="font-label text-label-sm text-light-primary dark:text-dark-primary tabular-nums shrink-0" data-design-text-token="label-sm">10:42 AM</span>
            </div>
            <span class="font-title text-title-sm text-light-on-surface dark:text-dark-on-surface truncate" data-design-text-token="title-sm">Q4 Dovecot TLS Rotation</span>
            <p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant truncate" data-design-text-token="body-sm">Attached the updated cert chain...</p>
          </div>
        </div>
        <button type="button" aria-label="Archive" class="w-16 shrink-0 bg-success text-on-success flex flex-col items-center justify-center gap-xs">
          <i data-lucide="archive" class="w-4 h-4"></i>
          <span class="font-label text-label-sm" data-design-text-token="label-sm">Archive</span>
        </button>
      </div>

      <!-- Unread Message 2 -->
      <article class="px-lg py-md flex items-start gap-md">
        <div class="w-9 h-9 rounded-full bg-light-secondary-container dark:bg-dark-secondary-container text-light-on-secondary-container dark:text-dark-on-secondary-container font-label text-label-sm inline-flex items-center justify-center shrink-0" data-design-text-token="label-sm">MV</div>
        <div class="min-w-0 flex-1 flex flex-col gap-0.5">
          <div class="flex items-center justify-between gap-sm">
            <span class="flex items-center gap-xs min-w-0">
              <span class="w-2 h-2 rounded-full bg-light-primary-container dark:bg-dark-primary shrink-0"></span>
              <span class="font-title text-title-sm text-light-on-surface dark:text-dark-on-surface truncate" data-design-text-token="title-sm">Marcus Vance</span>
            </span>
            <span class="font-label text-label-sm text-light-on-surface dark:text-dark-on-surface tabular-nums shrink-0" data-design-text-token="label-sm">9:18 AM</span>
          </div>
          <span class="font-title text-title-sm text-light-on-surface dark:text-dark-on-surface truncate" data-design-text-token="title-sm">Laravel Horizon Queue Spike</span>
          <p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant truncate" data-design-text-token="body-sm">IMAP IDLE listeners reconnected cleanly after maintenance.</p>
        </div>
      </article>

      <!-- Read Message 3 -->
      <article class="px-lg py-md flex items-start gap-md">
        <div class="w-9 h-9 rounded-full bg-success-container text-on-success-container font-label text-label-sm inline-flex items-center justify-center shrink-0" data-design-text-token="label-sm">SB</div>
        <div class="min-w-0 flex-1 flex flex-col gap-0.5">
          <div class="flex items-center justify-between gap-sm">
            <span class="font-label text-label-lg text-light-on-surface-variant dark:text-dark-on-surface-variant truncate" data-design-text-token="label-lg">Stripe Billing</span>
            <span class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums shrink-0" data-design-text-token="label-sm">Yesterday</span>
          </div>
          <div class="flex items-center justify-between gap-xs">
            <span class="font-body text-body-sm text-light-on-surface dark:text-dark-on-surface truncate" data-design-text-token="body-sm">Invoice #NS-2026-1142 paid</span>
            <i data-lucide="paperclip" class="w-3.5 h-3.5 text-light-on-surface-variant dark:text-dark-on-surface-variant shrink-0"></i>
          </div>
          <p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant truncate" data-design-text-token="body-sm">Your payment for Northstar Cloud Infrastructure has been processed.</p>
          <div class="pt-xs">
            <span class="inline-flex items-center px-sm py-0.5 rounded-sm bg-success-container text-on-success-container font-label text-label-sm" data-design-text-token="label-sm">Finance</span>
          </div>
        </div>
      </article>

      <!-- Read Message 4 -->
      <article class="px-lg py-md flex items-start gap-md">
        <div class="w-9 h-9 rounded-full bg-warning-container text-on-warning-container font-label text-label-sm inline-flex items-center justify-center shrink-0" data-design-text-token="label-sm">PN</div>
        <div class="min-w-0 flex-1 flex flex-col gap-0.5">
          <div class="flex items-center justify-between gap-sm">
            <span class="font-label text-label-lg text-light-on-surface-variant dark:text-dark-on-surface-variant truncate" data-design-text-token="label-lg">Priya Nair</span>
            <span class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums shrink-0" data-design-text-token="label-sm">Dec 1</span>
          </div>
          <span class="font-body text-body-sm text-light-on-surface dark:text-dark-on-surface truncate" data-design-text-token="body-sm">Re: Alpine.js keyboard shortcut bindings</span>
          <p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant truncate" data-design-text-token="body-sm">Confirmed j/k navigation and e-to-archive work cleanly.</p>
        </div>
      </article>

      <!-- Read Message 5 -->
      <article class="px-lg py-md flex items-start gap-md">
        <div class="w-9 h-9 rounded-full bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface dark:text-dark-on-surface font-label text-label-sm inline-flex items-center justify-center shrink-0" data-design-text-token="label-sm">CF</div>
        <div class="min-w-0 flex-1 flex flex-col gap-0.5">
          <div class="flex items-center justify-between gap-sm">
            <span class="font-label text-label-lg text-light-on-surface-variant dark:text-dark-on-surface-variant truncate" data-design-text-token="label-lg">Cloudflare DMARC</span>
            <span class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums shrink-0" data-design-text-token="label-sm">Nov 30</span>
          </div>
          <span class="font-body text-body-sm text-light-on-surface dark:text-dark-on-surface truncate" data-design-text-token="body-sm">Weekly Aggregate Report — northstar.io</span>
          <p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant truncate" data-design-text-token="body-sm">100% DMARC pass across 1,420 outbound messages.</p>
        </div>
      </article>
    </main>

    <!-- Floating Compose Button -->
    <button data-component-id="button-with-icon" data-component-type="button" data-component-variant="with-icon" type="button" class="fixed bottom-xl right-lg z-30 inline-flex items-center gap-sm px-lg py-md rounded bg-light-primary-container dark:bg-dark-primary-container text-light-on-primary-container dark:text-dark-on-primary-container shadow-md hover:bg-light-primary dark:hover:bg-dark-primary">
      <i data-lucide="square-pen" class="w-4 h-4" aria-hidden="true"></i>
      <span class="font-label text-label-lg" data-design-text-token="label-lg">Compose</span>
    </button>
  </div>
</x-template-layout>
