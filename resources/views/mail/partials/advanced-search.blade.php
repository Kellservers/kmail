        <section x-cloak x-show="advancedOpen" @keydown.escape.stop="advancedOpen = false" aria-label="Advanced search filters" class="fixed z-30 top-16 left-4 right-4 lg:left-64 max-h-[80dvh] overflow-y-auto rounded-md bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant p-lg flex flex-col gap-md">
          <div class="flex items-center justify-between pb-sm border-b border-light-outline-variant dark:border-dark-outline-variant">
            <h1 class="font-headline text-headline-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="headline-md">Advanced search</h1>
            <button type="button" @click="advancedOpen = false" class="font-label text-label-md text-light-primary hover:underline">Close</button>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-3 gap-md">
            <label class="flex flex-col gap-xs">
              <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">From</span>
              <input type="text" x-model="advanced.from" class="w-full px-md py-xs rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant text-body-sm">
            </label>
            <label class="flex flex-col gap-xs">
              <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">To</span>
              <input type="text" x-model="advanced.to" placeholder="Any recipient" class="w-full px-md py-xs rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant text-body-sm">
            </label>
            <label class="flex flex-col gap-xs">
              <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Subject</span>
              <input type="text" x-model="advanced.subject" class="w-full px-md py-xs rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant text-body-sm">
            </label>

            <label class="flex flex-col gap-xs">
              <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Contains words</span>
              <input type="text" x-model="advanced.text" placeholder="e.g. certificate, relay" class="w-full px-md py-xs rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant text-body-sm">
            </label>
            <label class="flex flex-col gap-xs">
              <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Folder</span>
              <select x-model="advanced.folder" class="w-full px-md py-xs rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant text-body-sm"><option value="">Current folder</option><template x-for="folder in folders" :key="folder.id"><option :value="folder.id" x-text="folder.path"></option></template></select>
            </label>
            <label class="flex flex-col gap-xs">
              <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Message size</span>
              <select x-model="advanced.larger" class="w-full px-md py-xs rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant text-body-sm"><option value="">Any size</option><option value="1048576">Greater than 1 MiB</option><option value="5242880">Greater than 5 MiB</option></select>
            </label>
            <label class="flex flex-col gap-xs">
              <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Date range</span>
              <input type="date" x-model="advanced.after" aria-label="Messages on or after" class="w-full px-md py-xs rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant text-body-sm"><input type="date" x-model="advanced.before" aria-label="Messages before" class="w-full px-md py-xs rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant text-body-sm">
            </label>
          </div>

          <div class="flex flex-wrap items-center justify-between gap-md pt-xs">
            <div class="flex flex-wrap items-center gap-lg">
              <label class="inline-flex items-center gap-xs"><input x-model="advanced.unread" type="checkbox" class="rounded-sm border-light-outline text-light-primary-container"><span class="font-body text-body-sm" data-design-text-token="body-sm">Unread only</span></label>
              <label class="inline-flex items-center gap-xs"><input x-model="advanced.starred" type="checkbox" class="rounded-sm border-light-outline text-light-primary-container"><span class="font-body text-body-sm" data-design-text-token="body-sm">Starred</span></label>
            </div>
            <div class="flex items-center gap-sm shrink-0">
              <button type="button" class="px-md py-xs rounded border border-light-outline-variant bg-light-surface font-label text-label-md text-light-on-surface-variant hover:bg-light-surface-container shrink-0" data-design-text-token="label-md" @click="resetAdvanced()">Reset filters</button>
              <button data-component-id="button-primary" data-component-type="button" data-component-variant="primary" type="button" @click="submitAdvanced()" class="px-lg py-xs rounded bg-light-primary-container text-light-on-primary-container hover:bg-light-primary font-label text-label-lg shrink-0">
                <span data-design-text-token="label-lg">Search</span>
              </button>
            </div>
          </div>
        </section>
