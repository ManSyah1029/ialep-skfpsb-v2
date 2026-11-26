<div class="max-w-[1360px] mx-auto space-y-6">
    <!-- Quick Actions Header -->
    <div class="bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] px-5 py-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h2 class="text-lg font-semibold text-ink dark:text-slate-100">Centralized Operations &amp; Analytics</h2>
            <p class="text-sm text-muted dark:text-slate-400">
                Live herd, inventory, and commercial telemetry &middot;
                <span class="tabular-nums">{{ now('Asia/Kuala_Lumpur')->format('D, d M Y · H:i') }} MYT</span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('inventory.feeding') }}" class="h-10 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium inline-flex items-center">
                + Log Daily Feed
            </a>
            <a href="{{ route('logistics.vouchers') }}" class="h-10 px-4 rounded-lg border border-ink dark:border-slate-500 text-ink dark:text-slate-100 text-sm font-medium inline-flex items-center hover:bg-surface-soft dark:hover:bg-slate-700">
                CTV / SIV Hub
            </a>
            <a href="{{ route('reports.index') }}" class="h-10 px-4 rounded-lg border border-hairline dark:border-slate-700 text-ink dark:text-slate-100 text-sm font-medium inline-flex items-center hover:bg-surface-soft dark:hover:bg-slate-700">
                Export Reports
            </a>
        </div>
    </div>

    <!-- Livestock KPIs -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] px-5 py-4">
            <p class="text-xs font-medium text-muted dark:text-slate-400">Active Cattle</p>
            <p class="mt-1.5 text-2xl font-bold text-ink dark:text-slate-100 tabular-nums">{{ number_format($activeCattleCount) }}</p>
            <p class="mt-1 text-xs text-muted dark:text-slate-400">Across all operating units</p>
        </div>
        <div class="bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] px-5 py-4">
            <p class="text-xs font-medium text-muted dark:text-slate-400">Calvings (Month)</p>
            <p class="mt-1.5 text-2xl font-bold text-ink dark:text-slate-100 tabular-nums">{{ number_format($calvingsThisMonth) }}</p>
            <p class="mt-1 text-xs text-muted dark:text-slate-400">LCC registered this month</p>
        </div>
        <div class="bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] px-5 py-4">
            <p class="text-xs font-medium text-muted dark:text-slate-400">Mortalities (Month)</p>
            <p class="mt-1.5 text-2xl font-bold text-ink dark:text-slate-100 tabular-nums">{{ number_format($mortalitiesThisMonth) }}</p>
            <p class="mt-1 text-xs text-muted dark:text-slate-400">LMC logged this month</p>
        </div>
        <div class="bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] px-5 py-4">
            <p class="text-xs font-medium text-muted dark:text-slate-400">Pending Vouchers</p>
            <p class="mt-1.5 text-2xl font-bold {{ $pendingVouchersCount > 0 ? 'text-primary' : 'text-ink dark:text-slate-100' }} tabular-nums">{{ number_format($pendingVouchersCount) }}</p>
            <p class="mt-1 text-xs text-muted dark:text-slate-400">CTV / SIV / CRF in workflow</p>
        </div>
    </div>

    <!-- Commercial & Inventory KPIs -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] px-5 py-4">
            <p class="text-xs font-medium text-muted dark:text-slate-400">Paid Revenue</p>
            <p class="mt-1.5 text-2xl font-bold text-ink dark:text-slate-100 tabular-nums">RM {{ number_format($paidRevenue, 2) }}</p>
            <p class="mt-1 text-xs text-muted dark:text-slate-400">Settled Stripe &amp; COD orders</p>
        </div>
        <div class="bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] px-5 py-4">
            <p class="text-xs font-medium text-muted dark:text-slate-400">Unpaid Orders</p>
            <p class="mt-1.5 text-2xl font-bold {{ $unpaidOrdersCount > 0 ? 'text-primary' : 'text-ink dark:text-slate-100' }} tabular-nums">{{ number_format($unpaidOrdersCount) }}</p>
            <p class="mt-1 text-xs text-muted dark:text-slate-400"><a href="{{ route('orders.unpaid') }}" class="underline">Monitor unpaid</a></p>
        </div>
        <div class="bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] px-5 py-4">
            <p class="text-xs font-medium text-muted dark:text-slate-400">Low-Stock Products</p>
            <p class="mt-1.5 text-2xl font-bold {{ $lowStockCount > 0 ? 'text-primary' : 'text-ink dark:text-slate-100' }} tabular-nums">{{ number_format($lowStockCount) }}</p>
            <p class="mt-1 text-xs text-muted dark:text-slate-400"><a href="{{ route('inventory.products') }}" class="underline">Check stock</a></p>
        </div>
        <div class="bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] px-5 py-4">
            <p class="text-xs font-medium text-muted dark:text-slate-400">Farm Feed Consumed</p>
            <p class="mt-1.5 text-2xl font-bold text-ink dark:text-slate-100 tabular-nums">{{ number_format($feedConsumedThisMonth, 1) }}</p>
            <p class="mt-1 text-xs text-muted dark:text-slate-400">Units fed this month</p>
        </div>
    </div>

    <!-- Charts -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6"
         wire:ignore
         x-data="{
            monthly: @js($monthlySeries),
            herd: @js($herdByUnit),
            revChart: null,
            herdChart: null,
            init() {
                const renderCharts = () => {
                    if (typeof Chart === 'undefined') return;
                    const isDark = document.documentElement.classList.contains('dark');
                    const textColor = isDark ? '#cbd5e1' : '#3f3f3f';
                    const gridColor = isDark ? '#334155' : '#ebebeb';

                    if (this.revChart) this.revChart.destroy();
                    if (this.herdChart) this.herdChart.destroy();

                    const revCtx = this.$refs.revCanvas.getContext('2d');
                    this.revChart = new Chart(revCtx, {
                        type: 'bar',
                        data: {
                            labels: this.monthly.map(m => m.label),
                            datasets: [
                                {
                                    label: 'Paid Revenue (RM)',
                                    data: this.monthly.map(m => m.revenue),
                                    backgroundColor: '#ff385c',
                                    borderRadius: 6,
                                },
                                {
                                    label: 'Orders Count',
                                    data: this.monthly.map(m => m.orders),
                                    backgroundColor: isDark ? '#64748b' : '#222222',
                                    borderRadius: 6,
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            plugins: { legend: { labels: { color: textColor } } },
                            scales: {
                                x: { ticks: { color: textColor }, grid: { color: gridColor } },
                                y: { ticks: { color: textColor }, grid: { color: gridColor } }
                            }
                        }
                    });

                    const herdCtx = this.$refs.herdCanvas.getContext('2d');
                    this.herdChart = new Chart(herdCtx, {
                        type: 'doughnut',
                        data: {
                            labels: this.herd.map(h => h.name),
                            datasets: [{
                                data: this.herd.map(h => h.count),
                                backgroundColor: ['#ff385c', '#222222', '#6a6a6a', '#92174d', '#460479'],
                                borderWidth: 0
                            }]
                        },
                        options: {
                            responsive: true,
                            plugins: { legend: { position: 'bottom', labels: { color: textColor } } }
                        }
                    });
                };

                if (typeof Chart === 'undefined') {
                    const s = document.createElement('script');
                    s.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js';
                    s.onload = renderCharts;
                    document.head.appendChild(s);
                } else {
                    renderCharts();
                }

                window.addEventListener('theme-changed', renderCharts);
            }
         }">
        <section class="lg:col-span-7 bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] p-5">
            <h3 class="text-base font-semibold text-ink dark:text-slate-100 mb-4">Monthly Revenue &amp; Orders</h3>
            <canvas x-ref="revCanvas" height="140"></canvas>
        </section>

        <section class="lg:col-span-5 bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] p-5">
            <h3 class="text-base font-semibold text-ink dark:text-slate-100 mb-4">Active Herd by Operating Unit</h3>
            <canvas x-ref="herdCanvas" height="180"></canvas>
        </section>
    </div>

    <!-- Recent Orders & Vouchers -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] p-5 space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-semibold text-ink dark:text-slate-100">Recent Commercial Orders</h3>
                <a href="{{ route('orders.index') }}" class="text-xs font-medium text-primary underline">View all</a>
            </div>
            <div class="divide-y divide-hairline-soft dark:divide-slate-700 text-sm">
                @forelse ($recentOrders as $order)
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <div>
                            <p class="font-semibold text-ink dark:text-slate-100 tabular-nums">{{ $order->order_no }}</p>
                            <p class="text-xs text-muted dark:text-slate-400">{{ $order->user->name }} &middot; {{ strtoupper($order->payment_method) }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-semibold text-ink dark:text-slate-100 tabular-nums">RM {{ number_format((float) $order->total_amount, 2) }}</p>
                            <p class="text-xs text-muted dark:text-slate-400">{{ ucfirst($order->payment_status) }}</p>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-muted dark:text-slate-400 py-4">No orders yet.</p>
                @endforelse
            </div>
        </section>

        <section class="bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] p-5 space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-semibold text-ink dark:text-slate-100">Recent Transfer Vouchers</h3>
                <a href="{{ route('logistics.vouchers') }}" class="text-xs font-medium text-primary underline">View all</a>
            </div>
            <div class="divide-y divide-hairline-soft dark:divide-slate-700 text-sm">
                @forelse ($recentVouchers as $v)
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <div>
                            <a href="{{ route('logistics.vouchers.show', $v) }}" class="font-semibold text-ink dark:text-slate-100 hover:text-primary underline tabular-nums">{{ $v->voucher_no }}</a>
                            <p class="text-xs text-muted dark:text-slate-400">{{ $v->sourceUnit?->name ?? 'External' }} &rarr; {{ $v->destinationUnit?->name ?? 'Buyer' }}</p>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold border border-hairline dark:border-slate-600 bg-surface-soft dark:bg-slate-900 text-ink dark:text-slate-200">
                            {{ ucfirst($v->workflow_status) }}
                        </span>
                    </div>
                @empty
                    <p class="text-xs text-muted dark:text-slate-400 py-4">No vouchers yet.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
