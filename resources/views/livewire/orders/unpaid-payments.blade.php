<div class="max-w-[1360px] mx-auto space-y-6">
    <div class="bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-lg font-semibold text-ink dark:text-slate-100">Monitor Unpaid Payments</h2>
            <p class="text-sm text-muted dark:text-slate-400">Track unpaid Stripe 5-minute stock holds and pending COD collections.</p>
        </div>

        <button type="button" wire:click="runExpiryCleanup"
                class="h-10 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium">
            Run Expiry Cleanup / Release Stock
        </button>
    </div>

    @if (session('status'))
        <div class="px-4 py-3 rounded-lg bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 text-sm font-medium text-ink dark:text-slate-100">
            {{ session('status') }}
        </div>
    @endif

    <div class="bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-hairline dark:border-slate-700 bg-surface-soft dark:bg-slate-900 text-xs font-semibold text-muted dark:text-slate-400 uppercase tracking-wider">
                        <th class="px-5 py-3.5">Order No</th>
                        <th class="px-5 py-3.5">Customer</th>
                        <th class="px-5 py-3.5">Method</th>
                        <th class="px-5 py-3.5">Amount</th>
                        <th class="px-5 py-3.5">Reservation Expiry</th>
                        <th class="px-5 py-3.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-hairline-soft dark:divide-slate-700 text-sm">
                    @forelse ($unpaidOrders as $order)
                        <tr>
                            <td class="px-5 py-3.5 font-semibold text-ink dark:text-slate-100 tabular-nums">{{ $order->order_no }}</td>
                            <td class="px-5 py-3.5 text-body dark:text-slate-300">{{ $order->user->name }}</td>
                            <td class="px-5 py-3.5 uppercase text-xs font-semibold text-ink dark:text-slate-200">{{ $order->payment_method }}</td>
                            <td class="px-5 py-3.5 font-bold text-ink dark:text-slate-100 tabular-nums">RM {{ number_format((float) $order->total_amount, 2) }}</td>
                            <td class="px-5 py-3.5 text-xs tabular-nums">
                                @if ($order->payment_method === 'stripe' && $order->reservation_expires_at)
                                    <div x-data="{
                                            expiresAt: {{ $order->reservation_expires_at->timestamp }},
                                            remaining: '',
                                            tick() {
                                                const diff = this.expiresAt - Math.floor(Date.now() / 1000);
                                                if (diff <= 0) { this.remaining = 'Expired (Ready to release)'; return; }
                                                const m = Math.floor(diff / 60);
                                                const s = diff % 60;
                                                this.remaining = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0') + ' left';
                                            }
                                        }"
                                        x-init="tick(); setInterval(() => tick(), 1000)"
                                        class="font-semibold text-primary">
                                        <span x-text="remaining"></span>
                                    </div>
                                @else
                                    <span class="text-muted dark:text-slate-400">COD on delivery</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold border border-hairline dark:border-slate-600 bg-surface-soft dark:bg-slate-900 text-ink dark:text-slate-200">
                                    {{ ucwords(str_replace('_', ' ', $order->order_status)) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-muted dark:text-slate-400">No unpaid orders pending.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($unpaidOrders->hasPages())
            <div class="px-5 py-3.5 border-t border-hairline-soft dark:border-slate-700">{{ $unpaidOrders->links() }}</div>
        @endif
    </div>
</div>
