<x-template-layout title="Install Kmail">
@include('install.partials.header')
<main class="flex flex-col gap-lg">
        @if($step === 1)
            <x-kmail.panel title="Welcome to Kmail" description="Your mail. Your server. Your workspace.">
                <p class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant">Kmail is a self-hosted webmail application designed to bring a clear, familiar email experience to the mail infrastructure you already own.</p>
                <div class="flex flex-col gap-lg">
                    <div class="flex items-start gap-md"><x-kmail.icon name="server" class="mt-xs text-light-primary dark:text-dark-primary" /><div class="flex flex-col gap-xs"><h2 class="font-title text-title-md">Built for your mail server</h2><p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Configure standard IMAP and SMTP connections without moving your mail to a new provider.</p></div></div>
                    <div class="flex items-start gap-md"><x-kmail.icon name="shield-check" class="mt-xs text-light-primary dark:text-dark-primary" /><div class="flex flex-col gap-xs"><h2 class="font-title text-title-md">Control stays with you</h2><p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Host Kmail on your own infrastructure and manage your server settings, storage, and deployment policies.</p></div></div>
                    <div class="flex items-start gap-md"><x-kmail.icon name="mail" class="mt-xs text-light-primary dark:text-dark-primary" /><div class="flex flex-col gap-xs"><h2 class="font-title text-title-md">A focused email workspace</h2><p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">A compact interface designed around reading, writing, and organizing email, with fewer distractions.</p></div></div>
                    <div class="flex items-start gap-md"><x-kmail.icon name="sun-moon" class="mt-xs text-light-primary dark:text-dark-primary" /><div class="flex flex-col gap-xs"><h2 class="font-title text-title-md">Comfort in light and dark</h2><p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Choose a light or dark appearance, or let Kmail follow your device’s preference.</p></div></div>
                </div>
                <p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Let’s connect your mail server. Setup will check your environment, verify your database, and help you configure secure incoming and outgoing mail.</p>
                <a class="km-button km-primary self-start" href="{{ route('install.show', ['step' => 2]) }}">Set up your mail server <x-kmail.icon name="arrow-right" /></a>
            </x-kmail.panel>
        @elseif($step === 2)
            <x-kmail.panel title="System requirements"><div class="flex flex-col gap-4"><ul class="divide-y divide-line">@foreach($checks as $label => $passed)<li class="flex items-center justify-between gap-3 py-3"><span>{{ $label }}</span><span class="{{ $passed ? 'text-emerald-700 dark:text-emerald-300' : 'text-red-700 dark:text-red-300' }}">{{ $passed ? 'Passed' : 'Needs attention' }}</span></li>@endforeach</ul><form method="POST" action="{{ route('install.requirements') }}" x-data="ajaxForm()" x-on:submit.prevent="submitForm($event)" x-bind:aria-busy="submitting">@csrf<x-kmail.button type="submit">Verify and continue</x-kmail.button></form></div></x-kmail.panel>
        @elseif($step === 3)
            @include('install.partials.database')
        @elseif($step === 4)
            @include('install.partials.mail-server')
        @elseif($step === 5)
            <x-kmail.panel title="Connection checks" description="Check DNS, TCP, and TLS independently of mailbox authentication."><div class="flex flex-col gap-4"><p>Implicit TLS checks validate the certificate. STARTTLS negotiation and mailbox authentication are verified by the operator protocol probe after setup. A TCP connection alone does not establish mail compatibility.</p>
                <form method="POST" action="{{ route('install.connections') }}" x-data="ajaxForm()" x-on:submit.prevent="submitForm($event)" x-bind:aria-busy="submitting">@csrf<x-kmail.button variant="secondary" type="submit">Test connections</x-kmail.button></form>
                <a class="km-button km-primary self-start" href="{{ route('install.show', ['step' => 6]) }}">Review installation</a></div></x-kmail.panel>
        @elseif($step === 6)
            <x-kmail.panel title="Review and finish"><div class="flex flex-col gap-4"><dl class="grid grid-cols-[auto_minmax(0,1fr)] gap-x-4 gap-y-3"><dt class="text-subtle">Application</dt><dd>{{ $deployment['name'] }}</dd><dt class="text-subtle">Domains</dt><dd>{{ $deployment['profiles']['default']['domains'] === [] ? 'Any email domain' : implode(', ', $deployment['profiles']['default']['domains']) }}</dd>@foreach(['imap', 'smtp'] as $protocol)<dt class="uppercase text-subtle">{{ $protocol }}</dt><dd class="break-all font-mono text-xs">{{ $deployment['profiles']['default'][$protocol]['host'] }}:{{ $deployment['profiles']['default'][$protocol]['port'] }} · {{ $deployment['profiles']['default'][$protocol]['encryption'] }}</dd>@endforeach<dt class="text-subtle">Credentials</dt><dd>Encrypted, session-only</dd></dl><x-kmail.alert>Finishing runs migrations, saves validated non-secret deployment settings, and permanently locks browser setup. Create your administrator account below. Administrators manage server settings; mailbox users sign in with their existing email credentials.</x-kmail.alert><form method="POST" action="{{ route('install.finalize') }}" class="flex flex-col gap-4" x-data="ajaxForm()" x-on:submit.prevent="submitForm($event)" x-bind:aria-busy="submitting">
                    @csrf
                    @include('install.partials.administrator')
                    <label class="flex items-start gap-2"><input type="checkbox" name="confirm" value="1" required class="mt-0.5"><span>I reviewed this configuration and want to finish installation.</span></label><x-kmail.button type="submit">Finish installation</x-kmail.button></form><a href="{{ route('install.show', ['step' => 4]) }}" class="km-link">Edit configuration</a></div></x-kmail.panel>
        @endif


</main>
</div>
</x-template-layout>
