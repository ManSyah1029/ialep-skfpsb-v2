<div class="max-w-[1360px] mx-auto space-y-6">
    <div class="bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold text-ink dark:text-slate-100">Orders &amp; Fulfillment</h2>
                <p class="text-sm text-muted dark:text-slate-400">Manage commercial order fulfillment, COD collections, and Admin refunds.</p>
            </div>
            <a href="{{ route('orders.unpaid') }}" class="h-10 px-4 rounded-lg border border-ink dark:border-slate-500 text-sm font-medium text-ink dark:text-slate-100 inline-flex items-center hover:bg-surface-soft dark:hover:bg-slate-700">
                Monitor Unpaid Payments
            </a>
        </div>

        @if (session('status'))
            <div class="px-4 py-3 rounded-lg bg-surface-soft dark:bg-slate-900 border border-hairline dark:border-slate-700 text-sm font-medium text-ink dark:text-slate-100">
                {{ session('status') }}
            </div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search order no or customer..."
                   class="h-10 px-3.5 rounded-lg border border-hairline dark:border-slate-700 bg-canvas dark:bg-slate-900 text-sm text-ink dark:text-slate-100">
            <select wire:model.live="statusFilter" class="h-10 px-3.5 rounded-lg border border-hairline dark:border-slate-700 bg-canvas dark:bg-slate-900 text-sm text-ink dark:text-slate-100">
                <option value="">All Order Statuses</option>
                <option value="pending_payment">Pending Payment</option>
                <option value="confirmed">Confirmed</option>
                <option value="processing">Processing</option>
                <option value="dispatched">Dispatched</option>
                <option value="delivered">Delivered</option>
                <option value="expired">Expired</option>
                <option value="cancelled">Cancelled</option>
            </select>
            <select wire:model.live="paymentFilter" class="h-10 px-3.5 rounded-lg border border-hairline dark:border-slate-700 bg-canvas dark:bg-slate-900 text-sm text-ink dark:text-slate-100">
                <option value="">All Payment Statuses</option>
                <option value="unpaid">Unpaid</option>
                <option value="paid">Paid</option>
                <option value="expired">Expired</option>
                <option value="refunded">Refunded</option>
            </select>
        </div>
    </div>

    <div class="bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-hairline dark:border-slate-700 bg-surface-soft dark:bg-slate-900 text-xs font-semibold text-muted dark:text-slate-400 uppercase tracking-wider">
                        <th class="px-5 py-3.5">Order No</th>
                        <th class="px-5 py-3.5">Customer</th>
                        <th class="px-5 py-3.5">Total</th>
                        <th class="px-5 py-3.5">Payment</th>
                        <th class="px-5 py-3.5">Fulfillment</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-hairline-soft dark:divide-slate-700 text-sm">
                    @forelse ($orders as $order)
                        <tr class="hover:bg-surface-soft/50 dark:hover:bg-slate-700/40 transition-colors">
                            <td class="px-5 py-3.5 font-semibold text-ink dark:text-slate-100 tabular-nums">
                                {{ $order->order_no }}
                                <p class="text-xs font-normal text-muted dark:text-slate-400">{{ $order->created_at->format('d M Y H:i') }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-ink dark:text-slate-100">{{ $order->user->name }}</p>
                                <p class="text-xs text-muted dark:text-slate-400">{{ $order->user->email }}</p>
                            </td>
                            <td class="px-5 py-3.5 font-bold text-ink dark:text-slate-100 tabular-nums">RM {{ number_format((float) $order->total_amount, 2) }}</td>
                            <td class="px-5 py-3.5 text-xs">
                                <span class="px-2.5 py-0.5 rounded-full font-semibold border border-hairline dark:border-slate-600 {{ $order->payment_status === 'paid' ? 'bg-surface-soft dark:bg-slate-900 text-ink dark:text-slate-100' : 'text-primary border-primary/30 bg-primary/10' }}">
                                    {{ strtoupper($order->payment_method) }} · {{ ucfirst($order->payment_status) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                @if (!in_array($order->order_status, ['expired', 'cancelled'], true))
                                    <select wire:change="updateFulfillment({{ $order->id }}, $event.target.value)"
                                            class="h-8 px-2 rounded border border-hairline dark:border-slate-700 bg-canvas dark:bg-slate-900 text-xs text-ink dark:text-slate-100">
                                        @foreach (['pending_payment', 'confirmed', 'processing', 'dispatched', 'delivered'] as $st)
                                            <option value="{{ $st }}" @selected($order->order_status === $st)>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <span class="text-xs font-semibold text-muted dark:text-slate-400">{{ ucfirst($order->order_status) }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-2 whitespace-nowrap">
                                @if ($order->payment_method === 'cod' && $order->payment_status === 'unpaid')
                                    <button type="button" wire:click="markCodPaid({{ $order->id }})" class="px-3 py-1 rounded border border-ink dark:border-slate-500 text-xs font-medium text-ink dark:text-slate-100">
                                        Mark COD Paid
                                    </button>
                                @endif
                                @if ($order->payment_status === 'paid' && auth()->user()?->isAdmin())
                                    <button type="button" wire:click="openRefundModal({{ $order->id }})" class="px-3 py-1 rounded border border-error text-error text-xs font-medium">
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
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" role="dialog" aria-modal="true">
            <div class="w-full max-w-md bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] p-6 shadow-xl space-y-4">
                <h3 class="text-lg font-semibold text-ink dark:text-slate-100">Process Order Refund</h3>
                <form wire:submit="processRefund" class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-ink dark:text-slate-200 mb-1">Refund Reason</label>
                        <textarea rows="3" wire:model="refundReason" class="w-full px-3 py-2 rounded-lg border border-hairline dark:border-slate-700 bg-canvas dark:bg-slate-900 text-sm text-ink dark:text-slate-100"></textarea>
                        @error('refundReason') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="$set('showRefundModal', false)" class="h-10 px-4 rounded-lg border border-hairline dark:border-slate-700 text-sm text-ink dark:text-slate-100">Cancel</button>
                        <button type="submit" class="h-10 px-5 rounded-lg bg-error text-white text-sm font-medium">Confirm Refund</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
