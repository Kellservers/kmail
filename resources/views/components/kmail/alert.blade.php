@props(['tone' => 'info'])
@php($color = match($tone) { 'error' => 'border-red-300 bg-red-50 text-red-900 dark:border-red-900 dark:bg-red-950 dark:text-red-200', 'success' => 'border-emerald-300 bg-emerald-50 text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200', default => 'border-line bg-muted text-ink' })
<div {{ $attributes->merge(['class' => 'flex items-start gap-2 rounded border p-3 text-[13px] '.$color, 'role' => $tone === 'error' ? 'alert' : 'status']) }}><x-kmail.icon :name="$tone === 'success' ? 'check' : 'alert-circle'" /> <div>{{ $slot }}</div></div>
