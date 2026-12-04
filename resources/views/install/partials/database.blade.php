<x-kmail.panel title="Database connection" description="Review the existing settings, make any changes, and test the connection before continuing.">
    <form method="POST" action="{{ route('install.database') }}" class="flex flex-col gap-lg" x-data="ajaxForm({ driver: @js(old('db_connection', $databaseSettings['db_connection'])), passwordVisible: false })" x-on:submit.prevent="submitForm($event)" x-bind:aria-busy="submitting">
        @csrf
        <div class="grid grid-cols-1 md:grid-cols-4 gap-md">
            <label class="md:col-span-2 flex flex-col gap-xs">
                <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface">Database connection</span>
                <select name="db_connection" x-model="driver" required class="w-full px-md py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant text-body-sm font-body text-light-on-surface dark:text-dark-on-surface">
                    @foreach(['mysql' => 'MySQL', 'mariadb' => 'MariaDB', 'sqlite' => 'SQLite'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('db_connection', $databaseSettings['db_connection']) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <div class="md:col-span-2" x-show="driver !== 'sqlite'">
                <x-kmail.field name="db_host" label="Host" :value="old('db_host', $databaseSettings['db_host'])" placeholder="127.0.0.1" class="font-mono" x-bind:required="driver !== 'sqlite'" autocomplete="off" />
            </div>
            <div x-show="driver !== 'sqlite'">
                <x-kmail.field name="db_port" label="Port" type="number" :value="old('db_port', $databaseSettings['db_port'])" min="1" max="65535" class="font-mono" x-bind:required="driver !== 'sqlite'" />
            </div>
            <div class="md:col-span-3">
                <x-kmail.field name="db_database" label="Database name" :value="old('db_database', $databaseSettings['db_database'])" placeholder="kmail" class="font-mono" required autocomplete="off" />
            </div>
            <div class="md:col-span-2" x-show="driver !== 'sqlite'">
                <x-kmail.field name="db_username" label="Username" :value="old('db_username', $databaseSettings['db_username'])" placeholder="root" class="font-mono" x-bind:required="driver !== 'sqlite'" autocomplete="off" />
            </div>
            <label class="md:col-span-2 flex flex-col gap-xs" x-show="driver !== 'sqlite'">
                <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface">Password</span>
                <div class="relative flex items-center">
                    <input id="db_password" name="db_password" type="password" x-bind:type="passwordVisible ? 'text' : 'password'" value="{{ $errors->any() ? '' : $databaseSettings['db_password'] }}" autocomplete="off" class="w-full pl-md pr-2xl py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant font-mono text-mono-sm text-light-on-surface dark:text-dark-on-surface" aria-describedby="db_password-help">
                    <button type="button" @click="passwordVisible = !passwordVisible" x-bind:aria-label="passwordVisible ? 'Hide database password' : 'Show database password'" x-bind:aria-pressed="passwordVisible.toString()" aria-label="Show database password" aria-controls="db_password" class="absolute right-sm inline-flex items-center justify-center w-7 h-7 rounded text-light-outline dark:text-dark-outline hover:text-light-on-surface dark:hover:text-dark-on-surface">
                        <span x-show="!passwordVisible" class="inline-flex"><i data-lucide="eye" class="w-4 h-4" aria-hidden="true"></i></span>
                        <span x-cloak x-show="passwordVisible" class="inline-flex"><i data-lucide="eye-off" class="w-4 h-4" aria-hidden="true"></i></span>
                    </button>
                </div>
                <span id="db_password-help" class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Leave blank only if this database user has no password.</span>
            </label>
        </div>
        <p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Save stores your settings without connecting. Test and continue verifies the connection before advancing. The database must already exist; tables are created when you finish installation.</p>
        <footer class="flex flex-col sm:flex-row sm:items-center justify-between gap-sm pt-sm">
            <a class="km-button km-secondary" href="{{ route('install.show', ['step' => 2]) }}"><x-kmail.icon name="arrow-left" />Back</a>
            <div class="flex flex-col sm:flex-row gap-sm">
                <x-kmail.button type="submit" variant="secondary" name="db_action" value="save"><x-kmail.icon name="save" />Save</x-kmail.button>
                <x-kmail.button type="submit" name="db_action" value="test"><x-kmail.icon name="plug-zap" />Test and continue</x-kmail.button>
            </div>
        </footer>
    </form>
</x-kmail.panel>
