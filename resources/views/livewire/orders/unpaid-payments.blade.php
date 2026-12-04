<div class="max-w-[1360px] mx-auto space-y-6">
    <div class="bg-canvas border border-hairline rounded-[14px] p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-lg font-semibold text-ink">Monitor Unpaid Payments</h2>
            <p class="text-sm text-muted">Track unpaid Stripe {{ $reserveMinutes }}-minute stock holds and pending COD collections.</p>
        </div>

        <button type="button" wire:click="runExpiryCleanup"
                wire:loading.attr="disabled"
                wire:target="runExpiryCleanup"
                class="min-h-[44px] sm:h-10 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium whitespace-nowrap shrink-0 disabled:opacity-60">
            <span wire:loading.remove wire:target="runExpiryCleanup">Run Expiry Cleanup / Release Stock</span>
            <span wire:loading wire:target="runExpiryCleanup">Releasing...</span>
        </button>
    </div>

    @if (session('status'))
        <div role="status" aria-live="polite" class="px-4 py-3 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-sm font-medium text-emerald-900 dark:text-emerald-200">
            {{ session('status') }}
        </div>
    @endif

    @if (session('error'))
        <div role="alert" class="px-4 py-3 rounded-lg bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800/60 text-sm font-medium text-red-700 dark:text-red-300">
            {{ session('error') }}
        </div>
    @endif

    <div class="bg-canvas border border-hairline rounded-[14px] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-hairline bg-surface-soft text-xs font-semibold text-muted uppercase tracking-wider">
                        <th class="px-3.5 py-3">Order No</th>
                        <th class="px-3.5 py-3">Customer</th>
                        <th class="px-3.5 py-3">Method</th>
                        <th class="px-3.5 py-3">Amount</th>
                        <th class="px-3.5 py-3">Reservation Expiry</th>
                        <th class="px-3.5 py-3">Status</th>
                        <th class="px-3.5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-hairline-soft text-sm">
                    @forelse ($unpaidOrders as $order)
                        <tr class="hover:bg-surface-soft/50 transition-colors">
                            <td class="px-3.5 py-3 font-semibold text-ink tabular-nums whitespace-nowrap">{{ $order->order_no }}</td>
                            <td class="px-3.5 py-3 text-body">{{ $order->user->name }}</td>
                            <td class="px-3.5 py-3 uppercase text-xs font-semibold text-ink">{{ $order->payment_method }}</td>
                            <td class="px-3.5 py-3 font-bold text-ink tabular-nums whitespace-nowrap">RM {{ number_format((float) $order->total_amount, 2) }}</td>
                            <td class="px-3.5 py-3 text-xs tabular-nums">
                                @if ($order->payment_method === 'stripe' && $order->reservation_expires_at)
                                    <div x-data="{
                                            expiresAt: {{ $order->reservation_expires_at->timestamp }},
                                            remaining: '',
                                            _timer: null,
                                            tick() {
                                                const diff = this.expiresAt - Math.floor(Date.now() / 1000);
                                                if (diff <= 0) {
                                                    this.remaining = 'Expired (Ready to release)';
                                                    if (this._timer) { clearInterval(this._timer); this._timer = null; }
                                                    return;
                                                }
                                                const m = Math.floor(diff / 60);
                                                const s = diff % 60;
                                                this.remaining = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0') + ' left';
                                            },
                                            init() {
                                                this.tick();
                                                this._timer = setInterval(() => this.tick(), 1000);
                                            },
                                            destroy() {
                                                if (this._timer) { clearInterval(this._timer); this._timer = null; }
                                            }
                                        }"
                                        class="font-semibold text-amber-700 dark:text-amber-400">
                                        <span x-text="remaining"></span>
                                    </div>
                                @else
                                    <span class="text-muted">COD on delivery</span>
                                @endif
                            </td>
                            <td class="px-3.5 py-3">
                                <x-status-badge :tone="in_array($order->order_status, ['expired', 'cancelled'], true) ? 'crimson' : ($order->payment_method === 'cod' ? 'neutral' : 'amber')">
                                    {{ $order->payment_method === 'cod' ? 'Pay on Delivery' : ucwords(str_replace('_', ' ', $order->order_status)) }}
                                </x-status-badge>
                            </td>
                            <td class="px-3.5 py-3 text-right space-x-1.5 whitespace-nowrap">
                                <a href="{{ route('orders.index', ['order' => $order->id]) }}"
                                   class="min-h-[44px] sm:min-h-0 inline-flex items-center px-2.5 py-1 rounded border border-hairline hover:border-ink text-xs font-medium text-ink transition-colors">
                                    View Order
                                </a>
                                @if ($order->payment_method === 'cod' && ! in_array($order->order_status, ['cancelled', 'expired'], true))
                                    <button type="button"
                                            wire:click="promptAction({{ $order->id }}, 'cod_paid')"
                                            class="min-h-[44px] sm:min-h-0 inline-flex items-center px-2.5 py-1 rounded border border-emerald-700 dark:border-emerald-500 text-xs font-medium text-emerald-700 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/40 transition-colors">
                                        Mark COD Paid
                                    </button>
                                @elseif ($order->payment_method === 'stripe' && $order->reservation_expires_at && $order->reservation_expires_at->isPast())
                                    <button type="button"
                                            wire:click="promptAction({{ $order->id }}, 'release_hold')"
                                            class="min-h-[44px] sm:min-h-0 inline-flex items-center px-2.5 py-1 rounded border border-error text-error text-xs font-medium hover:bg-red-50 dark:hover:bg-red-950/40 transition-colors">
                                        Release Hold
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-sm text-muted">No unpaid orders pending.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($unpaidOrders->hasPages())
            <div class="px-5 py-3.5 border-t border-hairline-soft">{{ $unpaidOrders->links() }}</div>
        @endif
    </div>

    @if ($confirmActionOrder)
        @php
            $isRelease = $confirmActionType === 'release_hold';
        @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[3px]"
             role="dialog" aria-modal="true" aria-labelledby="unpaid-action-title"
             x-data
             x-trap.noscroll="true"
             @keydown.escape.window="$wire.cancelActionPrompt()"
             @click.self="$wire.cancelActionPrompt()">
            <div class="w-full max-w-md bg-canvas border border-hairline rounded-[14px] p-6 shadow-xl space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 id="unpaid-action-title" class="text-lg font-semibold text-ink">
                            {{ $isRelease ? 'Release Expired Stock Hold' : 'Confirm COD Payment Collection' }}
                        </h3>
                        <p class="text-xs text-muted mt-0.5 tabular-nums">{{ $confirmActionOrder->order_no }} &middot; RM {{ number_format((float) $confirmActionOrder->total_amount, 2) }}</p>
                    </div>
                    <button type="button" wire:click="cancelActionPrompt" class="min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-lg text-muted hover:text-ink hover:bg-surface-soft" aria-label="Close confirmation modal">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <p class="text-xs text-body">
                    @if ($isRelease)
                        This will expire <strong class="text-ink">{{ $confirmActionOrder->order_no }}</strong> and immediately return its reserved items to commercial inventory.
                    @else
                        Confirm that Cash on Delivery payment has been collected from <strong class="text-ink">{{ $confirmActionOrder->user->name }}</strong>.
                    @endif
                </p>

                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="cancelActionPrompt" class="h-10 px-4 rounded-lg border border-hairline text-sm text-ink hover:bg-surface-soft">Cancel</button>
                    <button type="button" wire:click="confirmAction" wire:loading.attr="disabled" wire:target="confirmAction"
                            class="h-10 px-5 rounded-lg {{ $isRelease ? 'bg-danger-bg hover:bg-danger-bg-hover text-white' : 'bg-primary hover:bg-primary-active text-on-primary' }} text-sm font-medium transition-colors disabled:opacity-60">
                        <span wire:loading.remove wire:target="confirmAction">{{ $isRelease ? 'Release Hold' : 'Mark Paid' }}</span>
                        <span wire:loading wire:target="confirmAction">Processing...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
