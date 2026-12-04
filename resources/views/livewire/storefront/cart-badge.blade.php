<a href="{{ route('cart.index') }}"
   class="relative w-11 h-11 sm:w-10 sm:h-10 inline-flex items-center justify-center rounded-full hover:bg-surface-soft dark:hover:bg-slate-800 transition-colors"
   aria-label="Shopping cart, {{ $count }} {{ \Illuminate\Support\Str::plural('item', $count) }}">
    <span class="sr-only">Shopping cart, {{ $count }} {{ \Illuminate\Support\Str::plural('item', $count) }}</span>
    <svg class="w-5 h-5 text-ink dark:text-slate-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
        <circle cx="9" cy="21" r="1"/>
        <circle cx="20" cy="21" r="1"/>
        <path stroke-linecap="round" stroke-linejoin="round" d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
    </svg>
    <span id="cart-badge"
          aria-hidden="true"
          class="absolute top-1 right-1 bg-primary text-on-primary text-[11px] font-bold rounded-full h-4 min-w-[16px] px-1 items-center justify-center tabular-nums {{ $count > 0 ? 'flex' : 'hidden' }}">
        {{ $count }}
    </span>
</a>
