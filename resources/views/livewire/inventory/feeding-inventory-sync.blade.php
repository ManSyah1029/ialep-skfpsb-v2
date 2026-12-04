<div class="max-w-[1360px] mx-auto space-y-6">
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

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        <!-- Log Daily Herd Feed Form -->
        <section class="xl:col-span-4 bg-canvas border border-hairline rounded-[14px] p-6 space-y-4"
                 x-data="{
                    products: $wire.entangle('feedPreviewMap'),
                    selectedId: $wire.entangle('product_id'),
                    qtyInput: $wire.entangle('quantity_consumed'),
                    get current() {
                        if (!this.products || this.selectedId === null || this.selectedId === '') {
                            return null;
                        }
                        return this.products[String(this.selectedId)] ?? this.products[this.selectedId] ?? null;
                    },
                    get qty() {
                        const n = parseFloat(this.qtyInput);
                        return isNaN(n) || n < 0 ? 0 : n;
                    },
                    get remaining() {
                        return this.current ? (this.current.avail - this.qty) : 0;
                    },
                    get exceedsStock() {
                        return this.current !== null && this.qty > this.current.avail;
                    },
                    get isAlreadyLowStock() {
                        return this.current !== null && this.qty === 0 && this.current.avail <= this.current.threshold;
                    },
                    get triggersLowStock() {
                        return this.current !== null && this.qty > 0 && !this.exceedsStock && this.remaining <= this.current.threshold;
                    }
                 }">
            <h2 class="text-lg font-semibold text-ink">Log Daily Herd Feed</h2>
            <p class="text-xs text-muted">Submitting deducts warehouse stock atomically across farm and commercial balances.</p>

            <form wire:submit="recordFeeding" class="space-y-3.5">
                <div>
                    <label for="feed-unit" class="block text-xs font-semibold text-ink mb-1">Operating Unit</label>
                    <select id="feed-unit" wire:model="operating_unit_id" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                        @endforeach
                    </select>
                    @error('operating_unit_id') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="feed-product" class="block text-xs font-semibold text-ink mb-1">Feed Product</label>
                    <select id="feed-product" wire:model="product_id" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                        @foreach ($feedProducts as $fp)
                            <option value="{{ $fp->id }}">{{ $fp->name }} (Avail: {{ number_format($fp->available_stock, 0) }})</option>
                        @endforeach
                    </select>
                    @error('product_id') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="feed-date" class="block text-xs font-semibold text-ink mb-1">Feeding Date</label>
                        <input id="feed-date" type="date" wire:model="feeding_date" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                        @error('feeding_date') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="feed-qty" class="block text-xs font-semibold text-ink mb-1">Quantity Consumed</label>
                        <input id="feed-qty" type="number" step="0.01" min="0.01" wire:model="quantity_consumed"
                               @error('quantity_consumed') aria-invalid="true" aria-describedby="feed-qty-error" @enderror
                               class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink tabular-nums focus:border-ink focus:outline-none">
                        @error('quantity_consumed') <p id="feed-qty-error" role="alert" class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <!-- Live Inline Stock Preview -->
                <div x-show="current !== null" x-cloak
                     role="status" aria-live="polite"
                     class="p-3 rounded-lg border text-xs space-y-1.5"
                     :class="exceedsStock
                        ? 'bg-red-50 dark:bg-red-950/40 border-red-200 dark:border-red-800/60'
                        : (triggersLowStock
                            ? 'bg-amber-50 dark:bg-amber-950/40 border-amber-200 dark:border-amber-800/60'
                            : 'bg-surface-soft border-hairline')">
                    <div class="flex justify-between gap-2">
                        <span class="text-muted">Current Available Stock</span>
                        <span class="font-semibold text-ink tabular-nums" x-text="current ? current.avail.toFixed(1) + ' ' + current.uom : ''"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-muted">Quantity to Deduct</span>
                        <span class="font-semibold text-ink tabular-nums" x-text="current ? '- ' + qty.toFixed(1) + ' ' + current.uom : ''"></span>
                    </div>
                    <div class="flex justify-between gap-2 pt-1.5 border-t border-hairline-soft">
                        <span class="font-semibold text-ink">Projected Remaining</span>
                        <span class="font-bold tabular-nums"
                              :class="exceedsStock ? 'text-red-700 dark:text-red-400' : (triggersLowStock ? 'text-amber-800 dark:text-amber-300' : (isAlreadyLowStock ? 'text-amber-700 dark:text-amber-400' : 'text-emerald-700 dark:text-emerald-400'))"
                              x-text="current ? remaining.toFixed(1) + ' ' + current.uom : ''"></span>
                    </div>
                    <p x-show="exceedsStock" class="text-red-700 dark:text-red-400 font-medium pt-0.5">
                        Entered quantity exceeds available warehouse stock.
                    </p>
                    <p x-show="triggersLowStock" class="text-amber-800 dark:text-amber-300 font-medium pt-0.5">
                        This deduction will trigger a low-stock alert.
                    </p>
                    <p x-show="isAlreadyLowStock" class="text-muted pt-0.5"
                       x-text="current ? 'Currently below threshold (' + current.avail.toFixed(1) + ' / ' + current.threshold.toFixed(1) + ' ' + current.uom + ').' : ''"></p>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="feed-head" class="block text-xs font-semibold text-ink mb-1">Cattle Headcount</label>
                        <input id="feed-head" type="number" min="1" wire:model="cattle_headcount"
                               @error('cattle_headcount') aria-invalid="true" aria-describedby="feed-head-error" @enderror
                               class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink tabular-nums focus:border-ink focus:outline-none">
                        @error('cattle_headcount') <p id="feed-head-error" role="alert" class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="feed-pen" class="block text-xs font-semibold text-ink mb-1">Pasture / Pen</label>
                        <input id="feed-pen" type="text" wire:model="pasture_or_pen" placeholder="Pen A1" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                        @error('pasture_or_pen') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="feed-remarks" class="block text-xs font-semibold text-ink mb-1">Remarks</label>
                    <input id="feed-remarks" type="text" wire:model="remarks" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                    @error('remarks') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                </div>

                <button type="submit"
                        :disabled="exceedsStock"
                        wire:loading.attr="disabled"
                        wire:target="recordFeeding"
                        class="w-full h-10 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium motion-safe:transition-all duration-150 active:scale-[0.98] disabled:opacity-50 disabled:cursor-not-allowed">
                    <span wire:loading.remove wire:target="recordFeeding">Record Feed &amp; Sync Stock</span>
                    <span wire:loading wire:target="recordFeeding">Syncing...</span>
                </button>
            </form>
        </section>

        <!-- Feeding vs. Inventory Sync Table -->
        <section class="xl:col-span-8 bg-canvas border border-hairline rounded-[14px] overflow-hidden">
            <div class="px-5 py-4 border-b border-hairline">
                <h2 class="text-base font-semibold text-ink">Feeding vs. Inventory Live Sync</h2>
                <p class="text-xs text-muted">Unified view of warehouse balance, commercial deductions, and estate herd consumption.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-hairline bg-surface-soft text-xs font-semibold text-muted uppercase tracking-wider">
                            <th class="px-5 py-3">Feed Product</th>
                            <th class="px-5 py-3">On Hand</th>
                            <th class="px-5 py-3">Available</th>
                            <th class="px-5 py-3">Commercial Out</th>
                            <th class="px-5 py-3">Farm Fed</th>
                            <th class="px-5 py-3">Alert</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hairline-soft dark:divide-slate-700 text-sm">
                        @forelse ($feedProducts as $fp)
                            <tr class="hover:bg-surface-soft/50 transition-colors">
                                <td class="px-5 py-3 font-semibold text-ink">
                                    {{ $fp->name }}
                                    <p class="text-xs font-normal text-muted">{{ $fp->unit_of_measure }}</p>
                                </td>
                                <td class="px-5 py-3 tabular-nums text-ink">{{ number_format((float) $fp->stock_quantity, 1) }}</td>
                                <td class="px-5 py-3 tabular-nums font-semibold {{ $fp->isLowStock() ? 'text-danger dark:text-rose-400' : 'text-ink' }}">{{ number_format($fp->available_stock, 1) }}</td>
                                <td class="px-5 py-3 tabular-nums text-body">{{ number_format(abs((float) ($fp->total_commercial_deducted ?? 0)), 1) }}</td>
                                <td class="px-5 py-3 tabular-nums font-medium text-ink">{{ number_format(abs((float) ($fp->total_farm_consumed ?? 0)), 1) }}</td>
                                <td class="px-5 py-3">
                                    @if ($fp->isLowStock())
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap bg-red-50 text-red-700 border border-red-200 dark:bg-red-950/50 dark:text-red-300 dark:border-red-800/60">Low Stock</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800/60">OK</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-8 text-center text-sm text-muted">
                                    No estate feed products configured yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <!-- Recent Feeding Logs -->
    <section wire:loading.class="opacity-60 pointer-events-none"
             wire:target="recordFeeding,gotoPage,previousPage,nextPage"
             class="bg-canvas border border-hairline rounded-[14px] overflow-hidden transition-opacity duration-150">
        <div class="px-5 py-4 border-b border-hairline">
            <h3 class="text-base font-semibold text-ink">Recent Daily Herd Feeding Logs</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-hairline bg-surface-soft text-xs font-semibold text-muted uppercase tracking-wider">
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3">Operating Unit</th>
                        <th class="px-5 py-3">Feed Item</th>
                        <th class="px-5 py-3">Qty Consumed</th>
                        <th class="px-5 py-3">Headcount / Pen</th>
                        <th class="px-5 py-3">Recorded By</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-hairline-soft text-sm">
                    @forelse ($feedingLogs as $log)
                        <tr>
                            <td class="px-5 py-3 tabular-nums whitespace-nowrap text-ink">{{ $log->feeding_date->format('d M Y') }}</td>
                            <td class="px-5 py-3 text-body">{{ $log->operatingUnit->name }}</td>
                            <td class="px-5 py-3 font-medium text-ink">{{ $log->product->name }}</td>
                            <td class="px-5 py-3 tabular-nums whitespace-nowrap font-semibold text-ink">{{ number_format((float) $log->quantity_consumed, 2) }} {{ $log->product->unit_of_measure }}</td>
                            <td class="px-5 py-3 text-xs text-body tabular-nums whitespace-nowrap">{{ $log->cattle_headcount }} head {{ $log->pasture_or_pen ? "· {$log->pasture_or_pen}" : '' }}</td>
                            <td class="px-5 py-3 text-xs text-muted">{{ $log->recorder->name }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-sm text-muted">
                                No daily herd feeding logs recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($feedingLogs->hasPages())
            <div class="px-5 py-3.5 border-t border-hairline-soft">{{ $feedingLogs->links() }}</div>
        @endif
    </section>
</div>
