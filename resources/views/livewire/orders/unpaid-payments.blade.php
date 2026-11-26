<div class="max-w-[1360px] mx-auto space-y-6">
    <div class="bg-canvas border border-hairline rounded-[14px] p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-lg font-semibold text-ink">Monitor Unpaid Payments</h2>
            <p class="text-sm text-muted">Track unpaid Stripe {{ $reserveMinutes }}-minute stock holds and pending COD collections.</p>
        </div>

        <button type="button" wire:click="runExpiryCleanup"
                wire:loading.attr="disabled"
                wire:target="runExpiryCleanup"
                class="h-10 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium disabled:opacity-60">
            <span wire:loading.remove wire:target="runExpiryCleanup">Run Expiry Cleanup / Release Stock</span>
            <span wire:loading wire:target="runExpiryCleanup">Releasing...</span>
        </button>
    </div>

    @if (session('status'))
        <div role="status" aria-live="polite" class="px-4 py-3 rounded-lg bg-canvas border border-hairline text-sm font-medium text-ink">
            {{ session('status') }}
        </div>
    @endif

    <div class="bg-canvas border border-hairline rounded-[14px] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-hairline bg-surface-soft text-xs font-semibold text-muted uppercase tracking-wider">
                        <th class="px-5 py-3.5">Order No</th>
                        <th class="px-5 py-3.5">Customer</th>
                        <th class="px-5 py-3.5">Method</th>
                        <th class="px-5 py-3.5">Amount</th>
                        <th class="px-5 py-3.5">Reservation Expiry</th>
                        <th class="px-5 py-3.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-hairline-soft text-sm">
                    @forelse ($unpaidOrders as $order)
                        <tr>
                            <td class="px-5 py-3.5 font-semibold text-ink tabular-nums">{{ $order->order_no }}</td>
                            <td class="px-5 py-3.5 text-body">{{ $order->user->name }}</td>
                            <td class="px-5 py-3.5 uppercase text-xs font-semibold text-ink">{{ $order->payment_method }}</td>
                            <td class="px-5 py-3.5 font-bold text-ink tabular-nums">RM {{ number_format((float) $order->total_amount, 2) }}</td>
                            <td class="px-5 py-3.5 text-xs tabular-nums">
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
                            <td class="px-5 py-3.5">
                                <x-status-badge :tone="in_array($order->order_status, ['expired', 'cancelled'], true) ? 'crimson' : 'amber'">
                                    {{ ucwords(str_replace('_', ' ', $order->order_status)) }}
                                </x-status-badge>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-muted">No unpaid orders pending.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($unpaidOrders->hasPages())
            <div class="px-5 py-3.5 border-t border-hairline-soft">{{ $unpaidOrders->links() }}</div>
        @endif
    </div>
</div>
