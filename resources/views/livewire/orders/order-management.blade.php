<div class="max-w-[1360px] mx-auto space-y-6">
    <div class="bg-canvas border border-hairline rounded-[14px] p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold text-ink">Orders &amp; Fulfillment</h2>
                <p class="text-sm text-muted">Manage commercial order fulfillment, COD collections, and Admin refunds.</p>
            </div>
            <a href="{{ route('orders.unpaid') }}" class="h-10 px-4 rounded-lg border border-ink text-sm font-medium text-ink inline-flex items-center hover:bg-surface-soft transition-colors">
                Monitor Unpaid Payments
            </a>
        </div>

        @if (session('status'))
            <div role="status" aria-live="polite"
                 x-data="{ show: true }" x-show="show"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 -translate-y-1"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="px-4 py-3 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-sm font-medium text-emerald-900 dark:text-emerald-200 flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-700 dark:text-emerald-400 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @error('fulfillment')
            <div role="alert" class="px-4 py-3 rounded-lg bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800/60 text-sm font-medium text-red-700 dark:text-red-300">
                {{ $message }}
            </div>
        @enderror

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search order no or customer..."
                   aria-label="Search orders"
                   class="h-10 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
            <select wire:model.live="statusFilter" aria-label="Filter by order status" class="h-10 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                <option value="">All Order Statuses</option>
                <option value="pending_payment">Pending Payment</option>
                <option value="confirmed">Confirmed</option>
                <option value="processing">Processing</option>
                <option value="dispatched">Dispatched</option>
                <option value="delivered">Delivered</option>
                <option value="expired">Expired</option>
                <option value="cancelled">Cancelled</option>
            </select>
            <select wire:model.live="paymentFilter" aria-label="Filter by payment status" class="h-10 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                <option value="">All Payment Statuses</option>
                <option value="unpaid">Unpaid</option>
                <option value="paid">Paid</option>
                <option value="expired">Expired</option>
                <option value="refunded">Refunded</option>
            </select>
        </div>

        @if ($search !== '' || $statusFilter !== '' || $paymentFilter !== '')
            <div class="flex justify-end">
                <button type="button" wire:click="clearFilters"
                        class="text-xs font-semibold text-primary dark:text-emerald-400 hover:underline underline-offset-4">
                    Clear filters
                </button>
            </div>
        @endif
    </div>

    <div wire:loading.class="opacity-60 pointer-events-none"
         wire:target="search,statusFilter,paymentFilter,clearFilters,gotoPage,previousPage,nextPage"
         class="bg-canvas border border-hairline rounded-[14px] overflow-hidden transition-opacity duration-150">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-hairline bg-surface-soft text-xs font-semibold text-muted uppercase tracking-wider">
                        <th class="px-5 py-3.5">Order No</th>
                        <th class="px-5 py-3.5">Customer</th>
                        <th class="px-5 py-3.5">Total</th>
                        <th class="px-5 py-3.5">Payment</th>
                        <th class="px-5 py-3.5">Fulfillment</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-hairline-soft text-sm">
                    @forelse ($orders as $order)
                        <tr class="hover:bg-surface-soft/50 transition-colors">
                            <td class="px-5 py-3.5 font-semibold text-ink tabular-nums whitespace-nowrap">
                                <button type="button"
                                        wire:click="openDetailDrawer({{ $order->id }})"
                                        class="text-left font-semibold text-primary dark:text-emerald-400 hover:underline underline-offset-4">
                                    {{ $order->order_no }}
                                </button>
                                <p class="text-xs font-normal text-muted">{{ $order->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y H:i') }} MYT</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-ink">{{ $order->user->name }}</p>
                                <p class="text-xs text-muted">{{ $order->user->email }}</p>
                            </td>
                            <td class="px-5 py-3.5 font-bold text-ink tabular-nums whitespace-nowrap">RM {{ number_format((float) $order->total_amount, 2) }}</td>
                            <td class="px-5 py-3.5 text-xs">
                                @php
                                    $isCodPayOnDelivery = $order->payment_method === 'cod'
                                        && $order->payment_status === 'unpaid'
                                        && ! in_array($order->order_status, ['expired', 'cancelled'], true);

                                    $payBadge = match (true) {
                                        $order->payment_status === 'paid' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800/60',
                                        $isCodPayOnDelivery => 'bg-surface-soft text-ink border-hairline',
                                        in_array($order->payment_status, ['refunded', 'expired'], true) => 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/50 dark:text-red-300 dark:border-red-800/60',
                                        default => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800/60',
                                    };
                                @endphp
                                <span class="px-2.5 py-0.5 rounded-full font-semibold border whitespace-nowrap {{ $payBadge }}">
                                    {{ $isCodPayOnDelivery ? 'COD · Pay on delivery' : strtoupper($order->payment_method) . ' · ' . ucfirst($order->payment_status) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                @php
                                    $statusTone = match ($order->order_status) {
                                        'confirmed', 'processing', 'dispatched', 'delivered' => 'emerald',
                                        'expired', 'cancelled' => 'crimson',
                                        default => 'amber',
                                    };
                                    $nextStep = \App\Livewire\Orders\OrderManagement::nextFulfillmentStep($order);
                                @endphp
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-status-badge :tone="$statusTone">
                                        {{ ucwords(str_replace('_', ' ', $order->order_status)) }}
                                    </x-status-badge>
                                    @if ($nextStep)
                                        <button type="button"
                                                wire:click="promptFulfillmentStep({{ $order->id }}, '{{ $nextStep['status'] }}')"
                                                wire:loading.attr="disabled"
                                                class="px-2.5 py-1 rounded border border-primary/40 bg-emerald-50/70 dark:bg-emerald-950/40 text-xs font-semibold text-primary dark:text-emerald-300 hover:border-primary transition-colors whitespace-nowrap">
                                            {{ $nextStep['label'] }}
                                        </button>
                                    @endif
                                </div>
                                @if ($fulfillmentErrorOrderId === $order->id)
                                    @error('fulfillment')
                                        <p role="alert" class="mt-1 text-xs font-medium text-error">{{ $message }}</p>
                                    @enderror
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-2 whitespace-nowrap">
                                <button type="button"
                                        wire:click="openDetailDrawer({{ $order->id }})"
                                        class="min-h-[44px] sm:min-h-0 inline-flex items-center px-3 py-1 rounded border border-hairline hover:border-ink text-xs font-semibold text-ink hover:bg-surface-soft transition-colors">
                                    Details
                                </button>
                                @if ($order->canDownloadReceipt(auth()->user()))
                                    <a href="{{ route('orders.receipt.pdf', $order) }}" class="min-h-[44px] sm:min-h-0 inline-flex items-center px-3 py-1 rounded border border-hairline hover:border-ink text-xs font-medium text-ink transition-colors">
                                        Receipt PDF
                                    </a>
                                @else
                                    <span class="inline-block px-2.5 py-1 text-xs text-muted">No receipt</span>
                                @endif
                                @if ($order->payment_method === 'cod' && $order->payment_status === 'unpaid' && ! in_array($order->order_status, ['expired', 'cancelled'], true))
                                    <button type="button"
                                            wire:click="markCodPaid({{ $order->id }})"
                                            wire:confirm="Confirm COD payment received for {{ $order->order_no }}?"
                                            wire:loading.attr="disabled"
                                            class="min-h-[44px] sm:min-h-0 inline-flex items-center px-3 py-1 rounded border border-emerald-700 dark:border-emerald-500 text-xs font-medium text-emerald-700 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/40 transition-colors">
                                        Mark COD Paid
                                    </button>
                                @endif
                                @if ($order->payment_status === 'paid' && auth()->user()?->isAdmin())
                                    <button type="button" wire:click="openRefundModal({{ $order->id }})" class="min-h-[44px] sm:min-h-0 inline-flex items-center px-3 py-1 rounded border border-error text-error text-xs font-medium hover:bg-red-50 dark:hover:bg-red-950/40 transition-colors">
                                        Refund
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-muted dark:text-slate-400">No orders found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($orders->hasPages())
            <div class="px-5 py-3.5 border-t border-hairline-soft dark:border-slate-700">{{ $orders->links() }}</div>
        @endif
    </div>

    @if ($detailOrder)
        @php
            $detailAddr = $detailOrder->shipping_address_snapshot ?? [];
            $detailNextStep = \App\Livewire\Orders\OrderManagement::nextFulfillmentStep($detailOrder);
            $detailPayLabel = $detailOrder->payment_method === 'stripe'
                ? 'Card / Apple Pay / GrabPay (Stripe)'
                : 'Cash on Delivery (COD)';
            $detailCanCorrectStatus = ! in_array($detailOrder->order_status, ['expired', 'cancelled'], true)
                && ! ($detailOrder->payment_method === 'stripe' && $detailOrder->payment_status === 'unpaid');
            $detailSelectableDefault = in_array($detailOrder->order_status, ['confirmed', 'processing', 'dispatched', 'delivered'], true)
                ? $detailOrder->order_status
                : 'confirmed';
        @endphp
        <div class="fixed inset-0 z-40 flex justify-end bg-slate-950/45 backdrop-blur-[2px]"
             role="dialog" aria-modal="true" aria-labelledby="order-detail-title"
             x-data
             x-trap.noscroll="true"
             @keydown.escape.window="$wire.closeDetailDrawer()"
             @click.self="$wire.closeDetailDrawer()">
            <aside class="w-full max-w-xl h-full bg-canvas border-l border-hairline shadow-2xl flex flex-col overflow-hidden">
                <div class="px-6 py-4 border-b border-hairline flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <p class="text-xs font-bold uppercase tracking-wider text-muted">Order Detail Ledger</p>
                        <h3 id="order-detail-title" class="text-lg font-bold text-ink tabular-nums">{{ $detailOrder->order_no }}</h3>
                        <p class="text-xs text-muted tabular-nums">Placed {{ $detailOrder->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, H:i') }} MYT</p>
                    </div>
                    <button type="button" wire:click="closeDetailDrawer"
                            class="min-h-[44px] min-w-[44px] -mr-2 inline-flex items-center justify-center rounded-lg text-muted hover:text-ink hover:bg-surface-soft"
                            aria-label="Close order details">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-6 space-y-5 text-sm">
                    @php
                        $detailIsCodPayOnDelivery = $detailOrder->payment_method === 'cod'
                            && $detailOrder->payment_status === 'unpaid'
                            && ! in_array($detailOrder->order_status, ['expired', 'cancelled'], true);
                    @endphp
                    <div class="flex flex-wrap items-center gap-2">
                        <x-status-badge :tone="$detailOrder->payment_status === 'paid' ? 'emerald' : ($detailIsCodPayOnDelivery ? 'neutral' : (in_array($detailOrder->payment_status, ['refunded', 'expired'], true) ? 'crimson' : 'amber'))">
                            {{ $detailIsCodPayOnDelivery ? 'COD · Pay on delivery' : strtoupper($detailOrder->payment_method) . ' · ' . ucfirst($detailOrder->payment_status) }}
                        </x-status-badge>
                        <x-status-badge :tone="in_array($detailOrder->order_status, ['confirmed', 'processing', 'dispatched', 'delivered'], true) ? 'emerald' : (in_array($detailOrder->order_status, ['expired', 'cancelled'], true) ? 'crimson' : 'amber')">
                            Fulfillment: {{ ucwords(str_replace('_', ' ', $detailOrder->order_status)) }}
                        </x-status-badge>
                    </div>

                    @if ($fulfillmentErrorOrderId === $detailOrder->id)
                        @error('fulfillment')
                            <div role="alert" class="px-3.5 py-2.5 rounded-lg bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800/60 text-xs font-medium text-red-700 dark:text-red-300">
                                {{ $message }}
                            </div>
                        @enderror
                    @endif

                    <!-- Customer & Shipping Snapshot -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-4 rounded-lg bg-surface-soft border border-hairline text-xs">
                        <div class="space-y-1">
                            <p class="font-bold uppercase tracking-wider text-muted">Customer &amp; Recipient</p>
                            <p class="font-semibold text-ink text-sm">{{ $detailAddr['recipient_name'] ?? $detailOrder->user->name }}</p>
                            <p class="text-body">{{ $detailOrder->user->name }} ({{ $detailOrder->user->email }})</p>
                            @if (!empty($detailAddr['phone']))
                                <p class="text-body tabular-nums">{{ $detailAddr['phone'] }}</p>
                            @endif
                        </div>
                        <div class="space-y-1">
                            <p class="font-bold uppercase tracking-wider text-muted">Shipping Address Snapshot</p>
                            <p class="text-body">
                                {{ $detailAddr['address_line_1'] ?? 'No address recorded' }}@if(!empty($detailAddr['address_line_2'])), {{ $detailAddr['address_line_2'] }}@endif
                            </p>
                            <p class="text-body">
                                {{ trim(($detailAddr['postal_code'] ?? '') . ' ' . ($detailAddr['city'] ?? '') . (!empty($detailAddr['state']) ? ', ' . $detailAddr['state'] : '')) }}
                            </p>
                        </div>
                    </div>

                    @if (!empty($detailOrder->notes))
                        <div class="p-3.5 rounded-lg bg-surface-soft border border-hairline text-xs">
                            <p class="font-semibold text-ink mb-0.5">Customer Delivery Notes</p>
                            <p class="text-body">{{ $detailOrder->notes }}</p>
                        </div>
                    @endif

                    <!-- Itemized Products -->
                    <div class="space-y-2">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-muted">Itemized Order Products</h4>
                        <div class="border border-hairline rounded-lg overflow-hidden">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="border-b border-hairline bg-surface-soft font-semibold text-muted uppercase tracking-wider">
                                        <th class="px-3.5 py-2.5">Product</th>
                                        <th class="px-3 py-2.5 text-center">Qty</th>
                                        <th class="px-3 py-2.5 text-right">Unit</th>
                                        <th class="px-3.5 py-2.5 text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-hairline-soft">
                                    @foreach ($detailOrder->items as $item)
                                        <tr>
                                            <td class="px-3.5 py-2.5">
                                                <p class="font-semibold text-ink">{{ $item->product_name_snapshot }}</p>
                                                @if ($item->product?->sku)
                                                    <p class="text-xs text-muted tabular-nums whitespace-nowrap">SKU: {{ $item->product->sku }}</p>
                                                @endif
                                            </td>
                                            <td class="px-3 py-2.5 text-center font-medium text-ink tabular-nums">{{ $item->quantity }}</td>
                                            <td class="px-3 py-2.5 text-right text-body tabular-nums whitespace-nowrap">RM {{ number_format((float) $item->unit_price, 2) }}</td>
                                            <td class="px-3.5 py-2.5 text-right font-semibold text-ink tabular-nums whitespace-nowrap">RM {{ number_format((float) $item->line_total, 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Totals & Coupon -->
                    <dl class="p-4 rounded-lg bg-surface-soft border border-hairline space-y-2 text-xs">
                        <div class="flex justify-between gap-4">
                            <dt class="text-muted">Subtotal</dt>
                            <dd class="font-medium text-ink tabular-nums whitespace-nowrap">RM {{ number_format((float) $detailOrder->subtotal, 2) }}</dd>
                        </div>
                        @if ((float) $detailOrder->discount_amount > 0)
                            <div class="flex justify-between gap-4 text-primary dark:text-emerald-400">
                                <dt>Coupon Discount @if($detailOrder->coupon) ({{ $detailOrder->coupon->code }}) @endif</dt>
                                <dd class="font-semibold tabular-nums whitespace-nowrap">- RM {{ number_format((float) $detailOrder->discount_amount, 2) }}</dd>
                            </div>
                        @endif
                        <div class="flex justify-between gap-4 pt-2 border-t border-hairline text-sm font-bold text-ink">
                            <dt>Total Amount</dt>
                            <dd class="tabular-nums whitespace-nowrap">RM {{ number_format((float) $detailOrder->total_amount, 2) }}</dd>
                        </div>
                    </dl>

                    <!-- Payment & Reference Metadata -->
                    <div class="p-4 rounded-lg border border-hairline space-y-1.5 text-xs">
                        <p class="font-bold uppercase tracking-wider text-muted">Payment &amp; Settlement Details</p>
                        <p class="text-body">Method: <strong class="text-ink">{{ $detailPayLabel }}</strong></p>
                        <p class="text-body">Paid At: <strong class="text-ink tabular-nums">{{ $detailOrder->paid_at ? $detailOrder->paid_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, H:i') . ' MYT' : 'Not settled' }}</strong></p>
                        @if ($detailOrder->payment?->stripe_payment_intent_id || $detailOrder->payment?->stripe_session_id)
                            <p class="text-body break-all">Reference: <span class="font-mono text-ink">{{ $detailOrder->payment?->stripe_payment_intent_id ?: $detailOrder->payment?->stripe_session_id }}</span></p>
                        @endif
                        @if ($detailOrder->payment_status === 'refunded')
                            <div class="mt-2 p-2.5 rounded bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800/60 text-red-800 dark:text-red-300 space-y-0.5">
                                <p class="font-semibold">Refunded ({{ $detailOrder->payment?->refund_id ?? 'N/A' }})</p>
                                @if (!empty($detailOrder->payment?->refund_reason))
                                    <p>Reason: {{ $detailOrder->payment->refund_reason }}</p>
                                @endif
                            </div>
                        @endif
                    </div>

                    <!-- Guarded Fulfillment Controls -->
                    @if ($detailNextStep || $detailCanCorrectStatus)
                        <div class="p-4 rounded-lg border border-hairline space-y-3">
                            <p class="text-xs font-bold uppercase tracking-wider text-muted">Fulfillment Workflow</p>

                            @if ($detailNextStep)
                                <button type="button"
                                        wire:click="promptFulfillmentStep({{ $detailOrder->id }}, '{{ $detailNextStep['status'] }}')"
                                        wire:loading.attr="disabled"
                                        class="w-full h-10 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold transition-colors">
                                    {{ $detailNextStep['label'] }}
                                </button>
                            @endif

                            @if ($detailCanCorrectStatus)
                                <div x-data="{ chosenStatus: '{{ $detailSelectableDefault }}' }" class="flex flex-col sm:flex-row sm:items-end gap-2 pt-1">
                                    <div class="flex-1">
                                        <label for="drawer-status-select" class="block text-xs font-semibold text-ink mb-1">Update / Override Status</label>
                                        <select id="drawer-status-select" x-model="chosenStatus"
                                                class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-xs text-ink focus:border-ink focus:outline-none">
                                            @foreach (['confirmed', 'processing', 'dispatched', 'delivered', 'cancelled'] as $st)
                                                <option value="{{ $st }}">{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <button type="button"
                                            @click="$wire.promptFulfillmentStep({{ $detailOrder->id }}, chosenStatus)"
                                            class="h-10 px-4 rounded-lg border border-ink text-xs font-semibold text-ink hover:bg-surface-soft transition-colors whitespace-nowrap">
                                        Review Status Change
                                    </button>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                <!-- Drawer Action Footer -->
                <div class="px-6 py-4 border-t border-hairline bg-surface-soft flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($detailOrder->canDownloadReceipt(auth()->user()))
                            <a href="{{ route('orders.receipt.pdf', $detailOrder) }}"
                               class="h-10 px-4 rounded-lg border border-ink text-xs font-semibold text-ink hover:bg-canvas inline-flex items-center transition-colors">
                                Receipt PDF
                            </a>
                        @endif
                        @if ($detailOrder->payment_method === 'cod' && $detailOrder->payment_status === 'unpaid' && ! in_array($detailOrder->order_status, ['expired', 'cancelled'], true))
                            <button type="button"
                                    wire:click="markCodPaid({{ $detailOrder->id }})"
                                    wire:confirm="Confirm COD payment received for {{ $detailOrder->order_no }}?"
                                    class="h-10 px-4 rounded-lg border border-emerald-700 dark:border-emerald-500 text-xs font-semibold text-emerald-700 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/40 transition-colors">
                                Mark COD Paid
                            </button>
                        @endif
                        @if ($detailOrder->payment_status === 'paid' && auth()->user()?->isAdmin())
                            <button type="button"
                                    wire:click="openRefundModal({{ $detailOrder->id }})"
                                    class="h-10 px-4 rounded-lg bg-danger-bg hover:bg-danger-bg-hover text-white text-xs font-semibold transition-colors">
                                Refund Order
                            </button>
                        @endif
                    </div>
                    <button type="button" wire:click="closeDetailDrawer"
                            class="h-10 px-4 rounded-lg border border-hairline bg-canvas text-xs font-medium text-ink hover:bg-surface-soft">
                        Close
                    </button>
                </div>
            </aside>
        </div>
    @endif

    @if ($confirmOrder)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[3px]"
             role="dialog" aria-modal="true" aria-labelledby="confirm-fulfillment-title"
             x-data
             x-trap.noscroll="true"
             @keydown.escape.window="$wire.cancelFulfillmentPrompt()"
             @click.self="$wire.cancelFulfillmentPrompt()">
            <div class="w-full max-w-md bg-canvas border border-hairline rounded-[14px] p-6 shadow-xl space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 id="confirm-fulfillment-title" class="text-lg font-semibold text-ink">Confirm Fulfillment Update</h3>
                        <p class="text-xs text-muted mt-0.5 tabular-nums">{{ $confirmOrder->order_no }} &middot; {{ $confirmOrder->user->name }}</p>
                    </div>
                    <button type="button" wire:click="cancelFulfillmentPrompt" class="p-1.5 rounded-lg text-muted hover:text-ink hover:bg-surface-soft" aria-label="Close confirmation modal">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="p-3.5 rounded-lg bg-surface-soft border border-hairline text-xs space-y-1">
                    <p class="text-body">
                        Update status from
                        <strong class="text-ink">{{ ucwords(str_replace('_', ' ', $confirmOrder->order_status)) }}</strong>
                        to
                        <strong class="text-primary dark:text-emerald-400">{{ ucwords(str_replace('_', ' ', $confirmFulfillmentStatus)) }}</strong>.
                    </p>
                    @if ($confirmFulfillmentStatus === 'cancelled')
                        <p class="text-red-700 dark:text-red-400 font-medium pt-1">
                            Warning: Cancelling this order stops further fulfillment steps.
                        </p>
                    @endif
                </div>

                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="cancelFulfillmentPrompt" class="h-10 px-4 rounded-lg border border-hairline text-sm text-ink hover:bg-surface-soft">Cancel</button>
                    <button type="button" wire:click="confirmFulfillmentStep" wire:loading.attr="disabled" wire:target="confirmFulfillmentStep"
                            class="h-10 px-5 rounded-lg {{ $confirmFulfillmentStatus === 'cancelled' ? 'bg-danger-bg hover:bg-danger-bg-hover text-white' : 'bg-primary hover:bg-primary-active text-on-primary' }} text-sm font-medium transition-colors disabled:opacity-60">
                        <span wire:loading.remove wire:target="confirmFulfillmentStep">Confirm Update</span>
                        <span wire:loading wire:target="confirmFulfillmentStep">Updating...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if ($showRefundModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[3px]"
             role="dialog" aria-modal="true" aria-labelledby="refund-modal-title"
             x-data="{ modalVisible: false }"
             x-init="$nextTick(() => modalVisible = true)"
             x-show="modalVisible"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             x-trap.noscroll="true"
             @keydown.escape.window="$wire.set('showRefundModal', false)"
             @click.self="$wire.set('showRefundModal', false)">
            <div x-show="modalVisible"
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                 x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                 class="w-full max-w-md bg-canvas border border-hairline rounded-[14px] p-6 shadow-xl space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        <h3 id="refund-modal-title" class="text-lg font-semibold text-ink">Process Order Refund</h3>
                        @if ($refundOrder)
                            <div class="mt-2 p-3 rounded-lg bg-surface-soft border border-hairline text-xs space-y-1">
                                <p class="font-semibold text-ink tabular-nums">{{ $refundOrder->order_no }} &middot; RM {{ number_format((float) $refundOrder->total_amount, 2) }}</p>
                                <p class="text-muted">Customer: {{ $refundOrder->user->name }} &middot; Method: <span class="font-semibold text-ink">{{ strtoupper($refundOrder->payment_method) }}</span></p>
                                @if ($refundOrder->items->isNotEmpty())
                                    <ul class="pt-1.5 mt-1.5 border-t border-hairline-soft space-y-0.5 text-body">
                                        @foreach ($refundOrder->items as $refundItem)
                                            <li>{{ $refundItem->quantity }}x {{ $refundItem->product_name_snapshot }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        @endif
                    </div>
                    <button type="button" wire:click="$set('showRefundModal', false)" class="p-1.5 rounded-lg text-muted hover:text-ink hover:bg-surface-soft" aria-label="Close modal">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <p class="px-3 py-2 rounded-lg bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800/60 text-xs text-red-700 dark:text-red-300 font-medium">
                    Notice: Processing this refund will mark the order as refunded and cannot be undone.
                </p>

                <form wire:submit="processRefund" class="space-y-3">
                    <div>
                        <label for="refund-reason-input" class="block text-xs font-semibold text-ink mb-1">Refund Reason</label>
                        <textarea id="refund-reason-input" rows="3" wire:model="refundReason"
                                  @error('refundReason') aria-invalid="true" aria-describedby="refund-reason-error" @enderror
                                  class="w-full px-3 py-2 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none"></textarea>
                        @error('refundReason') <p id="refund-reason-error" role="alert" class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="$set('showRefundModal', false)" class="h-10 px-4 rounded-lg border border-hairline text-sm text-ink hover:bg-surface-soft">Cancel</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="processRefund" class="h-10 px-5 rounded-lg bg-danger-bg hover:bg-danger-bg-hover text-white text-sm font-medium transition-colors disabled:opacity-60">
                            <span wire:loading.remove wire:target="processRefund">Confirm Refund</span>
                            <span wire:loading wire:target="processRefund">Processing...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
