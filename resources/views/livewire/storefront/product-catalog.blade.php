<section class="max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 space-y-6">
    <!-- Hero & Pill Search -->
    <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-6">
        <div class="max-w-2xl space-y-3">
            <h1 class="text-[28px] sm:text-[32px] font-bold tracking-tight text-ink leading-tight">
                SKFPSB Commercial Agro-Livestock Catalog
            </h1>
            <p class="text-base text-body leading-relaxed max-w-[65ch]">
                Direct estate distribution for animal feed, organic fertilizers, palm-based products, and halal-certified processed beef across Sabah.
            </p>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 pt-1 text-xs font-medium text-muted">
                <span class="inline-flex items-center gap-1.5 text-ink">
                    <span class="w-1.5 h-1.5 rounded-full bg-primary" aria-hidden="true"></span>
                    Live Sabah Warehouse Stock
                </span>
                <span>Bulk &amp; Retail Orders (MYR)</span>
                <span>FPX / Card / Cash on Delivery</span>
            </div>
        </div>

        <div class="w-full lg:w-[420px] relative">
            <input type="search"
                   wire:model.live.debounce.300ms="search"
                   placeholder="Search feed, fertilizer, beef, or SKU..."
                   aria-label="Search commercial products"
                   class="w-full h-14 pl-6 pr-14 rounded-full border border-hairline bg-surface-card text-sm text-ink placeholder:text-muted shadow-[rgba(0,0,0,0.02)_0_0_0_1px,rgba(0,0,0,0.04)_0_2px_6px_0,rgba(0,0,0,0.1)_0_4px_8px_0] focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
            <span class="absolute right-2 top-2 w-10 h-10 rounded-full bg-primary text-on-primary flex items-center justify-center pointer-events-none" aria-hidden="true">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <circle cx="11" cy="11" r="7"/>
                    <path stroke-linecap="round" d="m20 20-3.5-3.5"/>
                </svg>
            </span>
        </div>
    </div>

    <!-- Category Strip -->
    <div class="flex flex-wrap items-center gap-2 border-b border-hairline pb-4" role="group" aria-label="Filter by product category">
        <button type="button" aria-pressed="{{ $category === '' ? 'true' : 'false' }}" wire:click="$set('category', '')"
                class="min-h-[44px] sm:min-h-0 sm:h-10 px-4 rounded-full text-sm font-medium motion-safe:transition-all duration-150 active:scale-[0.98] {{ $category === '' ? 'bg-ink text-on-dark' : 'bg-surface-soft text-ink hover:bg-surface-strong border border-hairline' }}">
            All Products
        </button>
        @foreach ($categories as $cat)
            <button type="button" aria-pressed="{{ $category === $cat->slug ? 'true' : 'false' }}" wire:click="$set('category', '{{ $cat->slug }}')"
                    class="min-h-[44px] sm:min-h-0 sm:h-10 px-4 rounded-full text-sm font-medium motion-safe:transition-all duration-150 active:scale-[0.98] {{ $category === $cat->slug ? 'bg-ink text-on-dark' : 'bg-surface-soft text-ink hover:bg-surface-strong border border-hairline' }}">
                {{ $cat->name }}
            </button>
        @endforeach
    </div>

    <!-- Result Count, Stock Filter & Sort Toolbar -->
    @php
        $hasActiveFilters = $search !== '' || $category !== '' || $inStockOnly || $sort !== 'name_asc';
    @endphp
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <p class="text-sm text-muted tabular-nums">
                Showing <span class="font-semibold text-ink">{{ $products->total() }}</span> {{ \Illuminate\Support\Str::plural('product', $products->total()) }}
            </p>
            @if ($hasActiveFilters)
                <button type="button" wire:click="clearFilters"
                        class="min-h-[44px] sm:min-h-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-surface-soft hover:bg-surface-strong border border-hairline text-xs font-semibold text-primary dark:text-emerald-400 transition-colors">
                    <span>Clear filters</span>
                    <span aria-hidden="true">&times;</span>
                </button>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-4">
            <label for="catalog-in-stock" class="min-h-[44px] sm:min-h-0 inline-flex items-center gap-2 text-sm font-medium text-ink">
                <input id="catalog-in-stock" type="checkbox" wire:model.live="inStockOnly" class="rounded border-hairline text-primary">
                <span>In stock only</span>
            </label>

            <div class="flex items-center gap-2">
                <label for="catalog-sort" class="text-xs font-semibold text-muted uppercase tracking-wider">Sort</label>
                <div class="relative">
                    <select id="catalog-sort" wire:model.live="sort" aria-label="Sort products"
                            class="select-clean appearance-none pl-3 pr-9 py-2 leading-5 rounded-lg border border-hairline bg-surface-card text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                        <option value="name_asc">Name (A-Z)</option>
                        <option value="price_asc">Price: Low to High</option>
                        <option value="price_desc">Price: High to Low</option>
                        <option value="newest">Newest Arrivals</option>
                    </select>
                    <svg class="w-4 h-4 text-muted pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                    </svg>
                </div>
            </div>
        </div>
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
         wire:target="search,category,sort,inStockOnly,clearFilters,gotoPage,previousPage,nextPage"
         class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 transition-opacity duration-150">
        @forelse ($products as $product)
            @php
                $inCartQty = (int) ($cartQuantities[$product->id] ?? 0);
                $maxAddable = max(1, (int) $product->available_stock);
            @endphp
            <article wire:key="product-{{ $product->id }}"
                     x-data="{ qty: 1, maxStock: {{ $maxAddable }} }"
                     class="group bg-surface-card border border-hairline rounded-[14px] overflow-hidden flex flex-col motion-safe:transition-all duration-200 ease-out hover:-translate-y-0.5 hover:shadow-md hover:border-primary/40">
                <a href="{{ route('catalog.show', $product->slug) }}" class="block border-b border-hairline-soft">
                    @if ($product->image_path)
                        <img src="{{ asset('storage/' . $product->image_path) }}" alt="{{ $product->name }}" width="640" height="480" loading="lazy" class="w-full aspect-[4/3] object-cover">
                    @endif
                    <div class="px-4 py-3 bg-surface-soft flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-7 h-7 rounded-full bg-canvas border border-hairline flex items-center justify-center text-ink flex-shrink-0" aria-hidden="true">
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
                            <span class="text-xs font-medium text-muted">{{ $product->category->name }}</span>
                        </div>

                        <span class="px-2 py-0.5 rounded-full bg-canvas border border-hairline text-[11px] font-semibold text-ink tabular-nums whitespace-nowrap flex-shrink-0">
                            {{ $product->sku }}
                        </span>
                    </div>
                </a>

                <div class="p-4 flex-1 flex flex-col justify-between gap-4">
                    <div class="space-y-2">
                        <a href="{{ route('catalog.show', $product->slug) }}" class="text-base font-semibold text-ink hover:text-primary dark:hover:text-emerald-400 transition-colors line-clamp-2 leading-snug block">
                            {{ $product->name }}
                        </a>

                        @if ($product->is_feed_item || $inCartQty > 0)
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if ($product->is_feed_item)
                                    <span class="px-2 py-0.5 rounded-full bg-surface-strong text-[11px] font-semibold text-ink whitespace-nowrap">
                                        Estate Feed
                                    </span>
                                @endif
                                @if ($inCartQty > 0)
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800/60 text-[11px] font-semibold text-emerald-800 dark:text-emerald-300 tabular-nums whitespace-nowrap">
                                        In cart: {{ $inCartQty }}
                                    </span>
                                @endif
                            </div>
                        @endif

                        @if ($product->operatingUnit && $product->operatingUnit->name !== 'SKFPSB Commercial Warehouse')
                            <p class="text-xs text-muted">{{ $product->operatingUnit->name }}</p>
                        @endif

                        <p class="text-xs font-medium tabular-nums {{ $product->available_stock < 1 ? 'text-error' : ($product->isLowStock() ? 'text-amber-700 dark:text-amber-400' : 'text-body') }}">
                            @if ($product->available_stock < 1)
                                Out of stock
                            @elseif ($product->isLowStock())
                                Low stock: {{ number_format($product->available_stock, 0) }} x {{ $product->unit_of_measure }}
                            @else
                                {{ number_format($product->available_stock, 0) }} x {{ $product->unit_of_measure }} available
                            @endif
                        </p>
                    </div>

                    <div class="space-y-3 pt-3 border-t border-hairline-soft">
                        <div class="flex items-baseline justify-between gap-2">
                            <p class="text-base font-bold text-ink tabular-nums">RM {{ number_format((float) $product->price, 2) }}</p>
                            <p class="text-[11px] text-muted">per {{ $product->unit_of_measure }}</p>
                        </div>

                        <div class="flex items-center gap-2">
                            @if ($product->available_stock > 0)
                                <div class="inline-flex items-center border border-hairline rounded-lg bg-canvas flex-shrink-0">
                                    <button type="button"
                                            aria-label="Decrease quantity for {{ $product->name }}"
                                            @click="qty = Math.max(1, Number(qty || 1) - 1)"
                                            :disabled="Number(qty || 1) <= 1"
                                            class="w-9 h-10 sm:w-8 flex items-center justify-center text-sm font-semibold text-ink hover:bg-surface-soft rounded-l-lg disabled:opacity-40 disabled:cursor-not-allowed">
                                        &minus;
                                    </button>
                                    <input type="number"
                                           min="1"
                                           max="{{ $maxAddable }}"
                                           x-model.number="qty"
                                           @change="qty = Math.min(maxStock, Math.max(1, Number(qty || 1)))"
                                           aria-label="Order quantity for {{ $product->name }}"
                                           class="no-spinner w-10 h-10 text-center text-xs font-semibold text-ink bg-transparent border-x border-hairline tabular-nums focus:outline-none">
                                    <button type="button"
                                            aria-label="Increase quantity for {{ $product->name }}"
                                            @click="qty = Math.min(maxStock, Number(qty || 1) + 1)"
                                            :disabled="Number(qty || 1) >= maxStock"
                                            class="w-9 h-10 sm:w-8 flex items-center justify-center text-sm font-semibold text-ink hover:bg-surface-soft rounded-r-lg disabled:opacity-40 disabled:cursor-not-allowed">
                                        +
                                    </button>
                                </div>
                            @endif

                            <button type="button"
                                    @click="$wire.addToCart({{ $product->id }}, Number(qty || 1)).then(() => { qty = 1 })"
                                    wire:loading.attr="disabled"
                                    wire:target="addToCart({{ $product->id }})"
                                    @disabled($product->available_stock < 1)
                                    class="flex-1 h-10 px-3 rounded-lg text-xs font-semibold motion-safe:transition-all duration-150 active:scale-[0.98] {{ $product->available_stock > 0 ? 'bg-primary hover:bg-primary-active text-on-primary' : 'bg-surface-strong text-muted cursor-not-allowed' }}">
                                <span wire:loading.remove wire:target="addToCart({{ $product->id }})">{{ $product->available_stock > 0 ? 'Add to Cart' : 'Out of Stock' }}</span>
                                <span wire:loading wire:target="addToCart({{ $product->id }})">Adding...</span>
                            </button>
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <div class="col-span-full py-14 text-center bg-surface-soft rounded-[14px] border border-hairline space-y-3">
                <div>
                    <p class="text-base font-semibold text-ink">No products match your search</p>
                    <p class="mt-1 text-sm text-muted">Try clearing your search or selecting another category.</p>
                </div>
                <button type="button" wire:click="clearFilters"
                        class="min-h-[44px] sm:min-h-0 sm:h-10 px-4 rounded-lg border border-ink text-xs font-semibold text-ink hover:bg-canvas transition-colors">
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

    <!-- Fixed In-Viewport Add-to-Cart Toast -->
    <div x-data="{
            open: false,
            type: 'success',
            message: '',
            _timer: null,
            showToast(detail) {
                this.type = detail?.type || 'success';
                this.message = detail?.message || '';
                this.open = Boolean(this.message);
                if (this._timer) { clearTimeout(this._timer); }
                if (this.open) {
                    this._timer = setTimeout(() => { this.open = false; }, 4000);
                }
            }
         }"
         @catalog-toast.window="showToast($event.detail)"
         role="status"
         aria-live="polite"
         class="fixed bottom-4 right-4 left-4 sm:left-auto sm:w-96 z-50 pointer-events-none">
        <div x-show="open"
             x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-2"
             :class="type === 'error'
                ? 'bg-red-50 dark:bg-red-950/95 border-red-200 dark:border-red-800/80 text-error'
                : 'bg-canvas/95 dark:bg-slate-900/95 border-emerald-300 dark:border-emerald-700/70 text-ink'"
             class="pointer-events-auto backdrop-blur-md border rounded-[12px] p-3.5 shadow-lg flex items-center justify-between gap-3 text-xs">
            <span class="font-medium leading-snug" x-text="message"></span>
            <div class="flex items-center gap-2 flex-shrink-0">
                <a x-show="type === 'success'" href="{{ route('cart.index') }}" class="font-semibold text-primary dark:text-emerald-400 underline underline-offset-4 whitespace-nowrap">
                    View Cart
                </a>
                <button type="button" @click="open = false" aria-label="Dismiss notification" class="p-1 rounded hover:bg-surface-soft text-muted hover:text-ink">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        </div>
    </div>
</section>
