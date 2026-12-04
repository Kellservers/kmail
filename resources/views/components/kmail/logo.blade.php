@props(['mark' => false])
@php($assetName = $mark ? 'kmail-mark' : 'kmail-logo')
<span {{ $attributes->merge(['class' => 'inline-flex shrink-0 items-center']) }}>
    <img src="{{ asset('assets/brand/'.$assetName.'-light.png') }}" alt="Kmail" class="block h-7 w-auto dark:hidden" width="{{ $mark ? 353 : 1061 }}" height="312" decoding="async">
    <img src="{{ asset('assets/brand/'.$assetName.'-dark.png') }}" alt="Kmail" class="hidden h-7 w-auto dark:block" width="{{ $mark ? 353 : 1061 }}" height="312" decoding="async">
</span>
