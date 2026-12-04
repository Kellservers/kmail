@props(['variant' => 'primary', 'loading' => false])
@php($variantClass = match($variant) { 'secondary' => 'km-secondary', 'danger' => 'km-danger', default => 'km-primary' })
<button {{ $attributes->except('disabled')->merge(['type' => 'button', 'class' => 'km-button '.$variantClass, 'aria-busy' => $loading ? 'true' : 'false']) }} @disabled($loading || $attributes->get('disabled'))>
    @if($loading)<x-kmail.icon name="loader-circle" class="animate-spin motion-reduce:animate-none" />@endif
    {{ $slot }}
</button>
