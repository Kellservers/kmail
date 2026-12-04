@props(['title'])
<x-kmail.layout :title="$title">
    <div x-data="{ navigation: false }" class="min-h-[calc(100dvh-52px)] lg:grid lg:grid-cols-[240px_minmax(0,1fr)]">
        <div class="border-b border-line bg-surface p-3 lg:hidden"><x-kmail.button variant="secondary" @click="navigation = !navigation" x-bind:aria-expanded="navigation.toString()" aria-controls="workspace-navigation"><x-kmail.icon name="menu" />Navigation</x-kmail.button></div>
        <aside id="workspace-navigation" :class="navigation ? 'block' : 'hidden lg:block'" class="hidden border-r border-line bg-surface p-4 lg:block">{{ $navigation }}</aside>
        <main id="main-content" class="min-w-0 p-4 sm:p-6">{{ $slot }}</main>
    </div>
</x-kmail.layout>
