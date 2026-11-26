@component('layouts.app', ['title' => 'Staff Operations Dashboard', 'header' => 'Staff Operations'])
    @php
        $units = [
            'balung' => 'Ladang Sungai Balung',
            'kawa' => 'Sungai Kawa',
            'skuc' => 'SKUC Breedlot',
            'feedlot' => 'SK Feedlot',
            'all' => 'All Units (Admin)',
        ];

        $queueItems = [
            [
                'id' => 'CTV-2026-0418',
                'category' => 'transfers',
                'type' => 'CTV Endorsement',
                'unit_key' => 'balung',
                'unit' => 'Ladang Sungai Balung',
                'summary' => '12 head KK Crossbred to SK Feedlot — awaiting Verified step',
                'status' => 'Issued',
                'urgency' => 'action',
                'time' => '07:20 MYT',
                'cta' => 'Verify',
                'href' => '#ctv',
            ],
            [
                'id' => 'FEED-NAP-09',
                'category' => 'feed',
                'type' => 'Low-Stock Alert',
                'unit_key' => 'balung',
                'unit' => 'Ladang Sungai Balung',
                'summary' => 'Napier Grass Chopped at 420 kg (below 500 kg daily threshold)',
                'status' => 'Low Stock',
                'urgency' => 'urgent',
                'time' => '06:55 MYT',
                'cta' => 'Restock',
                'href' => '#inventory',
            ],
            [
                'id' => 'ORD-88412',
                'category' => 'orders',
                'type' => 'Order Fulfillment',
                'unit_key' => 'balung',
                'unit' => 'Ladang Sungai Balung',
                'summary' => '20x Organic Palm Fertilizer (50 kg) — Paid via FPX',
                'status' => 'Ready to Pack',
                'urgency' => 'action',
                'time' => '07:05 MYT',
                'cta' => 'Fulfill',
                'href' => '#orders',
            ],
            [
                'id' => 'RES-88419',
                'category' => 'orders',
                'type' => '5-Min Stock Hold',
                'unit_key' => 'feedlot',
                'unit' => 'SK Feedlot',
                'summary' => '15x Cattle Fattening Pellets — Stripe FPX checkout in progress',
                'status' => 'Expires 02:40',
                'urgency' => 'warning',
                'time' => '07:48 MYT',
                'cta' => 'Inspect',
                'href' => '#unpaid',
            ],
            [
                'id' => 'SIV-2026-0112',
                'category' => 'transfers',
                'type' => 'SIV Endorsement',
                'unit_key' => 'kawa',
                'unit' => 'Sungai Kawa',
                'summary' => 'Silage 1,200 kg internal issue — awaiting Witnessed step',
                'status' => 'Verified',
                'urgency' => 'action',
                'time' => '06:40 MYT',
                'cta' => 'Witness',
                'href' => '#siv',
            ],
            [
                'id' => 'FEED-PEL-04',
                'category' => 'feed',
                'type' => 'Low-Stock Alert',
                'unit_key' => 'skuc',
                'unit' => 'SKUC Breedlot',
                'summary' => 'Palm Kernel Pellets at 180 kg (below 300 kg threshold)',
                'status' => 'Low Stock',
                'urgency' => 'urgent',
                'time' => '06:30 MYT',
                'cta' => 'Restock',
                'href' => '#inventory',
            ],
        ];

        $feedStocks = [
            ['name' => 'Napier Grass (Fresh Chop)', 'unit' => 'Ladang Sungai Balung', 'unit_key' => 'balung', 'on_hand' => '420 kg', 'daily_use' => '480 kg/day', 'pct' => 28, 'low' => true],
            ['name' => 'Corn & Palm Silage', 'unit' => 'Ladang Sungai Balung', 'unit_key' => 'balung', 'on_hand' => '2,150 kg', 'daily_use' => '620 kg/day', 'pct' => 72, 'low' => false],
            ['name' => 'PKC Fattening Pellets', 'unit' => 'SK Feedlot', 'unit_key' => 'feedlot', 'on_hand' => '1,840 kg', 'daily_use' => '510 kg/day', 'pct' => 64, 'low' => false],
            ['name' => 'Palm Kernel Pellets', 'unit' => 'SKUC Breedlot', 'unit_key' => 'skuc', 'on_hand' => '180 kg', 'daily_use' => '260 kg/day', 'pct' => 22, 'low' => true],
        ];

        $recentLogs = [
            ['time' => '07:15', 'unit' => 'Ladang Sungai Balung', 'text' => 'Morning herd feed logged: 480 kg Napier + 310 kg Silage'],
            ['time' => '06:50', 'unit' => 'SKUC Breedlot', 'text' => 'LCC #442 recorded: Dam MY-SB-0814, calf weight 24.5 kg'],
            ['time' => '06:15', 'unit' => 'Sungai Kawa', 'text' => 'Health check completed for Paddock B (38 head, 0 isolates)'],
        ];
    @endphp

    <div x-data="{
            activeUnit: 'balung',
            activeFilter: 'all',
            units: @js($units),
            items: @js($queueItems),
            feeds: @js($feedStocks),
            get filteredItems() {
                return this.items.filter(item => {
                    const unitMatch = this.activeUnit === 'all' || item.unit_key === this.activeUnit;
                    const catMatch = this.activeFilter === 'all' || item.category === this.activeFilter;
                    return unitMatch && catMatch;
                });
            },
            get filteredFeeds() {
                return this.feeds.filter(f => this.activeUnit === 'all' || f.unit_key === this.activeUnit);
            },
            countFor(cat) {
                return this.items.filter(item => {
                    const unitMatch = this.activeUnit === 'all' || item.unit_key === this.activeUnit;
                    const catMatch = cat === 'all' || item.category === cat;
                    return unitMatch && catMatch;
                }).length;
            }
        }"
        class="max-w-[1360px] mx-auto space-y-6">

        <!-- Shift Context & Quick-Log Actions -->
        <div class="bg-canvas border border-hairline rounded-[14px] px-5 py-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-ink">Shift Triage &amp; Daily Operations</h2>
                    <p class="text-sm text-muted">
                        Active scope:
                        <span class="font-medium text-ink" x-text="units[activeUnit]"></span>
                        <span class="mx-1.5 text-hairline">|</span>
                        <span class="tabular-nums">{{ now('Asia/Kuala_Lumpur')->format('D, d M Y · H:i') }} MYT</span>
                    </p>
                </div>

                <!-- Operating Unit Switcher -->
                <div class="flex items-center gap-2 lg:ml-4">
                    <label for="unit-select" class="text-xs font-medium text-muted">Operating Unit</label>
                    <select id="unit-select"
                            x-model="activeUnit"
                            class="h-9 px-3 rounded-lg border border-hairline bg-canvas text-sm font-medium text-ink focus:border-ink focus:outline-none">
                        @foreach ($units as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Primary Quick-Log Triggers -->
            <div class="flex flex-wrap xl:flex-nowrap items-center gap-2 flex-shrink-0">
                <a href="#feed-sync"
                   class="inline-flex items-center gap-2 h-10 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium whitespace-nowrap transition-colors duration-150">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
                    </svg>
                    Log Daily Feed
                </a>
                <a href="#ctv"
                   class="inline-flex items-center gap-2 h-10 px-4 rounded-lg bg-canvas border border-ink text-ink hover:bg-surface-soft text-sm font-medium whitespace-nowrap transition-colors duration-150">
                    New CTV / SIV
                </a>
                <a href="{{ route('livestock.cattle') }}"
                   class="inline-flex items-center gap-2 h-10 px-4 rounded-lg bg-canvas border border-hairline text-ink hover:bg-surface-soft text-sm font-medium whitespace-nowrap transition-colors duration-150">
                    Record Cattle Event
                </a>
            </div>
        </div>

        <!-- Unit-Scoped Operational Metrics -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-canvas border border-hairline rounded-[14px] px-5 py-4">
                <p class="text-xs font-medium text-muted">Pending Endorsements</p>
                <p class="mt-1.5 text-2xl font-semibold text-ink tabular-nums" x-text="countFor('transfers')"></p>
                <p class="mt-1 text-xs text-muted">CTV &amp; SIV awaiting signature</p>
            </div>

            <div class="bg-canvas border border-hairline rounded-[14px] px-5 py-4">
                <p class="text-xs font-medium text-muted">Low-Stock Feed Alerts</p>
                <p class="mt-1.5 text-2xl font-semibold tabular-nums"
                   :class="countFor('feed') > 0 ? 'text-primary' : 'text-ink'"
                   x-text="countFor('feed')"></p>
                <p class="mt-1 text-xs text-muted">Below daily herd threshold</p>
            </div>

            <div class="bg-canvas border border-hairline rounded-[14px] px-5 py-4">
                <p class="text-xs font-medium text-muted">Orders &amp; Holds</p>
                <p class="mt-1.5 text-2xl font-semibold text-ink tabular-nums" x-text="countFor('orders')"></p>
                <p class="mt-1 text-xs text-muted">Fulfillment &amp; 5-min reservations</p>
            </div>

            <div class="bg-canvas border border-hairline rounded-[14px] px-5 py-4">
                <p class="text-xs font-medium text-muted">Active Herd (Preview)</p>
                <p class="mt-1.5 text-2xl font-semibold text-ink tabular-nums"
                   x-text="activeUnit === 'all' ? '1,248' : (activeUnit === 'balung' ? '412' : (activeUnit === 'feedlot' ? '365' : (activeUnit === 'skuc' ? '260' : '211')))"></p>
                <p class="mt-1 text-xs text-muted">Headcount in selected scope</p>
            </div>
        </div>

        <!-- Main Workspace Split: Action Queue (Left) + Feeding vs Inventory Pulse (Right) -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
            <!-- Shift Action Queue -->
            <section class="xl:col-span-8 bg-canvas border border-hairline rounded-[14px] overflow-hidden" aria-labelledby="queue-heading">
                <div class="px-5 py-4 border-b border-hairline flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h3 id="queue-heading" class="text-base font-semibold text-ink">Shift Action Queue</h3>
                        <p class="text-xs text-muted">Items requiring verification, restock, or dispatch in this unit</p>
                    </div>

                    <!-- Filter Tabs -->
                    <div class="inline-flex items-center gap-1 p-1 rounded-lg bg-surface-soft border border-hairline-soft" role="tablist" aria-label="Filter queue by module">
                        @foreach ([
                            'all' => 'All',
                            'transfers' => 'Transfers',
                            'feed' => 'Feed & Stock',
                            'orders' => 'Orders',
                        ] as $tabKey => $tabLabel)
                            <button type="button"
                                    role="tab"
                                    @click="activeFilter = '{{ $tabKey }}'"
                                    :aria-selected="(activeFilter === '{{ $tabKey }}').toString()"
                                    :class="activeFilter === '{{ $tabKey }}'
                                        ? 'bg-canvas text-ink shadow-xs border-hairline'
                                        : 'text-muted hover:text-ink border-transparent'"
                                    class="px-3 py-1.5 rounded-md border text-xs font-medium transition-colors duration-150">
                                {{ $tabLabel }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Queue Rows -->
                <div class="divide-y divide-hairline-soft" x-show="filteredItems.length > 0">
                    <template x-for="item in filteredItems" :key="item.id">
                        <div class="px-5 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 hover:bg-surface-soft/60 transition-colors duration-150">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-semibold text-ink tabular-nums" x-text="item.id"></span>
                                    <span class="text-xs text-muted" x-text="item.type"></span>
                                    <span class="text-xs text-muted">&middot;</span>
                                    <span class="text-xs text-muted" x-text="item.unit"></span>
                                </div>
                                <p class="text-sm font-medium text-ink" x-text="item.summary"></p>
                            </div>

                            <div class="flex items-center justify-between sm:justify-end gap-3 flex-shrink-0">
                                <span class="text-xs text-muted tabular-nums" x-text="item.time"></span>
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold border"
                                      :class="item.urgency === 'urgent'
                                          ? 'bg-primary/10 text-primary border-primary/25'
                                          : (item.urgency === 'warning'
                                              ? 'bg-surface-strong text-ink border-border-strong'
                                              : 'bg-surface-soft text-body border-hairline')"
                                      x-text="item.status"></span>
                                <a :href="item.href"
                                   class="inline-flex items-center justify-center min-w-[82px] h-9 px-3.5 rounded-lg border border-ink bg-canvas hover:bg-ink hover:text-on-dark text-xs font-semibold text-ink transition-colors duration-150"
                                   x-text="item.cta"></a>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Empty State -->
                <div x-show="filteredItems.length === 0" x-cloak class="px-6 py-12 text-center">
                    <div class="w-10 h-10 rounded-full bg-surface-soft border border-hairline mx-auto flex items-center justify-center text-ink mb-3">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                    <p class="text-sm font-semibold text-ink">All caught up for this filter</p>
                    <p class="mt-1 text-xs text-muted">No pending endorsements, low-stock alerts, or orders in the selected view.</p>
                    <div class="mt-4 flex items-center justify-center gap-2">
                        <button type="button"
                                @click="activeFilter = 'all'"
                                class="px-3.5 py-2 rounded-lg border border-hairline text-xs font-medium text-ink hover:bg-surface-soft">
                            Show All Categories
                        </button>
                        <a href="#feed-sync" class="px-3.5 py-2 rounded-lg bg-primary text-on-primary text-xs font-medium hover:bg-primary-active">
                            Log Daily Feed
                        </a>
                    </div>
                </div>
            </section>

            <!-- Right Rail: Feeding vs Inventory + Recent Logs -->
            <div class="xl:col-span-4 space-y-6">
                <!-- Feeding vs. Inventory Pulse -->
                <section class="bg-canvas border border-hairline rounded-[14px] p-5" aria-labelledby="feed-pulse-heading">
                    <div class="flex items-center justify-between gap-2 mb-4">
                        <h3 id="feed-pulse-heading" class="text-base font-semibold text-ink">Feeding vs. Inventory</h3>
                        <a href="#feed-sync" class="text-xs font-medium text-ink underline underline-offset-4 hover:text-primary">Manage</a>
                    </div>

                    <div class="space-y-4">
                        <template x-for="feed in filteredFeeds" :key="feed.name + feed.unit">
                            <div class="space-y-1.5">
                                <div class="flex items-baseline justify-between gap-2">
                                    <span class="text-sm font-medium text-ink truncate" x-text="feed.name"></span>
                                    <span class="text-xs font-semibold tabular-nums"
                                          :class="feed.low ? 'text-primary' : 'text-ink'"
                                          x-text="feed.on_hand"></span>
                                </div>
                                <div class="h-2 rounded-full bg-surface-strong overflow-hidden">
                                    <div class="h-full rounded-full transition-all duration-200"
                                         :class="feed.low ? 'bg-primary' : 'bg-ink'"
                                         :style="`width: ${feed.pct}%`"></div>
                                </div>
                                <div class="flex items-center justify-between text-[11px] text-muted">
                                    <span x-text="feed.unit"></span>
                                    <span class="tabular-nums" x-text="feed.daily_use"></span>
                                </div>
                            </div>
                        </template>
                    </div>
                </section>

                <!-- Recent Daily Operation Logs -->
                <section class="bg-canvas border border-hairline rounded-[14px] p-5" aria-labelledby="recent-logs-heading">
                    <div class="flex items-center justify-between gap-2 mb-4">
                        <h3 id="recent-logs-heading" class="text-base font-semibold text-ink">Recent Operation Logs</h3>
                        <a href="{{ route('livestock.daily-logs') }}" class="text-xs font-medium text-ink underline underline-offset-4 hover:text-primary">View all</a>
                    </div>

                    <ul class="space-y-3">
                        @foreach ($recentLogs as $log)
                            <li class="flex items-start gap-3 text-xs">
                                <span class="font-semibold text-muted tabular-nums flex-shrink-0 pt-0.5">{{ $log['time'] }}</span>
                                <div class="min-w-0">
                                    <p class="font-medium text-ink">{{ $log['text'] }}</p>
                                    <p class="text-muted">{{ $log['unit'] }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            </div>
        </div>

        <!-- Honest Prototype Notice -->
        <p class="text-xs text-muted text-right">
            Preview state: sample shift queue and feed balances shown until Modules 1–6 database tables and Livewire components are wired.
        </p>
    </div>
@endcomponent
