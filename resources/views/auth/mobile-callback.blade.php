<x-template-layout title="Return to Kmail">
    <div class="min-h-dvh grid grid-rows-[1fr_auto_1fr] gap-md p-lg sm:p-xl bg-light-background dark:bg-dark-background">
        <header class="w-full max-w-5xl mx-auto flex items-center justify-between self-start">
            <x-kmail.logo />
            <x-kmail.theme-toggle />
        </header>
        <main class="w-full max-w-md mx-auto">
            <div class="rounded-md bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant p-xl flex flex-col gap-lg">
                <div class="flex flex-col gap-xs">
                    <h1 class="font-headline text-headline-lg text-light-on-surface dark:text-dark-on-surface">Return to Kmail</h1>
                    <p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Open Kmail for {{ $platform === 'ios' ? 'iOS' : 'Android' }} to finish connecting your mailbox.</p>
                </div>
                @if ($appUrl)
                    <a href="{{ $appUrl }}" rel="noreferrer" class="w-full inline-flex items-center justify-center gap-sm px-lg py-sm rounded bg-light-primary-container dark:bg-dark-primary-container text-light-on-primary-container dark:text-dark-on-primary-container hover:bg-light-primary dark:hover:bg-dark-primary transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary">
                        <span class="font-label text-label-lg">Open Kmail app</span>
                    </a>
                @endif
                <p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">If the sign-in did not complete, start again from the app.</p>
            </div>
        </main>
    </div>
</x-template-layout>
