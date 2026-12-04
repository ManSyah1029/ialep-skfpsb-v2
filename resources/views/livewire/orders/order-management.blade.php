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
                                {{ $order->order_no }}
                                <p class="text-xs font-normal text-muted">{{ $order->created_at->format('d M Y H:i') }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-ink">{{ $order->user->name }}</p>
                                <p class="text-xs text-muted">{{ $order->user->email }}</p>
                            </td>
                            <td class="px-5 py-3.5 font-bold text-ink tabular-nums">RM {{ number_format((float) $order->total_amount, 2) }}</td>
                            <td class="px-5 py-3.5 text-xs">
                                @php
                                    $payBadge = match($order->payment_status) {
                                        'paid' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800/60',
                                        'refunded', 'expired' => 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/50 dark:text-red-300 dark:border-red-800/60',
                                        default => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800/60',
                                    };
                                @endphp
                                <span class="px-2.5 py-0.5 rounded-full font-semibold border whitespace-nowrap {{ $payBadge }}">
                                    {{ strtoupper($order->payment_method) }} · {{ ucfirst($order->payment_status) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                @if (!in_array($order->order_status, ['expired', 'cancelled'], true))
                                    <select wire:change="updateFulfillment({{ $order->id }}, $event.target.value)"
                                            aria-label="Fulfillment status for {{ $order->order_no }}"
                                            class="h-8 px-2 rounded border border-hairline bg-canvas text-xs text-ink">
                                        @foreach (['pending_payment', 'confirmed', 'processing', 'dispatched', 'delivered'] as $st)
                                            <option value="{{ $st }}" @selected($order->order_status === $st)>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <span class="text-xs font-semibold text-red-700 dark:text-red-400">{{ ucfirst($order->order_status) }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-2 whitespace-nowrap">
                                @if ($order->canDownloadReceipt(auth()->user()))
                                    <a href="{{ route('orders.receipt.pdf', $order) }}" class="inline-block px-3 py-1 rounded border border-hairline hover:border-ink text-xs font-medium text-ink transition-colors">
                                        Receipt PDF
                                    </a>
                                @else
                                    <span class="inline-block px-2.5 py-1 text-xs text-muted">No receipt</span>
                                @endif
                                @if ($order->payment_method === 'cod' && $order->payment_status === 'unpaid')
                                    <button type="button"
                                            wire:click="markCodPaid({{ $order->id }})"
                                            wire:confirm="Confirm COD payment received for {{ $order->order_no }}?"
                                            wire:loading.attr="disabled"
                                            class="px-3 py-1 rounded border border-emerald-700 dark:border-emerald-500 text-xs font-medium text-emerald-700 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/40 transition-colors">
                                        Mark COD Paid
                                    </button>
                                @endif
                                @if ($order->payment_status === 'paid' && auth()->user()?->isAdmin())
                                    <button type="button" wire:click="openRefundModal({{ $order->id }})" class="px-3 py-1 rounded border border-error text-error text-xs font-medium hover:bg-red-50 dark:hover:bg-red-950/40 transition-colors">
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

    @if ($showRefundModal)
        @php
            $refundOrder = $orders->firstWhere('id', $refundOrderId);
        @endphp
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
             @keydown.escape.window="$wire.set('showRefundModal', false)">
            <div x-show="modalVisible"
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                 x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                 class="w-full max-w-md bg-canvas border border-hairline rounded-[14px] p-6 shadow-xl space-y-4">
                <div>
                    <h3 id="refund-modal-title" class="text-lg font-semibold text-ink">Process Order Refund</h3>
                    @if ($refundOrder)
                        <div class="mt-2 p-3 rounded-lg bg-surface-soft border border-hairline text-xs space-y-1">
                            <p class="font-semibold text-ink tabular-nums">{{ $refundOrder->order_no }} &middot; RM {{ number_format((float) $refundOrder->total_amount, 2) }}</p>
                            <p class="text-muted">Customer: {{ $refundOrder->user->name }} &middot; Method: <span class="font-semibold text-ink">{{ strtoupper($refundOrder->payment_method) }}</span></p>
                        </div>
                    @endif
                </div>

                <p class="px-3 py-2 rounded-lg bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800/60 text-xs text-red-700 dark:text-red-300 font-medium">
                    Notice: Processing this refund will mark the order as refunded and cannot be undone.
                </p>

                <form wire:submit="processRefund" class="space-y-3">
                    <div>
                        <label for="refund-reason-input" class="block text-xs font-semibold text-ink mb-1">Refund Reason</label>
                        <textarea id="refund-reason-input" rows="3" wire:model="refundReason" class="w-full px-3 py-2 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none"></textarea>
                        @error('refundReason') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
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
