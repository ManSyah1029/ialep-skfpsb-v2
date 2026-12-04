@php
    $reserveMinutes = max(1, (int) \App\Models\GeneralSetting::getValue('stock_reservation_minutes', 5));
    $canPayNow = isset($order)
        && $order
        && $order->payment_method === 'stripe'
        && $order->payment_status === 'unpaid'
        && $order->order_status === 'pending_payment'
        && (! $order->reservation_expires_at || $order->reservation_expires_at->isFuture());
@endphp
@component('layouts.storefront', ['title' => 'Checkout Cancelled'])
    <section class="max-w-xl mx-auto px-4 py-12 sm:py-16 space-y-6">
        <div class="bg-surface-card border border-hairline rounded-card p-6 sm:p-8 text-center space-y-4">
            <h1 class="text-2xl font-bold text-ink">Payment Not Completed</h1>
            @if (isset($order) && $order)
                <p class="text-sm text-body">
                    Order <strong class="tabular-nums text-ink">{{ $order->order_no }}</strong>
                    (<span class="whitespace-nowrap">RM {{ number_format((float) $order->total_amount, 2) }}</span>) was not paid online.
                    @if ($canPayNow)
                        Reserved stock stays held until {{ $order->reservation_expires_at?->timezone('Asia/Kuala_Lumpur')->format('H:i') }} MYT.
                    @else
                        This reservation has been released.
                    @endif
                </p>
            @else
                <p class="text-sm text-body">
                    Your online payment was not completed. Unpaid reservations automatically release after {{ $reserveMinutes }} {{ \Illuminate\Support\Str::plural('minute', $reserveMinutes) }}.
                </p>
            @endif

            <div class="flex flex-wrap justify-center gap-3 pt-2">
                @if ($canPayNow)
                    <a href="{{ route('orders.pay-now', $order) }}" class="min-h-[44px] px-5 py-2.5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold inline-flex items-center">
                        Pay now
                    </a>
                @endif

                @if (isset($order) && $order)
                    <form method="POST" action="{{ route('orders.restore-cart', $order) }}">
                        @csrf
                        <button type="submit" class="min-h-[44px] px-5 py-2.5 rounded-lg border border-ink text-sm font-semibold text-ink hover:bg-surface-soft inline-flex items-center">
                            Put items back in cart
                        </button>
                    </form>

                    @if ($canPayNow)
                        <form method="POST" action="{{ route('orders.cancel-unpaid', $order) }}">
                            @csrf
                            <button type="submit" class="min-h-[44px] px-5 py-2.5 rounded-lg border border-error text-sm font-semibold text-error hover:bg-red-50 dark:hover:bg-red-950/40 inline-flex items-center">
                                Cancel order
                            </button>
                        </form>
                    @endif
                @endif

                <a href="{{ route('customer.orders') }}" class="min-h-[44px] px-5 py-2.5 rounded-lg border border-hairline text-sm font-medium text-ink hover:bg-surface-soft inline-flex items-center">
                    My Orders
                </a>
                <a href="{{ route('catalog.index') }}" class="min-h-[44px] px-5 py-2.5 rounded-lg border border-hairline text-sm font-medium text-ink hover:bg-surface-soft inline-flex items-center">
                    Back to Catalog
                </a>
            </div>
        </div>
    </section>
@endcomponent
