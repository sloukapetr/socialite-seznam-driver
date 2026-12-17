@props([
    'href' => null,
])

@php
    echo \Sloukapetr\SocialiteSeznamDriver\Support\SignInButton::icon(
        $href,
        $attributes->getAttributes(),
        __('socialite-seznam-driver::button.label'),
    );
@endphp

@once('szn-styles')
<style>
{!! \Sloukapetr\SocialiteSeznamDriver\Support\SignInButton::styles() !!}
</style>
@endonce
