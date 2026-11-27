<section class="max-w-[1140px] mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12 space-y-6">
    <a href="{{ route('catalog.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-muted hover:text-ink">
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

    @php
        $handlingNote = match ($product->category->slug) {
            'processed-beef' => 'Chilled halal-certified processing; cold-chain Sabah dispatch.',
            'animal-feed' => 'Moisture-controlled storage; synchronized with estate herd feeding.',
            default => 'Direct warehouse dispatch across Sabah estates and commercial buyers.',
        };
        $unitPrice = (float) $product->price;
        $maxOrderStock = max(1, (int) $product->available_stock);
    @endphp

    @if ($product->image_path)
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-start">
            <div class="aspect-square rounded-[14px] bg-surface-soft border border-hairline overflow-hidden">
                <img src="{{ asset('storage/' . $product->image_path) }}" alt="{{ $product->name }}" width="600" height="600" class="w-full h-full aspect-square object-cover">
            </div>

            <div class="bg-surface-card border border-hairline rounded-[14px] p-6 sm:p-7 space-y-5">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-semibold text-muted uppercase tracking-wider">{{ $product->category->name }}</span>
                        <span class="px-2 py-0.5 rounded-full bg-surface-soft border border-hairline text-[11px] font-semibold text-ink tabular-nums">{{ $product->sku }}</span>
                        @if ($product->is_feed_item)
                            <span class="px-2 py-0.5 rounded-full bg-surface-strong text-[11px] font-semibold text-ink">Estate Feed</span>
                        @endif
                    </div>
                    <h1 class="mt-2 text-2xl font-bold text-ink leading-snug">{{ $product->name }}</h1>
                    <p class="mt-3 text-2xl font-bold text-ink tabular-nums">
                        RM {{ number_format($unitPrice, 2) }}
                        <span class="text-sm font-normal text-muted">/ {{ $product->unit_of_measure }}</span>
                    </p>
                </div>

                <p class="text-sm text-body leading-relaxed">{{ $product->description }}</p>

                <dl class="grid grid-cols-2 gap-4 py-4 border-y border-hairline-soft text-sm">
                    <div>
                        <dt class="text-xs text-muted">Availability</dt>
                        <dd class="mt-0.5 font-semibold tabular-nums {{ $product->available_stock > 0 ? 'text-ink' : 'text-error' }}">
                            {{ $product->available_stock > 0 ? number_format($product->available_stock, 0) . ' x ' . $product->unit_of_measure : 'Out of stock' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Dispatch Unit</dt>
                        <dd class="mt-0.5 font-semibold text-ink">{{ $product->operatingUnit?->name ?? 'SKFPSB Warehouse' }}</dd>
                    </div>
                </dl>

                <form wire:submit="addToCart" class="space-y-4" x-data="{ maxStock: {{ $maxOrderStock }} }">
                    <div class="flex flex-wrap items-center gap-3">
                        <label for="detail-qty" class="text-sm font-medium text-ink">Quantity</label>
                        <div class="inline-flex items-center border border-hairline rounded-lg overflow-hidden bg-canvas">
                            <button type="button"
                                    aria-label="Decrease quantity"
                                    @click="$wire.quantity = Math.max(1, Number($wire.quantity || 1) - 1)"
                                    :disabled="Number($wire.quantity || 1) <= 1 || {{ $product->available_stock < 1 ? 'true' : 'false' }}"
                                    class="w-11 h-11 flex items-center justify-center text-ink hover:bg-surface-soft disabled:opacity-40 disabled:cursor-not-allowed transition-colors">
                                &minus;
                            </button>
                            <input id="detail-qty" type="number" min="1" max="{{ $maxOrderStock }}" wire:model="quantity"
                                   @disabled($product->available_stock < 1)
                                   class="no-spinner w-16 h-11 px-2 text-center border-x border-hairline bg-canvas text-sm font-semibold text-ink tabular-nums focus:outline-none">
                            <button type="button"
                                    aria-label="Increase quantity"
                                    @click="$wire.quantity = Math.min(maxStock, Number($wire.quantity || 1) + 1)"
                                    :disabled="Number($wire.quantity || 1) >= maxStock || {{ $product->available_stock < 1 ? 'true' : 'false' }}"
                                    class="w-11 h-11 flex items-center justify-center text-ink hover:bg-surface-soft disabled:opacity-40 disabled:cursor-not-allowed transition-colors">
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
    @else
        <!-- Purposeful Spec-First SKFPSB Agricultural Datasheet (No Product Image) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <article class="lg:col-span-7 bg-surface-card border border-hairline rounded-[14px] overflow-hidden">
                <div class="bg-surface-soft px-6 py-5 border-b border-hairline space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full bg-canvas border border-hairline text-xs font-semibold text-ink tabular-nums">
                            {{ $product->sku }}
                        </span>
                        <span class="text-xs font-semibold text-muted uppercase tracking-wider">
                            {{ $product->category->name }}
                        </span>
                        @if ($product->is_feed_item)
                            <span class="px-2.5 py-0.5 rounded-full bg-surface-strong text-xs font-semibold text-ink">
                                Estate Feed Item
                            </span>
                        @endif
                    </div>

                    <h1 class="text-2xl sm:text-[28px] font-bold text-ink leading-snug">{{ $product->name }}</h1>
                    <p class="text-sm text-body leading-relaxed">{{ $product->description }}</p>
                </div>

                <div class="p-6 space-y-4">
                    <h2 class="text-xs font-semibold text-muted uppercase tracking-wider">Commercial Specifications &amp; Availability</h2>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="p-3.5 rounded-lg bg-surface-soft border border-hairline-soft">
                            <dt class="text-xs text-muted">SKU Reference</dt>
                            <dd class="mt-1 text-sm font-semibold text-ink tabular-nums">{{ $product->sku }}</dd>
                        </div>
                        <div class="p-3.5 rounded-lg bg-surface-soft border border-hairline-soft">
                            <dt class="text-xs text-muted">Pack / Billing Unit</dt>
                            <dd class="mt-1 text-sm font-semibold text-ink">{{ $product->unit_of_measure }}</dd>
                        </div>
                        <div class="p-3.5 rounded-lg bg-surface-soft border border-hairline-soft">
                            <dt class="text-xs text-muted">Live Warehouse Stock</dt>
                            <dd class="mt-1 text-sm font-semibold tabular-nums {{ $product->available_stock < 1 ? 'text-error' : ($product->isLowStock() ? 'text-amber-700 dark:text-amber-400' : 'text-ink') }}">
                                @if ($product->available_stock < 1)
                                    Out of stock
                                @elseif ($product->isLowStock())
                                    Low stock: {{ number_format($product->available_stock, 0) }} x {{ $product->unit_of_measure }}
                                @else
                                    {{ number_format($product->available_stock, 0) }} x {{ $product->unit_of_measure }} available
                                @endif
                            </dd>
                        </div>
                        <div class="p-3.5 rounded-lg bg-surface-soft border border-hairline-soft">
                            <dt class="text-xs text-muted">Dispatch Origin</dt>
                            <dd class="mt-1 text-sm font-semibold text-ink">{{ $product->operatingUnit?->name ?? 'SKFPSB Warehouse' }}</dd>
                        </div>
                        <div class="p-3.5 rounded-lg bg-surface-soft border border-hairline-soft sm:col-span-2">
                            <dt class="text-xs text-muted">Handling &amp; Fulfillment</dt>
                            <dd class="mt-1 text-sm text-body">{{ $handlingNote }}</dd>
                        </div>
                    </dl>
                </div>
            </article>

            <aside class="lg:col-span-5 bg-surface-card border border-hairline rounded-[14px] p-6 space-y-5 lg:sticky lg:top-28 shadow-[rgba(0,0,0,0.02)_0_0_0_1px,rgba(0,0,0,0.04)_0_2px_6px_0,rgba(0,0,0,0.1)_0_4px_8px_0]">
                <div>
                    <p class="text-xs font-semibold text-muted uppercase tracking-wider">Unit Price</p>
                    <p class="mt-1 text-3xl font-bold text-ink tabular-nums">
                        RM {{ number_format($unitPrice, 2) }}
                        <span class="text-sm font-normal text-muted">/ {{ $product->unit_of_measure }}</span>
                    </p>
                </div>

                <form wire:submit="addToCart"
                      class="space-y-4"
                      x-data="{
                          maxStock: {{ $maxOrderStock }},
                          unitPrice: {{ $unitPrice }},
                          addBulk(n) {
                              const current = Number($wire.quantity || 1);
                              $wire.quantity = Math.min(this.maxStock, current + n);
                          }
                      }">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-3">
                            <label for="detail-qty" class="text-sm font-medium text-ink">Order Quantity</label>
                            <div class="inline-flex items-center border border-hairline rounded-lg overflow-hidden bg-canvas">
                                <button type="button"
                                        aria-label="Decrease quantity"
                                        @click="$wire.quantity = Math.max(1, Number($wire.quantity || 1) - 1)"
                                        :disabled="Number($wire.quantity || 1) <= 1 || {{ $product->available_stock < 1 ? 'true' : 'false' }}"
                                        class="w-11 h-11 flex items-center justify-center text-ink hover:bg-surface-soft disabled:opacity-40 disabled:cursor-not-allowed transition-colors">
                                    &minus;
                                </button>
                                <input id="detail-qty" type="number" min="1" max="{{ $maxOrderStock }}" wire:model="quantity"
                                       @disabled($product->available_stock < 1)
                                       class="no-spinner w-16 h-11 px-2 text-center border-x border-hairline bg-canvas text-sm font-semibold text-ink tabular-nums focus:outline-none">
                                <button type="button"
                                        aria-label="Increase quantity"
                                        @click="$wire.quantity = Math.min(maxStock, Number($wire.quantity || 1) + 1)"
                                        :disabled="Number($wire.quantity || 1) >= maxStock || {{ $product->available_stock < 1 ? 'true' : 'false' }}"
                                        class="w-11 h-11 flex items-center justify-center text-ink hover:bg-surface-soft disabled:opacity-40 disabled:cursor-not-allowed transition-colors">
                                    +
                                </button>
                            </div>
                        </div>

                        @if ($product->available_stock >= 5)
                            <div class="flex items-center justify-end gap-2">
                                <span class="text-xs text-muted">Quick add:</span>
                                <button type="button" @click="addBulk(5)" class="px-2.5 py-1 rounded-md border border-hairline bg-surface-soft hover:border-ink text-xs font-semibold text-ink tabular-nums">+5</button>
                                @if ($product->available_stock >= 10)
                                    <button type="button" @click="addBulk(10)" class="px-2.5 py-1 rounded-md border border-hairline bg-surface-soft hover:border-ink text-xs font-semibold text-ink tabular-nums">+10</button>
                                @endif
                            </div>
                        @endif
                    </div>

                    @error('quantity') <p class="text-xs font-medium text-error">{{ $message }}</p> @enderror

                    <div class="pt-3 border-t border-hairline-soft flex items-center justify-between text-sm">
                        <span class="text-muted">Estimated Line Total</span>
                        <span class="font-bold text-ink tabular-nums">RM <span x-text="(Math.max(1, Number($wire.quantity || 1)) * unitPrice).toFixed(2)">{{ number_format($unitPrice, 2) }}</span></span>
                    </div>

                    <button type="submit"
                            wire:loading.attr="disabled"
                            wire:target="addToCart"
                            @disabled($product->available_stock < 1)
                            class="w-full h-12 rounded-lg text-sm font-semibold motion-safe:transition-all duration-150 {{ $product->available_stock > 0 ? 'bg-primary hover:bg-primary-active text-on-primary active:scale-[0.98]' : 'bg-surface-strong text-muted cursor-not-allowed' }}">
                        <span wire:loading.remove wire:target="addToCart">{{ $product->available_stock > 0 ? 'Add to Shopping Cart' : 'Out of Stock' }}</span>
                        <span wire:loading wire:target="addToCart">Adding...</span>
                    </button>

                    <p class="text-xs text-muted text-center">Supports Online Banking (FPX), Card, and Cash on Delivery across Sabah.</p>
                </form>
            </aside>
        </div>
    @endif
</section>
