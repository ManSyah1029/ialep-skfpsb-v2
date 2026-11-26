<section class="max-w-[1140px] mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12 space-y-6">
    <h1 class="text-[28px] font-bold tracking-tight text-ink dark:text-slate-100">My Orders</h1>

    <div class="space-y-4">
        @forelse ($orders as $order)
            <div class="bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] p-5 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <p class="text-base font-bold text-ink dark:text-slate-100 tabular-nums">{{ $order->order_no }}</p>
                        <p class="text-xs text-muted dark:text-slate-400 tabular-nums">
                            Placed {{ $order->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, H:i') }} MYT &middot; {{ strtoupper($order->payment_method) }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if ($order->payment_method === 'stripe' && $order->payment_status === 'unpaid' && $order->reservation_expires_at)
                            <div x-data="{
                                    expiresAt: {{ $order->reservation_expires_at->timestamp }},
                                    remaining: '',
                                    tick() {
                                        const diff = this.expiresAt - Math.floor(Date.now() / 1000);
                                        if (diff <= 0) { this.remaining = 'Expired'; return; }
                                        const m = Math.floor(diff / 60);
                                        const s = diff % 60;
                                        this.remaining = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
                                    }
                                }"
                                x-init="tick(); setInterval(() => tick(), 1000)"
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
                        <span class="text-base font-bold text-ink dark:text-slate-100 tabular-nums ml-2">
                            RM {{ number_format((float) $order->total_amount, 2) }}
                        </span>
                        <button type="button" wire:click="viewOrder({{ $order->id }})" class="text-xs font-semibold text-primary dark:text-emerald-400 underline ml-2">
                            {{ $selectedOrderId === $order->id ? 'Hide' : 'Details' }}
                        </button>
                    </div>
                </div>

                @if ($selectedOrderId === $order->id)
                    <div class="pt-3 border-t border-hairline-soft dark:border-slate-700 grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        <div>
                            <p class="font-semibold text-ink dark:text-slate-200 mb-1">Items</p>
                            <ul class="space-y-1 text-body dark:text-slate-300">
                                @foreach ($order->items as $item)
                                    <li>{{ $item->quantity }}x {{ $item->product_name_snapshot }}: RM {{ number_format((float) $item->line_total, 2) }}</li>
                                @endforeach
                            </ul>
                        </div>
                        <div>
                            <p class="font-semibold text-ink dark:text-slate-200 mb-1">Shipping Snapshot</p>
                            @php $addr = $order->shipping_address_snapshot; @endphp
                            <p class="text-body dark:text-slate-300">
                                {{ $addr['recipient_name'] ?? '' }} ({{ $addr['phone'] ?? '' }})<br>
                                {{ $addr['address_line_1'] ?? '' }}, {{ $addr['postal_code'] ?? '' }} {{ $addr['city'] ?? '' }}, {{ $addr['state'] ?? '' }}
                            </p>
                        </div>
                    </div>
                @endif
            </div>
        @empty
            <div class="bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] p-10 text-center text-sm text-muted dark:text-slate-400">
                You have not placed any orders yet.
            </div>
        @endforelse
    </div>

    @if ($orders->hasPages())
        <div>{{ $orders->links() }}</div>
    @endif
</section>
