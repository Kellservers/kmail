<x-template-layout title="Kmail">
<div class="min-h-dvh grid grid-rows-[1fr_auto_1fr] gap-md p-lg sm:p-xl bg-light-background dark:bg-dark-background">

    <!-- Top Utility Bar: Language & Theme Switcher -->
    <header class="w-full max-w-5xl mx-auto flex items-center justify-between self-start">
      <div class="flex items-center gap-sm">
        <x-kmail.logo />
      </div>

      <div class="flex items-center gap-sm">
        <label class="sr-only" for="lang-select">Language</label>
        <select disabled title="Additional translations are not available yet" id="lang-select" class="px-sm py-xs rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant font-label text-label-md text-light-on-surface dark:text-dark-on-surface focus:border-light-primary focus:ring-1 focus:ring-light-primary">
          <option value="en">English (US)</option>
          <option value="de">Deutsch</option>
          <option value="fr">Français</option>
          <option value="es">Español</option>
        </select>

        <x-kmail.theme-toggle />
      </div>
    </header>

    <!-- Centered Auth Card -->
    <main class="w-full max-w-md mx-auto"><div class="rounded-md bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant p-xl flex flex-col gap-lg">{{ $slot }}</div></main>

    <!-- Footer -->
    <footer class="w-full max-w-5xl mx-auto flex flex-wrap items-center justify-between gap-xs self-end text-light-outline dark:text-dark-outline">
      <span class="font-label text-label-sm" data-design-text-token="label-sm">Kmail · Self-Hosted Webmail</span>
      <span class="font-label text-label-sm" data-design-text-token="label-sm">Secure connection required</span>
    </footer>
  </div>
</x-template-layout>
