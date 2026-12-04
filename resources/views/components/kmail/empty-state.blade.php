@props(['title', 'description'])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center gap-2 p-8 text-center']) }}><x-kmail.icon name="inbox" class="h-7 w-7 text-subtle" /><h3 class="font-semibold">{{ $title }}</h3><p class="max-w-sm text-subtle">{{ $description }}</p>{{ $slot }}</div>
