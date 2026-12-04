@props(['title' => 'Kmail'])
<!DOCTYPE html>
<html data-default-theme="{{ config('webmail.default_theme', 'system') }}" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <x-kmail.favicons />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · {{ config('app.name', 'Kmail') }}</title>
    <script>try{const t=localStorage.getItem('kmail.theme')||document.documentElement.dataset.defaultTheme||'system';document.documentElement.classList.toggle('dark',t==='dark'||(t==='system'&&matchMedia('(prefers-color-scheme: dark)').matches));document.documentElement.dataset.theme=t}catch{}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:bg-surface focus:p-3">Skip to content</a>
    <header class="flex min-h-topbar items-center justify-between gap-4 border-b border-line bg-surface px-4 sm:px-6">
        <a href="{{ url('/') }}" class="flex items-center gap-2 font-semibold"><x-kmail.logo /></a>
        <x-kmail.theme-picker />
    </header>
    {{ $slot }}
    @unless(request()->routeIs('design-system', 'design-system.*'))<x-kmail.toast />@endunless
</body>
</html>
