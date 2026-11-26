@props(['tone' => 'neutral'])

@php
    $toneClasses = match ($tone) {
        'emerald', 'success' => 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800/60 text-emerald-800 dark:text-emerald-300',
        'amber', 'warning' => 'bg-amber-50 dark:bg-amber-950/40 border-amber-200 dark:border-amber-800/60 text-amber-800 dark:text-amber-300',
        'crimson', 'danger', 'error' => 'bg-red-50 dark:bg-red-950/40 border-red-200 dark:border-red-800/60 text-red-800 dark:text-red-300',
        default => 'bg-surface-soft border-hairline text-ink',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border whitespace-nowrap {$toneClasses}"]) }}>
    {{ $slot }}
</span>
