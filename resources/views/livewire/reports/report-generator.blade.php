<div class="max-w-[1360px] mx-auto space-y-6">
    <div class="bg-canvas border border-hairline rounded-[14px] p-5 space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 flex-1">
                <div>
                    <label for="rep-type" class="block text-xs font-semibold text-ink mb-1">Report Type</label>
                    <select id="rep-type" wire:model.live="reportType" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                        <option value="sales">Sales &amp; Orders</option>
                        <option value="cattle">Cattle Inventory &amp; Lifecycle</option>
                        <option value="feeding">Feeding vs. Inventory</option>
                    </select>
                </div>
                <div>
                    <label for="rep-from" class="block text-xs font-semibold text-ink mb-1">From Date</label>
                    <input id="rep-from" type="date" wire:model.live="fromDate" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                </div>
                <div>
                    <label for="rep-to" class="block text-xs font-semibold text-ink mb-1">To Date</label>
                    <input id="rep-to" type="date" wire:model.live="toDate"
                           aria-invalid="{{ $dateRangeInvalid ? 'true' : 'false' }}"
                           class="w-full h-10 px-3 rounded-lg border {{ $dateRangeInvalid ? 'border-error' : 'border-hairline' }} bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($dateRangeInvalid)
                    <button type="button" disabled class="h-10 px-4 rounded-lg bg-surface-strong text-muted text-xs font-semibold inline-flex items-center cursor-not-allowed">
                        Export PDF
                    </button>
                    <button type="button" disabled class="h-10 px-4 rounded-lg bg-surface-strong text-muted text-xs font-semibold inline-flex items-center cursor-not-allowed">
                        Export Excel (.xlsx)
                    </button>
                    <button type="button" disabled class="h-10 px-4 rounded-lg bg-surface-strong text-muted text-xs font-semibold inline-flex items-center cursor-not-allowed">
                        Export CSV
                    </button>
                @else
                    <a href="{{ route('reports.pdf', ['type' => $reportType, 'from' => $fromDate, 'to' => $toDate]) }}"
                       class="h-10 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-xs font-semibold inline-flex items-center">
                        Export PDF
                    </a>
                    <a href="{{ route('reports.excel', ['type' => $reportType, 'from' => $fromDate, 'to' => $toDate]) }}"
                       class="h-10 px-4 rounded-lg bg-ink dark:bg-slate-700 text-on-dark dark:text-slate-100 text-xs font-semibold inline-flex items-center hover:bg-body dark:hover:bg-slate-600 transition-colors">
                        Export Excel (.xlsx)
                    </a>
                    <a href="{{ route('reports.csv', ['type' => $reportType, 'from' => $fromDate, 'to' => $toDate]) }}"
                       class="h-10 px-4 rounded-lg border border-ink text-ink text-xs font-semibold inline-flex items-center hover:bg-surface-soft transition-colors">
                        Export CSV
                    </a>
                @endif
            </div>
        </div>

        @if ($dateRangeInvalid)
            <div role="alert" class="px-4 py-3 rounded-lg bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800/60 text-xs font-medium text-error">
                Invalid date range: To Date must be on or after From Date.
            </div>
        @endif
    </div>

    <div wire:loading.class="opacity-60 pointer-events-none"
         wire:target="reportType,fromDate,toDate"
         class="bg-canvas border border-hairline rounded-[14px] overflow-hidden transition-opacity duration-150">
        <div class="px-5 py-4 border-b border-hairline">
            <h2 class="text-base font-semibold text-ink">Preview: {{ $title }} ({{ $rows->count() }} rows)</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-hairline bg-surface-soft text-xs font-semibold text-muted uppercase tracking-wider">
                        @foreach ($headings as $heading)
                            <th class="px-5 py-3">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-hairline-soft text-sm">
                    @forelse ($rows as $row)
                        <tr>
                            @foreach ($row as $cell)
                                <td class="px-5 py-3 text-ink tabular-nums">{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($headings) }}" class="px-5 py-10 text-center text-sm text-muted">
                                {{ $dateRangeInvalid ? 'Adjust the date range above so To Date is on or after From Date.' : 'No records found in this date range.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
