@props(['title', 'button' => 'Open dialog'])
<div x-data="dialog">
    <x-kmail.button variant="secondary" @click="show">{{ $button }}</x-kmail.button>
    <div x-cloak x-show="open" @keydown.escape.window="if(open) close()" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4" @click.self="close">
        <section x-ref="panel" role="dialog" aria-modal="true" :aria-labelledby="$id('dialog-title')" x-id="['dialog-title']" @keydown.tab="trap($event)" class="km-panel w-full max-w-md p-4 shadow-md">
            <header class="flex items-center justify-between gap-4"><h2 :id="$id('dialog-title')" class="font-semibold">{{ $title }}</h2><x-kmail.button variant="secondary" @click="close" aria-label="Close dialog"><x-kmail.icon name="x" /></x-kmail.button></header>
            <div class="pt-4">{{ $slot }}</div>
        </section>
    </div>
</div>
