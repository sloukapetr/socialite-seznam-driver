@props([
    'href' => null,
    'variant' => null,
    'shape' => 'rect',
    'block' => false,
])

@php
    echo \Sloukapetr\SocialiteSeznamDriver\Support\SignInButton::html(
        $href,
        $variant,
        $shape,
        (bool) $block,
        $attributes->getAttributes(),
        __('socialite-seznam-driver::button.label'),
    );
@endphp

@once('szn-styles')
<style>
{!! \Sloukapetr\SocialiteSeznamDriver\Support\SignInButton::styles() !!}
</style>
@endonce
