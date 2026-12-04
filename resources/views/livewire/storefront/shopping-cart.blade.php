<section x-data="{ inlineCtaVisible: true }" class="max-w-[1140px] mx-auto px-4 sm:px-6 lg:px-8 pt-10 sm:pt-14 pb-24 lg:pb-14 space-y-6">
    <h1 class="text-[28px] font-bold tracking-tight text-ink">Shopping Cart</h1>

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

    @if ($items->isEmpty())
        <div class="bg-surface-card border border-hairline rounded-card p-10 text-center space-y-4">
            <p class="text-base font-semibold text-ink">Your cart is empty</p>
            <p class="text-sm text-muted">Browse our commercial catalog for animal feed, fertilizers, palm products, and processed beef.</p>
            <a href="{{ route('catalog.index') }}" class="inline-flex items-center h-11 px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold motion-safe:transition duration-150 active:scale-[0.98]">
                Browse Catalog
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <div class="lg:col-span-8 bg-surface-card border border-hairline rounded-card divide-y divide-hairline-soft">
                @foreach ($items as $item)
                    @php
                        $rowMax = max(1, (int) floor($item->product->available_stock));
                        $rowUnit = trim((string) $item->product->unit_of_measure);
                        $rowUnitPlural = strtolower($rowUnit) === 'kg' ? 'kg' : ($rowUnit !== '' ? \Illuminate\Support\Str::plural($rowUnit, $rowMax) : 'units');
                    @endphp
                    <div wire:key="cart-item-{{ $item->id }}"
                         x-data="{
                             maxStock: {{ $rowMax }},
                             clampMsg: '',
                             handleQtyChange(el) {
                                 const raw = Math.floor(Number(el.value || 0));
                                 if (raw > this.maxStock) {
                                     el.value = this.maxStock;
                                     this.clampMsg = 'Adjusted to ' + this.maxStock + ' {{ $rowUnitPlural }} (maximum stock available).';
                                 } else {
                                     this.clampMsg = '';
                                 }
                                 $wire.updateQuantity({{ $item->id }}, raw);
                             }
                         }"
                         @sync-cart-qty.window="if ($event.detail?.id === {{ $item->id }} && $refs.qtyInput) { $refs.qtyInput.value = $event.detail.qty; }"
                         class="p-5 space-y-2">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="space-y-1">
                                <a href="{{ route('catalog.show', $item->product->slug) }}" class="text-base font-semibold text-ink hover:text-primary dark:hover:text-emerald-400 transition-colors">
                                    {{ $item->product->name }}
                                </a>
                                <p class="text-xs text-muted">{{ $item->product->category->name }} &middot; <span class="whitespace-nowrap">RM {{ number_format((float) $item->product->price, 2) }}</span> per {{ $item->product->pack_label }}</p>
                            </div>

                            <div class="flex items-center justify-between sm:justify-end gap-4">
                                <div class="inline-flex items-center border border-control rounded-lg bg-canvas">
                                    <button type="button"
                                            wire:click="decrement({{ $item->id }})"
                                            wire:loading.attr="disabled"
                                            @disabled($item->quantity <= 1)
                                            class="w-11 h-11 text-sm font-semibold text-ink hover:bg-surface-soft rounded-l-lg disabled:opacity-40 disabled:cursor-not-allowed"
                                            aria-label="Decrease quantity for {{ $item->product->name }}">&minus;</button>
                                    <input x-ref="qtyInput"
                                           type="number"
                                           min="1"
                                           max="{{ $rowMax }}"
                                           value="{{ $item->quantity }}"
                                           @change="handleQtyChange($event.target)"
                                           aria-label="Quantity for {{ $item->product->name }}"
                                           class="no-spinner w-12 h-11 text-center text-sm font-semibold text-ink bg-transparent border-x border-hairline tabular-nums focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink">
                                    <button type="button"
                                            wire:click="increment({{ $item->id }})"
                                            wire:loading.attr="disabled"
                                            @disabled($item->quantity >= (int) $item->product->available_stock)
                                            class="w-11 h-11 text-sm font-semibold text-ink hover:bg-surface-soft rounded-r-lg disabled:opacity-40 disabled:cursor-not-allowed"
                                            aria-label="Increase quantity for {{ $item->product->name }}">+</button>
                                </div>

                                <p class="w-24 text-right text-sm font-bold text-ink tabular-nums whitespace-nowrap">
                                    RM {{ number_format((float) $item->product->price * $item->quantity, 2) }}
                                </p>

                                <button type="button"
                                        wire:click="removeItem({{ $item->id }})"
                                        wire:confirm="Remove {{ $item->product->name }} from your cart?"
                                        wire:loading.attr="disabled"
                                        wire:target="removeItem({{ $item->id }})"
                                        class="min-h-[44px] px-2 inline-flex items-center text-xs font-semibold text-error hover:underline disabled:opacity-50">
                                    <span wire:loading.remove wire:target="removeItem({{ $item->id }})">Remove<span class="sr-only"> {{ $item->product->name }}</span></span>
                                    <span wire:loading wire:target="removeItem({{ $item->id }})">Removing...</span>
                                </button>
                            </div>
                        </div>

                        @if (!empty($stockNotices[$item->id]))
                            <p role="status" class="text-xs font-medium text-amber-700 dark:text-amber-400">
                                {{ $stockNotices[$item->id] }}
                            </p>
                        @else
                            <p x-show="clampMsg" x-cloak x-text="clampMsg" role="status" class="text-xs font-medium text-amber-700 dark:text-amber-400"></p>
                        @endif
                    </div>
                @endforeach
            </div>

            <!-- Sticky Order Summary & Coupon -->
            <aside class="lg:col-span-4 bg-surface-card border border-hairline rounded-card p-6 space-y-5 lg:sticky lg:top-28 shadow-[rgba(0,0,0,0.02)_0_0_0_1px,rgba(0,0,0,0.04)_0_2px_6px_0,rgba(0,0,0,0.1)_0_4px_8px_0]">
                <h2 class="text-base font-semibold text-ink">Order Summary</h2>

                <form wire:submit="applyCoupon" class="space-y-2">
                    <label for="coupon-code" class="block text-xs font-semibold text-ink">Promotional Coupon</label>
                    <div class="flex gap-2">
                        <input id="coupon-code" type="text" wire:model="couponCode" placeholder="Enter code" autocomplete="off"
                               class="flex-1 min-w-0 placeholder:normal-case h-11 px-3 rounded-lg border border-hairline bg-canvas text-sm uppercase text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                        <button type="submit" wire:loading.attr="disabled" wire:target="applyCoupon"
                                class="h-11 px-4 rounded-lg border border-ink text-xs font-semibold text-ink hover:bg-surface-soft disabled:opacity-60">
                            <span wire:loading.remove wire:target="applyCoupon">Apply</span>
                            <span wire:loading wire:target="applyCoupon">Applying...</span>
                        </button>
                    </div>
                    @if ($couponError)
                        <p role="alert" class="text-xs font-medium text-error">{{ $couponError }}</p>
                    @endif
                    @if ($couponSuccess)
                        <p role="status" class="text-xs font-medium text-primary dark:text-emerald-400">{{ $couponSuccess }}</p>
                    @endif
                    @if ($appliedCoupon)
                        <button type="button" wire:click="removeCoupon" class="min-h-[44px] sm:min-h-0 text-xs text-muted underline">Remove {{ $appliedCoupon->code }}</button>
                    @endif
                </form>

                <dl class="space-y-2 pt-3 border-t border-hairline-soft text-sm">
                    <div class="flex justify-between">
                        <dt class="text-muted">Subtotal</dt>
                        <dd class="font-medium text-ink tabular-nums whitespace-nowrap">RM {{ number_format($subtotal, 2) }}</dd>
                    </div>
                    @if ($discount > 0)
                        <div class="flex justify-between text-primary dark:text-emerald-400">
                            <dt>Discount ({{ $appliedCoupon?->code }})</dt>
                            <dd class="font-semibold tabular-nums whitespace-nowrap">- RM {{ number_format($discount, 2) }}</dd>
                        </div>
                    @endif
                    @if ($totalWeight)
                        <div class="flex justify-between gap-6">
                            <dt class="text-muted">Weight</dt>
                            <dd class="text-ink text-right tabular-nums whitespace-nowrap">{{ $totalWeight }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between pt-2 border-t border-hairline-soft text-base font-bold text-ink">
                        <dt>Total</dt>
                        <dd class="tabular-nums whitespace-nowrap">RM {{ number_format($total, 2) }}</dd>
                    </div>
                </dl>

                <p class="pt-2 border-t border-hairline-soft text-xs text-muted text-pretty">
                    <strong class="font-medium text-ink">Delivery:</strong> {{ $deliveryNote }}
                </p>

                @guest
                    <p class="pt-3 border-t border-hairline-soft text-xs text-body text-pretty">
                        <a href="{{ route('login', ['intended' => 'checkout']) }}" class="font-semibold text-primary dark:text-emerald-400 underline underline-offset-4">Log in</a>
                        or
                        <a href="{{ route('register', ['intended' => 'checkout']) }}" class="font-semibold text-primary dark:text-emerald-400 underline underline-offset-4">register</a>
                        to complete checkout. Your cart items will be saved.
                    </p>
                @endguest

                <div data-magnetic wire:ignore.self x-intersect:enter="inlineCtaVisible = true" x-intersect:leave="inlineCtaVisible = false">
                    <a href="{{ route('checkout.index') }}"
                       class="w-full h-12 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold flex items-center justify-center motion-safe:transition duration-150 active:scale-[0.98]">
                        Proceed to Checkout
                    </a>
                </div>
                <p class="text-xs text-muted text-center">
                    Online payments (Card, Apple Pay, or GrabPay) reserve stock for {{ $reserveMinutes }} {{ \Illuminate\Support\Str::plural('minute', $reserveMinutes) }}. Cash on Delivery (COD) confirms immediately.
                </p>
                <a href="{{ route('catalog.index') }}" class="min-h-[44px] sm:min-h-0 flex items-center justify-center text-xs font-semibold text-ink underline underline-offset-4 hover:text-primary dark:hover:text-emerald-400">
                    Continue Shopping
                </a>
                <x-support-contact class="text-xs text-muted text-center" lead="Questions about your order?" />
            </aside>
        </div>

        <!-- Sticky Mobile Bottom Checkout Bar (shown only when inline CTA scrolls out of view) -->
        <div x-show="!inlineCtaVisible"
             x-cloak
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-2"
             class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-canvas border-t border-hairline px-4 py-3 flex items-center justify-between gap-4 shadow-[0_-4px_12px_rgba(0,0,0,0.06)]">
            <div>
                <p class="text-[11px] text-muted">Total</p>
                <p class="text-base font-bold text-ink tabular-nums whitespace-nowrap">RM {{ number_format($total, 2) }}</p>
            </div>
            <a href="{{ route('checkout.index') }}"
               class="h-11 px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold inline-flex items-center justify-center transition-colors">
                Proceed to Checkout
            </a>
        </div>
    @endif
</section>
