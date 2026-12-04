<x-template-layout title="Sign In">
<div class="min-h-[1024px] flex flex-col justify-between p-xl bg-light-background dark:bg-dark-background" data-stitch-vh="min-h-[1024px]===min-h-screen">

    <!-- Top Utility Bar: Language & Theme Switcher -->
    <header class="w-full max-w-5xl mx-auto flex items-center justify-between">
      <div class="flex items-center gap-sm">
        <span class="w-7 h-7 rounded bg-light-primary-container dark:bg-dark-primary-container text-light-on-primary-container dark:text-dark-on-primary-container inline-flex items-center justify-center">
          <i data-lucide="mail" class="w-4 h-4"></i>
        </span>
        <span class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="title-md">Kmail</span>
      </div>

      <div class="flex items-center gap-sm">
        <label class="sr-only" for="lang-select">Language</label>
        <select id="lang-select" class="px-sm py-xs rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant font-label text-label-md text-light-on-surface dark:text-dark-on-surface focus:border-light-primary focus:ring-1 focus:ring-light-primary">
          <option value="en">English (US)</option>
          <option value="de">Deutsch</option>
          <option value="fr">Français</option>
          <option value="es">Español</option>
        </select>

        <button type="button" aria-label="Toggle light and dark theme" onclick="document.documentElement.classList.toggle(&#39;dark&#39;)" class="inline-flex items-center justify-center w-8 h-8 rounded border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container dark:hover:bg-dark-surface-container transition-colors duration-state-change">
          <i data-lucide="sun-moon" class="w-4 h-4"></i>
        </button>
      </div>
    </header>

    <!-- Centered Auth Card -->
    <main class="w-full max-w-md mx-auto my-xl">
      <div class="rounded-md bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant p-xl flex flex-col gap-lg">
        <div class="flex flex-col gap-xs">
          <h1 class="font-headline text-headline-lg text-light-on-surface dark:text-dark-on-surface" data-design-text-token="headline-lg">Sign in to your mailbox</h1>
          <p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant" data-design-text-token="body-sm">
            Authenticate with your organization&#39;s IMAP/SMTP credentials.
          </p>
        </div>

        <form class="flex flex-col gap-md" onsubmit="event.preventDefault()">
          <!-- Email Address -->
          <label data-component-id="input-field-icon" data-component-type="input-field" data-component-variant="with-icon" class="flex flex-col gap-xs">
            <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Email address</span>
            <div class="relative flex items-center">
              <span aria-hidden="true" class="absolute left-md text-light-outline dark:text-dark-outline pointer-events-none flex items-center">
                <i data-lucide="mail" class="w-4 h-4"></i>
              </span>
              <input type="email" value="alex.mercer@northstar.io" placeholder="you@northstar.io" inputmode="email" class="w-full pl-2xl pr-md py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant text-body-sm font-body text-light-on-surface dark:text-dark-on-surface focus:border-light-primary dark:focus:border-dark-primary focus:ring-1 focus:ring-light-primary">
            </div>
          </label>

          <!-- Password with Visibility Toggle -->
          <label class="flex flex-col gap-xs">
            <div class="flex items-center justify-between">
              <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Password</span>
              <span class="text-xs text-light-on-surface-variant">Password recovery is managed by your mailbox provider.</span>
            </div>
            <div class="relative flex items-center">
              <span aria-hidden="true" class="absolute left-md text-light-outline dark:text-dark-outline pointer-events-none flex items-center">
                <i data-lucide="lock" class="w-4 h-4"></i>
              </span>
              <input id="login-password" type="password" value="••••••••••••" autocomplete="current-password" class="w-full pl-2xl pr-2xl py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant text-body-sm font-body text-light-on-surface dark:text-dark-on-surface focus:border-light-primary dark:focus:border-dark-primary focus:ring-1 focus:ring-light-primary">
              <button type="button" aria-label="Toggle password visibility" onclick="const p=document.getElementById(&#39;login-password&#39;);p.type=p.type===&#39;password&#39;?&#39;text&#39;:&#39;password&#39;;" class="absolute right-sm inline-flex items-center justify-center w-7 h-7 rounded text-light-outline dark:text-dark-outline hover:text-light-on-surface dark:hover:text-dark-on-surface">
                <i data-lucide="eye" class="w-4 h-4"></i>
              </button>
            </div>
          </label>

          <!-- Optional Mail Server Selector -->
          <label class="flex flex-col gap-xs">
            <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Mail server profile</span>
            <select class="w-full px-md py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant text-body-sm font-body text-light-on-surface dark:text-dark-on-surface focus:border-light-primary focus:ring-1 focus:ring-light-primary">
              <option>Northstar Primary (imap.northstar.io:993)</option>
              <option>EU Relay Cluster (eu-imap.northstar.io:993)</option>
              <option>Operator-approved profile</option>
            </select>
          </label>

          <!-- Remember Me + Advanced Settings Toggle -->
          <div class="flex items-center justify-between pt-xs">
            <span class="text-xs text-light-on-surface-variant">Session-only credentials by default</span>
            <button type="button" onclick="document.getElementById(&#39;advanced-server&#39;).classList.toggle(&#39;hidden&#39;)" class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant hover:text-light-primary dark:hover:text-dark-primary inline-flex items-center gap-xs" data-design-text-token="label-sm">
              <span>Server settings</span>
              <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
            </button>
          </div>

          <!-- Collapsible Advanced Server Settings -->
          <div id="advanced-server" class="hidden rounded bg-light-surface-container-low dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant p-md grid grid-cols-3 gap-sm">
            <label class="col-span-2 flex flex-col gap-xs">
              <span class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant" data-design-text-token="label-sm">IMAP Host</span>
              <input type="text" value="imap.northstar.io" readonly class="w-full px-sm py-xs rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant font-mono text-mono-sm text-light-on-surface dark:text-dark-on-surface">
            </label>
            <label class="flex flex-col gap-xs">
              <span class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant" data-design-text-token="label-sm">Port</span>
              <input type="number" value="993" readonly class="w-full px-sm py-xs rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant font-mono text-mono-sm text-light-on-surface dark:text-dark-on-surface tabular-nums">
            </label>
          </div>

          <!-- Sign In Button -->
          <button data-component-id="button-primary" data-component-type="button" data-component-variant="primary" type="submit" class="w-full mt-xs inline-flex items-center justify-center gap-sm px-lg py-sm rounded bg-light-primary-container dark:bg-dark-primary-container text-light-on-primary-container dark:text-dark-on-primary-container hover:bg-light-primary dark:hover:bg-dark-primary transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary">
            <span class="font-label text-label-lg" data-design-text-token="label-lg">Sign in</span>
          </button>
        </form>

        <!-- OAuth Providers (when enabled): hidden in the baseline -->
        <div hidden class="flex flex-col gap-md pt-sm border-t border-light-outline-variant dark:border-dark-outline-variant">
          <span class="font-label text-label-sm text-center text-light-outline dark:text-dark-outline" data-design-text-token="label-sm">Provider sign-in (shown only when configured)</span>
          <div class="grid grid-cols-2 gap-sm">
            <button type="button" class="inline-flex items-center justify-center gap-xs px-md py-sm rounded border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-low font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">
              <i data-lucide="key-round" class="w-4 h-4"></i>
              <span>Configured provider</span>
            </button>
            <button type="button" class="inline-flex items-center justify-center gap-xs px-md py-sm rounded border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-low font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">
              <i data-lucide="building-2" class="w-4 h-4"></i>
              <span>Microsoft 365</span>
            </button>
          </div>
        </div>
      </div>
    </main>

    <!-- Footer -->
    <footer class="w-full max-w-5xl mx-auto flex items-center justify-between text-light-outline dark:text-dark-outline">
      <span class="font-label text-label-sm" data-design-text-token="label-sm">Kmail · Self-Hosted Webmail</span>
      <span class="font-label text-label-sm" data-design-text-token="label-sm">Secure connection required</span>
    </footer>
  </div>
</x-template-layout>
