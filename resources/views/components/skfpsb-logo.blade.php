@props([
    'imgClass' => 'h-8 sm:h-9 w-auto',
    'alt' => 'Sawit Kinabalu Farm Products Sdn. Bhd.',
])

<span {{ $attributes->merge(['class' => 'inline-flex items-center justify-center flex-shrink-0 rounded-lg dark:bg-white/95 dark:px-1.5 dark:py-0.5']) }}>
    <img src="{{ asset('images/skfpsb-logo.png.png') }}"
         alt="{{ $alt }}"
         width="300"
         height="188"
         class="{{ $imgClass }} object-contain">
</span>
