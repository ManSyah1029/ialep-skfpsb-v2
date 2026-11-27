@component('layouts.storefront', ['title' => 'Order Placed'])
    <section class="max-w-2xl mx-auto px-4 sm:px-6 py-12 sm:py-16 space-y-6">
        <div class="bg-surface-card border border-hairline rounded-[14px] p-6 sm:p-8 text-center space-y-4">
            <div class="w-12 h-12 rounded-full bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800/60 mx-auto flex items-center justify-center text-emerald-700 dark:text-emerald-400">
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <h1 class="text-2xl font-bold text-ink">Order Received</h1>
            <p class="text-sm text-body">
                Reference: <strong class="tabular-nums text-ink">{{ $order?->order_no ?? (request('order') ?? 'Confirmed') }}</strong>.
                @if ($order)
                    Placed {{ $order->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, H:i') }} MYT via {{ strtoupper($order->payment_method) }}.
                @else
                    You can track payment and fulfillment status in your order history.
                @endif
            </p>

            @if ($order)
                <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                    @php
                        $paymentTone = match ($order->payment_status) {
                            'paid' => 'emerald',
                            'unpaid' => 'amber',
                            default => 'crimson',
                        };
                        $orderTone = match ($order->order_status) {
                            'confirmed', 'delivered' => 'emerald',
                            'cancelled', 'expired' => 'crimson',
                            default => 'amber',
                        };
                    @endphp
                    <x-status-badge :tone="$paymentTone" class="py-1">Payment: {{ ucfirst($order->payment_status) }}</x-status-badge>
                    <x-status-badge :tone="$orderTone" class="py-1">{{ ucwords(str_replace('_', ' ', $order->order_status)) }}</x-status-badge>
                </div>
            @endif
        </div>

        @if ($order)
            <div class="bg-surface-card border border-hairline rounded-[14px] p-6 space-y-5">
                <div class="space-y-3">
                    <h2 class="text-base font-semibold text-ink">Order Summary</h2>
                    <div class="divide-y divide-hairline-soft text-sm">
                        @foreach ($order->items as $item)
                            <div class="py-2.5 flex items-start justify-between gap-4">
                                <div class="min-w-0">
                                    <p class="font-medium text-ink">{{ $item->quantity }}x {{ $item->product_name_snapshot }}</p>
                                    <p class="text-xs text-muted tabular-nums">
                                        @if ($item->product?->sku)
                                            {{ $item->product->sku }} &middot;
                                        @endif
                                        RM {{ number_format((float) $item->unit_price, 2) }} each
                                    </p>
                                </div>
                                <span class="font-semibold text-ink tabular-nums whitespace-nowrap">RM {{ number_format((float) $item->line_total, 2) }}</span>
                            </div>
                        @endforeach
                    </div>

                    <dl class="space-y-2 pt-3 border-t border-hairline-soft text-sm">
                        <div class="flex justify-between">
                            <dt class="text-muted">Subtotal</dt>
                            <dd class="text-ink tabular-nums">RM {{ number_format((float) $order->subtotal, 2) }}</dd>
                        </div>
                        @if ((float) $order->discount_amount > 0)
                            <div class="flex justify-between text-primary dark:text-emerald-400">
                                <dt>Discount @if($order->coupon) ({{ $order->coupon->code }}) @endif</dt>
                                <dd class="font-semibold tabular-nums">- RM {{ number_format((float) $order->discount_amount, 2) }}</dd>
                            </div>
                        @endif
                        <div class="flex justify-between pt-2 border-t border-hairline-soft text-base font-bold text-ink">
                            <dt>Total Amount</dt>
                            <dd class="tabular-nums">RM {{ number_format((float) $order->total_amount, 2) }}</dd>
                        </div>
                    </dl>
                </div>

                @if (!empty($order->shipping_address_snapshot))
                    @php $addr = $order->shipping_address_snapshot; @endphp
                    <div class="pt-4 border-t border-hairline-soft text-sm space-y-1">
                        <h3 class="text-xs font-semibold text-muted uppercase tracking-wider">Delivery Address</h3>
                        <p class="font-semibold text-ink">{{ $addr['recipient_name'] ?? '' }} @if(!empty($addr['phone'])) ({{ $addr['phone'] }}) @endif</p>
                        <p class="text-body">
                            {{ $addr['address_line_1'] ?? '' }}@if(!empty($addr['address_line_2'])), {{ $addr['address_line_2'] }}@endif,
                            {{ $addr['postal_code'] ?? '' }} {{ $addr['city'] ?? '' }}, {{ $addr['state'] ?? '' }}
                        </p>
                    </div>
                @endif
            </div>
        @endif

        <div class="flex flex-wrap justify-center gap-3 pt-1">
            @if ($order)
                <a href="{{ route('orders.receipt.pdf', $order) }}" class="min-h-[44px] px-5 py-2.5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold inline-flex items-center">
                    Download Receipt PDF
                </a>
                <a href="{{ route('customer.orders') }}" class="min-h-[44px] px-5 py-2.5 rounded-lg border border-ink text-sm font-semibold text-ink hover:bg-surface-soft inline-flex items-center">
                    View My Orders
                </a>
            @else
                <a href="{{ route('customer.orders') }}" class="min-h-[44px] px-5 py-2.5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold inline-flex items-center">
                    View My Orders
                </a>
            @endif
            <a href="{{ route('catalog.index') }}" class="min-h-[44px] px-5 py-2.5 rounded-lg border border-hairline text-sm font-medium text-ink hover:bg-surface-soft inline-flex items-center">
                Continue Shopping
            </a>
        </div>
    </section>
@endcomponent
