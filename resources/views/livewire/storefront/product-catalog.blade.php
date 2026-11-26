<section class="max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 space-y-8">
    <!-- Hero & Pill Search -->
    <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-6">
        <div class="max-w-2xl">
            <h1 class="text-[28px] sm:text-[32px] font-bold tracking-tight text-ink dark:text-slate-100 leading-tight">
                SKFPSB Commercial Agro-Livestock Catalog
            </h1>
            <p class="mt-2.5 text-base text-body dark:text-slate-300 leading-relaxed max-w-[65ch]">
                Direct estate distribution for animal feed, organic fertilizers, palm-based products, and halal-certified processed beef across Sabah.
            </p>
        </div>

        <div class="w-full lg:w-[420px] relative">
            <input type="search"
                   wire:model.live.debounce.300ms="search"
                   placeholder="Search feed, fertilizer, beef, or SKU..."
                   aria-label="Search commercial products"
                   class="w-full h-14 pl-6 pr-14 rounded-full border border-hairline dark:border-slate-700 bg-canvas dark:bg-slate-800 text-sm text-ink dark:text-slate-100 placeholder:text-muted dark:placeholder:text-slate-400 shadow-[rgba(0,0,0,0.02)_0_0_0_1px,rgba(0,0,0,0.04)_0_2px_6px_0,rgba(0,0,0,0.1)_0_4px_8px_0] focus:border-ink dark:focus:border-slate-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink dark:focus-visible:ring-slate-300">
            <span class="absolute right-2 top-2 w-10 h-10 rounded-full bg-primary text-on-primary flex items-center justify-center pointer-events-none" aria-hidden="true">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <circle cx="11" cy="11" r="7"/>
                    <path stroke-linecap="round" d="m20 20-3.5-3.5"/>
                </svg>
            </span>
        </div>
    </div>

    <!-- Category Strip -->
    <div class="flex flex-wrap items-center gap-2 border-b border-hairline dark:border-slate-800 pb-4" role="group" aria-label="Filter by product category">
        <button type="button" aria-pressed="{{ $category === '' ? 'true' : 'false' }}" wire:click="$set('category', '')"
                class="h-10 px-4 rounded-full text-sm font-medium motion-safe:transition-all duration-150 active:scale-[0.98] {{ $category === '' ? 'bg-ink dark:bg-slate-100 text-on-dark dark:text-slate-900' : 'bg-surface-soft dark:bg-slate-800 text-ink dark:text-slate-200 hover:bg-surface-strong dark:hover:bg-slate-700' }}">
            All Products
        </button>
        @foreach ($categories as $cat)
            <button type="button" aria-pressed="{{ $category === $cat->slug ? 'true' : 'false' }}" wire:click="$set('category', '{{ $cat->slug }}')"
                    class="h-10 px-4 rounded-full text-sm font-medium motion-safe:transition-all duration-150 active:scale-[0.98] {{ $category === $cat->slug ? 'bg-ink dark:bg-slate-100 text-on-dark dark:text-slate-900' : 'bg-surface-soft dark:bg-slate-800 text-ink dark:text-slate-200 hover:bg-surface-strong dark:hover:bg-slate-700' }}">
                {{ $cat->name }}
            </button>
        @endforeach
    </div>

    @if (session('status'))
        <div role="status" aria-live="polite"
             x-data="{ show: true }" x-show="show"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="px-4 py-3 rounded-[10px] bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-sm font-medium text-emerald-900 dark:text-emerald-200 flex items-center justify-between gap-4">
            <span class="flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-700 dark:text-emerald-400 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
                <span>{{ session('status') }}</span>
            </span>
            <a href="{{ route('cart.index') }}" class="font-semibold text-primary dark:text-emerald-400 underline underline-offset-4 flex-shrink-0">View Cart</a>
        </div>
    @endif

    @if (session('error'))
        <div role="alert"
             x-data="{ show: true }" x-show="show"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="px-4 py-3 rounded-[10px] bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800/60 text-sm font-medium text-error">
            {{ session('error') }}
        </div>
    @endif

    <!-- Product Grid -->
    <div x-auto-animate
         wire:loading.class="opacity-60 pointer-events-none"
         wire:target="search,category,clearFilters,gotoPage,previousPage,nextPage"
         class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 transition-opacity duration-150">
        @forelse ($products as $product)
            <article wire:key="product-{{ $product->id }}"
                     class="group bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] overflow-hidden flex flex-col motion-safe:transition-all duration-200 ease-out hover:-translate-y-0.5 hover:shadow-md hover:border-primary/40">
                <a href="{{ route('catalog.show', $product->slug) }}" class="block border-b border-hairline-soft dark:border-slate-700">
                    @if ($product->image_path)
                        <img src="{{ asset('storage/' . $product->image_path) }}" alt="{{ $product->name }}" class="w-full h-40 object-cover">
                    @endif
                    <div class="px-4 py-3 bg-surface-soft dark:bg-slate-900/70 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-7 h-7 rounded-full bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 flex items-center justify-center text-ink dark:text-slate-200 flex-shrink-0" aria-hidden="true">
                                @if ($product->category->slug === 'animal-feed')
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v18M8 7l4 4 4-4M7 12l5 5 5-5M8 17l4 4 4-4"/>
                                    </svg>
                                @elseif ($product->category->slug === 'commercial-fertilizers')
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 20V10m0 0C12 6 16 4 20 4c0 4-2 8-8 6zm0 0C12 6 8 4 4 4c0 4 2 8 8 6z"/>
                                    </svg>
                                @elseif ($product->category->slug === 'palm-based-products')
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c-4 5-6 8.5-6 11.5a6 6 0 1 0 12 0C18 11.5 16 8 12 3z"/>
                                    </svg>
                                @elseif ($product->category->slug === 'processed-beef')
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5c0 4.8-3 8.8-7 10-4-1.2-7-5.2-7-10V6l7-3zm-2.5 9.5l2 2 3.5-4"/>
                                    </svg>
                                @else
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10"/>
                                    </svg>
                                @endif
                            </span>
                            <span class="text-xs font-medium text-muted dark:text-slate-400 truncate">{{ $product->category->name }}</span>
                        </div>

                        <div class="flex items-center gap-1.5 flex-shrink-0">
                            @if ($product->is_feed_item)
                                <span class="px-2 py-0.5 rounded-full bg-surface-strong dark:bg-slate-700 text-[11px] font-semibold text-ink dark:text-slate-200 whitespace-nowrap">
                                    Estate Feed
                                </span>
                            @endif
                            <span class="px-2 py-0.5 rounded-full bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 text-[11px] font-semibold text-ink dark:text-slate-200 tabular-nums whitespace-nowrap">
                                {{ $product->sku }}
                            </span>
                        </div>
                    </div>
                </a>

                <div class="p-4 flex-1 flex flex-col justify-between gap-4">
                    <div class="space-y-1.5">
                        <a href="{{ route('catalog.show', $product->slug) }}" class="text-base font-semibold text-ink dark:text-slate-100 hover:text-primary dark:hover:text-emerald-400 transition-colors line-clamp-2 leading-snug">
                            {{ $product->name }}
                        </a>
                        <p class="text-xs text-muted dark:text-slate-400">{{ $product->operatingUnit?->name ?? 'SKFPSB Warehouse' }}</p>
                        <p class="text-xs font-medium tabular-nums {{ $product->available_stock < 1 ? 'text-error' : ($product->isLowStock() ? 'text-amber-700 dark:text-amber-400' : 'text-ink dark:text-slate-200') }}">
                            @if ($product->available_stock < 1)
                                Out of stock
                            @elseif ($product->isLowStock())
                                Low stock: {{ number_format($product->available_stock, 0) }} {{ $product->unit_of_measure }}
                            @else
                                {{ number_format($product->available_stock, 0) }} {{ $product->unit_of_measure }} available
                            @endif
                        </p>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-3 border-t border-hairline-soft dark:border-slate-700">
                        <div>
                            <p class="text-base font-bold text-ink dark:text-slate-100 tabular-nums">RM {{ number_format((float) $product->price, 2) }}</p>
                            <p class="text-[11px] text-muted dark:text-slate-400">per {{ $product->unit_of_measure }}</p>
                        </div>
                        <button type="button"
                                wire:click="addToCart({{ $product->id }})"
                                wire:loading.attr="disabled"
                                wire:target="addToCart({{ $product->id }})"
                                @disabled($product->available_stock < 1)
                                class="h-10 px-4 rounded-lg text-xs font-semibold motion-safe:transition-all duration-150 active:scale-[0.98] {{ $product->available_stock > 0 ? 'bg-primary hover:bg-primary-active text-on-primary' : 'bg-surface-strong text-muted cursor-not-allowed' }}">
                            <span wire:loading.remove wire:target="addToCart({{ $product->id }})">Add to Cart</span>
                            <span wire:loading wire:target="addToCart({{ $product->id }})">Adding...</span>
                        </button>
                    </div>
                </div>
            </article>
        @empty
            <div class="col-span-full py-14 text-center bg-surface-soft dark:bg-slate-800 rounded-[14px] border border-hairline dark:border-slate-700 space-y-3">
                <div>
                    <p class="text-base font-semibold text-ink dark:text-slate-100">No products match your search</p>
                    <p class="mt-1 text-sm text-muted dark:text-slate-400">Try clearing your search or selecting another category.</p>
                </div>
                <button type="button" wire:click="clearFilters"
                        class="h-10 px-4 rounded-lg border border-ink dark:border-slate-400 text-xs font-semibold text-ink dark:text-slate-100 hover:bg-canvas dark:hover:bg-slate-700 transition-colors">
                    Clear search &amp; filters
                </button>
            </div>
        @endforelse
    </div>

    @if ($products->hasPages())
        <div class="pt-4">
            {{ $products->links() }}
        </div>
    @endif
</section>
