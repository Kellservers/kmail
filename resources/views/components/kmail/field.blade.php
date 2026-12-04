@props(['name', 'label', 'type' => 'text', 'hint' => null])
<div class="flex flex-col gap-1.5">
    <label for="{{ $name }}" class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" {{ $attributes->merge(['class' => 'w-full px-md py-sm rounded bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant text-body-sm font-body text-light-on-surface dark:text-dark-on-surface', 'aria-invalid' => $errors->has($name) ? 'true' : 'false', 'aria-describedby' => $name.'-help']) }}>
    <div id="{{ $name }}-help" class="text-xs {{ $errors->has($name) ? 'text-red-700 dark:text-red-300' : 'text-subtle' }}">
        @error($name){{ $message }}@else{{ $hint }}@enderror
    </div>
</div>
