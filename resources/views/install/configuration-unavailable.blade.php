<x-template-layout title="Mail server configuration">
    @include('install.partials.header', ['step' => 4])
    <main class="flex flex-col gap-lg">
        <x-kmail.panel title="Mail server configuration unavailable">
            <p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Kmail is installed, but its approved IMAP/SMTP server configuration is missing or invalid. The deployment operator must restore the private configuration or correct the environment settings.</p>
            <p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Installation remains locked to protect existing mailbox data. Run <code class="font-mono text-mono-sm">php artisan webmail:config:validate</code> after restoring the settings.</p>
        </x-kmail.panel>
    </main>
    </div>
</x-template-layout>
