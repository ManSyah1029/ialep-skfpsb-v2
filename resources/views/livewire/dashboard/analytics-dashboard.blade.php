<div class="max-w-[1360px] mx-auto space-y-6">
    <!-- Quick Actions Header -->
    <div class="bg-canvas border border-hairline rounded-[14px] px-5 py-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h2 class="text-lg font-semibold text-ink">Centralized Operations &amp; Analytics</h2>
            <p class="text-sm text-muted">
                Live herd, inventory, and commercial telemetry &middot;
                <span class="tabular-nums">{{ now('Asia/Kuala_Lumpur')->format('D, d M Y · H:i') }} MYT</span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 flex-shrink-0">
            <a href="{{ route('inventory.feeding') }}" class="min-h-[44px] sm:h-10 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium inline-flex items-center whitespace-nowrap shrink-0 motion-safe:transition-all duration-150 active:scale-[0.98]">
                + Log Daily Feed
            </a>
            <a href="{{ route('logistics.vouchers') }}" class="min-h-[44px] sm:h-10 px-4 rounded-lg border border-hairline hover:border-ink text-ink text-sm font-medium inline-flex items-center whitespace-nowrap shrink-0 hover:bg-surface-soft motion-safe:transition-all duration-150 active:scale-[0.98]">
                CTV / SIV Hub
            </a>
            <a href="{{ route('reports.index') }}" class="min-h-[44px] sm:h-10 px-4 rounded-lg border border-hairline hover:border-ink text-ink text-sm font-medium inline-flex items-center whitespace-nowrap shrink-0 hover:bg-surface-soft motion-safe:transition-all duration-150 active:scale-[0.98]">
                Export Reports
            </a>
        </div>
    </div>

    <!-- Urgent Action-Required KPIs -->
    <section aria-labelledby="kpi-attention-heading" class="space-y-3">
        <div class="flex items-center justify-between px-1">
            <h3 id="kpi-attention-heading" class="text-xs font-bold uppercase tracking-wider text-muted">Requires Attention</h3>
            <span class="text-xs text-muted">Live triage queues</span>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <a href="{{ route('inventory.products') }}"
               class="block bg-canvas border {{ $lowStockCount > 0 ? 'border-red-300 dark:border-red-800/70' : 'border-hairline' }} rounded-[14px] px-3.5 sm:px-5 py-4 motion-safe:transition-all duration-200 ease-out hover:-translate-y-0.5 hover:shadow-md hover:border-primary/40">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold text-ink">Low-Stock Alerts</p>
                    <x-status-badge :tone="$lowStockCount > 0 ? 'crimson' : 'neutral'">
                        {{ $lowStockCount > 0 ? 'Alert' : 'OK' }}
                    </x-status-badge>
                </div>
                <p class="mt-1.5 text-lg sm:text-2xl font-bold {{ $lowStockCount > 0 ? 'text-danger dark:text-rose-400' : 'text-ink' }} tabular-nums whitespace-nowrap">{{ number_format($lowStockCount) }}</p>
                <p class="mt-1 text-xs font-medium text-primary dark:text-emerald-400 underline">Check stock</p>
            </a>

            <a href="{{ route('orders.unpaid') }}"
               class="block bg-canvas border {{ $unpaidOrdersCount > 0 ? 'border-amber-300 dark:border-amber-700/70' : 'border-hairline' }} rounded-[14px] px-3.5 sm:px-5 py-4 motion-safe:transition-all duration-200 ease-out hover:-translate-y-0.5 hover:shadow-md hover:border-primary/40">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold text-ink">Unpaid Orders</p>
                    <x-status-badge :tone="$unpaidOrdersCount > 0 ? 'amber' : 'neutral'">
                        {{ $unpaidOrdersCount > 0 ? 'Queue' : 'Clear' }}
                    </x-status-badge>
                </div>
                <p class="mt-1.5 text-lg sm:text-2xl font-bold {{ $unpaidOrdersCount > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-ink' }} tabular-nums whitespace-nowrap">{{ number_format($unpaidOrdersCount) }}</p>
                <p class="mt-1 text-xs font-medium text-primary dark:text-emerald-400 underline">Monitor unpaid</p>
            </a>

            <a href="{{ route('logistics.vouchers') }}"
               class="block bg-canvas border {{ $pendingVouchersCount > 0 ? 'border-amber-300 dark:border-amber-700/70' : 'border-hairline' }} rounded-[14px] px-3.5 sm:px-5 py-4 motion-safe:transition-all duration-200 ease-out hover:-translate-y-0.5 hover:shadow-md hover:border-primary/40">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold text-ink">Pending Vouchers</p>
                    <x-status-badge :tone="$pendingVouchersCount > 0 ? 'amber' : 'neutral'">
                        {{ $pendingVouchersCount > 0 ? 'Workflow' : 'Locked' }}
                    </x-status-badge>
                </div>
                <p class="mt-1.5 text-lg sm:text-2xl font-bold {{ $pendingVouchersCount > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-ink' }} tabular-nums whitespace-nowrap">{{ number_format($pendingVouchersCount) }}</p>
                <p class="mt-1 text-xs font-medium text-primary dark:text-emerald-400 underline">Review queue</p>
            </a>

            <a href="{{ route('livestock.mortality') }}"
               class="block bg-canvas border {{ $mortalitiesThisMonth > 0 ? 'border-red-300 dark:border-red-800/70' : 'border-hairline' }} rounded-[14px] px-3.5 sm:px-5 py-4 motion-safe:transition-all duration-200 ease-out hover:-translate-y-0.5 hover:shadow-md hover:border-primary/40">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold text-ink">Mortalities (Month)</p>
                    <x-status-badge :tone="$mortalitiesThisMonth > 0 ? 'crimson' : 'neutral'">
                        {{ $mortalitiesThisMonth > 0 ? 'LMC' : 'None' }}
                    </x-status-badge>
                </div>
                <p class="mt-1.5 text-lg sm:text-2xl font-bold {{ $mortalitiesThisMonth > 0 ? 'text-danger dark:text-rose-400' : 'text-ink' }} tabular-nums whitespace-nowrap">{{ number_format($mortalitiesThisMonth) }}</p>
                <p class="mt-1 text-xs font-medium text-primary dark:text-emerald-400 underline">Inspect LMC</p>
            </a>
        </div>
    </section>

    <!-- Passive Operations Overview -->
    <section aria-labelledby="kpi-overview-heading" class="space-y-3">
        <h3 id="kpi-overview-heading" class="px-1 text-xs font-bold uppercase tracking-wider text-muted">Operations Overview</h3>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <a href="{{ route('livestock.cattle') }}"
               class="block bg-canvas border border-hairline rounded-[14px] px-3.5 sm:px-5 py-4 motion-safe:transition-all duration-200 ease-out hover:-translate-y-0.5 hover:shadow-md hover:border-primary/40">
                <p class="text-xs font-medium text-muted">Active Cattle</p>
                <p class="mt-1.5 text-lg sm:text-2xl font-bold text-ink tabular-nums whitespace-nowrap">{{ number_format($activeCattleCount) }}</p>
                <p class="mt-1 text-xs text-muted">Across all operating units</p>
            </a>
            <a href="{{ route('orders.index') }}"
               class="block bg-canvas border border-hairline rounded-[14px] px-3.5 sm:px-5 py-4 motion-safe:transition-all duration-200 ease-out hover:-translate-y-0.5 hover:shadow-md hover:border-primary/40">
                <p class="text-xs font-medium text-muted">Paid Revenue</p>
                <p class="mt-1.5 text-lg sm:text-2xl font-bold text-emerald-700 dark:text-emerald-400 tabular-nums whitespace-nowrap">RM {{ number_format($paidRevenue, 2) }}</p>
                <p class="mt-1 text-xs text-muted">Settled Stripe &amp; COD orders</p>
            </a>
            <a href="{{ route('livestock.calving') }}"
               class="block bg-canvas border border-hairline rounded-[14px] px-3.5 sm:px-5 py-4 motion-safe:transition-all duration-200 ease-out hover:-translate-y-0.5 hover:shadow-md hover:border-primary/40">
                <p class="text-xs font-medium text-muted">Calvings (Month)</p>
                <p class="mt-1.5 text-lg sm:text-2xl font-bold text-ink tabular-nums whitespace-nowrap">{{ number_format($calvingsThisMonth) }}</p>
                <p class="mt-1 text-xs text-muted">LCC registered this month</p>
            </a>
            <a href="{{ route('inventory.feeding') }}"
               class="block bg-canvas border border-hairline rounded-[14px] px-3.5 sm:px-5 py-4 motion-safe:transition-all duration-200 ease-out hover:-translate-y-0.5 hover:shadow-md hover:border-primary/40">
                <p class="text-xs font-medium text-muted">Farm Feed Consumed</p>
                <p class="mt-1.5 text-lg sm:text-2xl font-bold text-ink tabular-nums whitespace-nowrap">{{ number_format($feedConsumedThisMonth, 1) }}</p>
                <p class="mt-1 text-xs text-muted">Units fed this month</p>
            </a>
        </div>
    </section>

    <!-- Charts -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6"
         wire:ignore
         x-data="{
            monthly: @js($monthlySeries),
            herd: @js($herdByUnit),
            chartFailed: false,
            _themeTimer: null,
            init() {
                const legendMarginPlugin = {
                    id: 'legendMargin',
                    beforeInit(chart) {
                        const originalFit = chart.legend.fit;
                        chart.legend.fit = function fit() {
                            originalFit.bind(chart.legend)();
                            this.height += 14;
                        };
                    }
                };

                const ensureCharts = () => {
                    if (typeof Chart === 'undefined') return;
                    const isDark = document.documentElement.classList.contains('dark');
                    const textColor = isDark ? '#cbd5e1' : '#3f3f3f';
                    const gridColor = isDark ? '#334155' : '#ebebeb';

                    const revCanvas = this.$refs.revCanvas;
                    if (revCanvas && !Chart.getChart(revCanvas)) {
                        new Chart(revCanvas.getContext('2d'), {
                            type: 'bar',
                            plugins: [legendMarginPlugin],
                            data: {
                                labels: this.monthly.map(m => m.label),
                                datasets: [
                                    {
                                        label: 'Paid Revenue (RM)',
                                        data: this.monthly.map(m => m.revenue),
                                        backgroundColor: '#047857',
                                        borderRadius: 6,
                                        yAxisID: 'y',
                                    },
                                    {
                                        label: 'Orders Count',
                                        data: this.monthly.map(m => m.orders),
                                        backgroundColor: isDark ? '#64748b' : '#222222',
                                        borderRadius: 6,
                                        yAxisID: 'y1',
                                    }
                                ]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: { legend: { labels: { color: textColor, padding: 16 } } },
                                scales: {
                                    x: { ticks: { color: textColor }, grid: { color: gridColor } },
                                    y: { position: 'left', grace: '12%', ticks: { color: textColor }, grid: { color: gridColor } },
                                    y1: { position: 'right', beginAtZero: true, grace: '12%', ticks: { color: textColor, precision: 0 }, grid: { drawOnChartArea: false } }
                                }
                            }
                        });
                    }

                    const herdCanvas = this.$refs.herdCanvas;
                    if (herdCanvas && !Chart.getChart(herdCanvas)) {
                        new Chart(herdCanvas.getContext('2d'), {
                            type: 'doughnut',
                            data: {
                                labels: this.herd.map(h => h.name),
                                datasets: [{
                                    data: this.herd.map(h => h.count),
                                    backgroundColor: ['#047857', '#0d9488', '#d97706', '#475569', '#065f46'],
                                    borderWidth: 0
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: { legend: { position: 'bottom', labels: { color: textColor, padding: 14 } } }
                            }
                        });
                    }
                };

                const applyTheme = () => {
                    if (typeof Chart === 'undefined') return;
                    const isDark = document.documentElement.classList.contains('dark');
                    const textColor = isDark ? '#cbd5e1' : '#3f3f3f';
                    const gridColor = isDark ? '#334155' : '#ebebeb';

                    const revChart = this.$refs.revCanvas ? Chart.getChart(this.$refs.revCanvas) : null;
                    if (revChart) {
                        revChart.options.plugins.legend.labels.color = textColor;
                        revChart.options.scales.x.ticks.color = textColor;
                        revChart.options.scales.x.grid.color = gridColor;
                        revChart.options.scales.y.ticks.color = textColor;
                        revChart.options.scales.y.grid.color = gridColor;
                        if (revChart.options.scales.y1) {
                            revChart.options.scales.y1.ticks.color = textColor;
                        }
                        if (revChart.data.datasets[1]) {
                            revChart.data.datasets[1].backgroundColor = isDark ? '#64748b' : '#222222';
                        }
                        revChart.update('none');
                    }

                    const herdChart = this.$refs.herdCanvas ? Chart.getChart(this.$refs.herdCanvas) : null;
                    if (herdChart) {
                        herdChart.options.plugins.legend.labels.color = textColor;
                        herdChart.update('none');
                    }
                };

                const loadAndInit = () => {
                    if (typeof Chart !== 'undefined') {
                        ensureCharts();
                        applyTheme();
                        return;
                    }
                    const existing = document.querySelector('script[data-chartjs-cdn]');
                    if (existing) {
                        existing.addEventListener('load', () => { ensureCharts(); applyTheme(); }, { once: true });
                        return;
                    }
                    const s = document.createElement('script');
                    s.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js';
                    s.dataset.chartjsCdn = 'true';
                    s.onload = () => { ensureCharts(); applyTheme(); };
                    s.onerror = () => { this.chartFailed = true; };
                    document.head.appendChild(s);
                };

                loadAndInit();
                document.addEventListener('livewire:navigated', loadAndInit);
                window.addEventListener('theme-changed', () => {
                    clearTimeout(this._themeTimer);
                    this._themeTimer = setTimeout(() => {
                        ensureCharts();
                        applyTheme();
                    }, 50);
                });
            }
         }">
        <section class="lg:col-span-7 bg-canvas border border-hairline rounded-[14px] p-5">
            <h3 class="text-base font-semibold text-ink mb-4">Monthly Revenue &amp; Orders</h3>
            <div class="relative h-64 sm:h-72" wire:ignore>
                <canvas x-ref="revCanvas"
                        role="img"
                        aria-label="Bar chart of monthly paid revenue in Ringgit Malaysia and commercial order counts for the past six months"
                        x-show="!chartFailed"></canvas>
            </div>
            <p x-show="chartFailed" x-cloak class="text-xs text-muted py-8 text-center">Unable to load chart library. Revenue and order totals remain available in the KPI cards above.</p>
        </section>

        <section class="lg:col-span-5 bg-canvas border border-hairline rounded-[14px] p-5">
            <h3 class="text-base font-semibold text-ink mb-4">Active Herd by Operating Unit</h3>
            <div class="relative h-64 sm:h-72" wire:ignore>
                <canvas x-ref="herdCanvas"
                        role="img"
                        aria-label="Doughnut chart showing active cattle headcount distributed across SKFPSB operating units"
                        x-show="!chartFailed"></canvas>
            </div>
            <p x-show="chartFailed" x-cloak class="text-xs text-muted py-8 text-center">Unable to load chart library. Herd totals remain available in the Cattle Registry.</p>
        </section>
    </div>

    <!-- Recent Orders & Vouchers -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="bg-canvas border border-hairline rounded-[14px] p-5 space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-semibold text-ink">Recent Commercial Orders</h3>
                <a href="{{ route('orders.index') }}" class="text-xs font-medium text-primary dark:text-emerald-400 underline">View all</a>
            </div>
            <div class="divide-y divide-hairline-soft text-sm">
                @forelse ($recentOrders as $order)
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <div>
                            <p class="font-semibold text-ink tabular-nums whitespace-nowrap">{{ $order->order_no }}</p>
                            <p class="text-xs text-muted">{{ $order->user->name }} &middot; {{ strtoupper($order->payment_method) }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-semibold text-ink tabular-nums whitespace-nowrap">RM {{ number_format((float) $order->total_amount, 2) }}</p>
                            <p class="text-xs text-muted">{{ ucfirst($order->payment_status) }}</p>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-muted py-4">No orders yet.</p>
                @endforelse
            </div>
        </section>

        <section class="bg-canvas border border-hairline rounded-[14px] p-5 space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-semibold text-ink">Recent Transfer Vouchers</h3>
                <a href="{{ route('logistics.vouchers') }}" class="text-xs font-medium text-primary dark:text-emerald-400 underline">View all</a>
            </div>
            <div class="divide-y divide-hairline-soft text-sm">
                @forelse ($recentVouchers as $v)
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <div>
                            <a href="{{ route('logistics.vouchers.show', $v) }}" class="font-semibold text-ink hover:text-primary dark:hover:text-emerald-400 underline tabular-nums whitespace-nowrap">{{ $v->voucher_no }}</a>
                            <p class="text-xs text-muted">{{ $v->sourceUnit?->name ?? 'External' }} &rarr; {{ $v->destinationUnit?->name ?? 'Buyer' }}</p>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold border border-hairline bg-surface-soft text-ink whitespace-nowrap">
                            {{ ucfirst($v->workflow_status) }}
                        </span>
                    </div>
                @empty
                    <p class="text-xs text-muted py-4">No vouchers yet.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
