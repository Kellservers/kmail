<x-template-layout title="Connect Kmail mobile">
    <div class="min-h-dvh grid grid-rows-[1fr_auto_1fr] gap-md p-lg sm:p-xl bg-light-background dark:bg-dark-background">
        <header class="w-full max-w-5xl mx-auto flex items-center justify-between self-start">
            <x-kmail.logo />
            <x-kmail.theme-toggle />
        </header>
        <main class="w-full max-w-md mx-auto">
            <div class="rounded-md bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant p-xl flex flex-col gap-lg">
                <div class="flex flex-col gap-xs">
                    <h1 class="font-headline text-headline-lg text-light-on-surface dark:text-dark-on-surface">Connect Kmail mobile</h1>
                    <p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Allow Kmail for {{ $platform === 'ios' ? 'iOS' : 'Android' }} to access {{ $address }}.</p>
                </div>
                <ul class="flex flex-col gap-sm font-body text-body-sm text-light-on-surface dark:text-dark-on-surface">
                    @foreach ($scopes as $scope)
                        <li>{{ config('mobile.scopes.'.$scope) }}</li>
                    @endforeach
                </ul>
                <p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">This device stays connected when you sign out of the browser. You can remove its access from your mailbox security settings.</p>
                <form method="POST" action="{{ route('mobile.oauth.approve') }}" class="flex flex-col gap-md">
                    @csrf
                    <input type="hidden" name="nonce" value="{{ $nonce }}">
                    <label class="flex flex-col gap-xs">
                        <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface">Device name</span>
                        <input name="device_name" value="Kmail for {{ $platform === 'ios' ? 'iOS' : 'Android' }}" maxlength="128" required class="w-full px-md py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant text-body-sm font-body text-light-on-surface dark:text-dark-on-surface">
                    </label>
                    <button type="submit" name="approved" value="1" class="km-button km-primary">Connect this device</button>
                    <button type="submit" name="approved" value="0" class="km-button km-secondary">Cancel</button>
                </form>
            </div>
        </main>
    </div>
</x-template-layout>
