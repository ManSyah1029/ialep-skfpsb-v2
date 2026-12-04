<section class="max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8 py-3 sm:py-5 space-y-3">
    <!-- Hero & Pill Search -->
    <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-2.5 sm:gap-4">
        <div class="max-w-2xl space-y-1">
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-ink leading-tight text-balance">
                SKFPSB Commercial Agro-Livestock Catalog
            </h1>
            <p class="text-xs sm:text-sm text-body leading-snug max-w-[70ch] text-pretty">
                Direct Sabah supply for feed, fertilizers, palm byproducts, and estate beef &middot; Live warehouse stock &middot; Card / Apple Pay / GrabPay / COD (MYR)
            </p>
        </div>

        <div class="w-full lg:w-[400px] relative">
            <input type="search"
                   wire:model.live.debounce.300ms="search"
                   placeholder="Search feed, fertilizer, beef, or SKU..."
                   aria-label="Search commercial products"
                   class="w-full h-11 pl-4 sm:pl-5 pr-11 rounded-full border border-hairline bg-surface-card text-sm text-ink placeholder:text-muted shadow-[rgba(0,0,0,0.02)_0_0_0_1px,rgba(0,0,0,0.04)_0_2px_6px_0,rgba(0,0,0,0.1)_0_4px_8px_0] focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
            <span class="absolute right-4 top-1/2 -translate-y-1/2 text-muted pointer-events-none" aria-hidden="true">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="7"/>
                    <path stroke-linecap="round" d="m20 20-3.5-3.5"/>
                </svg>
            </span>
        </div>
    </div>

    <!-- Compact Live Cattle Direct Herd Strip -->
    <div class="bg-surface-soft border border-hairline rounded-lg px-3 py-1.5 sm:py-2 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2 text-xs min-w-0">
            <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800/60 text-xs font-semibold text-emerald-800 dark:text-emerald-300 tabular-nums whitespace-nowrap">
                {{ $marketReadyCattleCount }} head market-ready
            </span>
            <span class="hidden sm:inline text-body truncate">
                Ear-tagged Sabah estate cattle with lineage and live weight records.
            </span>
        </div>
        <a href="{{ route('live-cattle.request') }}"
           class="min-h-[44px] sm:min-h-0 sm:h-8 px-3 rounded-lg border border-primary dark:border-emerald-500/80 text-primary dark:text-emerald-400 hover:bg-primary hover:text-on-primary dark:hover:bg-primary dark:hover:text-on-primary text-xs font-semibold inline-flex items-center justify-center gap-1.5 flex-shrink-0 transition-colors">
            <span>Browse Live Cattle</span>
            <span aria-hidden="true">&rarr;</span>
        </a>
    </div>

    <!-- Category Strip: one swipeable row on phones, so prices show without scrolling far -->
    <div class="-mx-4 px-4 py-0.5 sm:mx-0 sm:px-0 sm:pt-0 sm:pb-3 flex sm:flex-wrap items-center gap-2 overflow-x-auto sm:overflow-visible [scrollbar-width:none] [&::-webkit-scrollbar]:hidden sm:border-b border-hairline" role="group" aria-label="Filter by product category">
        <button type="button" aria-pressed="{{ $category === '' ? 'true' : 'false' }}" wire:click="$set('category', '')"
                class="flex-shrink-0 min-h-[44px] sm:min-h-0 sm:h-10 px-4 rounded-full text-sm font-medium motion-safe:transition duration-150 active:scale-[0.98] {{ $category === '' ? 'bg-ink text-on-dark' : 'bg-surface-soft text-ink hover:bg-surface-strong border border-hairline' }}">
            All Products
        </button>
        @foreach ($categories as $cat)
            <button type="button" aria-pressed="{{ $category === $cat->slug ? 'true' : 'false' }}" wire:click="$set('category', '{{ $cat->slug }}')"
                    class="flex-shrink-0 min-h-[44px] sm:min-h-0 sm:h-10 px-4 rounded-full text-sm font-medium motion-safe:transition duration-150 active:scale-[0.98] {{ $category === $cat->slug ? 'bg-ink text-on-dark' : 'bg-surface-soft text-ink hover:bg-surface-strong border border-hairline' }}">
                {{ $cat->name }}
            </button>
        @endforeach
    </div>

    <!-- Result Count, Stock Filter & Sort Toolbar -->
    @php
        $hasActiveFilters = $search !== '' || $category !== '' || $inStockOnly || $sort !== 'name_asc';
    @endphp
    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
        <div class="flex flex-wrap items-center gap-3">
            <p class="text-sm text-muted tabular-nums" role="status">
                <span class="font-semibold text-ink">{{ $products->total() }}</span> {{ \Illuminate\Support\Str::plural('product', $products->total()) }}
            </p>
            @if ($hasActiveFilters)
                <button type="button" wire:click="clearFilters"
                        class="min-h-[44px] sm:min-h-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-surface-soft hover:bg-surface-strong border border-hairline text-xs font-semibold text-primary dark:text-emerald-400 transition-colors">
                    <span>Clear filters</span>
                    <span aria-hidden="true">&times;</span>
                </button>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
            <label for="catalog-in-stock" class="min-h-[44px] sm:min-h-0 inline-flex items-center gap-2 text-sm font-medium text-ink">
                <input id="catalog-in-stock" type="checkbox" wire:model.live="inStockOnly" class="w-4 h-4 rounded border-hairline accent-[#047857] dark:accent-emerald-400">
                <span>In stock only</span>
            </label>

            <div class="relative">
                <select id="catalog-sort" wire:model.live="sort" aria-label="Sort products"
                        class="select-clean appearance-none min-h-[44px] sm:min-h-0 py-[10px] sm:py-[7px] pl-3 pr-9 leading-6 rounded-lg border border-hairline bg-surface-card text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                    <option value="name_asc">Name (A-Z)</option>
                    <option value="price_asc">Price: Low to High</option>
                    <option value="price_desc">Price: High to Low</option>
                    <option value="per_kg_asc">Price per kg: Low to High</option>
                    <option value="newest">Newest Arrivals</option>
                </select>
                <svg class="w-4 h-4 text-muted pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                </svg>
            </div>
        </div>
    </div>

    <!-- Product Grid -->
    <div wire:loading.class="opacity-60 pointer-events-none"
         wire:target="search,category,sort,inStockOnly,clearFilters,gotoPage,previousPage,nextPage"
         class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 transition-opacity duration-150">
        @forelse ($products as $product)
            @php
                $inCartQty = (int) ($cartQuantities[$product->id] ?? 0);
                $availableWhole = max(0, (int) floor($product->available_stock));
                $remainingAddable = max(0, $availableWhole - $inCartQty);
                $isOutOfStock = $availableWhole < 1;
                $isMaxInCart = ! $isOutOfStock && $remainingAddable < 1;
                $maxStepper = max(1, $remainingAddable);
                $cardUnit = trim((string) $product->unit_of_measure);
                $cardUnitPlural = strtolower($cardUnit) === 'kg' ? 'kg' : ($cardUnit !== '' ? \Illuminate\Support\Str::plural($cardUnit, $maxStepper) : 'units');
                $imageUrl = $product->image_url;
                $formattedPack = preg_replace_callback('/(?<=^|\s)(?!kg\b)([a-z])/', fn ($m) => strtoupper($m[1]), trim((string) $product->pack_label));
                [$mediaPill, $mediaPillClass] = match ($product->storage_type) {
                    'chilled' => ['0-4 °C Chilled', 'bg-sky-950/85 text-sky-50 border-sky-300/30'],
                    'frozen' => ['-18 °C Frozen', 'bg-indigo-950/85 text-indigo-50 border-indigo-300/30'],
                    default => [$formattedPack !== '' ? $formattedPack : $product->category->name, 'bg-white/95 dark:bg-slate-900/90 text-ink border-hairline/80 shadow-xs'],
                };
                $categoryAccent = match ($product->category->slug) {
                    'animal-feed' => 'bg-emerald-50 dark:bg-emerald-950/50 border-emerald-200 dark:border-emerald-800/60 text-emerald-700 dark:text-emerald-300',
                    'commercial-fertilizers' => 'bg-amber-50 dark:bg-amber-950/50 border-amber-200 dark:border-amber-800/60 text-amber-800 dark:text-amber-300',
                    'processed-beef' => 'bg-rose-50 dark:bg-rose-950/50 border-rose-200 dark:border-rose-800/60 text-rose-700 dark:text-rose-300',
                    default => 'bg-canvas border-hairline text-ink',
                };
            @endphp
            <article wire:key="product-{{ $product->id }}"
                     data-remaining="{{ $remainingAddable }}"
                     x-data="{
                         qty: 1,
                         maxStock: {{ $maxStepper }},
                         submitting: false,
                         clampMsg: '',
                         init() {
                             const syncRemaining = () => {
                                 const next = Math.max(1, Number(this.$el.dataset.remaining || 1));
                                 this.maxStock = next;
                                 if (this.qty > next) {
                                     this.qty = next;
                                 }
                             };
                             this._observer = new MutationObserver(syncRemaining);
                             this._observer.observe(this.$el, { attributes: true, attributeFilter: ['data-remaining'] });
                         },
                         destroy() {
                             if (this._observer) {
                                 this._observer.disconnect();
                             }
                         },
                         setCardQty(n, el = null) {
                             const raw = Math.floor(Number(n) || 1);
                             const clamped = Math.min(this.maxStock, Math.max(1, raw));
                             this.clampMsg = raw > this.maxStock
                                 ? 'Adjusted to ' + this.maxStock + ' {{ $cardUnitPlural }} (maximum addable).'
                                 : '';
                             this.qty = clamped;
                             if (el) el.value = clamped;
                         },
                         async submitAdd() {
                             if (this.submitting) return;
                             this.submitting = true;
                             try {
                                 const ok = await $wire.addToCart({{ $product->id }}, Number(this.qty || 1));
                                 if (ok) {
                                     this.qty = 1;
                                     this.clampMsg = '';
                                 }
                             } finally {
                                 this.submitting = false;
                             }
                         }
                     }"
                     data-reveal
                     class="group">
                {{-- The article stays still so the hover area does not move out from under the cursor. --}}
                <div class="relative h-full bg-surface-card border border-hairline rounded-card overflow-hidden flex flex-col motion-safe:transition-[translate,box-shadow,border-color] duration-200 ease-out motion-safe:group-hover:-translate-y-1 group-hover:shadow-md group-hover:border-primary/40 has-[h2_a:focus-visible]:outline-2 has-[h2_a:focus-visible]:outline-offset-2 has-[h2_a:focus-visible]:outline-ink">
                <div class="relative aspect-[4/3] w-full overflow-hidden bg-[#F5F4F0] dark:bg-slate-800/80 border-b border-hairline-soft">
                    @if ($imageUrl)
                        <img src="{{ $imageUrl }}"
                             alt="{{ $product->name }}"
                             width="800"
                             height="600"
                             loading="lazy"
                             decoding="async"
                             class="w-full h-full object-cover motion-safe:transition-transform duration-300 ease-out motion-safe:group-hover:scale-[1.03]">
                    @else
                        <div class="w-full h-full flex flex-col items-center justify-center gap-2 p-4" aria-hidden="true">
                            <span class="w-11 h-11 rounded-full border flex items-center justify-center {{ $categoryAccent }}">
                                @if ($product->category->slug === 'animal-feed')
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v18M8 7l4 4 4-4M7 12l5 5 5-5M8 17l4 4 4-4"/>
                                    </svg>
                                @elseif ($product->category->slug === 'commercial-fertilizers')
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 20V10m0 0C12 6 16 4 20 4c0 4-2 8-8 6zm0 0C12 6 8 4 4 4c0 4 2 8 8 6z"/>
                                    </svg>
                                @elseif ($product->category->slug === 'palm-based-products')
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c-4 5-6 8.5-6 11.5a6 6 0 1 0 12 0C18 11.5 16 8 12 3z"/>
                                    </svg>
                                @elseif ($product->category->slug === 'processed-beef')
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12.5" cy="8.5" r="2.5"/>
                                        <path d="M12.5 2a6.5 6.5 0 0 0-6.22 4.6c-1.1 3.13-.78 3.9-3.18 6.08A3 3 0 0 0 5 18c4 0 8.4-1.8 11.4-4.3A6.5 6.5 0 0 0 12.5 2Z"/>
                                        <path d="m18.5 6 2.19 4.5a6.48 6.48 0 0 1 .31 2 6.49 6.49 0 0 1-2.6 5.2C15.4 20.2 11 22 7 22a3 3 0 0 1-2.68-1.66L2.4 16.5"/>
                                    </svg>
                                @else
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10"/>
                                    </svg>
                                @endif
                            </span>
                            <span class="text-xs font-medium text-muted">{{ $product->category->name }}</span>
                        </div>
                    @endif
                    <span class="absolute top-3 left-3 z-10 px-2.5 py-1 rounded-full border text-xs font-semibold tracking-tight backdrop-blur-sm whitespace-nowrap {{ $mediaPillClass }}">
                        {{ $mediaPill }}
                    </span>
                </div>

                <div class="p-4 flex-1 flex flex-col justify-between gap-4">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="font-medium text-muted truncate">{{ $product->category->name }}</span>
                            <span class="font-semibold text-muted tabular-nums whitespace-nowrap flex-shrink-0">{{ $product->sku }}</span>
                        </div>

                        {{-- This one link covers the whole card; the order controls sit above it. --}}
                        <h2 class="text-base font-semibold text-ink leading-snug line-clamp-2 text-balance">
                            <a href="{{ route('catalog.show', $product->slug) }}" class="group-hover:text-primary dark:group-hover:text-emerald-400 transition-colors outline-none after:absolute after:inset-0">
                                {{ $product->name }}
                            </a>
                        </h2>

                        @if ($product->description)
                            <p class="text-xs text-muted leading-relaxed line-clamp-2">
                                {{ $product->description }}
                            </p>
                        @endif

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

                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs font-medium tabular-nums {{ $product->available_stock < 1 ? 'text-error' : ($product->isLowStock() ? 'text-amber-700 dark:text-amber-400' : 'text-body') }}">
                                {{ $product->stock_label }}
                            </p>
                            <span class="text-xs font-medium text-primary dark:text-emerald-400 group-hover:underline underline-offset-4 whitespace-nowrap flex-shrink-0" aria-hidden="true">
                                View details &rarr;
                            </span>
                        </div>
                    </div>

                    <div class="space-y-3 pt-3 border-t border-hairline-soft">
                        <div class="flex items-end justify-between gap-2">
                            <div>
                                <p class="text-lg font-bold text-ink tabular-nums leading-tight whitespace-nowrap">RM {{ number_format((float) $product->price, 2) }}</p>
                                <p class="text-xs text-muted">per {{ $product->pack_label }}</p>
                            </div>
                            @if ($product->show_price_per_kg)
                                <p class="text-sm font-medium text-body tabular-nums whitespace-nowrap">RM {{ number_format($product->price_per_kg, 2) }}/kg</p>
                            @endif
                        </div>

                        <div class="relative z-10 flex items-center gap-2">
                            @if (! $isOutOfStock && ! $isMaxInCart)
                                <div class="inline-flex items-center border border-control rounded-lg bg-canvas flex-shrink-0">
                                    <button type="button"
                                            aria-label="Decrease quantity for {{ $product->name }}"
                                            @click="setCardQty(qty - 1)"
                                            :disabled="Number(qty || 1) <= 1 || submitting"
                                            class="w-11 sm:w-8 h-11 sm:h-10 flex items-center justify-center text-sm font-semibold text-ink hover:bg-surface-soft rounded-l-lg disabled:opacity-40 disabled:cursor-not-allowed">
                                        &minus;
                                    </button>
                                    <input type="number"
                                           min="1"
                                           max="{{ $maxStepper }}"
                                           x-model.number="qty"
                                           :max="maxStock"
                                           @change="setCardQty($event.target.value, $event.target)"
                                           aria-label="Order quantity for {{ $product->name }}"
                                           class="no-spinner w-11 sm:w-10 h-11 sm:h-10 text-center text-sm sm:text-xs font-semibold text-ink bg-transparent border-x border-hairline tabular-nums focus:outline-none focus-visible:ring-2 focus-visible:ring-ink">
                                    <button type="button"
                                            aria-label="Increase quantity for {{ $product->name }}"
                                            @click="setCardQty(qty + 1)"
                                            :disabled="Number(qty || 1) >= maxStock || submitting"
                                            class="w-11 sm:w-8 h-11 sm:h-10 flex items-center justify-center text-sm font-semibold text-ink hover:bg-surface-soft rounded-r-lg disabled:opacity-40 disabled:cursor-not-allowed">
                                        +
                                    </button>
                                </div>
                            @endif

                            @if ($isOutOfStock || $isMaxInCart)
                                <button wire:key="btn-max-{{ $product->id }}"
                                        type="button"
                                        disabled
                                        class="flex-1 h-11 sm:h-10 px-3 rounded-lg text-sm sm:text-xs font-semibold bg-surface-strong text-muted cursor-not-allowed">
                                    {{ $isOutOfStock ? 'Out of Stock' : 'Max in cart' }}<span class="sr-only">: {{ $product->name }}</span>
                                </button>
                            @else
                                <button wire:key="btn-add-{{ $product->id }}"
                                        type="button"
                                        @click="submitAdd()"
                                        :disabled="submitting"
                                        class="flex-1 h-11 sm:h-10 px-3 rounded-lg text-sm sm:text-xs font-semibold motion-safe:transition duration-150 active:scale-[0.98] border border-primary dark:border-emerald-500/80 text-primary dark:text-emerald-400 hover:bg-primary hover:text-on-primary dark:hover:bg-primary dark:hover:text-on-primary disabled:opacity-60 disabled:cursor-not-allowed">
                                    <span x-show="!submitting">Add to Cart<span class="sr-only">: {{ $product->name }}</span></span>
                                    <span x-show="submitting" x-cloak>Adding...</span>
                                </button>
                            @endif
                        </div>
                        <p x-show="clampMsg" x-cloak x-text="clampMsg" role="status" class="text-[11px] font-medium text-amber-700 dark:text-amber-400 leading-snug"></p>
                    </div>
                </div>
                </div>
            </article>
        @empty
            <div class="col-span-full px-4 py-14 text-center bg-surface-soft rounded-card border border-hairline space-y-4">
                <div>
                    <p class="text-base font-semibold text-ink">
                        @if ($search !== '')
                            No products match "{{ $search }}"
                        @else
                            No products match these filters
                        @endif
                    </p>
                    <p class="mt-1 text-sm text-muted">
                        @if ($search !== '' && ($category !== '' || $inStockOnly))
                            Your category or stock filter may be hiding a match. Clear the filters, or pick a category below.
                        @elseif ($search !== '')
                            Check the spelling, try a Malay or English term (e.g. "baja", "daging", "feed"), or jump directly to a category below.
                        @elseif ($inStockOnly)
                            Everything here is out of stock. Turn off "In stock only" to see the full list.
                        @else
                            This category has no products yet. Choose another category.
                        @endif
                    </p>
                </div>

                @if ($categories->isNotEmpty())
                    <div class="flex flex-wrap items-center justify-center gap-2">
                        @foreach ($categories as $cat)
                            <button type="button"
                                    wire:click="selectCategoryShortcut('{{ $cat->slug }}')"
                                    class="min-h-[44px] sm:min-h-0 sm:h-9 px-3.5 rounded-full bg-surface-card border border-hairline hover:border-ink text-xs font-semibold text-ink transition-colors">
                                {{ $cat->name }}
                            </button>
                        @endforeach
                    </div>
                @endif

                <div class="flex flex-wrap items-center justify-center gap-2">
                    <button type="button" wire:click="clearFilters"
                            class="min-h-[44px] sm:min-h-0 sm:h-10 px-4 rounded-lg border border-ink text-sm font-semibold text-ink hover:bg-canvas transition-colors">
                        {{ $search !== '' ? 'Clear search' : 'Show all products' }}
                    </button>
                </div>
            </div>
        @endforelse
    </div>

    @if ($products->hasPages())
        <div class="pt-4">
            {{ $products->links() }}
        </div>
    @endif
</section>
