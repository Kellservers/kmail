<x-template-layout title="Mobile devices">
    <div class="min-h-dvh grid grid-rows-[1fr_auto_1fr] gap-md p-lg sm:p-xl bg-light-background dark:bg-dark-background">
        <header class="w-full max-w-5xl mx-auto flex items-center justify-between self-start">
            <x-kmail.logo />
            <x-kmail.theme-toggle />
        </header>
        <main class="w-full max-w-md mx-auto">
            <div class="rounded-md bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant p-xl flex flex-col gap-lg">
                <div class="flex flex-col gap-xs">
                    <h1 class="font-headline text-headline-lg text-light-on-surface dark:text-dark-on-surface">Mobile devices</h1>
                    <p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Remove a device to stop its access to your mailbox. Signing out of the browser keeps these devices connected.</p>
                </div>
                @forelse ($devices as $device)
                    <section class="flex flex-col gap-sm text-light-on-surface dark:text-dark-on-surface">
                        <h2 class="font-title text-title-md">{{ $device->device_name }}</h2>
                        <p class="font-body text-body-sm">{{ $device->platform === 'ios' ? 'iOS' : 'Android' }} · Connected {{ $device->authorized_at->diffForHumans() }}</p>
                        <p class="font-body text-body-sm">Last used: {{ $device->last_used_at?->diffForHumans() ?? 'Not used yet' }}</p>
                        <form method="POST" action="{{ route('mail.mobile-devices.destroy', $device->id) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="km-button km-secondary">Remove access for {{ $device->device_name }}</button>
                        </form>
                    </section>
                @empty
                    <p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">No connected mobile devices.</p>
                @endforelse
                {{ $devices->links() }}
                <a href="{{ route('mail.settings') }}" class="km-button km-secondary">Back to settings</a>
            </div>
        </main>
    </div>
</x-template-layout>
