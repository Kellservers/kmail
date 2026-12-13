<section class="rounded-md bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant p-lg flex flex-col gap-md" aria-labelledby="mobile-notifications-title">
    <h2 id="mobile-notifications-title" class="font-headline text-headline-md">Mobile notifications</h2>
    <p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Connect this server to the shared Kmail notification relay. Users install the official app and sign in; no Firebase setup is needed on their phones.</p>
    <p class="font-body text-body-sm">Relay project: <strong>{{ config('mobile.firebase_project_id') }}</strong>. The relay operator manages Firebase for the official app.</p>
    @if(session('notification_status'))<p role="status" class="font-body text-body-sm">{{ session('notification_status') }}</p>@endif
    @error('notification_settings')<p role="alert" class="font-body text-body-sm">{{ $message }}</p>@enderror
    @if($notifications['unreadable'] ?? false)<p role="alert" class="font-body text-body-sm">The saved configuration could not be read. Upload a replacement credential to restore notifications.</p>@endif

    <form method="POST" action="{{ route('admin.notifications.update') }}" enctype="multipart/form-data" class="flex flex-col gap-md" x-data="{ mode: @js(old('mode', $notifications['mode'])) }">
        @csrf
        <label class="flex flex-col gap-xs"><span class="font-label text-label-md">Notification service</span>
            <select name="mode" x-model="mode" class="rounded border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface px-md py-sm">
                <option value="relay" @selected(old('mode', $notifications['mode']) === 'relay')>Shared Kmail relay</option>
                <option value="direct" @selected(old('mode', $notifications['mode']) === 'direct')>Firebase sender (relay operator)</option>
            </select>
        </label>
        @error('mode')<p role="alert">{{ $message }}</p>@enderror
        <fieldset x-show="mode === 'relay'" :disabled="mode !== 'relay'" class="flex flex-col gap-md">
            <p class="font-body text-body-sm">Installation ID: <code>{{ $notifications['installation_id'] }}</code>. Give this ID to the relay operator to receive your server's installation credential.</p>
            <label class="flex flex-col gap-xs"><span class="font-label text-label-md">Relay API URL</span><input type="url" name="relay_url" value="{{ old('relay_url', $notifications['relay_url']) }}" placeholder="https://relay.example.com/api/push/v1" class="rounded border bg-light-surface dark:bg-dark-surface px-md py-sm"></label>
            @error('relay_url')<p role="alert">{{ $message }}</p>@enderror
            <label class="flex flex-col gap-xs"><span class="font-label text-label-md">Installation credential</span><input type="password" name="relay_token" autocomplete="new-password" class="rounded border bg-light-surface dark:bg-dark-surface px-md py-sm"><span class="font-body text-body-sm">{{ $notifications['relay_configured'] ? 'A credential is saved. Leave blank to keep it.' : 'Enter the credential issued for this installation.' }}</span></label>
            @error('relay_token')<p role="alert">{{ $message }}</p>@enderror
            <p class="font-body text-body-sm">Firebase keys stay on the relay. Selecting relay delivery removes any Firebase sender key previously saved through this form.</p>
        </fieldset>
        <input type="hidden" name="enabled" value="0">
        <label class="inline-flex items-center gap-sm"><input type="checkbox" name="enabled" value="1" @checked(old('enabled', $notifications['enabled']))><span class="font-label text-label-md">Enable mobile notifications</span></label>
        @error('enabled')<p role="alert" class="font-body text-body-sm">{{ $message }}</p>@enderror
        <fieldset x-show="mode === 'direct'" :disabled="mode !== 'direct'" class="flex flex-col gap-md">
        <label class="flex flex-col gap-xs"><span class="font-label text-label-md">Firebase service-account JSON</span><input type="file" name="firebase_credentials" accept=".json,application/json" class="font-body text-body-sm"><span class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Maximum 64 KB. Leave empty to keep the saved credential. Do not upload the public mobile app configuration.</span></label>
        @error('firebase_credentials')<p role="alert" class="font-body text-body-sm">{{ $message }}</p>@enderror
        <label class="inline-flex items-center gap-sm"><input type="checkbox" name="remove_credentials" value="1"><span class="font-label text-label-md">Remove the saved credential (notifications must be disabled)</span></label>
        @error('remove_credentials')<p role="alert" class="font-body text-body-sm">{{ $message }}</p>@enderror
        </fieldset>
        <label class="flex flex-col gap-xs"><span class="font-label text-label-md">Confirm administrator password</span><input type="password" name="current_password" required autocomplete="current-password" class="rounded border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface px-md py-sm"></label>
        @error('current_password')<p role="alert" class="font-body text-body-sm">{{ $message }}</p>@enderror
        <div><x-kmail.button type="submit">Save notification settings</x-kmail.button></div>
    </form>
    <p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Service credentials are stored in the server's private .env file and is never returned to mailbox users or the mobile app. Enable the existing Laravel scheduler on this host; signed-in phones register automatically after notification consent.</p>
</section>
