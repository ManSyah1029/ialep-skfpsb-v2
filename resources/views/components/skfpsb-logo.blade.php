@props([
    'imgClass' => 'h-8 sm:h-9 w-auto',
    'alt' => 'Sawit Kinabalu Farm Products Sdn. Bhd.',
])

@php
    $hasDarkVariant = is_file(public_path('images/skfpsb-logo-dark.png'));
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center justify-center flex-shrink-0']) }}>
    @if ($hasDarkVariant)
        <img src="{{ asset('images/skfpsb-logo.png.png') }}"
             alt="{{ $alt }}"
             width="300"
             height="188"
             class="{{ $imgClass }} object-contain dark:hidden">
        <img src="{{ asset('images/skfpsb-logo-dark.png') }}"
             alt="{{ $alt }}"
             width="300"
             height="188"
             class="{{ $imgClass }} hidden dark:block object-contain">
    @else
        <img src="{{ asset('images/skfpsb-logo.png.png') }}"
             alt="{{ $alt }}"
             width="300"
             height="188"
             class="{{ $imgClass }} object-contain dark:brightness-110 dark:contrast-105 dark:drop-shadow-[0_1px_6px_rgba(255,255,255,0.22)]">
    @endif
</span>
