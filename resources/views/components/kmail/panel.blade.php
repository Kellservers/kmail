@props(['title' => null, 'description' => null])
<section {{ $attributes->merge(['class' => 'rounded-md bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant p-lg flex flex-col gap-md']) }}>
    @if($title)<header class="flex flex-col gap-xs pb-sm border-b border-light-outline-variant dark:border-dark-outline-variant"><h2 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface">{{ $title }}</h2>@if($description)<p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">{{ $description }}</p>@endif</header>@endif
    {{ $slot }}
</section>
