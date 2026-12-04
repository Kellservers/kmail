<x-kmail.layout :title="config('app.name', 'Kmail')">
    @include('layouts.navigation')
    @isset($header)<header class="border-b border-line bg-surface"><div class="mx-auto max-w-7xl px-4 py-4 sm:px-6">{{ $header }}</div></header>@endisset
    <main id="main-content">{{ $slot }}</main>
</x-kmail.layout>
