@props(['title' => 'Kmail', 'forceDark' => false])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => $forceDark]) data-fixed-theme="{{ $forceDark ? 'dark' : '' }}" data-default-theme="{{ $forceDark ? 'dark' : config('webmail.default_theme', 'system') }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <x-kmail.favicons />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — Kmail</title>
    <script>try{const t=document.documentElement.dataset.fixedTheme||localStorage.getItem('kmail.theme')||document.documentElement.dataset.defaultTheme||'system';document.documentElement.classList.toggle('dark',t==='dark'||(t==='system'&&matchMedia('(prefers-color-scheme: dark)').matches));document.documentElement.dataset.theme=t}catch{}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-light-background dark:bg-dark-background text-light-on-background dark:text-dark-on-background font-body antialiased">
    {{ $slot }}
    @if(request()->hasSession() && ! request()->routeIs('design-system', 'design-system.*'))<x-kmail.toast />@endif
</body>
</html>
