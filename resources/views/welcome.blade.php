<x-kmail.layout title="Welcome">
    <main id="main-content" class="mx-auto flex max-w-3xl flex-col gap-6 px-4 py-16">
        <header class="flex flex-col gap-3"><h1 class="text-2xl font-semibold">Welcome to Kmail</h1><p class="text-subtle">A webmail workspace for your existing mail infrastructure.</p></header>
        <x-kmail.panel title="Deployment foundation"><div class="flex flex-col gap-4"><p>Installation, configuration, and protocol diagnostics are available. Remote mailbox sign-in and mailbox workflows are under development.</p><div class="flex flex-wrap gap-3"><a href="{{ route('mail.sign-in') }}" class="km-button km-primary">Sign in</a>@if(app(\App\Application\Installation\InstallationStatus::class)->setupAvailable())<a href="{{ route('install.show') }}" class="km-button km-secondary">Open installation</a>@endif @if(Route::has('design-system'))<a href="{{ route('design-system') }}" class="km-button km-secondary">View design system</a>@endif</div></div></x-kmail.panel>
    </main>
</x-kmail.layout>
