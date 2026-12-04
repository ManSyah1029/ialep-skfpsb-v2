<section class="max-w-[1140px] mx-auto px-4 sm:px-6 lg:px-8 py-4 sm:py-12 space-y-2 sm:space-y-6">
    <a href="{{ route('catalog.index') }}" class="min-h-[44px] sm:min-h-0 inline-flex items-center gap-1.5 text-sm font-medium text-muted hover:text-ink">
        &larr; Back to Catalog
    </a>

    @php
        $unitPrice = (float) $product->price;
        $netWeight = $product->net_weight_kg !== null ? (float) $product->net_weight_kg : null;
        $availableWhole = max(0, (int) floor($product->available_stock));
        $inStock = $availableWhole >= 1;
        $remainingCount = isset($remainingAddable) ? (int) $remainingAddable : $availableWhole;
        $inCartCount = isset($inCart) ? (int) $inCart : 0;
        $isMaxInCart = $inStock && $remainingCount < 1;
        $maxOrderStock = max(1, $remainingCount);
        $stockTone = ! $inStock ? 'text-error' : ($product->isLowStock() ? 'text-amber-700 dark:text-amber-400' : 'text-ink');
    @endphp

    {{-- Phones read top to bottom: name, order panel, then details. Desktop keeps the panel beside both. --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 lg:grid-rows-[auto_1fr] gap-x-10 gap-y-5 sm:gap-y-8 items-start">
        <div class="lg:col-span-7 space-y-4 sm:space-y-6">
            @if ($product->image_url)
                <div class="aspect-[4/3] w-full overflow-hidden rounded-card border border-hairline bg-[#F5F4F0] dark:bg-slate-800/80">
                    <img src="{{ $product->image_url }}"
                         alt="{{ $product->name }}"
                         width="800"
                         height="600"
                         fetchpriority="high"
                         class="w-full h-full object-cover">
                </div>
            @endif

            <div class="space-y-2 sm:space-y-3">
                <p class="flex flex-wrap items-center gap-2 text-sm text-muted">
                    <a href="{{ route('catalog.index', ['category' => $product->category->slug]) }}" class="underline underline-offset-4 hover:text-ink">{{ $product->category->name }}</a>
                    @if ($product->is_feed_item)
                        <span class="px-2 py-0.5 rounded-full bg-surface-strong text-xs font-semibold text-ink">Estate Feed</span>
                    @endif
                </p>
                <h1 class="text-2xl sm:text-[28px] font-bold text-ink leading-snug text-balance">{{ $product->name }}</h1>
                <p class="text-sm sm:text-base text-body leading-relaxed max-w-[65ch]">{{ $product->description }}</p>
            </div>
        </div>

        <aside aria-label="Order {{ $product->name }}" class="lg:col-span-5 lg:row-span-2 bg-surface-card border border-hairline rounded-card p-5 sm:p-6 space-y-4 lg:sticky lg:top-28 shadow-[rgba(0,0,0,0.02)_0_0_0_1px,rgba(0,0,0,0.04)_0_2px_6px_0,rgba(0,0,0,0.1)_0_4px_8px_0]">
            <div>
                <p class="text-3xl font-bold text-ink tabular-nums leading-tight">
                    <span class="whitespace-nowrap">RM {{ number_format($unitPrice, 2) }}</span>
                    <span class="text-sm font-normal text-muted">per {{ $product->pack_label }}</span>
                </p>
                <p class="mt-1 flex flex-wrap items-center justify-between gap-x-4 gap-y-1 text-sm tabular-nums">
                    @if ($product->show_price_per_kg)
                        <span class="text-body whitespace-nowrap">RM {{ number_format($product->price_per_kg, 2) }}/kg</span>
                    @endif
                    <span class="font-semibold {{ $stockTone }}">{{ $product->stock_label }}</span>
                </p>
                @if ($inCartCount > 0)
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800/60 text-xs font-semibold text-emerald-800 dark:text-emerald-300 tabular-nums whitespace-nowrap">
                            In cart: {{ $inCartCount }}
                        </span>
                        @if ($remainingCount > 0)
                            <span class="text-xs text-muted tabular-nums">{{ $remainingCount }} more available to add</span>
                        @endif
                    </div>
                @endif
            </div>

            <form wire:submit="addToCart"
                  data-remaining="{{ $remainingCount }}"
                  class="space-y-4"
                  x-data="{
                      maxStock: {{ $maxOrderStock }},
                      unitPrice: {{ $unitPrice }},
                      unitWeight: {{ $netWeight ?? 0 }},
                      clampMsg: '',
                      init() {
                          const syncRemaining = () => {
                              const next = Math.max(1, Number(this.$el.dataset.remaining || 1));
                              this.maxStock = next;
                              if (Number($wire.quantity || 1) > next) {
                                  $wire.quantity = next;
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
                      get qty() { return Math.max(1, Number($wire.quantity || 1)); },
                      setQty(n, el = null) {
                          const raw = Math.floor(Number(n) || 1);
                          const clamped = Math.min(this.maxStock, Math.max(1, raw));
                          this.clampMsg = raw > this.maxStock
                              ? 'Adjusted to ' + this.maxStock + ' (maximum addable).'
                              : '';
                          if (el) el.value = clamped;
                          $wire.quantity = clamped;
                      },
                      money(n) { return n.toLocaleString('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
                      weight(n) { return n.toLocaleString('en-MY', { maximumFractionDigits: 3 }); }
                  }">
                @if ($inStock && ! $isMaxInCart)
                    <div class="space-y-2">
                        <label for="detail-qty" class="block text-sm font-medium text-ink">Quantity</label>
                        <div class="flex flex-wrap items-center gap-2">
                            <div class="inline-flex items-center border border-control rounded-lg bg-canvas">
                                <button type="button"
                                        aria-label="Decrease quantity"
                                        @click="setQty(qty - 1)"
                                        :disabled="qty <= 1"
                                        class="w-11 h-11 flex items-center justify-center rounded-l-lg text-ink hover:bg-surface-soft disabled:opacity-40 disabled:cursor-not-allowed transition-colors">
                                    &minus;
                                </button>
                                <input id="detail-qty" type="number" min="1" max="{{ $maxOrderStock }}" wire:model="quantity"
                                       :max="maxStock"
                                       @change="setQty($event.target.value, $event.target)"
                                       @error('quantity') aria-invalid="true" aria-describedby="detail-qty-error" @enderror
                                       class="no-spinner w-14 h-11 px-1 text-center border-x border-hairline bg-canvas text-sm font-semibold text-ink tabular-nums focus:outline-none focus-visible:ring-2 focus-visible:ring-ink">
                                <button type="button"
                                        aria-label="Increase quantity"
                                        @click="setQty(qty + 1)"
                                        :disabled="qty >= maxStock"
                                        class="w-11 h-11 flex items-center justify-center rounded-r-lg text-ink hover:bg-surface-soft disabled:opacity-40 disabled:cursor-not-allowed transition-colors">
                                    +
                                </button>
                            </div>
                            @foreach ([5, 10] as $step)
                                @if ($remainingCount > $step)
                                    <button type="button" aria-label="Add {{ $step }} to quantity" @click="setQty(qty + {{ $step }})" :disabled="qty >= maxStock" class="min-w-[44px] h-11 px-2.5 rounded-lg border border-hairline hover:border-ink text-sm font-semibold text-ink tabular-nums disabled:opacity-40 disabled:cursor-not-allowed">+{{ $step }}</button>
                                @endif
                            @endforeach
                        </div>
                        <p x-show="clampMsg" x-cloak x-text="clampMsg" role="status" class="text-xs font-medium text-amber-700 dark:text-amber-400"></p>
                    </div>

                    <div class="pt-3 border-t border-hairline-soft flex items-baseline justify-between gap-4 text-sm">
                        <span class="text-muted">Total @if ($netWeight) <span class="tabular-nums">(<span x-text="weight(qty * unitWeight)">{{ $netWeight }}</span> kg)</span> @endif</span>
                        <span class="text-base font-bold text-ink tabular-nums whitespace-nowrap">RM <span x-text="money(qty * unitPrice)">{{ number_format($unitPrice, 2) }}</span></span>
                    </div>
                @endif

                @if ($stockNotice)
                    <p role="status" class="text-xs font-medium text-amber-700 dark:text-amber-400">{{ $stockNotice }}</p>
                @endif
                @error('quantity') <p id="detail-qty-error" role="alert" class="text-sm font-medium text-error">{{ $message }}</p> @enderror

                @if (! $inStock || $isMaxInCart)
                    <button wire:key="detail-btn-max"
                            type="button"
                            disabled
                            class="w-full h-12 rounded-lg text-sm font-semibold bg-surface-strong text-muted cursor-not-allowed">
                        {{ ! $inStock ? 'Out of Stock' : 'Max in cart' }}
                    </button>
                @else
                    <div wire:key="detail-btn-add" data-magnetic wire:ignore.self>
                        <button type="submit"
                                wire:loading.attr="disabled"
                                wire:target="addToCart"
                                class="w-full h-12 rounded-lg text-sm font-semibold motion-safe:transition duration-150 bg-primary hover:bg-primary-active text-on-primary active:scale-[0.98]">
                            <span wire:loading.remove wire:target="addToCart">Add to Cart</span>
                            <span wire:loading wire:target="addToCart">Adding...</span>
                        </button>
                    </div>
                @endif
            </form>

            <dl class="pt-4 border-t border-hairline-soft space-y-2 text-sm">
                <div class="flex items-baseline gap-4">
                    <dt class="w-20 flex-shrink-0 text-muted">Delivery</dt>
                    <dd class="text-body text-pretty">{{ $deliveryNote }}</dd>
                </div>
                <div class="flex items-baseline gap-4">
                    <dt class="w-20 flex-shrink-0 text-muted">Payment</dt>
                    <dd class="text-body text-pretty">Card, Apple Pay, GrabPay, or cash on delivery</dd>
                </div>
            </dl>
        </aside>

        <div class="lg:col-span-7 space-y-3">
            <h2 class="text-base font-semibold text-ink">Product details</h2>
            <dl class="border-y border-hairline divide-y divide-hairline text-sm">
                <div class="py-3 flex items-baseline justify-between gap-6">
                    <dt class="text-muted">SKU</dt>
                    <dd class="font-medium text-ink text-right tabular-nums">{{ $product->sku }}</dd>
                </div>
                <div class="py-3 flex items-baseline justify-between gap-6">
                    <dt class="text-muted">Sold by</dt>
                    <dd class="font-medium text-ink text-right">{{ $product->unit_of_measure }}</dd>
                </div>
                <div class="py-3 flex items-baseline justify-between gap-6">
                    <dt class="text-muted">Net weight</dt>
                    <dd class="text-right tabular-nums {{ $netWeight ? 'font-medium text-ink' : 'text-muted' }}">{{ $netWeight ? \App\Models\Product::formatWeight($netWeight) : 'Not listed' }}</dd>
                </div>
                @if ($product->storage_type)
                    <div class="py-3 flex items-baseline justify-between gap-6">
                        <dt class="text-muted">Storage</dt>
                        <dd class="font-medium text-ink text-right">{{ \App\Models\Product::STORAGE_TYPES[$product->storage_type] ?? $product->storage_type }}</dd>
                    </div>
                @endif
                <div class="py-3 flex items-baseline justify-between gap-6">
                    <dt class="text-muted">Ships from</dt>
                    <dd class="font-medium text-ink text-right">{{ $product->operatingUnit?->name ?? 'SKFPSB Warehouse' }}</dd>
                </div>
            </dl>
            <x-support-contact class="text-sm text-muted" lead="Questions about this product?" />
        </div>
    </div>
</section>
