<section class="max-w-[1140px] mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12 space-y-6">
    <h1 class="text-[28px] font-bold tracking-tight text-ink">My Orders</h1>

    <x-account-tabs />

    @if (session('status'))
        <div role="status" aria-live="polite"
             class="px-4 py-3 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-sm font-medium text-emerald-900 dark:text-emerald-200 flex items-center justify-between gap-4">
            <span>{{ session('status') }}</span>
            <a href="{{ route('cart.index') }}" class="font-semibold text-primary dark:text-emerald-400 underline underline-offset-4 flex-shrink-0">View Cart</a>
        </div>
    @endif

    @if (session('error'))
        <div role="alert"
             class="px-4 py-3 rounded-lg bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800/60 text-sm font-medium text-error">
            {{ session('error') }}
        </div>
    @endif

    <div class="space-y-4">
        @forelse ($orders as $order)
            @php
                $isActiveUnpaidStripe = $order->payment_method === 'stripe'
                    && $order->payment_status === 'unpaid'
                    && $order->order_status === 'pending_payment'
                    && (! $order->reservation_expires_at || $order->reservation_expires_at->isFuture());

                $isExpiredUnpaidStripe = $order->order_status === 'expired'
                    || ($order->payment_method === 'stripe'
                        && $order->payment_status === 'unpaid'
                        && $order->reservation_expires_at
                        && $order->reservation_expires_at->isPast());

                $isCodPayOnDelivery = $order->payment_method === 'cod'
                    && $order->payment_status === 'unpaid'
                    && ! in_array($order->order_status, ['cancelled', 'expired'], true);

                $paymentMethodLabel = match ($order->payment_method) {
                    'stripe' => 'Card / Apple Pay / GrabPay',
                    'cod' => 'Cash on Delivery',
                    default => strtoupper($order->payment_method),
                };

                $paymentTone = match (true) {
                    $order->payment_status === 'paid' => 'emerald',
                    $isCodPayOnDelivery => 'neutral',
                    $order->payment_status === 'unpaid' => 'amber',
                    default => 'crimson',
                };
                $paymentLabel = $isCodPayOnDelivery
                    ? 'Pay on delivery'
                    : 'Payment: ' . ucfirst($order->payment_status);

                $orderTone = match($order->order_status) {
                    'confirmed', 'delivered' => 'emerald',
                    'cancelled', 'expired' => 'crimson',
                    default => 'amber',
                };

                $hasDiscount = (float) $order->discount_amount > 0;
                $previewItems = $order->items->take(2)->map(fn ($it) => "{$it->quantity}x {$it->product_name_snapshot}")->implode(', ');
                if ($order->items->count() > 2) {
                    $previewItems .= ' +' . ($order->items->count() - 2) . ' more';
                }
            @endphp
            <div wire:key="order-card-{{ $order->id }}" class="bg-surface-card border border-hairline rounded-card p-5 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                    <div class="space-y-1 min-w-0">
                        <p class="text-base font-bold text-ink tabular-nums">{{ $order->order_no }}</p>
                        <p class="text-xs text-muted tabular-nums">
                            Placed {{ $order->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, H:i') }} MYT &middot; {{ $paymentMethodLabel }}
                        </p>
                        @if ($previewItems !== '')
                            <p class="text-xs text-body truncate">{{ $previewItems }}</p>
                        @endif
                    </div>

                    <div class="flex flex-col sm:items-end gap-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($isExpiredUnpaidStripe)
                                <x-status-badge tone="crimson" class="py-1">
                                    Expired
                                </x-status-badge>
                            @else
                                @if ($isActiveUnpaidStripe && $order->reservation_expires_at)
                                    <div x-data="{
                                            expiresAt: {{ $order->reservation_expires_at->timestamp }},
                                            remaining: '',
                                            _timer: null,
                                            tick() {
                                                const diff = this.expiresAt - Math.floor(Date.now() / 1000);
                                                if (diff <= 0) {
                                                    this.remaining = 'Expired';
                                                    if (this._timer) { clearInterval(this._timer); this._timer = null; }
                                                    return;
                                                }
                                                const m = Math.floor(diff / 60);
                                                const s = diff % 60;
                                                this.remaining = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
                                            },
                                            init() {
                                                this.tick();
                                                this._timer = setInterval(() => this.tick(), 1000);
                                            },
                                            destroy() {
                                                if (this._timer) { clearInterval(this._timer); this._timer = null; }
                                            }
                                        }"
                                        class="px-2.5 py-1 rounded-full bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60 text-xs font-semibold tabular-nums">
                                        Hold: <span x-text="remaining"></span>
                                    </div>
                                @endif

                                <x-status-badge :tone="$paymentTone" class="py-1">
                                    {{ $paymentLabel }}
                                </x-status-badge>
                                <x-status-badge :tone="$orderTone" class="py-1">
                                    {{ ucwords(str_replace('_', ' ', $order->order_status)) }}
                                </x-status-badge>
                            @endif
                            <span class="text-base font-bold text-ink tabular-nums whitespace-nowrap ml-1 sm:ml-2">
                                RM {{ number_format((float) $order->total_amount, 2) }}
                            </span>
                        </div>

                        @if ($hasDiscount)
                            <p class="text-xs text-primary dark:text-emerald-400 tabular-nums whitespace-nowrap">
                                Subtotal <span class="whitespace-nowrap">RM {{ number_format((float) $order->subtotal, 2) }}</span>
                                - <span class="whitespace-nowrap">RM {{ number_format((float) $order->discount_amount, 2) }}</span>
                                {{ $order->coupon ? '(' . $order->coupon->code . ')' : 'discount' }}
                            </p>
                        @endif
                        @if ($isExpiredUnpaidStripe)
                            <p class="text-xs text-muted">5-minute payment hold elapsed; stock released</p>
                        @endif
                    </div>
                </div>

                <div class="pt-2 border-t border-hairline-soft flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($isActiveUnpaidStripe)
                            <button type="button"
                                    wire:click="payNow({{ $order->id }})"
                                    wire:loading.attr="disabled"
                                    class="min-h-[44px] sm:min-h-0 sm:h-9 px-3.5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-xs font-semibold inline-flex items-center transition-colors">
                                Pay now
                            </button>
                            <button type="button"
                                    wire:click="cancelOrder({{ $order->id }})"
                                    wire:confirm="Cancel order {{ $order->order_no }} and release reserved stock?"
                                    wire:loading.attr="disabled"
                                    class="min-h-[44px] sm:min-h-0 sm:h-9 px-3 rounded-lg border border-error text-error hover:bg-red-50 dark:hover:bg-red-950/40 text-xs font-semibold inline-flex items-center transition-colors">
                                Cancel order
                            </button>
                        @endif

                        @if (in_array($order->order_status, ['expired', 'cancelled'], true) || ($order->payment_method === 'stripe' && $order->payment_status === 'unpaid' && ! $isActiveUnpaidStripe))
                            <button type="button"
                                    wire:click="reorderToCart({{ $order->id }})"
                                    wire:loading.attr="disabled"
                                    class="min-h-[44px] sm:min-h-0 sm:h-9 px-3 rounded-lg border border-ink text-xs font-semibold text-ink hover:bg-surface-soft inline-flex items-center transition-colors">
                                Put items back in cart
                            </button>
                        @elseif (in_array($order->order_status, ['confirmed', 'processing', 'dispatched', 'delivered'], true))
                            <button type="button"
                                    wire:click="reorderToCart({{ $order->id }})"
                                    wire:loading.attr="disabled"
                                    class="min-h-[44px] sm:min-h-0 sm:h-9 px-3 rounded-lg border border-hairline hover:border-ink text-xs font-semibold text-ink inline-flex items-center transition-colors">
                                Reorder
                            </button>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if ($order->canDownloadReceipt())
                            <a href="{{ route('orders.receipt.pdf', $order) }}" class="min-h-[44px] sm:min-h-0 sm:h-9 px-3 rounded-lg border border-hairline hover:border-ink text-xs font-semibold text-ink inline-flex items-center transition-colors">
                                Receipt PDF
                            </a>
                        @endif
                        <button type="button"
                                wire:click="viewOrder({{ $order->id }})"
                                aria-expanded="{{ $selectedOrderId === $order->id ? 'true' : 'false' }}"
                                class="min-h-[44px] sm:min-h-0 px-2 inline-flex items-center text-xs font-semibold text-primary dark:text-emerald-400 underline">
                            {{ $selectedOrderId === $order->id ? 'Hide' : 'Details' }}
                        </button>
                    </div>
                </div>

                @if ($selectedOrderId === $order->id)
                    <div class="pt-3 border-t border-hairline-soft grid grid-cols-1 md:grid-cols-2 gap-5 text-xs">
                        <div class="space-y-3">
                            <div>
                                <p class="font-semibold text-ink mb-1.5">Items</p>
                                <ul class="space-y-1.5 text-body tabular-nums">
                                    @foreach ($order->items as $item)
                                        <li>
                                            <span class="font-medium text-ink">{{ $item->quantity }}x {{ $item->product_name_snapshot }}</span>
                                            @if ($item->product?->sku)
                                                <span class="text-muted">({{ $item->product->sku }})</span>
                                            @endif
                                            &middot; <span class="whitespace-nowrap">RM {{ number_format((float) $item->unit_price, 2) }}</span> ea &rarr; <strong class="text-ink whitespace-nowrap">RM {{ number_format((float) $item->line_total, 2) }}</strong>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                            <dl class="pt-2 border-t border-hairline-soft space-y-1 tabular-nums max-w-xs">
                                <div class="flex justify-between gap-4">
                                    <dt class="text-muted">Subtotal</dt>
                                    <dd class="text-ink whitespace-nowrap">RM {{ number_format((float) $order->subtotal, 2) }}</dd>
                                </div>
                                @if ($hasDiscount)
                                    <div class="flex justify-between gap-4 text-primary dark:text-emerald-400">
                                        <dt>Discount{{ $order->coupon ? ' (' . $order->coupon->code . ')' : '' }}</dt>
                                        <dd class="font-semibold whitespace-nowrap">- RM {{ number_format((float) $order->discount_amount, 2) }}</dd>
                                    </div>
                                @endif
                                <div class="flex justify-between gap-4 pt-1 border-t border-hairline-soft font-bold text-ink">
                                    <dt>Total</dt>
                                    <dd class="whitespace-nowrap">RM {{ number_format((float) $order->total_amount, 2) }}</dd>
                                </div>
                            </dl>
                        </div>
                        <div>
                            <p class="font-semibold text-ink mb-1">Delivery Address</p>
                            @php $addr = $order->shipping_address_snapshot; @endphp
                            <p class="text-body">
                                {{ $addr['recipient_name'] ?? '' }} ({{ $addr['phone'] ?? '' }})<br>
                                {{ $addr['address_line_1'] ?? '' }}@if(!empty($addr['address_line_2'])), {{ $addr['address_line_2'] }}@endif<br>
                                {{ $addr['postal_code'] ?? '' }} {{ $addr['city'] ?? '' }}, {{ $addr['state'] ?? '' }}
                            </p>
                        </div>
                    </div>
                @endif
            </div>
        @empty
            <div class="bg-surface-card border border-hairline rounded-card p-10 text-center space-y-4">
                <div>
                    <p class="text-base font-semibold text-ink">You have not placed any orders yet</p>
                    <p class="mt-1 text-sm text-muted">Browse our commercial catalog to place your first estate or retail order.</p>
                </div>
                <a href="{{ route('catalog.index') }}" class="inline-flex items-center min-h-[44px] px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold transition-colors">
                    Browse Catalog
                </a>
            </div>
        @endforelse
    </div>

    @if ($orders->hasPages())
        <div>{{ $orders->links() }}</div>
    @endif
</section>
