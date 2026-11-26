<section class="max-w-[1140px] mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12 space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-[28px] font-bold tracking-tight text-ink dark:text-slate-100">Checkout</h1>
        <a href="{{ route('cart.index') }}" class="text-sm font-medium text-muted dark:text-slate-400 hover:text-ink dark:hover:text-slate-100 underline">Back to Cart</a>
    </div>

    @if (session('error'))
        <div role="alert" class="px-4 py-3 rounded-lg bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800/60 text-sm font-medium text-error">
            {{ session('error') }}
        </div>
    @endif

    @if ($items->isEmpty())
        <div class="bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] p-10 text-center space-y-3">
            <p class="text-base font-semibold text-ink dark:text-slate-100">Your cart is empty</p>
            <a href="{{ route('catalog.index') }}" class="inline-flex px-5 py-2.5 rounded-lg bg-primary text-on-primary text-sm font-semibold">Browse Catalog</a>
        </div>
    @else
        <form wire:submit="placeOrder" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <div class="lg:col-span-7 space-y-6">
                <!-- Shipping Address -->
                <section class="bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] p-6 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-semibold text-ink dark:text-slate-100">1. Delivery Address</h2>
                        <div class="flex items-center gap-3">
                            @if ($addresses->isNotEmpty())
                                <button type="button" wire:click="$toggle('showInlineAddressForm')" class="text-xs font-semibold text-primary dark:text-emerald-400 underline">
                                    {{ $showInlineAddressForm ? 'Use Saved Address' : '+ Add New Address' }}
                                </button>
                            @endif
                            <a href="{{ route('addresses.index') }}" class="text-xs font-semibold text-muted dark:text-slate-400 hover:text-ink dark:hover:text-slate-200 underline">Manage</a>
                        </div>
                    </div>

                    @if ($addresses->isNotEmpty() && !$showInlineAddressForm)
                        @foreach ($addresses as $addr)
                            <label class="flex items-start gap-3 p-4 rounded-lg border cursor-pointer transition-colors {{ $selectedAddressId === $addr->id ? 'border-ink dark:border-slate-300 bg-surface-soft dark:bg-slate-900' : 'border-hairline dark:border-slate-700' }}">
                                <input type="radio" wire:model="selectedAddressId" value="{{ $addr->id }}" class="mt-1 text-primary">
                                <div class="text-sm">
                                    <p class="font-semibold text-ink dark:text-slate-100">{{ $addr->recipient_name }} &middot; {{ $addr->phone }}</p>
                                    <p class="text-xs text-body dark:text-slate-300 mt-0.5">
                                        {{ $addr->address_line_1 }}@if($addr->address_line_2), {{ $addr->address_line_2 }}@endif,
                                        {{ $addr->postal_code }} {{ $addr->city }}, {{ $addr->state }}
                                    </p>
                                </div>
                            </label>
                        @endforeach
                    @else
                        <div class="p-4 rounded-lg bg-surface-soft dark:bg-slate-900 border border-hairline dark:border-slate-700 space-y-3">
                            <p class="text-xs text-muted dark:text-slate-400">Enter your Sabah delivery address below. It will be saved to your account automatically.</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="addr-name" class="block text-xs font-semibold text-ink dark:text-slate-200 mb-1">Recipient Name</label>
                                    <input id="addr-name" type="text" autocomplete="name" wire:model="recipient_name" class="w-full h-10 px-3 rounded-lg border border-hairline dark:border-slate-700 bg-canvas dark:bg-slate-800 text-sm text-ink dark:text-slate-100">
                                    @error('recipient_name') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="addr-phone" class="block text-xs font-semibold text-ink dark:text-slate-200 mb-1">Phone Number</label>
                                    <input id="addr-phone" type="text" autocomplete="tel" wire:model="phone" placeholder="+60 12-345 6789" class="w-full h-10 px-3 rounded-lg border border-hairline dark:border-slate-700 bg-canvas dark:bg-slate-800 text-sm text-ink dark:text-slate-100">
                                    @error('phone') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                                </div>
                            </div>
                            <div>
                                <label for="addr-line1" class="block text-xs font-semibold text-ink dark:text-slate-200 mb-1">Address Line 1</label>
                                <input id="addr-line1" type="text" autocomplete="address-line1" wire:model="address_line_1" placeholder="Street, estate, or lot number" class="w-full h-10 px-3 rounded-lg border border-hairline dark:border-slate-700 bg-canvas dark:bg-slate-800 text-sm text-ink dark:text-slate-100">
                                @error('address_line_1') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="addr-line2" class="block text-xs font-semibold text-ink dark:text-slate-200 mb-1">Address Line 2 (Optional)</label>
                                <input id="addr-line2" type="text" autocomplete="address-line2" wire:model="address_line_2" placeholder="Unit, building, or landmark" class="w-full h-10 px-3 rounded-lg border border-hairline dark:border-slate-700 bg-canvas dark:bg-slate-800 text-sm text-ink dark:text-slate-100">
                                @error('address_line_2') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label for="addr-postcode" class="block text-xs font-semibold text-ink dark:text-slate-200 mb-1">Postal Code</label>
                                    <input id="addr-postcode" type="text" autocomplete="postal-code" wire:model="postal_code" placeholder="91000" class="w-full h-10 px-3 rounded-lg border border-hairline dark:border-slate-700 bg-canvas dark:bg-slate-800 text-sm text-ink dark:text-slate-100 tabular-nums">
                                    @error('postal_code') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="addr-city" class="block text-xs font-semibold text-ink dark:text-slate-200 mb-1">City</label>
                                    <input id="addr-city" type="text" autocomplete="address-level2" wire:model="city" class="w-full h-10 px-3 rounded-lg border border-hairline dark:border-slate-700 bg-canvas dark:bg-slate-800 text-sm text-ink dark:text-slate-100">
                                    @error('city') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="addr-state" class="block text-xs font-semibold text-ink dark:text-slate-200 mb-1">State</label>
                                    <input id="addr-state" type="text" autocomplete="address-level1" wire:model="state" class="w-full h-10 px-3 rounded-lg border border-hairline dark:border-slate-700 bg-canvas dark:bg-slate-800 text-sm text-ink dark:text-slate-100">
                                    @error('state') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                                </div>
                            </div>
                            @if ($addresses->isNotEmpty())
                                <div class="flex justify-end">
                                    <button type="button" wire:click="saveInlineAddress" wire:loading.attr="disabled" class="h-9 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-xs font-semibold">
                                        Save Address
                                    </button>
                                </div>
                            @endif
                        </div>
                    @endif
                    @error('selectedAddressId') <p class="text-xs text-error">{{ $message }}</p> @enderror
                </section>

                <!-- Payment Method -->
                <section class="bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] p-6 space-y-4">
                    <h2 class="text-base font-semibold text-ink dark:text-slate-100">2. Payment Method</h2>

                    <label class="flex items-start gap-3 p-4 rounded-lg border cursor-pointer {{ $payment_method === 'stripe' ? 'border-ink dark:border-slate-300 bg-surface-soft dark:bg-slate-900' : 'border-hairline dark:border-slate-700' }}">
                        <input type="radio" wire:model.live="payment_method" value="stripe" class="mt-1 text-primary">
                        <div>
                            <p class="text-sm font-semibold text-ink dark:text-slate-100">Online Banking (FPX) / Credit &amp; Debit Card (Stripe)</p>
                            <p class="text-xs text-muted dark:text-slate-400 mt-0.5">
                                Stock is reserved for <strong>{{ $reserveMinutes }} minutes</strong> while you complete online payment.
                            </p>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 p-4 rounded-lg border cursor-pointer {{ $payment_method === 'cod' ? 'border-ink dark:border-slate-300 bg-surface-soft dark:bg-slate-900' : 'border-hairline dark:border-slate-700' }}">
                        <input type="radio" wire:model.live="payment_method" value="cod" class="mt-1 text-primary">
                        <div>
                            <p class="text-sm font-semibold text-ink dark:text-slate-100">Cash on Delivery (COD)</p>
                            <p class="text-xs text-muted dark:text-slate-400 mt-0.5">
                                Stock is confirmed immediately. Pay in cash upon SKFPSB delivery.
                            </p>
                        </div>
                    </label>

                    <div>
                        <label for="checkout-notes" class="block text-xs font-semibold text-ink dark:text-slate-200 mb-1">Delivery Notes (Optional)</label>
                        <textarea id="checkout-notes" rows="2" wire:model="notes" class="w-full px-3 py-2 rounded-lg border border-hairline dark:border-slate-700 bg-canvas dark:bg-slate-900 text-sm text-ink dark:text-slate-100"></textarea>
                    </div>
                </section>
            </div>

            <!-- Sticky Summary -->
            <aside class="lg:col-span-5 bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] p-6 space-y-4 lg:sticky lg:top-28 shadow-[rgba(0,0,0,0.02)_0_0_0_1px,rgba(0,0,0,0.04)_0_2px_6px_0,rgba(0,0,0,0.1)_0_4px_8px_0]">
                <h2 class="text-base font-semibold text-ink dark:text-slate-100">Order Summary</h2>

                <div class="divide-y divide-hairline-soft dark:divide-slate-700 text-sm">
                    @foreach ($items as $item)
                        <div class="py-2.5 flex justify-between gap-2">
                            <span class="text-body dark:text-slate-300">{{ $item->quantity }}x {{ $item->product->name }}</span>
                            <span class="font-medium text-ink dark:text-slate-100 tabular-nums">RM {{ number_format((float) $item->product->price * $item->quantity, 2) }}</span>
                        </div>
                    @endforeach
                </div>

                <dl class="space-y-2 pt-3 border-t border-hairline-soft dark:border-slate-700 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-muted dark:text-slate-400">Subtotal</dt>
                        <dd class="tabular-nums text-ink dark:text-slate-100">RM {{ number_format($subtotal, 2) }}</dd>
                    </div>
                    @if ($discount > 0)
                        <div class="flex justify-between text-primary dark:text-emerald-400">
                            <dt>Discount ({{ $coupon?->code }})</dt>
                            <dd class="font-semibold tabular-nums">- RM {{ number_format($discount, 2) }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between pt-2 border-t border-hairline-soft dark:border-slate-700 text-base font-bold text-ink dark:text-slate-100">
                        <dt>Total</dt>
                        <dd class="tabular-nums">RM {{ number_format($total, 2) }}</dd>
                    </div>
                </dl>

                <button type="submit" wire:loading.attr="disabled" class="w-full h-12 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold transition-colors">
                    <span wire:loading.remove wire:target="placeOrder">Place Order</span>
                    <span wire:loading wire:target="placeOrder">Processing...</span>
                </button>
            </aside>
        </form>
    @endif
</section>
