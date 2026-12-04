@props(['disabled' => false])
<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded border-line bg-surface text-ink focus:border-brand focus:ring-brand']) }}>
