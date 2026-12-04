@php
    $awaitingPaymentConfirmation = $order && $order->payment_method === 'stripe' && $order->payment_status === 'unpaid' && $order->order_status === 'pending_payment';
@endphp
@component('layouts.storefront', ['title' => $awaitingPaymentConfirmation ? 'Confirming Payment' : 'Order Placed'])
    <section class="max-w-2xl mx-auto px-4 sm:px-6 py-12 sm:py-16 space-y-6">
        <div class="bg-surface-card border border-hairline rounded-card p-6 sm:p-8 text-center space-y-4">
            @if ($awaitingPaymentConfirmation)
                <div class="w-12 h-12 rounded-full bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800/60 mx-auto flex items-center justify-center text-amber-700 dark:text-amber-400">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path stroke-linecap="round" d="M12 7v5l3 2"/>
                    </svg>
                </div>
                <h1 class="text-2xl font-bold text-ink">We are confirming your payment</h1>
                <p class="text-sm text-body max-w-md mx-auto">
                    Reference: <strong class="tabular-nums text-ink">{{ $order->order_no }}</strong>.
                    Your payment confirmation from Stripe is being processed. This usually takes a few seconds.
                </p>
            @else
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
            @endif

            @if ($order)
                <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                    @php
                        $isCodPayOnDelivery = $order->payment_method === 'cod'
                            && $order->payment_status === 'unpaid'
                            && ! in_array($order->order_status, ['cancelled', 'expired'], true);
                        $paymentTone = match (true) {
                            $order->payment_status === 'paid' => 'emerald',
                            $isCodPayOnDelivery => 'neutral',
                            $order->payment_status === 'unpaid' => 'amber',
                            default => 'crimson',
                        };
                        $paymentLabel = $isCodPayOnDelivery
                            ? 'Pay on delivery'
                            : 'Payment: ' . ucfirst($order->payment_status);
                        $orderTone = match ($order->order_status) {
                            'confirmed', 'delivered' => 'emerald',
                            'cancelled', 'expired' => 'crimson',
                            default => 'amber',
                        };
                    @endphp
                    <x-status-badge :tone="$paymentTone" class="py-1">{{ $paymentLabel }}</x-status-badge>
                    <x-status-badge :tone="$orderTone" class="py-1">{{ ucwords(str_replace('_', ' ', $order->order_status)) }}</x-status-badge>
                </div>
            @endif
        </div>

        @if ($order)
            <div class="bg-surface-card border border-hairline rounded-card p-6 space-y-5">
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
                                        <span class="whitespace-nowrap">RM {{ number_format((float) $item->unit_price, 2) }}</span> each
                                    </p>
                                </div>
                                <span class="font-semibold text-ink tabular-nums whitespace-nowrap">RM {{ number_format((float) $item->line_total, 2) }}</span>
                            </div>
                        @endforeach
                    </div>

                    <dl class="space-y-2 pt-3 border-t border-hairline-soft text-sm">
                        <div class="flex justify-between">
                            <dt class="text-muted">Subtotal</dt>
                            <dd class="text-ink tabular-nums whitespace-nowrap">RM {{ number_format((float) $order->subtotal, 2) }}</dd>
                        </div>
                        @if ((float) $order->discount_amount > 0)
                            <div class="flex justify-between text-primary dark:text-emerald-400">
                                <dt>Discount @if($order->coupon) ({{ $order->coupon->code }}) @endif</dt>
                                <dd class="font-semibold tabular-nums whitespace-nowrap">- RM {{ number_format((float) $order->discount_amount, 2) }}</dd>
                            </div>
                        @endif
                        <div class="flex justify-between gap-6">
                            <dt class="text-muted">Delivery</dt>
                            <dd class="text-ink text-right text-pretty">{{ \App\Models\GeneralSetting::deliveryNote() }}</dd>
                        </div>
                        <div class="flex justify-between pt-2 border-t border-hairline-soft text-base font-bold text-ink">
                            <dt>Total Amount</dt>
                            <dd class="tabular-nums whitespace-nowrap">RM {{ number_format((float) $order->total_amount, 2) }}</dd>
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
            @if ($awaitingPaymentConfirmation)
                <a href="{{ request()->fullUrl() }}" class="min-h-[44px] px-5 py-2.5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold inline-flex items-center">
                    Refresh Status
                </a>
                @if ($order->payment?->checkout_url)
                    <a href="{{ route('orders.pay-now', $order) }}" class="min-h-[44px] px-5 py-2.5 rounded-lg border border-ink text-sm font-semibold text-ink hover:bg-surface-soft inline-flex items-center">
                        Pay Now
                    </a>
                @endif
                <a href="{{ route('customer.orders') }}" class="min-h-[44px] px-5 py-2.5 rounded-lg border border-hairline text-sm font-medium text-ink hover:bg-surface-soft inline-flex items-center">
                    View My Orders
                </a>
            @elseif ($order)
                @if ($order->canDownloadReceipt())
                    <a href="{{ route('orders.receipt.pdf', $order) }}" class="min-h-[44px] px-5 py-2.5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold inline-flex items-center">
                        Download Receipt PDF
                    </a>
                @endif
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
