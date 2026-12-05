@php
    $profile = $deployment['profiles']['default'] ?? config('mailservers.profiles.default', []);
    $initial = [
        'preset' => old('preset', $deployment['mail_preset'] ?? 'custom'),
        'domains' => old('domains', implode(', ', $profile['domains'] ?? [])),
        'auth_method' => old('auth_method', $profile['auth_modes'][0] ?? 'password'),
    ];
    foreach (['imap', 'smtp'] as $protocol) {
        foreach (['host' => '', 'port' => $protocol === 'imap' ? 993 : 587, 'encryption' => $protocol === 'imap' ? 'implicit_tls' : 'starttls'] as $field => $fallback) {
            $initial[$protocol.'_'.$field] = old($protocol.'_'.$field, $profile[$protocol][$field] ?? $fallback);
        }
    }
@endphp
<form x-data="ajaxForm(mailServerPresets(@js($initial), @js(config('mailpresets'))))" method="POST" action="{{ $formAction ?? route('install.configure') }}" class="flex flex-col gap-lg" x-on:submit.prevent="submitForm($event)" x-bind:aria-busy="submitting">
      @csrf
      <input type="hidden" name="preset" x-bind:value="preset" value="{{ $initial['preset'] }}">
      @unless($adminPanel ?? false)
      <input type="hidden" name="name" value="{{ old('name', $deployment['name'] ?? 'Kmail') }}">
      <input type="hidden" name="theme" value="{{ old('theme', $deployment['theme'] ?? 'system') }}">
      <input type="hidden" name="max_attachment_bytes" value="{{ old('max_attachment_bytes', $deployment['max_attachment_bytes'] ?? 26214400) }}">
      @endunless
      @if($adminPanel ?? false)@include('admin.partials.application')@endif
      <div class="flex flex-wrap items-center justify-between gap-md">
        <div class="flex flex-col gap-xs">
          <h1 class="font-headline text-headline-lg text-light-on-surface dark:text-dark-on-surface" data-design-text-token="headline-lg">Mail server configuration</h1>
          <p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant" data-design-text-token="body-sm">
            Select a server preset or configure IMAP, SMTP, and ManageSieve endpoints manually.
          </p>
        </div>
        <button type="button" @click="detect()" class="inline-flex items-center gap-xs px-md py-sm rounded border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-low font-label text-label-md text-light-on-surface dark:text-dark-on-surface shrink-0" data-design-text-token="label-md">
          <i data-lucide="wand-2" class="w-4 h-4"></i>
          <span>Auto-detect settings</span>
        </button>
      </div>

      <!-- Server Presets -->
      <div class="rounded-md bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant p-lg flex flex-col gap-sm">
        <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Mail server presets</span>
        <div class="flex flex-wrap gap-sm">
          @foreach(config('mailpresets') as $key => $preset)
            <button type="button" @click="select(@js($key))" x-bind:aria-pressed="(preset === @js($key)).toString()" data-preset="{{ $key }}" class="px-md py-xs rounded border font-label text-label-md" x-bind:class="preset === @js($key) ? 'border-light-primary dark:border-dark-primary bg-light-surface-container dark:bg-dark-surface-container text-light-primary dark:text-dark-primary' : 'border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container-low'" data-design-text-token="label-md">{{ $preset['label'] }}</button>
          @endforeach
        </div>
        <p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant" x-text="note">{{ config('mailpresets.'.$initial['preset'].'.note', config('mailpresets.custom.note')) }}</p>
      </div>

      <!-- Incoming Mail (IMAP) -->
      <section class="rounded-md bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant p-lg flex flex-col gap-md">
        <div class="flex flex-wrap items-center justify-between gap-sm pb-sm border-b border-light-outline-variant dark:border-dark-outline-variant">
          <div class="flex items-center gap-sm">
            <i data-lucide="inbox" class="w-4 h-4 text-light-primary dark:text-dark-primary"></i>
            <h2 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="title-md">Incoming mail (IMAP)</h2>
          </div>
          <span data-component-id="badge-success" data-component-type="badge" data-component-variant="success" class="inline-flex items-center gap-xs px-sm py-0.5 rounded-sm bg-success-container text-on-success-container shrink-0">
            <i data-lucide="check-circle-2" class="w-3.5 h-3.5" aria-hidden="true"></i>
            <span class="font-label text-label-sm" data-design-text-token="label-sm">TLS verification required</span>
          </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-md">
          <label class="md:col-span-2 flex flex-col gap-xs">
            <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Server hostname</span>
            <input type="text" name="imap_host" x-model="imap_host" required value="{{ old('imap_host', $deployment['profiles']['default']['imap']['host'] ?? '') }}" class="w-full px-md py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant font-mono text-mono-sm text-light-on-surface dark:text-dark-on-surface">
          </label>
          <label class="flex flex-col gap-xs">
            <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Port</span>
            <input type="number" name="imap_port" x-model="imap_port" required min="1" max="65535" value="{{ old('imap_port', $deployment['profiles']['default']['imap']['port'] ?? 993) }}" class="w-full px-md py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant font-mono text-mono-sm text-light-on-surface dark:text-dark-on-surface tabular-nums">
          </label>
          <label class="flex flex-col gap-xs">
            <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Encryption</span>
            <select name="imap_encryption" x-model="imap_encryption" class="w-full px-md py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant text-body-sm font-body text-light-on-surface dark:text-dark-on-surface"><option value="implicit_tls" @selected(old('imap_encryption', $deployment['profiles']['default']['imap']['encryption'] ?? 'implicit_tls') === 'implicit_tls')>SSL / TLS</option><option value="starttls" @selected(old('imap_encryption', $deployment['profiles']['default']['imap']['encryption'] ?? 'implicit_tls') === 'starttls')>STARTTLS</option></select>
          </label>
          <label class="md:col-span-2 flex flex-col gap-xs">
            <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Mailbox domains <span class="font-body text-light-on-surface-variant dark:text-dark-on-surface-variant">(optional)</span></span>
            <input name="domains" x-model="domains" value="{{ old('domains', implode(', ', $deployment['profiles']['default']['domains'] ?? config('mailservers.profiles.default.domains', []))) }}" placeholder="example.com, example.org" class="w-full px-md py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant text-body-sm font-body text-light-on-surface dark:text-dark-on-surface">
            <span class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Leave blank to allow any email domain on this server. If set, only these comma-separated domains can sign in.</span>
          </label>
          <label class="md:col-span-2 flex flex-col gap-xs">
            <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Authentication method</span>
            <select name="auth_method" x-model="auth_method" class="w-full px-md py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant text-body-sm font-body text-light-on-surface dark:text-dark-on-surface">
              <option value="password" x-bind:disabled="requiresOAuth" @selected($initial['auth_method'] === 'password')>Password / app password (PLAIN / LOGIN over TLS)</option>
              <option value="oauth2" @selected($initial['auth_method'] === 'oauth2')>OAuth 2.0 (XOAUTH2)</option>
            </select>
          </label>
        </div>

        <label class="inline-flex items-center gap-sm cursor-pointer">
          <input type="checkbox" disabled checked class="rounded-sm border-light-outline dark:border-dark-outline text-light-primary-container focus:ring-light-primary">
          <span class="font-body text-body-sm text-light-on-surface dark:text-dark-on-surface" data-design-text-token="body-sm">Certificate verification is required</span>
        </label>
      </section>

      <!-- Outgoing Mail (SMTP) -->
      <section class="rounded-md bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant p-lg flex flex-col gap-md">
        <div class="flex flex-wrap items-center justify-between gap-sm pb-sm border-b border-light-outline-variant dark:border-dark-outline-variant">
          <div class="flex items-center gap-sm">
            <i data-lucide="send" class="w-4 h-4 text-light-primary dark:text-dark-primary"></i>
            <h2 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="title-md">Outgoing mail (SMTP)</h2>
          </div>
          <span class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant" data-design-text-token="label-sm">Ready to test</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-md">
          <label class="md:col-span-2 flex flex-col gap-xs">
            <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Server hostname</span>
            <input type="text" name="smtp_host" x-model="smtp_host" required value="{{ old('smtp_host', $deployment['profiles']['default']['smtp']['host'] ?? '') }}" class="w-full px-md py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant font-mono text-mono-sm text-light-on-surface dark:text-dark-on-surface">
          </label>
          <label class="flex flex-col gap-xs">
            <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Port</span>
            <input type="number" name="smtp_port" x-model="smtp_port" required min="1" max="65535" value="{{ old('smtp_port', $deployment['profiles']['default']['smtp']['port'] ?? 587) }}" class="w-full px-md py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant font-mono text-mono-sm text-light-on-surface dark:text-dark-on-surface tabular-nums">
          </label>
          <label class="flex flex-col gap-xs">
            <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Encryption</span>
            <select name="smtp_encryption" x-model="smtp_encryption" class="w-full px-md py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant text-body-sm font-body text-light-on-surface dark:text-dark-on-surface"><option value="starttls" @selected(old('smtp_encryption', $deployment['profiles']['default']['smtp']['encryption'] ?? 'starttls') === 'starttls')>STARTTLS</option><option value="implicit_tls" @selected(old('smtp_encryption', $deployment['profiles']['default']['smtp']['encryption'] ?? 'starttls') === 'implicit_tls')>SSL / TLS</option></select>
          </label>
        </div>

        <div class="flex flex-wrap items-center gap-lg">
          <label class="inline-flex items-center gap-sm cursor-pointer">
            <input type="checkbox" disabled checked class="rounded-sm border-light-outline dark:border-dark-outline text-light-primary-container focus:ring-light-primary">
            <span class="font-body text-body-sm text-light-on-surface dark:text-dark-on-surface" data-design-text-token="body-sm">Require SMTP authentication</span>
          </label>
          <label class="inline-flex items-center gap-sm cursor-pointer">
            <input type="checkbox" disabled checked class="rounded-sm border-light-outline dark:border-dark-outline text-light-primary-container focus:ring-light-primary">
            <span class="font-body text-body-sm text-light-on-surface dark:text-dark-on-surface" data-design-text-token="body-sm">Use incoming IMAP credentials</span>
          </label>
        </div>
      </section>

      <!-- ManageSieve (Optional) -->
      <section class="rounded-md bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant p-lg flex flex-col gap-md">
        <div class="flex flex-wrap items-center justify-between gap-sm pb-sm border-b border-light-outline-variant dark:border-dark-outline-variant">
          <div class="flex items-center gap-sm">
            <i data-lucide="filter" class="w-4 h-4 text-light-on-surface-variant dark:text-dark-on-surface-variant"></i>
            <h2 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="title-md">ManageSieve (optional)</h2>
          </div>
          <label class="inline-flex items-center gap-sm cursor-pointer">
            <input disabled type="checkbox" class="rounded-sm border-light-outline dark:border-dark-outline text-light-primary-container focus:ring-light-primary">
            <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Enable server-side filters</span>
          </label>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-md">
          <label class="md:col-span-2 flex flex-col gap-xs">
            <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">ManageSieve hostname</span>
            <input disabled type="text" value="imap.northstar.io" class="w-full px-md py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant font-mono text-mono-sm text-light-on-surface dark:text-dark-on-surface">
          </label>
          <label class="flex flex-col gap-xs">
            <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Port</span>
            <input disabled type="number" value="4190" class="w-full px-md py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant font-mono text-mono-sm text-light-on-surface dark:text-dark-on-surface tabular-nums">
          </label>
          <label class="flex flex-col gap-xs">
            <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Encryption</span>
            <select disabled class="w-full px-md py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant text-body-sm font-body text-light-on-surface dark:text-dark-on-surface">
              <option>STARTTLS</option>
              <option>SSL / TLS</option>
              
            </select>
          </label>
        </div>
      </section>

      @if($adminPanel ?? false)<input type="hidden" name="background_access" value="0"><label class="flex items-center gap-sm"><input type="checkbox" name="background_access" value="1" @checked(old('background_access', config('features.background') && config('webmail.credentials.persistent'))) class="rounded-sm"><span class="font-body text-body-sm">Allow scheduled sending and snooze with explicit user consent to encrypted background credentials</span></label>@endif
      @if($adminPanel ?? false)<label class="flex flex-col gap-xs"><span class="font-label text-label-md">Confirm administrator password</span><input name="current_password" type="password" required autocomplete="current-password" class="w-full px-md py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant"></label>@endif
      <!-- Footer Navigation -->
      <footer class="flex flex-col sm:flex-row sm:items-center justify-between gap-sm pt-sm">
        <a data-component-id="button-secondary" data-component-type="button" data-component-variant="secondary" href="{{ $backUrl ?? route('install.show', ['step' => 3]) }}" class="inline-flex items-center justify-center gap-sm px-lg py-sm rounded bg-light-surface dark:bg-dark-surface text-light-on-surface dark:text-dark-on-surface border border-light-outline-variant dark:border-dark-outline-variant hover:bg-light-surface-container shrink-0">
          <i data-lucide="arrow-left" class="w-4 h-4"></i>
          <span class="font-label text-label-lg" data-design-text-token="label-lg">{{ ($adminPanel ?? false) ? 'Email login' : 'Back' }}</span>
        </a>

        <div class="flex flex-col sm:flex-row sm:items-center gap-sm">
          <button data-component-id="button-secondary" data-component-type="button" data-component-variant="secondary" type="submit" name="intent" value="test" class="inline-flex items-center justify-center gap-sm px-lg py-sm rounded bg-light-surface dark:bg-dark-surface text-light-on-surface dark:text-dark-on-surface border border-light-outline-variant dark:border-dark-outline-variant hover:bg-light-surface-container shrink-0">
            <i data-lucide="plug-zap" class="w-4 h-4"></i>
            <span class="font-label text-label-lg" data-design-text-token="label-lg">Test connections</span>
          </button>
          <button data-component-id="button-primary" data-component-type="button" data-component-variant="primary" type="submit" class="inline-flex items-center justify-center gap-sm px-lg py-sm rounded bg-light-primary-container dark:bg-dark-primary-container text-light-on-primary-container dark:text-dark-on-primary-container hover:bg-light-primary dark:hover:bg-dark-primary shrink-0">
            <span class="font-label text-label-lg" data-design-text-token="label-lg">{{ ($adminPanel ?? false) ? 'Save server settings' : 'Save & Continue' }}</span>
            <i data-lucide="arrow-right" class="w-4 h-4"></i>
          </button>
        </div>
      </footer>
    </form>
