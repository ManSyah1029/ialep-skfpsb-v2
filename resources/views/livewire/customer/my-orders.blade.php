<section class="max-w-[1140px] mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12 space-y-6">
    <h1 class="text-[28px] font-bold tracking-tight text-ink">My Orders</h1>

    <div class="space-y-4">
        @forelse ($orders as $order)
            <div class="bg-surface-card border border-hairline rounded-[14px] p-5 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <p class="text-base font-bold text-ink tabular-nums">{{ $order->order_no }}</p>
                        <p class="text-xs text-muted tabular-nums">
                            Placed {{ $order->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, H:i') }} MYT &middot; {{ strtoupper($order->payment_method) }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if ($order->payment_method === 'stripe' && $order->payment_status === 'unpaid' && $order->reservation_expires_at)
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

                        @php
                            $paymentTone = match($order->payment_status) {
                                'paid' => 'emerald',
                                'unpaid' => 'amber',
                                default => 'crimson',
                            };
                            $orderTone = match($order->order_status) {
                                'confirmed', 'delivered' => 'emerald',
                                'cancelled', 'expired' => 'crimson',
                                default => 'amber',
                            };
                        @endphp

                        <x-status-badge :tone="$paymentTone" class="py-1">
                            Payment: {{ ucfirst($order->payment_status) }}
                        </x-status-badge>
                        <x-status-badge :tone="$orderTone" class="py-1">
                            {{ ucwords(str_replace('_', ' ', $order->order_status)) }}
                        </x-status-badge>
                        <span class="text-base font-bold text-ink tabular-nums ml-2">
                            RM {{ number_format((float) $order->total_amount, 2) }}
                        </span>
                        <a href="{{ route('orders.receipt.pdf', $order) }}" class="min-h-[44px] sm:min-h-0 px-3 py-1.5 rounded-lg border border-hairline hover:border-ink text-xs font-semibold text-ink inline-flex items-center transition-colors">
                            Receipt PDF
                        </a>
                        <button type="button"
                                wire:click="viewOrder({{ $order->id }})"
                                aria-expanded="{{ $selectedOrderId === $order->id ? 'true' : 'false' }}"
                                class="min-h-[44px] sm:min-h-0 px-2 inline-flex items-center text-xs font-semibold text-primary dark:text-emerald-400 underline">
                            {{ $selectedOrderId === $order->id ? 'Hide' : 'Details' }}
                        </button>
                    </div>
                </div>

                @if ($selectedOrderId === $order->id)
                    <div class="pt-3 border-t border-hairline-soft grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        <div>
                            <p class="font-semibold text-ink mb-1.5">Items</p>
                            <ul class="space-y-1.5 text-body tabular-nums">
                                @foreach ($order->items as $item)
                                    <li>
                                        <span class="font-medium text-ink">{{ $item->quantity }}x {{ $item->product_name_snapshot }}</span>
                                        @if ($item->product?->sku)
                                            <span class="text-muted">({{ $item->product->sku }})</span>
                                        @endif
                                        &middot; RM {{ number_format((float) $item->unit_price, 2) }} ea &rarr; <strong class="text-ink">RM {{ number_format((float) $item->line_total, 2) }}</strong>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        <div>
                            <p class="font-semibold text-ink mb-1">Shipping Snapshot</p>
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
            <div class="bg-surface-card border border-hairline rounded-[14px] p-10 text-center space-y-4">
                <div>
                    <p class="text-base font-semibold text-ink">You have not placed any orders yet</p>
                    <p class="mt-1 text-sm text-muted">Browse our commercial catalog to place your first estate or retail order.</p>
                </div>
                <a href="{{ route('catalog.index') }}" class="inline-flex items-center h-10 px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold transition-colors">
                    Browse Catalog
                </a>
            </div>
        @endforelse
    </div>

    @if ($orders->hasPages())
        <div>{{ $orders->links() }}</div>
    @endif
</section>
