<section class="max-w-[1140px] mx-auto px-4 sm:px-6 lg:px-8 pt-10 sm:pt-14 pb-24 lg:pb-14 space-y-6">
    <h1 class="text-[28px] font-bold tracking-tight text-ink dark:text-slate-100">Shopping Cart</h1>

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
        <div class="bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] p-10 text-center space-y-4">
            <p class="text-base font-semibold text-ink dark:text-slate-100">Your cart is empty</p>
            <p class="text-sm text-muted dark:text-slate-400">Browse our commercial catalog for animal feed, fertilizers, palm products, and processed beef.</p>
            <a href="{{ route('catalog.index') }}" class="inline-flex items-center h-11 px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold motion-safe:transition-all duration-150 active:scale-[0.98]">
                Browse Catalog
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <div x-auto-animate class="lg:col-span-8 bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] divide-y divide-hairline-soft dark:divide-slate-700">
                @foreach ($items as $item)
                    <div wire:key="cart-item-{{ $item->id }}" class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <a href="{{ route('catalog.show', $item->product->slug) }}" class="text-base font-semibold text-ink dark:text-slate-100 hover:text-primary transition-colors">
                                {{ $item->product->name }}
                            </a>
                            <p class="text-xs text-muted dark:text-slate-400">{{ $item->product->category->name }} &middot; RM {{ number_format((float) $item->product->price, 2) }} / {{ $item->product->unit_of_measure }}</p>
                        </div>

                        <div class="flex items-center justify-between sm:justify-end gap-4">
                            <div class="inline-flex items-center border border-hairline dark:border-slate-600 rounded-lg bg-canvas dark:bg-slate-900">
                                <button type="button"
                                        wire:click="decrement({{ $item->id }})"
                                        wire:loading.attr="disabled"
                                        @disabled($item->quantity <= 1)
                                        class="w-10 h-10 text-sm font-semibold text-ink dark:text-slate-100 hover:bg-surface-soft dark:hover:bg-slate-700 rounded-l-lg disabled:opacity-40 disabled:cursor-not-allowed"
                                        aria-label="Decrease quantity">-</button>
                                <input type="number"
                                       min="1"
                                       max="{{ max(1, (int) $item->product->available_stock) }}"
                                       value="{{ $item->quantity }}"
                                       wire:change="updateQuantity({{ $item->id }}, $event.target.value)"
                                       aria-label="Quantity for {{ $item->product->name }}"
                                       class="w-12 h-10 text-center text-sm font-semibold text-ink dark:text-slate-100 bg-transparent border-x border-hairline dark:border-slate-600 tabular-nums focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink dark:focus-visible:ring-slate-300">
                                <button type="button"
                                        wire:click="increment({{ $item->id }})"
                                        wire:loading.attr="disabled"
                                        @disabled($item->quantity >= (int) $item->product->available_stock)
                                        class="w-10 h-10 text-sm font-semibold text-ink dark:text-slate-100 hover:bg-surface-soft dark:hover:bg-slate-700 rounded-r-lg disabled:opacity-40 disabled:cursor-not-allowed"
                                        aria-label="Increase quantity">+</button>
                            </div>

                            <p class="w-24 text-right text-sm font-bold text-ink dark:text-slate-100 tabular-nums">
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
            <aside class="lg:col-span-4 bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] p-6 space-y-5 lg:sticky lg:top-28 shadow-[rgba(0,0,0,0.02)_0_0_0_1px,rgba(0,0,0,0.04)_0_2px_6px_0,rgba(0,0,0,0.1)_0_4px_8px_0]">
                <h2 class="text-base font-semibold text-ink dark:text-slate-100">Order Summary</h2>

                <form wire:submit="applyCoupon" class="space-y-2">
                    <label for="coupon-code" class="block text-xs font-semibold text-ink dark:text-slate-200">Promotional Coupon</label>
                    <div class="flex gap-2">
                        <input id="coupon-code" type="text" wire:model="couponCode" placeholder="SAWIT10"
                               class="flex-1 h-11 px-3 rounded-lg border border-hairline dark:border-slate-700 bg-canvas dark:bg-slate-900 text-sm uppercase text-ink dark:text-slate-100 focus:border-ink dark:focus:border-slate-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink dark:focus-visible:ring-slate-300">
                        <button type="submit" class="h-11 px-4 rounded-lg border border-ink dark:border-slate-400 text-xs font-semibold text-ink dark:text-slate-100 hover:bg-surface-soft dark:hover:bg-slate-700">
                            Apply
                        </button>
                    </div>
                    @if ($couponError)
                        <p class="text-xs font-medium text-error">{{ $couponError }}</p>
                    @endif
                    @if ($couponSuccess)
                        <p class="text-xs font-medium text-ink dark:text-slate-200">{{ $couponSuccess }}</p>
                    @endif
                    @if ($appliedCoupon)
                        <button type="button" wire:click="removeCoupon" class="text-xs text-muted dark:text-slate-400 underline">Remove {{ $appliedCoupon->code }}</button>
                    @endif
                </form>

                <dl class="space-y-2 pt-3 border-t border-hairline-soft dark:border-slate-700 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-muted dark:text-slate-400">Subtotal</dt>
                        <dd class="font-medium text-ink dark:text-slate-100 tabular-nums">RM {{ number_format($subtotal, 2) }}</dd>
                    </div>
                    @if ($discount > 0)
                        <div class="flex justify-between text-primary dark:text-emerald-400">
                            <dt>Discount ({{ $appliedCoupon?->code }})</dt>
                            <dd class="font-semibold tabular-nums">- RM {{ number_format($discount, 2) }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between pt-2 border-t border-hairline-soft dark:border-slate-700 text-base font-bold text-ink dark:text-slate-100">
                        <dt>Total</dt>
                        <dd class="tabular-nums">RM {{ number_format($total, 2) }}</dd>
                    </div>
                </dl>

                @guest
                    <p class="px-3 py-2 rounded-lg bg-surface-soft dark:bg-slate-900 border border-hairline dark:border-slate-700 text-xs text-body dark:text-slate-300 text-pretty">
                        Log in or register to complete checkout. Your cart items will be preserved.
                    </p>
                @endguest

                <a href="{{ route('checkout.index') }}"
                   class="w-full h-12 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold flex items-center justify-center motion-safe:transition-all duration-150 active:scale-[0.98]">
                    Proceed to Checkout
                </a>
                <p class="text-xs text-muted dark:text-slate-400 text-center">Stock is held for 5 minutes once you proceed to Stripe checkout.</p>
                <a href="{{ route('catalog.index') }}" class="block text-center text-xs font-semibold text-ink dark:text-slate-200 underline underline-offset-4 hover:text-primary dark:hover:text-emerald-400">
                    Continue Shopping
                </a>
            </aside>
        </div>

        <!-- Sticky Mobile Bottom Checkout Bar -->
        <div class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-canvas dark:bg-slate-900 border-t border-hairline dark:border-slate-800 px-4 py-3 flex items-center justify-between gap-4 shadow-[0_-4px_12px_rgba(0,0,0,0.06)]">
            <div>
                <p class="text-[11px] text-muted dark:text-slate-400">Total</p>
                <p class="text-base font-bold text-ink dark:text-slate-100 tabular-nums">RM {{ number_format($total, 2) }}</p>
            </div>
            <a href="{{ route('checkout.index') }}"
               class="h-11 px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold inline-flex items-center justify-center transition-colors">
                Proceed to Checkout
            </a>
        </div>
    @endif
</section>
