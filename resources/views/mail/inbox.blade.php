@php
    $pageData = $pageData ?? ['key' => 'inbox', 'title' => 'Inbox', 'url' => route('mail.inbox'), 'html' => '', 'drafts' => []];
@endphp
<x-template-layout :title="$pageData['title'].' ('.auth('web')->user()->email.')'">
<div data-inbox-design x-effect="document.title = browserTitle" x-data="inboxDesign(@js($pageData), @js(['account' => session('webmail.account_id'), 'base' => session('webmail.account_id') ? url('/mail/accounts/'.session('webmail.account_id')) : null, 'address' => auth('web')->user()->email, 'folderUrl' => route('mail.folder', ['folder' => '__folder__']), 'csrf' => csrf_token()]))" @signature-saved.window="if (!$event.detail.identity_id) { sentFromName = $event.detail.sent_from_name ?? sentFromName; signatureText = $event.detail.text; signatureHtml = $event.detail.html || ''; } else { identitySignature = null; loadIdentities(); }" @mail-queued.window="if ($event.detail.undo) queuedUndo = $event.detail.id" @template-saved.window="templateEditing = false; loadTemplates()" @popstate.window="onPopState()" @mail-sent.window="navigate(window.location.href, false)" @click="handleClick($event)" @keydown="handleKey($event)" @keydown.escape.window="if (accountOpen) closeAccount(); if (isMobile) sidebarOpen = false" class="h-dvh overflow-hidden flex flex-col bg-light-background dark:bg-dark-background" data-stitch-vh="min-h-[1024px]===min-h-screen">

    <!-- Persistent Top Navigation -->
    <header class="relative h-[52px] shrink-0 bg-light-surface dark:bg-dark-surface border-b border-light-outline-variant dark:border-dark-outline-variant px-sm sm:px-md flex items-center justify-between gap-sm lg:gap-md sticky top-0 z-30">
      <div class="flex items-center gap-md min-w-0">
        <button data-component-id="button-icon" data-component-type="button" data-component-variant="icon" type="button" aria-label="Toggle sidebar" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container hover:text-light-on-surface dark:hover:text-dark-on-surface transition-colors duration-state-change" data-inbox-action="sidebar" x-ref="sidebarTrigger" :aria-expanded="sidebarOpen.toString()" aria-controls="inbox-sidebar">
          <i data-lucide="panel-left" class="w-4 h-4"></i>
        </button>

        <a href="{{ route('mail.inbox') }}" class="flex items-center gap-sm shrink-0" data-inbox-action="home" data-inbox-target="inbox" :aria-current="page === 'inbox' ? 'page' : null">
          <x-kmail.logo />
        </a>
      </div>

      <!-- Global Email Search with Advanced Search Trigger -->
      <div x-cloak x-show="!isMobile || mobileSearchOpen" class="absolute top-full inset-x-0 p-sm bg-light-surface dark:bg-dark-surface lg:static lg:p-0 lg:flex-1 lg:min-w-0 lg:max-w-xl">
        <div class="relative flex items-center">
          <span aria-hidden="true" class="absolute left-md text-light-outline dark:text-dark-outline pointer-events-none flex items-center">
            <i data-lucide="search" class="w-4 h-4"></i>
          </span>
          <input x-ref="search" x-model="query" @keydown.enter.prevent="searchMail()" type="search" placeholder="Search this folder (from:, subject:, is:unread)" aria-label="Search mail" class="w-full pl-2xl pr-2xl py-xs rounded bg-light-surface-container-low dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant text-body-sm font-body text-light-on-surface dark:text-dark-on-surface placeholder:text-light-outline dark:placeholder:text-dark-outline focus:bg-light-surface dark:focus:bg-dark-surface focus:border-light-primary dark:focus:border-dark-primary focus:ring-1 focus:ring-light-primary dark:focus:ring-dark-primary">
          <button type="button" aria-label="Advanced search filters" class="absolute right-xs inline-flex items-center justify-center w-7 h-7 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container-high dark:hover:bg-dark-surface-container-high transition-colors duration-state-change" @click="advancedOpen = !advancedOpen">
            <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i>
          </button>
        </div>
      </div>

      <!-- Global Toolbar Actions -->
      <div class="flex items-center gap-xs shrink-0">
        <button type="button" @click="mobileSearchOpen = !mobileSearchOpen; if (mobileSearchOpen) $nextTick(() => $refs.search.focus())" :aria-expanded="mobileSearchOpen.toString()" aria-label="Search mail" class="lg:hidden inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant"><x-kmail.icon name="search" /></button>
        <!-- Storage Quota Indicator -->
        <div class="hidden lg:flex items-center gap-sm px-md py-xs rounded bg-light-surface-container-low dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant mr-xs">
          <i data-lucide="hard-drive" class="w-3.5 h-3.5 text-light-on-surface-variant dark:text-dark-on-surface-variant" aria-hidden="true"></i>
          <span class="font-label text-label-md text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums" data-design-text-token="label-md" x-text="quotaLabel" :title="quotaError || quota?.reason || 'Mailbox storage quota recorded at sign-in'"></span>
        </div>

        <button type="button" aria-label="Refresh mailbox" class="hidden lg:!inline-flex inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container transition-colors duration-state-change" data-inbox-action="refresh">
          <i data-lucide="refresh-cw" class="w-4 h-4"></i>
        </button>

        <button type="button" aria-label="Notifications" class="relative inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container transition-colors duration-state-change" @click="notificationsOpen = !notificationsOpen" :aria-expanded="notificationsOpen.toString()" :title="notificationsError || 'Mailbox notifications'">
          <i data-lucide="bell" class="w-4 h-4"></i>
          <span x-cloak x-show="notifications.some(item => !item.acknowledged)" data-component-id="badge-dot" data-component-type="badge" data-component-variant="dot" class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-light-primary-container dark:bg-dark-primary"></span>
        </button>

        <button type="button" aria-label="Toggle theme" class="hidden lg:!inline-flex inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container transition-colors duration-state-change" data-theme-toggle data-single-theme-icon>
          <i data-lucide="moon" class="w-4 h-4"></i>
        </button>

        <button type="button" aria-label="Mailbox settings" class="hidden lg:!inline-flex inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container transition-colors duration-state-change" data-inbox-action="settings">
          <i data-lucide="settings" class="w-4 h-4"></i>
        </button>

        <!-- Account Switching Dropdown Trigger -->
        <button type="button" class="ml-xs flex items-center gap-0 lg:gap-sm pl-xs pr-xs lg:pr-sm py-xs rounded border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-low transition-colors duration-state-change" data-inbox-action="account" x-ref="accountTrigger" :aria-expanded="accountOpen.toString()" aria-controls="inbox-account-menu" aria-label="Mailbox account">
          <span class="w-6 h-6 rounded-full bg-light-primary-container dark:bg-dark-primary-container text-light-on-primary-container dark:text-dark-on-primary-container font-label text-label-sm inline-flex items-center justify-center" data-design-text-token="label-sm">{{ strtoupper(substr(auth('web')->user()->email, 0, 2)) }}</span>
          <span class="hidden xl:inline max-w-[200px] truncate font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">{{ auth('web')->user()->email }}</span>
          <i data-lucide="chevron-down" class="hidden lg:block w-3.5 h-3.5 text-light-outline dark:text-dark-outline"></i>
        </button>
      </div>
    </header>

    <section data-inbox-extension id="inbox-account-menu" x-ref="accountMenu" x-show="accountOpen" x-cloak
         @click.outside="if (!$event.target.closest('[data-inbox-action=account]')) accountOpen = false"
         aria-label="Mailbox account" class="fixed right-sm left-sm sm:left-auto sm:right-md top-[56px] z-40 rounded-md bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant p-md shadow-md flex flex-col gap-md">
      <span class="font-label text-label-md break-all">{{ auth('web')->user()->email }}</span>
      <template x-for="account in linkedAccounts" :key="account.id"><button type="button" @click="switchAccount(account)" :disabled="account.active || switchingAccount" class="km-button km-secondary" x-text="account.address + (account.active ? ' · Active' : '')"></button></template>
      <div class="flex items-center gap-sm">
        <button type="button" data-theme-toggle data-single-theme-icon aria-label="Toggle theme" class="shrink-0 inline-flex items-center justify-center w-9 h-9 rounded hover:bg-light-surface-container dark:hover:bg-dark-surface-container"><x-kmail.icon name="moon" /></button>
        <a href="{{ route('mail.settings') }}" @click.prevent="navigate($el.href)" class="km-button km-secondary !px-sm !text-label-md">Settings</a>
        <form action="{{ route('mail.sign-out') }}" method="POST" x-data="ajaxForm()" @submit.prevent="submitForm($event)" :aria-busy="submitting" class="ml-auto shrink-0">
          @csrf
          <x-kmail.button type="submit" variant="secondary" class="!px-sm !text-label-md">Log out</x-kmail.button>
        </form>
      </div>
    </section>


    <section x-cloak x-show="notificationsOpen" @click.outside="if (!$event.target.closest('[aria-label=Notifications]')) notificationsOpen = false" @keydown.escape.stop="notificationsOpen = false" aria-label="Mailbox notifications" class="fixed right-sm left-sm sm:left-auto sm:right-md top-[56px] z-40 rounded-md bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant p-md shadow-md flex flex-col gap-md max-h-[70dvh] overflow-y-auto max-w-md"><h2 class="font-title text-title-md">Notifications</h2><p x-show="notificationsError" class="text-body-sm" x-text="notificationsError"></p><p x-show="!notifications.length" class="text-body-sm">No new mail notifications.</p><template x-for="item in notifications" :key="item.id"><button type="button" @click="openNotification(item)" class="flex flex-col gap-xs text-left rounded p-sm hover:bg-light-surface-container dark:hover:bg-dark-surface-container" :class="item.acknowledged ? '' : 'font-bold'"><span class="text-title-sm" x-text="item.sender"></span><span class="text-body-sm" x-text="item.subject"></span></button></template><button type="button" @click="acknowledgeNotifications(notifications.filter(item => !item.acknowledged).map(item => item.id))" :disabled="acknowledging" class="km-button km-secondary" x-text="acknowledging ? 'Acknowledging notifications…' : 'Mark notifications read'"></button><button type="button" @click="enableDesktopNotifications()" class="km-button km-secondary">Enable desktop notifications</button></section>
    <!-- Main 3-Pane Workspace -->
    <div class="flex-1 min-h-0 flex min-w-0 overflow-hidden">

      <!-- Left Sidebar -->
      <button x-cloak x-show="isMobile && sidebarOpen" type="button" @click="sidebarOpen = false; $refs.sidebarTrigger.focus()" aria-label="Close mailbox navigation" class="fixed inset-x-0 bottom-0 top-[52px] z-30 bg-black/40 lg:hidden"></button>
      <aside id="inbox-sidebar" x-cloak x-show="sidebarOpen" :role="isMobile ? 'dialog' : 'complementary'" :aria-modal="isMobile && sidebarOpen ? 'true' : null" aria-label="Mailbox navigation" @keydown.tab="if (!isMobile) return; const items = [...$el.querySelectorAll('a[href], button:not([disabled]), input:not([disabled])')].filter(item => item.getClientRects().length); const first = items[0]; const last = items[items.length - 1]; if ($event.shiftKey &amp;&amp; $event.target === first) { $event.preventDefault(); last?.focus(); } else if (!$event.shiftKey &amp;&amp; $event.target === last) { $event.preventDefault(); first?.focus(); }" class="fixed left-0 top-[52px] bottom-0 z-40 lg:static lg:z-auto w-[280px] max-w-[calc(100vw-48px)] lg:w-[240px] shrink-0 min-h-0 overflow-hidden bg-light-surface-container-low dark:bg-dark-surface-container-low border-r border-light-outline-variant dark:border-dark-outline-variant flex flex-col justify-between p-md gap-lg" data-stitch-vh="min-h-[1024px]===min-h-screen">
          <!-- Prominent Compose Button -->
          <button data-component-id="button-with-icon" data-component-type="button" data-component-variant="with-icon" type="button" class="shrink-0 w-full inline-flex items-center justify-center gap-sm px-lg py-sm rounded bg-light-primary-container dark:bg-dark-primary-container text-light-on-primary-container dark:text-dark-on-primary-container hover:bg-light-primary dark:hover:bg-dark-primary dark:hover:text-dark-on-primary transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary dark:focus-visible:ring-dark-primary" data-inbox-action="compose">
            <i data-lucide="square-pen" class="w-4 h-4" aria-hidden="true"></i>
            <span class="font-label text-label-lg" data-design-text-token="label-lg">Compose</span>
          </button>

        <div data-sidebar-navigation class="km-scrollbar-hidden min-h-0 flex-1 overflow-y-auto overscroll-contain flex flex-col gap-md">
          <!-- Primary Folders -->
          <nav aria-label="Mailboxes" class="flex flex-col gap-0.5">
            <a href="{{ route('mail.inbox') }}" class="flex items-center justify-between px-sm py-sm rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container" data-inbox-action="home" data-inbox-target="inbox" :aria-current="page === 'inbox' ? 'page' : null" :class="page === 'inbox' ? 'bg-light-primary-container/10 dark:bg-dark-primary/10 hover:bg-light-primary-container/10 dark:hover:bg-dark-primary/10' : ''">
              <span class="flex items-center gap-sm">
                <i data-lucide="inbox" class="w-4 h-4"></i>
                <span class="font-label text-label-lg" data-design-text-token="label-lg">Inbox</span>
              </span>
              <span x-cloak x-show="inboxUnread > 0" :aria-label="inboxUnread + ' unread messages'" data-component-id="badge-numeric" data-component-type="badge" data-component-variant="numeric" class="inline-flex items-center justify-center px-sm py-0.5 rounded-sm bg-light-primary-container dark:bg-dark-primary-container text-light-on-primary-container dark:text-dark-on-primary-container tabular-nums"><span class="font-label text-label-sm" x-text="inboxUnread"></span>
              </span>
            </a>

            <a href="{{ route('mail.starred') }}" class="flex items-center justify-between px-sm py-sm rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container hover:text-light-on-surface dark:hover:text-dark-on-surface" data-inbox-action="folder" data-inbox-target="starred" :aria-current="page === 'starred' ? 'page' : null" :class="page === 'starred' ? 'bg-light-primary-container/10 dark:bg-dark-primary/10 hover:bg-light-primary-container/10 dark:hover:bg-dark-primary/10' : ''">
              <span class="flex items-center gap-sm">
                <i data-lucide="star" class="w-4 h-4"></i>
                <span class="font-label text-label-md" data-design-text-token="label-md">Starred</span>
              </span>
            </a>

            <a href="{{ route('mail.important') }}" class="flex items-center justify-between px-sm py-sm rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container hover:text-light-on-surface dark:hover:text-dark-on-surface" data-inbox-action="folder" data-inbox-target="important" :aria-current="page === 'important' ? 'page' : null" :class="page === 'important' ? 'bg-light-primary-container/10 dark:bg-dark-primary/10 hover:bg-light-primary-container/10 dark:hover:bg-dark-primary/10' : ''">
              <span class="flex items-center gap-sm">
                <i data-lucide="bookmark" class="w-4 h-4"></i>
                <span class="font-label text-label-md" data-design-text-token="label-md">Important</span>
              </span>
            </a>

            <a href="{{ route('mail.snoozed') }}" class="flex items-center justify-between px-sm py-sm rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container hover:text-light-on-surface dark:hover:text-dark-on-surface" data-inbox-action="folder" data-inbox-target="snoozed" :aria-current="page === 'snoozed' ? 'page' : null" :class="page === 'snoozed' ? 'bg-light-primary-container/10 dark:bg-dark-primary/10 hover:bg-light-primary-container/10 dark:hover:bg-dark-primary/10' : ''">
              <span class="flex items-center gap-sm">
                <i data-lucide="clock" class="w-4 h-4"></i>
                <span class="font-label text-label-md" data-design-text-token="label-md">Snoozed</span>
              </span>
            </a>

            <a href="{{ route('mail.sent') }}" class="flex items-center justify-between px-sm py-sm rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container hover:text-light-on-surface dark:hover:text-dark-on-surface" data-inbox-action="folder" data-inbox-target="sent" :aria-current="page === 'sent' ? 'page' : null" :class="page === 'sent' ? 'bg-light-primary-container/10 dark:bg-dark-primary/10 hover:bg-light-primary-container/10 dark:hover:bg-dark-primary/10' : ''">
              <span class="flex items-center gap-sm">
                <i data-lucide="send" class="w-4 h-4"></i>
                <span class="font-label text-label-md" data-design-text-token="label-md">Sent</span>
              </span>
            </a>

            <a href="{{ route('mail.outbox') }}" class="flex items-center justify-between px-sm py-sm rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container hover:text-light-on-surface dark:hover:text-dark-on-surface" data-inbox-action="folder" data-inbox-target="outbox" :aria-current="page === 'outbox' ? 'page' : null" :class="page === 'outbox' ? 'bg-light-primary-container/10 dark:bg-dark-primary/10 hover:bg-light-primary-container/10 dark:hover:bg-dark-primary/10' : ''">
              <span class="flex items-center gap-sm">
                <i data-lucide="send-horizontal" class="w-4 h-4"></i>
                <span class="font-label text-label-md" data-design-text-token="label-md">Outbox</span>
              </span>
            </a>

            <a href="{{ route('mail.drafts') }}" class="flex items-center justify-between px-sm py-sm rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container hover:text-light-on-surface dark:hover:text-dark-on-surface" data-inbox-action="folder" data-inbox-target="drafts" :aria-current="page === 'drafts' ? 'page' : null" :class="page === 'drafts' ? 'bg-light-primary-container/10 dark:bg-dark-primary/10 hover:bg-light-primary-container/10 dark:hover:bg-dark-primary/10' : ''">
              <span class="flex items-center gap-sm">
                <i data-lucide="file-text" class="w-4 h-4"></i>
                <span class="font-label text-label-md" data-design-text-token="label-md">Drafts</span>
              </span>
            </a>

            <a href="{{ route('mail.scheduled') }}" class="flex items-center justify-between px-sm py-sm rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container hover:text-light-on-surface dark:hover:text-dark-on-surface" data-inbox-action="folder" data-inbox-target="scheduled" :aria-current="page === 'scheduled' ? 'page' : null" :class="page === 'scheduled' ? 'bg-light-primary-container/10 dark:bg-dark-primary/10 hover:bg-light-primary-container/10 dark:hover:bg-dark-primary/10' : ''">
              <span class="flex items-center gap-sm">
                <i data-lucide="calendar-clock" class="w-4 h-4"></i>
                <span class="font-label text-label-md" data-design-text-token="label-md">Scheduled</span>
              </span>
            </a>

            <a href="{{ route('mail.archive') }}" class="flex items-center justify-between px-sm py-sm rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container hover:text-light-on-surface dark:hover:text-dark-on-surface" data-inbox-action="folder" data-inbox-target="archive" :aria-current="page === 'archive' ? 'page' : null" :class="page === 'archive' ? 'bg-light-primary-container/10 dark:bg-dark-primary/10 hover:bg-light-primary-container/10 dark:hover:bg-dark-primary/10' : ''">
              <span class="flex items-center gap-sm">
                <i data-lucide="archive" class="w-4 h-4"></i>
                <span class="font-label text-label-md" data-design-text-token="label-md">Archive</span>
              </span>
            </a>

            <a href="{{ route('mail.spam') }}" class="flex items-center justify-between px-sm py-sm rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container hover:text-light-on-surface dark:hover:text-dark-on-surface" data-inbox-action="folder" data-inbox-target="spam" :aria-current="page === 'spam' ? 'page' : null" :class="page === 'spam' ? 'bg-light-primary-container/10 dark:bg-dark-primary/10 hover:bg-light-primary-container/10 dark:hover:bg-dark-primary/10' : ''">
              <span class="flex items-center gap-sm">
                <i data-lucide="shield-alert" class="w-4 h-4"></i>
                <span class="font-label text-label-md" data-design-text-token="label-md">Spam</span>
              </span>
            </a>

            <a href="{{ route('mail.trash') }}" class="flex items-center justify-between px-sm py-sm rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container hover:text-light-on-surface dark:hover:text-dark-on-surface" data-inbox-action="folder" data-inbox-target="trash" :aria-current="page === 'trash' ? 'page' : null" :class="page === 'trash' ? 'bg-light-primary-container/10 dark:bg-dark-primary/10 hover:bg-light-primary-container/10 dark:hover:bg-dark-primary/10' : ''">
              <span class="flex items-center gap-sm">
                <i data-lucide="trash-2" class="w-4 h-4"></i>
                <span class="font-label text-label-md" data-design-text-token="label-md">Trash</span>
              </span>
            </a>

            <a href="{{ route('mail.all-mail') }}" class="flex items-center justify-between px-sm py-sm rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container hover:text-light-on-surface dark:hover:text-dark-on-surface" data-inbox-action="folder" data-inbox-target="all-mail" :aria-current="page === 'all-mail' ? 'page' : null" :class="page === 'all-mail' ? 'bg-light-primary-container/10 dark:bg-dark-primary/10 hover:bg-light-primary-container/10 dark:hover:bg-dark-primary/10' : ''">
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
              <button type="button" aria-label="Manage folders" class="text-light-outline dark:text-dark-outline hover:text-light-on-surface dark:hover:text-dark-on-surface" @click="navigate('{{ route('mail.settings') }}')">
                <i data-lucide="folder-cog" class="w-3.5 h-3.5"></i>
              </button>
            </div>
            <div class="flex flex-col gap-0.5">
              <span x-cloak x-show="loadingFolders" role="status" class="px-sm py-sm text-label-sm">Loading folders…</span>
              <template x-for="folder in folders.filter(item => item.subscribed !== false)" :key="folder.id">
                <a :href="{{ Js::from(route('mail.folder', ['folder' => '__folder__'])) }}.replace('__folder__', folder.id)" @click.prevent="navigate($el.href)" class="flex items-center justify-between px-sm py-sm rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container" :style="{ paddingLeft: (8 + folder.depth * 16) + 'px' }" :aria-current="page === 'folder:' + folder.id ? 'page' : null" :class="page === 'folder:' + folder.id ? 'bg-light-primary-container/10 dark:bg-dark-primary/10' : ''">
                  <span class="flex items-center gap-sm"><span x-init="mountFolder($el)"><x-kmail.icon name="folder" /></span><span class="font-label text-label-md" x-text="folder.name"></span></span>
                </a>
              </template>
            </div>
          </div>

          <!-- Labels Section -->
          <div class="pt-sm border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-xs">
            <div class="flex items-center justify-between px-sm">
              <span class="font-label text-label-sm text-light-outline dark:text-dark-outline" data-design-text-token="label-sm">Labels</span>
              <button type="button" aria-label="Create label" class="text-light-outline dark:text-dark-outline hover:text-light-on-surface dark:hover:text-dark-on-surface" @click="navigate('{{ route('mail.settings') }}')">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
              </button>
            </div>
            <div class="flex flex-col gap-0.5">
              <template x-for="label in labels" :key="label.id"><a :href="{{ Js::from(route('mail.label', ['label' => '__label__'])) }}.replace('__label__', label.id)" @click.prevent="navigate($el.href)" class="flex items-center gap-sm px-sm py-sm rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container" :aria-current="page === 'label:' + label.id ? 'page' : null" :class="page === 'label:' + label.id ? 'bg-light-primary-container/10 dark:bg-dark-primary/10' : ''"><span class="w-2.5 h-2.5 rounded-full shrink-0" :style="{ backgroundColor: label.color }"></span><span class="font-label text-label-md" x-text="label.title"></span></a></template>
            </div>
          </div>
        </div>

        <!-- Bottom Shortcuts & Storage Bar -->
        <div data-sidebar-footer class="shrink-0 pt-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-sm">
          <div class="flex items-center justify-between gap-xs">
            <a href="{{ route('mail.contacts') }}" class="flex-1 flex items-center justify-center gap-xs py-sm rounded border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface text-light-on-surface-variant dark:text-dark-on-surface-variant hover:text-light-on-surface dark:hover:text-dark-on-surface" data-inbox-action="contacts" data-inbox-target="contacts" :aria-current="page === 'contacts' ? 'page' : null" :class="page === 'contacts' ? 'bg-light-primary-container/10 dark:bg-dark-primary/10 hover:bg-light-primary-container/10 dark:hover:bg-dark-primary/10' : ''">
              <i data-lucide="users" class="w-3.5 h-3.5"></i>
              <span class="font-label text-label-sm" data-design-text-token="label-sm">Contacts</span>
            </a>
            <a href="{{ route('mail.settings') }}" class="flex-1 flex items-center justify-center gap-xs py-sm rounded border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface text-light-on-surface-variant dark:text-dark-on-surface-variant hover:text-light-on-surface dark:hover:text-dark-on-surface" data-inbox-action="settings" data-inbox-target="settings" :aria-current="page === 'settings' ? 'page' : null" :class="page === 'settings' ? 'bg-light-primary-container/10 dark:bg-dark-primary/10 hover:bg-light-primary-container/10 dark:hover:bg-dark-primary/10' : ''">
              <i data-lucide="sliders" class="w-3.5 h-3.5"></i>
              <span class="font-label text-label-sm" data-design-text-token="label-sm">Settings</span>
            </a>
          </div>
          <div class="flex flex-col gap-xs px-xs">
            <div class="flex items-center justify-between">
              <span class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant" data-design-text-token="label-sm">Storage used</span>
              <span class="font-label text-label-sm tabular-nums text-light-on-surface-variant dark:text-dark-on-surface-variant" x-text="loadingQuota ? 'Loading…' : quota?.supported ? quota.percent + '%' : 'Unavailable'" :title="quotaError || quota?.reason || quotaLabel"></span>
            </div>
            <div x-show="quota?.supported && !loadingQuota" role="progressbar" aria-label="Mailbox storage used" :aria-valuenow="quotaPercent" aria-valuemin="0" aria-valuemax="100" :aria-valuetext="quotaLabel" class="w-full h-1.5 rounded-full bg-light-surface-container-high dark:bg-dark-surface-container-high overflow-hidden">
              <div :style="{ width: quotaPercent + '%' }" class="h-full bg-light-primary-container dark:bg-dark-primary-container rounded-full"></div>
            </div>
          </div>
        </div>
      </aside>

      <div x-cloak x-show="queuedUndo" role="status" class="fixed bottom-xl left-sm right-sm sm:left-xl sm:right-auto z-40 rounded-md bg-success-container text-on-success-container px-lg py-md shadow-md flex flex-wrap items-center gap-sm sm:gap-lg border border-light-outline-variant"><span class="font-body text-body-sm">Message queued; sending has not been confirmed.</span><button type="button" @click="updateScheduled(queuedUndo)" :disabled="cancellingScheduled" class="font-label text-label-md hover:underline" x-text="cancellingScheduled ? 'Cancelling delivery…' : 'Undo send'"></button><a href="{{ route('mail.scheduled') }}" @click.prevent="navigate($el.href)" class="font-label text-label-md">View schedule</a><button type="button" @click="queuedUndo = null" aria-label="Dismiss queued message">×</button></div>
      <button x-cloak x-show="isMobile && !mobileReaderOpen && !['settings', 'contacts'].includes(page)" type="button" @click="sidebarOpen = false; $dispatch('open-composer', {mode: 'compose'})" class="fixed bottom-xl right-lg z-20 lg:hidden inline-flex items-center gap-sm px-lg py-md rounded bg-light-primary-container dark:bg-dark-primary-container text-light-on-primary-container dark:text-dark-on-primary-container shadow-md hover:bg-light-primary dark:hover:bg-dark-primary"><x-kmail.icon name="square-pen" /><span>Compose</span></button>
      @include('mail.partials.advanced-search')
      @include('mail.partials.live-workspace')

    </div>
  </div>
@include('mail.partials.composer')
</x-template-layout>
