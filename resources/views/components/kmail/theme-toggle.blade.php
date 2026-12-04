<button type="button" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false" {{ $attributes->merge(['class' => 'inline-flex h-8 w-8 items-center justify-center rounded bg-transparent text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container transition-colors duration-state-change']) }}>
    <span class="inline-flex dark:hidden"><i data-lucide="moon" class="h-4 w-4" aria-hidden="true"></i></span>
    <span class="hidden dark:inline-flex"><i data-lucide="sun" class="h-4 w-4" aria-hidden="true"></i></span>
</button>
