<section class="max-w-[1140px] mx-auto px-4 sm:px-6 lg:px-8 pt-10 sm:pt-14 pb-24 lg:pb-14 space-y-6">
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
        <div class="bg-surface-card border border-hairline rounded-[14px] p-10 text-center space-y-4">
            <p class="text-base font-semibold text-ink">Your cart is empty</p>
            <p class="text-sm text-muted">Browse our commercial catalog for animal feed, fertilizers, palm products, and processed beef.</p>
            <a href="{{ route('catalog.index') }}" class="inline-flex items-center h-11 px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold motion-safe:transition-all duration-150 active:scale-[0.98]">
                Browse Catalog
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <div x-auto-animate class="lg:col-span-8 bg-surface-card border border-hairline rounded-[14px] divide-y divide-hairline-soft">
                @foreach ($items as $item)
                    <div wire:key="cart-item-{{ $item->id }}" class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <a href="{{ route('catalog.show', $item->product->slug) }}" class="text-base font-semibold text-ink hover:text-primary dark:hover:text-emerald-400 transition-colors">
                                {{ $item->product->name }}
                            </a>
                            <p class="text-xs text-muted">{{ $item->product->category->name }} &middot; RM {{ number_format((float) $item->product->price, 2) }} / {{ $item->product->unit_of_measure }}</p>
                        </div>

                        <div class="flex items-center justify-between sm:justify-end gap-4">
                            <div class="inline-flex items-center border border-hairline rounded-lg bg-canvas">
                                <button type="button"
                                        wire:click="decrement({{ $item->id }})"
                                        wire:loading.attr="disabled"
                                        @disabled($item->quantity <= 1)
                                        class="w-10 h-10 text-sm font-semibold text-ink hover:bg-surface-soft rounded-l-lg disabled:opacity-40 disabled:cursor-not-allowed"
                                        aria-label="Decrease quantity">-</button>
                                <input type="number"
                                       min="1"
                                       max="{{ max(1, (int) $item->product->available_stock) }}"
                                       value="{{ $item->quantity }}"
                                       wire:change="updateQuantity({{ $item->id }}, $event.target.value)"
                                       aria-label="Quantity for {{ $item->product->name }}"
                                       class="w-12 h-10 text-center text-sm font-semibold text-ink bg-transparent border-x border-hairline tabular-nums focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink">
                                <button type="button"
                                        wire:click="increment({{ $item->id }})"
                                        wire:loading.attr="disabled"
                                        @disabled($item->quantity >= (int) $item->product->available_stock)
                                        class="w-10 h-10 text-sm font-semibold text-ink hover:bg-surface-soft rounded-r-lg disabled:opacity-40 disabled:cursor-not-allowed"
                                        aria-label="Increase quantity">+</button>
                            </div>

                            <p class="w-24 text-right text-sm font-bold text-ink tabular-nums">
                                RM {{ number_format((float) $item->product->price * $item->quantity, 2) }}
                            </p>

                            <button type="button"
                                    wire:click="removeItem({{ $item->id }})"
                                    wire:loading.attr="disabled"
                                    wire:target="removeItem({{ $item->id }})"
                                    class="min-h-[44px] px-2 inline-flex items-center text-xs font-semibold text-error hover:underline disabled:opacity-50">
                                <span wire:loading.remove wire:target="removeItem({{ $item->id }})">Remove</span>
                                <span wire:loading wire:target="removeItem({{ $item->id }})">Removing...</span>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Sticky Order Summary & Coupon -->
            <aside class="lg:col-span-4 bg-surface-card border border-hairline rounded-[14px] p-6 space-y-5 lg:sticky lg:top-28 shadow-[rgba(0,0,0,0.02)_0_0_0_1px,rgba(0,0,0,0.04)_0_2px_6px_0,rgba(0,0,0,0.1)_0_4px_8px_0]">
                <h2 class="text-base font-semibold text-ink">Order Summary</h2>

                <form wire:submit="applyCoupon" class="space-y-2">
                    <label for="coupon-code" class="block text-xs font-semibold text-ink">Promotional Coupon</label>
                    <div class="flex gap-2">
                        <input id="coupon-code" type="text" wire:model="couponCode" placeholder="SAWIT10"
                               class="flex-1 h-11 px-3 rounded-lg border border-hairline bg-canvas text-sm uppercase text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                        <button type="submit" wire:loading.attr="disabled" wire:target="applyCoupon"
                                class="h-11 px-4 rounded-lg border border-ink text-xs font-semibold text-ink hover:bg-surface-soft disabled:opacity-60">
                            <span wire:loading.remove wire:target="applyCoupon">Apply</span>
                            <span wire:loading wire:target="applyCoupon">Applying...</span>
                        </button>
                    </div>
                    @if ($couponError)
                        <p class="text-xs font-medium text-error">{{ $couponError }}</p>
                    @endif
                    @if ($couponSuccess)
                        <p class="text-xs font-medium text-ink">{{ $couponSuccess }}</p>
                    @endif
                    @if ($appliedCoupon)
                        <button type="button" wire:click="removeCoupon" class="text-xs text-muted underline">Remove {{ $appliedCoupon->code }}</button>
                    @endif
                </form>

                <dl class="space-y-2 pt-3 border-t border-hairline-soft text-sm">
                    <div class="flex justify-between">
                        <dt class="text-muted">Subtotal</dt>
                        <dd class="font-medium text-ink tabular-nums">RM {{ number_format($subtotal, 2) }}</dd>
                    </div>
                    @if ($discount > 0)
                        <div class="flex justify-between text-primary dark:text-emerald-400">
                            <dt>Discount ({{ $appliedCoupon?->code }})</dt>
                            <dd class="font-semibold tabular-nums">- RM {{ number_format($discount, 2) }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between pt-2 border-t border-hairline-soft text-base font-bold text-ink">
                        <dt>Total</dt>
                        <dd class="tabular-nums">RM {{ number_format($total, 2) }}</dd>
                    </div>
                </dl>

                @guest
                    <p class="px-3 py-2 rounded-lg bg-surface-soft border border-hairline text-xs text-body text-pretty">
                        Log in or register to complete checkout. Your cart items will be preserved.
                    </p>
                @endguest

                <a href="{{ route('checkout.index') }}"
                   class="w-full h-12 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold flex items-center justify-center motion-safe:transition-all duration-150 active:scale-[0.98]">
                    Proceed to Checkout
                </a>
                <p class="text-xs text-muted text-center">Stock is held for {{ $reserveMinutes }} {{ \Illuminate\Support\Str::plural('minute', $reserveMinutes) }} once you proceed to Stripe checkout.</p>
                <a href="{{ route('catalog.index') }}" class="block text-center text-xs font-semibold text-ink underline underline-offset-4 hover:text-primary dark:hover:text-emerald-400">
                    Continue Shopping
                </a>
            </aside>
        </div>

        <!-- Sticky Mobile Bottom Checkout Bar -->
        <div class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-canvas border-t border-hairline px-4 py-3 flex items-center justify-between gap-4 shadow-[0_-4px_12px_rgba(0,0,0,0.06)]">
            <div>
                <p class="text-[11px] text-muted">Total</p>
                <p class="text-base font-bold text-ink tabular-nums">RM {{ number_format($total, 2) }}</p>
            </div>
            <a href="{{ route('checkout.index') }}"
               class="h-11 px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold inline-flex items-center justify-center transition-colors">
                Proceed to Checkout
            </a>
        </div>
    @endif
</section>
