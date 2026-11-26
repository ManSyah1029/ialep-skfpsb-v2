<section class="max-w-[1080px] mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12 space-y-6">
    <a href="{{ route('catalog.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-muted dark:text-slate-400 hover:text-ink dark:hover:text-slate-100">
        &larr; Back to Catalog
    </a>

    @if (session('status'))
        <div role="status" aria-live="polite" class="px-4 py-3 rounded-[10px] bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-sm font-medium text-emerald-900 dark:text-emerald-200 flex items-center justify-between gap-4">
            <span class="flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-700 dark:text-emerald-400 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
                <span>{{ session('status') }}</span>
            </span>
            <a href="{{ route('cart.index') }}" class="font-semibold text-primary dark:text-emerald-400 underline underline-offset-4 flex-shrink-0">Go to Cart</a>
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-start">
        <div class="aspect-square rounded-[14px] bg-surface-soft dark:bg-slate-800 border border-hairline dark:border-slate-700 overflow-hidden flex flex-col items-center justify-center text-center">
            @if ($product->image_path)
                <img src="{{ asset('storage/' . $product->image_path) }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
            @else
                <div class="p-8 flex flex-col items-center justify-center gap-3">
                    <span class="px-3 py-1 rounded-full bg-canvas dark:bg-slate-900 border border-hairline dark:border-slate-700 text-xs font-semibold text-ink dark:text-slate-200 tabular-nums">{{ $product->sku }}</span>
                    <p class="text-sm font-medium text-muted dark:text-slate-400">{{ $product->category->name }}</p>
                    @if ($product->is_feed_item)
                        <span class="px-2.5 py-0.5 rounded-full bg-surface-strong dark:bg-slate-700 text-[11px] font-semibold text-ink dark:text-slate-200">Estate Feed Item</span>
                    @endif
                </div>
            @endif
        </div>

        <div class="bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] p-6 sm:p-7 space-y-5">
            <div>
                <p class="text-xs font-semibold text-muted dark:text-slate-400 uppercase tracking-wider">{{ $product->category->name }}</p>
                <h1 class="mt-1 text-2xl font-bold text-ink dark:text-slate-100 leading-snug">{{ $product->name }}</h1>
                <p class="mt-3 text-2xl font-bold text-ink dark:text-slate-100 tabular-nums">
                    RM {{ number_format((float) $product->price, 2) }}
                    <span class="text-sm font-normal text-muted dark:text-slate-400">/ {{ $product->unit_of_measure }}</span>
                </p>
            </div>

            <p class="text-sm text-body dark:text-slate-300 leading-relaxed">{{ $product->description }}</p>

            <dl class="grid grid-cols-2 gap-4 py-4 border-y border-hairline-soft dark:border-slate-700 text-sm">
                <div>
                    <dt class="text-xs text-muted dark:text-slate-400">Availability</dt>
                    <dd class="mt-0.5 font-semibold tabular-nums {{ $product->available_stock > 0 ? 'text-ink dark:text-slate-100' : 'text-error' }}">
                        {{ number_format($product->available_stock, 0) }} {{ $product->unit_of_measure }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-muted dark:text-slate-400">Dispatch Unit</dt>
                    <dd class="mt-0.5 font-semibold text-ink dark:text-slate-100">{{ $product->operatingUnit?->name ?? 'SKFPSB Warehouse' }}</dd>
                </div>
            </dl>

            <form wire:submit="addToCart" class="space-y-4" x-data="{ maxStock: {{ max(1, (int) $product->available_stock) }} }">
                <div class="flex items-center gap-3">
                    <label for="detail-qty" class="text-sm font-medium text-ink dark:text-slate-200">Quantity</label>
                    <div class="inline-flex items-center border border-hairline dark:border-slate-700 rounded-lg overflow-hidden bg-canvas dark:bg-slate-900">
                        <button type="button"
                                aria-label="Decrease quantity"
                                @click="$wire.quantity = Math.max(1, Number($wire.quantity || 1) - 1)"
                                :disabled="Number($wire.quantity || 1) <= 1 || {{ $product->available_stock < 1 ? 'true' : 'false' }}"
                                class="w-11 h-11 flex items-center justify-center text-ink dark:text-slate-200 hover:bg-surface-soft dark:hover:bg-slate-800 disabled:opacity-40 disabled:cursor-not-allowed transition-colors">
                            &minus;
                        </button>
                        <input id="detail-qty" type="number" min="1" max="{{ max(1, (int) $product->available_stock) }}" wire:model="quantity"
                               @disabled($product->available_stock < 1)
                               class="w-16 h-11 px-2 text-center border-x border-hairline dark:border-slate-700 bg-canvas dark:bg-slate-900 text-sm text-ink dark:text-slate-100 tabular-nums focus:outline-none">
                        <button type="button"
                                aria-label="Increase quantity"
                                @click="$wire.quantity = Math.min(maxStock, Number($wire.quantity || 1) + 1)"
                                :disabled="Number($wire.quantity || 1) >= maxStock || {{ $product->available_stock < 1 ? 'true' : 'false' }}"
                                class="w-11 h-11 flex items-center justify-center text-ink dark:text-slate-200 hover:bg-surface-soft dark:hover:bg-slate-800 disabled:opacity-40 disabled:cursor-not-allowed transition-colors">
                            +
                        </button>
                    </div>
                </div>
                @error('quantity') <p class="text-xs font-medium text-error">{{ $message }}</p> @enderror

                <button type="submit"
                        wire:loading.attr="disabled"
                        wire:target="addToCart"
                        @disabled($product->available_stock < 1)
                        class="w-full h-12 rounded-lg text-sm font-semibold motion-safe:transition-all duration-150 {{ $product->available_stock > 0 ? 'bg-primary hover:bg-primary-active text-on-primary active:scale-[0.98]' : 'bg-surface-strong text-muted cursor-not-allowed' }}">
                    <span wire:loading.remove wire:target="addToCart">{{ $product->available_stock > 0 ? 'Add to Shopping Cart' : 'Out of Stock' }}</span>
                    <span wire:loading wire:target="addToCart">Adding...</span>
                </button>
            </form>
        </div>
    </div>
</section>
