<div class="max-w-[1360px] mx-auto space-y-6">
    <div class="bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] p-5 space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 flex-1">
                <div>
                    <label for="rep-type" class="block text-xs font-semibold text-ink dark:text-slate-200 mb-1">Report Type</label>
                    <select id="rep-type" wire:model.live="reportType" class="w-full h-10 px-3 rounded-lg border border-hairline dark:border-slate-700 bg-canvas dark:bg-slate-900 text-sm text-ink dark:text-slate-100">
                        <option value="sales">Sales &amp; Orders</option>
                        <option value="cattle">Cattle Inventory &amp; Lifecycle</option>
                        <option value="feeding">Feeding vs. Inventory</option>
                    </select>
                </div>
                <div>
                    <label for="rep-from" class="block text-xs font-semibold text-ink dark:text-slate-200 mb-1">From Date</label>
                    <input id="rep-from" type="date" wire:model.live="fromDate" class="w-full h-10 px-3 rounded-lg border border-hairline dark:border-slate-700 bg-canvas dark:bg-slate-900 text-sm text-ink dark:text-slate-100">
                </div>
                <div>
                    <label for="rep-to" class="block text-xs font-semibold text-ink dark:text-slate-200 mb-1">To Date</label>
                    <input id="rep-to" type="date" wire:model.live="toDate" class="w-full h-10 px-3 rounded-lg border border-hairline dark:border-slate-700 bg-canvas dark:bg-slate-900 text-sm text-ink dark:text-slate-100">
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('reports.pdf', ['type' => $reportType, 'from' => $fromDate, 'to' => $toDate]) }}"
                   class="h-10 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-xs font-semibold inline-flex items-center">
                    Export PDF
                </a>
                <a href="{{ route('reports.excel', ['type' => $reportType, 'from' => $fromDate, 'to' => $toDate]) }}"
                   class="h-10 px-4 rounded-lg bg-ink dark:bg-slate-700 text-on-dark dark:text-slate-100 text-xs font-semibold inline-flex items-center hover:bg-body dark:hover:bg-slate-600 transition-colors">
                    Export Excel (.xlsx)
                </a>
                <a href="{{ route('reports.csv', ['type' => $reportType, 'from' => $fromDate, 'to' => $toDate]) }}"
                   class="h-10 px-4 rounded-lg border border-ink dark:border-slate-500 text-ink dark:text-slate-100 text-xs font-semibold inline-flex items-center">
                    Export CSV
                </a>
            </div>
        </div>
    </div>

    <div class="bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] overflow-hidden">
        <div class="px-5 py-4 border-b border-hairline dark:border-slate-700">
            <h2 class="text-base font-semibold text-ink dark:text-slate-100">Preview: {{ $title }} ({{ $rows->count() }} rows)</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-hairline dark:border-slate-700 bg-surface-soft dark:bg-slate-900 text-xs font-semibold text-muted dark:text-slate-400 uppercase tracking-wider">
                        @foreach ($headings as $heading)
                            <th class="px-5 py-3">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-hairline-soft dark:divide-slate-700 text-sm">
                    @forelse ($rows as $row)
                        <tr>
                            @foreach ($row as $cell)
                                <td class="px-5 py-3 text-ink dark:text-slate-200 tabular-nums">{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($headings) }}" class="px-5 py-10 text-center text-sm text-muted dark:text-slate-400">
                                No records found in this date range.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
