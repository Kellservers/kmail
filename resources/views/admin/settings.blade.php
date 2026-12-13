<x-template-layout title="Admin · Server settings">
<div class="min-h-dvh flex flex-col bg-light-background dark:bg-dark-background">
    <header class="h-[52px] shrink-0 bg-light-surface dark:bg-dark-surface border-b border-light-outline-variant dark:border-dark-outline-variant px-md flex items-center justify-between gap-md sticky top-0 z-30">
        <div class="flex items-center gap-md"><x-kmail.logo /><span class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface">Administration</span></div>
        <div class="flex items-center gap-sm"><x-kmail.theme-toggle /><span class="hidden md:inline font-label text-label-md">{{ auth('admin')->user()->email }}</span><form method="POST" action="{{ route('admin.logout') }}" x-data="ajaxForm()" @submit.prevent="submitForm($event)" :aria-busy="submitting">@csrf<x-kmail.button type="submit" variant="secondary">Log out</x-kmail.button></form></div>
    </header>
    <div class="flex-1 w-full max-w-6xl mx-auto p-xl grid grid-cols-1 md:grid-cols-12 gap-xl items-start">
        <aside class="md:col-span-3 rounded-md bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant p-md flex flex-col gap-sm"><span class="font-label text-label-md">Administration</span><a href="{{ route('admin.settings.edit') }}" class="flex items-center gap-sm px-md py-xs rounded bg-light-primary-container dark:bg-dark-primary-container text-light-on-primary-container dark:text-dark-on-primary-container"><x-kmail.icon name="server" />Server settings</a></aside>
        <main class="md:col-span-9 flex flex-col gap-lg">
            @include('install.partials.mail-server', ['adminPanel' => true, 'formAction' => route('admin.settings.update'), 'backUrl' => route('mail.sign-in')])
            @include('admin.partials.notifications')
        </main>
    </div>
</div>
</x-template-layout>
