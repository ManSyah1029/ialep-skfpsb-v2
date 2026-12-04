<section
    x-data="{
        focusErrorField(field) {
            const fieldMap = {
                recipient_name: 'addr-name',
                phone: 'addr-phone',
                address_line_1: 'addr-line1',
                address_line_2: 'addr-line2',
                postal_code: 'addr-postcode',
                city: 'addr-city',
                state: 'addr-state',
                selectedAddressId: 'checkout-address-section',
                'checkout-error-banner': 'checkout-error-banner',
            };
            const targetId = fieldMap[field] || 'checkout-error-banner';
            setTimeout(() => {
                const el = document.getElementById(targetId) || document.getElementById('checkout-address-section');
                if (!el) return;
                if (window.__lenis && typeof window.__lenis.scrollTo === 'function') {
                    window.__lenis.scrollTo(el, { offset: -110, immediate: true });
                } else {
                    el.scrollIntoView({ behavior: 'auto', block: 'center' });
                }
                if (typeof el.focus === 'function') {
                    el.focus({ preventScroll: true });
                }
            }, 60);
        }
    }"
    @checkout-validation-failed.window="focusErrorField($event.detail?.field)"
    class="max-w-[1140px] mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12 space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-[28px] font-bold tracking-tight text-ink">Checkout</h1>
        <a href="{{ route('cart.index') }}" class="min-h-[44px] sm:min-h-0 px-2 inline-flex items-center text-sm font-medium text-muted hover:text-ink underline">Back to Cart</a>
    </div>

    @if (session('error') || $checkoutError)
        <div id="checkout-error-banner" tabindex="-1" role="alert" class="px-4 py-3 rounded-lg bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800/60 text-sm font-medium text-error focus:outline-none">
            {{ $checkoutError ?? session('error') }}
        </div>
    @endif

    @if ($items->isEmpty())
        <div class="bg-surface-card border border-hairline rounded-card p-10 text-center space-y-4">
            <p class="text-base font-semibold text-ink">Your cart is empty</p>
            <a href="{{ route('catalog.index') }}" class="inline-flex items-center min-h-[44px] px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold">Browse Catalog</a>
        </div>
    @else
        <form wire:submit="placeOrder" novalidate class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <div class="lg:col-span-7 space-y-6">
                <!-- Shipping Address -->
                <section id="checkout-address-section" tabindex="-1" class="bg-surface-card border border-hairline rounded-card p-6 space-y-4 focus:outline-none">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-semibold text-ink">1. Delivery Address</h2>
                        <div class="flex items-center gap-2">
                            @if ($addresses->isNotEmpty())
                                <button type="button" wire:click="$toggle('showInlineAddressForm')" class="min-h-[44px] sm:min-h-0 px-2 inline-flex items-center text-xs font-semibold text-primary dark:text-emerald-400 underline">
                                    {{ $showInlineAddressForm ? 'Use Saved Address' : '+ Add New Address' }}
                                </button>
                            @endif
                            <a href="{{ route('addresses.index') }}" class="min-h-[44px] sm:min-h-0 px-2 inline-flex items-center text-xs font-semibold text-muted hover:text-ink underline">Manage</a>
                        </div>
                    </div>

                    @if ($addresses->isNotEmpty() && !$showInlineAddressForm)
                        <div x-data="{ selected: $wire.entangle('selectedAddressId') }" class="space-y-3">
                            @foreach ($addresses as $addr)
                                <label :class="Number(selected) === {{ $addr->id }} ? 'border-ink bg-surface-soft ring-1 ring-ink/15' : 'border-hairline hover:border-border-strong'"
                                       class="flex items-start gap-3 p-4 rounded-lg border cursor-pointer transition-colors">
                                    <input type="radio"
                                           name="selectedAddressId"
                                           x-model.number="selected"
                                           value="{{ $addr->id }}"
                                           class="mt-1 w-4 h-4 accent-[#047857] dark:accent-emerald-400">
                                    <div class="text-sm">
                                        <p class="font-semibold text-ink">{{ $addr->recipient_name }} &middot; {{ $addr->phone }}</p>
                                        <p class="text-xs text-body mt-0.5">
                                            {{ $addr->address_line_1 }}@if($addr->address_line_2), {{ $addr->address_line_2 }}@endif,
                                            {{ $addr->postal_code }} {{ $addr->city }}, {{ $addr->state }}
                                        </p>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    @else
                        <div class="p-4 rounded-lg bg-surface-soft border border-hairline space-y-3">
                            <p class="text-xs text-muted">Enter your Sabah delivery address below. It will be saved to your account automatically.</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="addr-name" class="block text-xs font-semibold text-ink mb-1">Recipient Name</label>
                                    <input id="addr-name" type="text" autocomplete="name" wire:model="recipient_name"
                                           @error('recipient_name') aria-invalid="true" @enderror
                                           class="w-full h-11 sm:h-10 px-3 rounded-lg border {{ $errors->has('recipient_name') ? 'border-error' : 'border-hairline' }} bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                                    @error('recipient_name') <p role="alert" class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="addr-phone" class="block text-xs font-semibold text-ink mb-1">Phone Number</label>
                                    <input id="addr-phone" type="tel" inputmode="tel" autocomplete="tel" wire:model="phone" placeholder="+60 12-345 6789"
                                           @error('phone') aria-invalid="true" @enderror
                                           class="w-full h-11 sm:h-10 px-3 rounded-lg border {{ $errors->has('phone') ? 'border-error' : 'border-hairline' }} bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                                    @error('phone') <p role="alert" class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                                </div>
                            </div>
                            <div>
                                <label for="addr-line1" class="block text-xs font-semibold text-ink mb-1">Address Line 1</label>
                                <input id="addr-line1" type="text" autocomplete="address-line1" wire:model="address_line_1" placeholder="Street, estate, or lot number"
                                       @error('address_line_1') aria-invalid="true" @enderror
                                       class="w-full h-11 sm:h-10 px-3 rounded-lg border {{ $errors->has('address_line_1') ? 'border-error' : 'border-hairline' }} bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                                @error('address_line_1') <p role="alert" class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="addr-line2" class="block text-xs font-semibold text-ink mb-1">Address Line 2 (Optional)</label>
                                <input id="addr-line2" type="text" autocomplete="address-line2" wire:model="address_line_2" placeholder="Unit, building, or landmark"
                                       @error('address_line_2') aria-invalid="true" @enderror
                                       class="w-full h-11 sm:h-10 px-3 rounded-lg border {{ $errors->has('address_line_2') ? 'border-error' : 'border-hairline' }} bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                                @error('address_line_2') <p role="alert" class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label for="addr-postcode" class="block text-xs font-semibold text-ink mb-1">Postal Code</label>
                                    <input id="addr-postcode" type="text" inputmode="numeric" maxlength="5" autocomplete="postal-code" wire:model="postal_code" placeholder="88000"
                                           @error('postal_code') aria-invalid="true" @enderror
                                           class="w-full h-11 sm:h-10 px-3 rounded-lg border {{ $errors->has('postal_code') ? 'border-error' : 'border-hairline' }} bg-canvas text-sm text-ink tabular-nums focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                                    @error('postal_code') <p role="alert" class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="addr-city" class="block text-xs font-semibold text-ink mb-1">City</label>
                                    <input id="addr-city" type="text" autocomplete="address-level2" wire:model="city" placeholder="e.g. Kota Kinabalu"
                                           @error('city') aria-invalid="true" @enderror
                                           class="w-full h-11 sm:h-10 px-3 rounded-lg border {{ $errors->has('city') ? 'border-error' : 'border-hairline' }} bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                                    @error('city') <p role="alert" class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="addr-state" class="block text-xs font-semibold text-ink mb-1">State</label>
                                    <div class="relative">
                                        <select id="addr-state" autocomplete="address-level1" wire:model="state"
                                                @error('state') aria-invalid="true" @enderror
                                                class="select-clean appearance-none w-full min-h-[44px] sm:min-h-0 sm:h-10 py-[9px] sm:py-[7px] pl-3 pr-8 leading-6 rounded-lg border {{ $errors->has('state') ? 'border-error' : 'border-hairline' }} bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                                            @foreach (\App\Models\CustomerAddress::MALAYSIAN_STATES as $stateOption)
                                                <option value="{{ $stateOption }}">{{ $stateOption }}</option>
                                            @endforeach
                                        </select>
                                        <svg class="w-4 h-4 text-muted pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                                        </svg>
                                    </div>
                                    @error('state') <p role="alert" class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                                </div>
                            </div>
                            @if ($addresses->isNotEmpty())
                                <div class="flex justify-end">
                                    <button type="button" wire:click="saveInlineAddress" wire:loading.attr="disabled" wire:target="saveInlineAddress" class="min-h-[44px] sm:min-h-0 sm:h-9 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-xs font-semibold disabled:opacity-60">
                                        <span wire:loading.remove wire:target="saveInlineAddress">Save Address</span>
                                        <span wire:loading wire:target="saveInlineAddress">Saving...</span>
                                    </button>
                                </div>
                            @endif
                        </div>
                    @endif
                    @error('selectedAddressId') <p role="alert" class="text-xs text-error">{{ $message }}</p> @enderror
                </section>

                <!-- Payment Method -->
                <section x-data="{ method: $wire.entangle('payment_method') }" class="bg-surface-card border border-hairline rounded-card p-6 space-y-4">
                    <h2 class="text-base font-semibold text-ink">2. Payment Method</h2>

                    <label :class="method === 'stripe' ? 'border-ink bg-surface-soft ring-1 ring-ink/15' : 'border-hairline hover:border-border-strong'"
                           class="flex items-start gap-3 p-4 rounded-lg border cursor-pointer transition-colors">
                        <input type="radio" name="payment_method" x-model="method" value="stripe" class="mt-1 w-4 h-4 accent-[#047857] dark:accent-emerald-400">
                        <div>
                            <p class="text-sm font-semibold text-ink">Online Banking (FPX) / Credit &amp; Debit Card (Stripe)</p>
                            <p class="text-xs text-muted mt-0.5">
                                Stock is reserved for <strong>{{ $reserveMinutes }} {{ \Illuminate\Support\Str::plural('minute', $reserveMinutes) }}</strong> while you complete online payment.
                            </p>
                        </div>
                    </label>

                    <label :class="method === 'cod' ? 'border-ink bg-surface-soft ring-1 ring-ink/15' : 'border-hairline hover:border-border-strong'"
                           class="flex items-start gap-3 p-4 rounded-lg border cursor-pointer transition-colors">
                        <input type="radio" name="payment_method" x-model="method" value="cod" class="mt-1 w-4 h-4 accent-[#047857] dark:accent-emerald-400">
                        <div>
                            <p class="text-sm font-semibold text-ink">Cash on Delivery (COD)</p>
                            <p class="text-xs text-muted mt-0.5">
                                Stock is confirmed immediately. Pay in cash upon SKFPSB delivery.
                            </p>
                        </div>
                    </label>

                    <div>
                        <label for="checkout-notes" class="block text-xs font-semibold text-ink mb-1">Delivery Notes (Optional)</label>
                        <textarea id="checkout-notes" rows="2" wire:model="notes" class="w-full px-3 py-2 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none"></textarea>
                    </div>
                </section>
            </div>

            <!-- Sticky Summary -->
            <aside class="lg:col-span-5 bg-surface-card border border-hairline rounded-card p-6 space-y-4 lg:sticky lg:top-28 shadow-[rgba(0,0,0,0.02)_0_0_0_1px,rgba(0,0,0,0.04)_0_2px_6px_0,rgba(0,0,0,0.1)_0_4px_8px_0]">
                <h2 class="text-base font-semibold text-ink">Order Summary</h2>

                <div class="divide-y divide-hairline-soft text-sm">
                    @foreach ($items as $item)
                        <div class="py-2.5 flex justify-between gap-2">
                            <span class="text-body">{{ $item->quantity }}x {{ $item->product->name }}</span>
                            <span class="font-medium text-ink tabular-nums whitespace-nowrap">RM {{ number_format((float) $item->product->price * $item->quantity, 2) }}</span>
                        </div>
                    @endforeach
                </div>

                <!-- Collapsible Promotional Coupon Accordion (uses button click to avoid nested forms) -->
                <div class="pt-2 border-t border-hairline-soft space-y-2.5">
                    <button type="button"
                            wire:click="$toggle('showCouponForm')"
                            aria-expanded="{{ ($showCouponForm || $coupon) ? 'true' : 'false' }}"
                            class="w-full min-h-[44px] sm:min-h-0 flex items-center justify-between gap-2 text-xs font-semibold text-ink hover:text-primary dark:hover:text-emerald-400 transition-colors">
                        <span>{{ $coupon ? 'Coupon applied: ' . $coupon->code : 'Have a coupon?' }}</span>
                        <svg class="w-4 h-4 text-muted transition-transform duration-150 {{ ($showCouponForm || $coupon) ? 'rotate-180' : '' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                        </svg>
                    </button>

                    @if ($showCouponForm || $coupon)
                        <div class="space-y-2">
                            <div class="flex gap-2">
                                <label for="checkout-coupon-code" class="sr-only">Promotional Coupon Code</label>
                                <input id="checkout-coupon-code"
                                       type="text"
                                       wire:model="couponCode"
                                       @keydown.enter.prevent="$wire.applyCoupon()"
                                       placeholder="Enter code (e.g. SAWIT10)"
                                       autocomplete="off"
                                       class="flex-1 min-w-0 placeholder:normal-case h-11 sm:h-10 px-3 rounded-lg border border-hairline bg-canvas text-xs uppercase text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                                <button type="button"
                                        wire:click="applyCoupon"
                                        wire:loading.attr="disabled"
                                        wire:target="applyCoupon"
                                        class="h-11 sm:h-10 px-4 rounded-lg border border-ink text-xs font-semibold text-ink hover:bg-surface-soft disabled:opacity-60">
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
                            @if ($coupon)
                                <button type="button" wire:click="removeCoupon" class="min-h-[44px] sm:min-h-0 text-xs text-muted underline">
                                    Remove {{ $coupon->code }}
                                </button>
                            @endif
                        </div>
                    @endif
                </div>

                <dl class="space-y-2 pt-3 border-t border-hairline-soft text-sm">
                    <div class="flex justify-between">
                        <dt class="text-muted">Subtotal</dt>
                        <dd class="tabular-nums whitespace-nowrap text-ink">RM {{ number_format($subtotal, 2) }}</dd>
                    </div>
                    @if ($discount > 0)
                        <div class="flex justify-between text-primary dark:text-emerald-400">
                            <dt>Discount ({{ $coupon?->code }})</dt>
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

                @if ($errors->any() || $checkoutError)
                    <div role="alert" class="px-3.5 py-2.5 rounded-lg bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800/60 text-xs text-error space-y-1">
                        <p class="font-semibold">Please review the highlighted checkout issues:</p>
                        @if ($checkoutError)
                            <p>{{ $checkoutError }}</p>
                        @endif
                        @if ($errors->any())
                            <ul class="list-disc pl-4 space-y-0.5">
                                @foreach ($errors->all() as $errorMessage)
                                    <li>{{ $errorMessage }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endif

                <button type="submit" wire:loading.attr="disabled" wire:target="placeOrder" class="w-full h-12 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold transition-colors disabled:opacity-60">
                    <span wire:loading.remove wire:target="placeOrder">Place Order</span>
                    <span wire:loading wire:target="placeOrder">Processing...</span>
                </button>
                @php
                    $checkoutLeadTime = \App\Models\GeneralSetting::deliveryLeadTime();
                    $checkoutReturnPolicy = \App\Models\GeneralSetting::returnPolicySummary();
                @endphp
                @if ($checkoutLeadTime !== '' || $checkoutReturnPolicy !== '')
                    <div class="pt-2 border-t border-hairline-soft space-y-1 text-xs text-muted text-pretty">
                        @if ($checkoutLeadTime !== '')
                            <p><strong class="font-medium text-ink">Lead time:</strong> {{ $checkoutLeadTime }}</p>
                        @endif
                        @if ($checkoutReturnPolicy !== '')
                            <p><strong class="font-medium text-ink">Returns:</strong> {{ $checkoutReturnPolicy }}</p>
                        @endif
                    </div>
                @endif
                <x-support-contact class="text-xs text-muted text-center" lead="Questions before you order?" />
            </aside>
        </form>
    @endif
</section>
