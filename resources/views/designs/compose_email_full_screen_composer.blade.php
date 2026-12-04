<x-template-layout title="Full-Screen Composer">
<div class="min-h-[1024px] flex flex-col bg-light-background dark:bg-dark-background" data-stitch-vh="min-h-[1024px]===min-h-screen">

    <!-- Top Navigation Bar -->
    <header class="h-[52px] shrink-0 bg-light-surface dark:bg-dark-surface border-b border-light-outline-variant dark:border-dark-outline-variant px-md flex items-center justify-between gap-md sticky top-0 z-30">
      <div class="flex items-center gap-md">
        <a href="#inbox" class="inline-flex items-center gap-xs px-sm py-xs rounded text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container">
          <i data-lucide="arrow-left" class="w-4 h-4"></i>
          <span class="font-label text-label-md" data-design-text-token="label-md">Back to Inbox</span>
        </a>
        <span class="w-px h-4 bg-light-outline-variant dark:bg-dark-outline-variant"></span>
        <span class="font-title text-title-sm text-light-on-surface dark:text-dark-on-surface" data-design-text-token="title-sm">Full-Screen Composer</span>
      </div>

      <div class="flex items-center gap-sm">
        <span class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant" data-design-text-token="label-sm">Auto-saved 2s ago</span>
        <button type="button" aria-label="Switch to modal view" class="inline-flex items-center gap-xs px-sm py-xs rounded border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container" data-design-text-token="label-sm">
          <i data-lucide="minimize-2" class="w-3.5 h-3.5"></i>
          <span>Modal view</span>
        </button>
      </div>
    </header>

    <!-- Full-Screen Composer Container -->
    <main class="flex-1 w-full max-w-4xl mx-auto p-xl flex flex-col gap-lg">
      <div class="rounded-md bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant flex flex-col flex-1">

        <!-- Header Fields -->
        <div class="divide-y divide-light-outline-variant dark:divide-dark-outline-variant">
          <!-- From + Signature + Template -->
          <div class="px-lg py-sm flex flex-wrap items-center justify-between gap-md">
            <div class="flex items-center gap-sm flex-1 min-w-[240px]">
              <span class="font-label text-label-md text-light-on-surface-variant dark:text-dark-on-surface-variant w-16 shrink-0" data-design-text-token="label-md">From</span>
              <select class="flex-1 border-0 bg-transparent py-xs font-body text-body-sm text-light-on-surface dark:text-dark-on-surface focus:ring-0">
                <option>Alex Mercer &lt;alex@northstar.io&gt;</option>
                <option>Northstar Engineering &lt;eng@northstar.io&gt;</option>
              </select>
            </div>
            <div class="flex items-center gap-sm shrink-0">
              <select aria-label="Signature" class="px-sm py-xs rounded border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface-container-low dark:bg-dark-surface-container-low font-label text-label-sm text-light-on-surface dark:text-dark-on-surface">
                <option>Signature: Engineering Lead</option>
                <option>Signature: Minimal</option>
                <option>No signature</option>
              </select>
              <select aria-label="Template" class="px-sm py-xs rounded border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface-container-low dark:bg-dark-surface-container-low font-label text-label-sm text-light-on-surface dark:text-dark-on-surface">
                <option>Insert template...</option>
                <option>Incident Post-Mortem</option>
                <option>Vendor Security Review</option>
              </select>
            </div>
          </div>

          <!-- To Field with Autocomplete Dropdown -->
          <div class="px-lg py-sm relative">
            <div class="flex items-center justify-between gap-sm">
              <div class="flex items-center gap-sm flex-wrap flex-1">
                <span class="font-label text-label-md text-light-on-surface-variant dark:text-dark-on-surface-variant w-16 shrink-0" data-design-text-token="label-md">To</span>
                <span class="inline-flex items-center gap-xs px-sm py-0.5 rounded-sm bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant text-light-on-surface dark:text-dark-on-surface">
                  <span class="font-label text-label-sm" data-design-text-token="label-sm">elena.rostova@northstar.io</span>
                  <button type="button" aria-label="Remove recipient" class="text-light-on-surface-variant hover:text-light-error"><i data-lucide="x" class="w-3 h-3"></i></button>
                </span>
                <input type="text" value="mar" aria-label="Recipient input" class="flex-1 min-w-[140px] border-0 bg-transparent py-xs font-body text-body-sm text-light-on-surface dark:text-dark-on-surface focus:ring-0">
              </div>
              <div class="flex items-center gap-sm shrink-0">
                <button type="button" class="font-label text-label-sm text-light-on-surface-variant hover:text-light-primary" data-design-text-token="label-sm">Cc</button>
                <button type="button" class="font-label text-label-sm text-light-on-surface-variant hover:text-light-primary" data-design-text-token="label-sm">Bcc</button>
              </div>
            </div>

            <!-- Recipient Autocomplete Popover -->
            <div class="mt-xs ml-20 w-72 rounded-md bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant shadow-md divide-y divide-light-outline-variant dark:divide-dark-outline-variant z-20">
              <button type="button" class="w-full px-md py-sm text-left bg-light-surface-container-low dark:bg-dark-surface-container-low flex items-center gap-sm">
                <span class="w-6 h-6 rounded-full bg-light-secondary-container text-light-on-secondary-container font-label text-label-sm inline-flex items-center justify-center shrink-0" data-design-text-token="label-sm">MV</span>
                <div class="min-w-0">
                  <p class="font-title text-title-sm text-light-on-surface dark:text-dark-on-surface truncate" data-design-text-token="title-sm">Marcus Vance</p>
                  <p class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant truncate" data-design-text-token="mono-sm">marcus.vance@northstar.io</p>
                </div>
              </button>
              <button type="button" class="w-full px-md py-sm text-left hover:bg-light-surface-container-low flex items-center gap-sm">
                <span class="w-6 h-6 rounded-full bg-info-container text-on-info-container font-label text-label-sm inline-flex items-center justify-center shrink-0" data-design-text-token="label-sm">MC</span>
                <div class="min-w-0">
                  <p class="font-title text-title-sm text-light-on-surface dark:text-dark-on-surface truncate" data-design-text-token="title-sm">Maya Chen</p>
                  <p class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant truncate" data-design-text-token="mono-sm">maya@cloudscale.dev</p>
                </div>
              </button>
            </div>
          </div>

          <!-- Subject -->
          <div class="px-lg py-sm flex items-center gap-sm">
            <span class="font-label text-label-md text-light-on-surface-variant dark:text-dark-on-surface-variant w-16 shrink-0" data-design-text-token="label-md">Subject</span>
            <input type="text" value="Q4 Infrastructure Capacity &amp; Mail Relay Migration Plan" class="flex-1 border-0 bg-transparent py-xs font-title text-title-md text-light-on-surface dark:text-dark-on-surface focus:ring-0">
          </div>
        </div>

        <!-- Full Rich Text Toolbar -->
        <div class="px-lg py-xs bg-light-surface-container-low dark:bg-dark-surface-container-low border-y border-light-outline-variant dark:border-dark-outline-variant flex flex-wrap items-center gap-1">
          <button type="button" aria-label="Undo" class="w-7 h-7 rounded inline-flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container"><i data-lucide="undo-2" class="w-4 h-4"></i></button>
          <button type="button" aria-label="Redo" class="w-7 h-7 rounded inline-flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container"><i data-lucide="redo-2" class="w-4 h-4"></i></button>
          <span class="w-px h-4 bg-light-outline-variant mx-xs"></span>
          <select aria-label="Font family" class="px-sm py-0.5 rounded border border-light-outline-variant bg-light-surface font-label text-label-sm text-light-on-surface">
            <option>Inter</option>
            <option>JetBrains Mono</option>
            <option>System Sans</option>
          </select>
          <select aria-label="Font size" class="px-sm py-0.5 rounded border border-light-outline-variant bg-light-surface font-label text-label-sm text-light-on-surface">
            <option>14px</option>
            <option>13px</option>
            <option>16px</option>
          </select>
          <span class="w-px h-4 bg-light-outline-variant mx-xs"></span>
          <button type="button" aria-label="Bold" class="w-7 h-7 rounded inline-flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container"><i data-lucide="bold" class="w-4 h-4"></i></button>
          <button type="button" aria-label="Italic" class="w-7 h-7 rounded inline-flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container"><i data-lucide="italic" class="w-4 h-4"></i></button>
          <button type="button" aria-label="Underline" class="w-7 h-7 rounded inline-flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container"><i data-lucide="underline" class="w-4 h-4"></i></button>
          <button type="button" aria-label="Strikethrough" class="w-7 h-7 rounded inline-flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container"><i data-lucide="strikethrough" class="w-4 h-4"></i></button>
          <button type="button" aria-label="Align left" class="w-7 h-7 rounded inline-flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container"><i data-lucide="align-left" class="w-4 h-4"></i></button>
          <button type="button" aria-label="Bulleted list" class="w-7 h-7 rounded inline-flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container"><i data-lucide="list" class="w-4 h-4"></i></button>
          <button type="button" aria-label="Numbered list" class="w-7 h-7 rounded inline-flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container"><i data-lucide="list-ordered" class="w-4 h-4"></i></button>
          <button type="button" aria-label="Insert link" class="w-7 h-7 rounded inline-flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container"><i data-lucide="link" class="w-4 h-4"></i></button>
          <button type="button" aria-label="Insert image" class="w-7 h-7 rounded inline-flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container"><i data-lucide="image" class="w-4 h-4"></i></button>
          <button type="button" aria-label="Insert table" class="w-7 h-7 rounded inline-flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container"><i data-lucide="table" class="w-4 h-4"></i></button>
        </div>

        <!-- Rich Text Body + Inline Table + Drag-and-Drop Zone -->
        <div class="p-xl flex-1 flex flex-col gap-lg">
          <div class="font-body text-body-md text-light-on-surface dark:text-dark-on-surface flex flex-col gap-md max-w-prose">
            <p data-design-text-token="body-md">Team,</p>
            <p data-design-text-token="body-md">Below is the migration schedule for our primary IMAP/SMTP cluster and ManageSieve endpoints:</p>
          </div>

          <div class="rounded border border-light-outline-variant dark:border-dark-outline-variant overflow-x-auto max-w-2xl">
            <table class="w-full text-left border-collapse">
              <thead class="bg-light-surface-container-low dark:bg-dark-surface-container-low border-b border-light-outline-variant">
                <tr>
                  <th class="px-md py-xs font-label text-label-md text-light-on-surface-variant" data-design-text-token="label-md">Region</th>
                  <th class="px-md py-xs font-label text-label-md text-light-on-surface-variant" data-design-text-token="label-md">Endpoint</th>
                  <th class="px-md py-xs font-label text-label-md text-light-on-surface-variant" data-design-text-token="label-md">Window (UTC)</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-light-outline-variant">
                <tr>
                  <td class="px-md py-xs font-body text-body-sm" data-design-text-token="body-sm">eu-west-1</td>
                  <td class="px-md py-xs font-mono text-mono-sm" data-design-text-token="mono-sm">imap.northstar.io:993</td>
                  <td class="px-md py-xs font-body text-body-sm tabular-nums" data-design-text-token="body-sm">Dec 5 · 06:00</td>
                </tr>
                <tr>
                  <td class="px-md py-xs font-body text-body-sm" data-design-text-token="body-sm">us-east-1</td>
                  <td class="px-md py-xs font-mono text-mono-sm" data-design-text-token="mono-sm">smtp.northstar.io:587</td>
                  <td class="px-md py-xs font-body text-body-sm tabular-nums" data-design-text-token="body-sm">Dec 6 · 04:00</td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Drag-and-Drop Attachment Zone -->
          <div class="rounded-md border border-dashed border-light-outline-variant dark:border-dark-outline-variant bg-light-surface-container-low dark:bg-dark-surface-container-low p-lg flex items-center justify-between gap-md">
            <div class="flex items-center gap-md">
              <i data-lucide="upload-cloud" class="w-5 h-5 text-light-primary dark:text-dark-primary shrink-0"></i>
              <div>
                <p class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface" data-design-text-token="label-md">Drag and drop files here, or browse</p>
                <p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant" data-design-text-token="body-sm">Max 25 MB per message · PDF, ZIP, CSV, PNG</p>
              </div>
            </div>
            <button type="button" class="px-md py-xs rounded border border-light-outline-variant bg-light-surface dark:bg-dark-surface font-label text-label-md text-light-on-surface dark:text-dark-on-surface shrink-0" data-design-text-token="label-md">Attach files</button>
          </div>
        </div>

        <!-- Bottom Action Bar -->
        <footer class="px-xl py-md border-t border-light-outline-variant dark:border-dark-outline-variant bg-light-surface-container-low dark:bg-dark-surface-container-low flex flex-wrap items-center justify-between gap-md">
          <div class="flex items-center gap-sm">
            <button data-component-id="button-primary" data-component-type="button" data-component-variant="primary" type="button" class="inline-flex items-center gap-sm px-lg py-sm rounded bg-light-primary-container dark:bg-dark-primary-container text-light-on-primary-container dark:text-dark-on-primary-container hover:bg-light-primary font-label text-label-lg shrink-0">
              <i data-lucide="send" class="w-4 h-4"></i>
              <span data-design-text-token="label-lg">Send message</span>
            </button>
            <button data-component-id="button-secondary" data-component-type="button" data-component-variant="secondary" type="button" class="inline-flex items-center gap-sm px-lg py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-container font-label text-label-lg shrink-0">
              <i data-lucide="calendar-clock" class="w-4 h-4"></i>
              <span data-design-text-token="label-lg">Schedule send</span>
            </button>
          </div>

          <div class="flex items-center gap-sm shrink-0">
            <button type="button" class="px-md py-sm rounded text-light-on-surface-variant hover:bg-light-surface-container font-label text-label-md" data-design-text-token="label-md">Save draft</button>
            <button type="button" class="px-md py-sm rounded text-light-error hover:bg-light-error-container font-label text-label-md" data-design-text-token="label-md">Discard draft</button>
          </div>
        </footer>
      </div>
    </main>
  </div>
</x-template-layout>
