<div class="min-h-[1024px] flex flex-col p-xl max-w-4xl mx-auto gap-xl" data-stitch-vh="min-h-[1024px]===min-h-screen">

    <!-- Wizard Header + 7-Step Progress -->
    <header class="flex flex-col gap-lg">
      <div class="flex items-center justify-between">
        <div class="flex items-center gap-sm">
          <x-kmail.logo /><span class="font-title text-title-md">Installer</span>
        </div>
        <span class="font-label text-label-md text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums" data-design-text-token="label-md">Step {{ max(1, $step) }} of 7</span>
      </div>

      <!-- 7-Step Progress Bar -->
      <nav aria-label="Installation steps" class="grid grid-cols-7 gap-xs">
        @foreach(['Welcome', 'System', 'Database', 'Mail', 'App', 'Review', 'Done'] as $label)
          <div class="flex flex-col gap-xs" @if($loop->iteration === $step) aria-current="step" @endif>
            <div @class(['h-1.5 rounded-full', 'bg-success' => $loop->iteration < $step, 'bg-light-primary-container dark:bg-dark-primary-container' => $loop->iteration === $step, 'bg-light-surface-container-high dark:bg-dark-surface-container-high' => $loop->iteration > $step])></div>
            <span @class(['truncate', 'font-title text-title-sm text-light-primary dark:text-dark-primary' => $loop->iteration === $step, 'font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant' => $loop->iteration !== $step])>{{ $loop->iteration }}. {{ $label }}</span>
          </div>
        @endforeach
      </nav>
    </header>
