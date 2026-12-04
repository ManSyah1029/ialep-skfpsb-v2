<div x-data="{ open: false }" class="relative" @click.outside="open = false">
    <button type="button"
            @click="open = !open"
            :aria-expanded="open.toString()"
            class="relative min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-full hover:bg-surface-soft text-ink transition-colors"
            aria-label="Low-stock alerts ({{ $lowStockProducts->count() }})">
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/>
            <path stroke-linecap="round" stroke-linejoin="round" d="M13.73 21a2 2 0 0 1-3.46 0"/>
        </svg>
        @if ($lowStockProducts->isNotEmpty())
            <span class="absolute top-0.5 right-0.5 min-w-[20px] h-[20px] px-1 rounded-full bg-danger text-white text-xs font-bold flex items-center justify-center tabular-nums">
                {{ $lowStockProducts->count() }}
            </span>
        @endif
    </button>

    <div x-show="open" x-cloak
         @keydown.escape.window="open = false"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 scale-95 translate-y-1"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
         x-transition:leave-end="opacity-0 scale-95 translate-y-1"
         class="fixed inset-x-3 top-16 sm:absolute sm:inset-x-auto sm:right-0 sm:top-auto sm:mt-2 sm:w-80 max-h-[70vh] overflow-y-auto bg-canvas dark:bg-surface-card border border-hairline rounded-[14px] shadow-xl p-3 z-50 space-y-2">
        <div class="flex items-center justify-between px-1 pb-2 border-b border-hairline-soft">
            <span class="text-xs font-bold uppercase tracking-wider text-ink">Low-Stock Alerts</span>
            <a href="{{ route('inventory.products') }}" class="text-xs font-medium text-primary dark:text-emerald-400 underline">Manage Stock</a>
        </div>

        <div class="space-y-2">
            @forelse ($lowStockProducts as $item)
                <div wire:key="low-stock-{{ $item->id }}" class="p-2.5 rounded-lg bg-surface-soft border border-hairline-soft flex items-center justify-between gap-2 text-xs">
                    <div class="min-w-0">
                        <p class="font-semibold text-ink truncate">{{ $item->name }}</p>
                        <p class="text-muted">Threshold: {{ number_format((float) $item->low_stock_threshold, 0) }}</p>
                    </div>
                    <span class="font-bold text-danger dark:text-rose-400 tabular-nums flex-shrink-0">
                        {{ number_format($item->available_stock, 0) }} {{ $item->unit_of_measure }}
                    </span>
                </div>
            @empty
                <p class="px-2 py-3 text-xs text-muted text-center">All products are above low-stock thresholds.</p>
            @endforelse
        </div>
    </div>
</div>
