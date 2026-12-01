<div class="max-w-[1360px] mx-auto space-y-6">
    <!-- Header & Filters -->
    <div class="bg-canvas border border-hairline rounded-[14px] p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold text-ink">System Audit Trail</h2>
                <p class="text-sm text-muted">
                    Read-only security and operational event log across all 6 iALEP modules.
                    <span class="font-medium text-ink tabular-nums">{{ number_format($logs->total()) }}</span> matching entries.
                </p>
            </div>

            @if ($search !== '' || $actionFilter !== '' || $modelFilter !== '' || $from !== '' || $to !== '')
                <button type="button" wire:click="clearFilters"
                        class="inline-flex items-center justify-center h-9 px-3.5 rounded-lg border border-hairline hover:border-ink text-xs font-semibold text-primary dark:text-emerald-400 hover:bg-surface-soft transition-colors whitespace-nowrap">
                    Clear filters
                </button>
            @endif
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div>
                <label for="audit-search" class="block text-xs font-semibold text-ink mb-1">Search actor, action, or IP</label>
                <input id="audit-search"
                       type="search"
                       wire:model.live.debounce.300ms="search"
                       placeholder="Name, email, action, IP..."
                       class="w-full h-10 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
            </div>

            <div>
                <label for="audit-action-filter" class="block text-xs font-semibold text-ink mb-1">Action Type</label>
                <select id="audit-action-filter"
                        wire:model.live="actionFilter"
                        class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                    <option value="">All Actions</option>
                    @foreach ($actions as $act)
                        <option value="{{ $act }}">{{ $act }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="audit-model-filter" class="block text-xs font-semibold text-ink mb-1">Target Model</label>
                <select id="audit-model-filter"
                        wire:model.live="modelFilter"
                        class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                    <option value="">All Models</option>
                    @foreach ($models as $fullClass => $shortName)
                        <option value="{{ $fullClass }}">{{ $shortName }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="audit-from-date" class="block text-xs font-semibold text-ink mb-1">From Date (MYT)</label>
                <input id="audit-from-date"
                       type="date"
                       wire:model.live="from"
                       class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink tabular-nums focus:border-ink focus:outline-none">
            </div>

            <div>
                <label for="audit-to-date" class="block text-xs font-semibold text-ink mb-1">To Date (MYT)</label>
                <input id="audit-to-date"
                       type="date"
                       wire:model.live="to"
                       class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink tabular-nums focus:border-ink focus:outline-none">
            </div>
        </div>
    </div>

    @if ($dateRangeInvalid)
        <div role="alert" class="px-4 py-3 rounded-[14px] bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800/60 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <p class="text-sm font-medium text-error">
                Invalid date range: "To Date" must be on or after "From Date".
            </p>
            <button type="button" wire:click="resetDateRange"
                    class="h-8 px-3 rounded-lg border border-error text-xs font-semibold text-error hover:bg-red-100 dark:hover:bg-red-900/40 transition-colors self-start sm:self-auto">
                Reset date range
            </button>
        </div>
    @endif

    <!-- Audit Log Table -->
    <div wire:loading.class="opacity-60 pointer-events-none"
         wire:target="search,actionFilter,modelFilter,from,to,clearFilters,resetDateRange,toggleExpand,gotoPage,previousPage,nextPage"
         class="bg-canvas border border-hairline rounded-[14px] overflow-hidden transition-opacity duration-150">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-hairline bg-surface-soft text-xs font-semibold text-muted uppercase tracking-wider">
                        <th class="px-5 py-3.5">Timestamp (MYT)</th>
                        <th class="px-5 py-3.5">Actor</th>
                        <th class="px-5 py-3.5">Action</th>
                        <th class="px-5 py-3.5">Target</th>
                        <th class="px-5 py-3.5">IP Address</th>
                        <th class="px-5 py-3.5 text-right">Changes</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-hairline-soft text-sm">
                    @forelse ($logs as $log)
                        @php
                            $isExpanded = $expandedLogId === $log->id;
                            $actionTone = match (true) {
                                str_contains($log->action, 'approved'),
                                str_contains($log->action, 'created'),
                                str_contains($log->action, 'paid'),
                                str_contains($log->action, 'completed'),
                                str_contains($log->action, 'registered') => 'emerald',
                                str_contains($log->action, 'rejected'),
                                str_contains($log->action, 'refunded'),
                                str_contains($log->action, 'mortality'),
                                str_contains($log->action, 'expired') => 'crimson',
                                str_contains($log->action, 'updated'),
                                str_contains($log->action, 'verified'),
                                str_contains($log->action, 'witnessed'),
                                str_contains($log->action, 'adjusted'),
                                str_contains($log->action, 'reviewed') => 'amber',
                                default => 'neutral',
                            };
                            $roleTone = match ($log->user?->role) {
                                'admin' => 'emerald',
                                'staff' => 'amber',
                                default => 'neutral',
                            };
                            $hasDiffPayload = ! empty($log->old_values) || ! empty($log->new_values);
                        @endphp
                        <tr wire:key="audit-log-{{ $log->id }}" class="hover:bg-surface-soft/50 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="font-medium text-ink tabular-nums">
                                    {{ $log->created_at?->timezone('Asia/Kuala_Lumpur')->format('d M Y, H:i:s') ?? '-' }}
                                </span>
                                <p class="text-xs text-muted tabular-nums">#{{ $log->id }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-medium text-ink">{{ $log->user?->name ?? 'System' }}</span>
                                    <x-status-badge :tone="$roleTone">
                                        {{ $log->user ? ucfirst($log->user->role) : 'System' }}
                                    </x-status-badge>
                                </div>
                                @if ($log->user?->email)
                                    <p class="text-xs text-muted">{{ $log->user->email }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :tone="$actionTone" class="py-1 font-mono">
                                    {{ $log->action }}
                                </x-status-badge>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="font-medium text-ink">{{ class_basename($log->auditable_type) }}</span>
                                <span class="text-xs text-muted tabular-nums">#{{ $log->auditable_id }}</span>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs text-muted tabular-nums whitespace-nowrap">
                                {{ $log->ip_address ?: '-' }}
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <button type="button"
                                        wire:click="toggleExpand({{ $log->id }})"
                                        aria-expanded="{{ $isExpanded ? 'true' : 'false' }}"
                                        aria-controls="audit-row-{{ $log->id }}"
                                        class="px-3 py-1.5 rounded-lg border text-xs font-medium transition-colors {{ $isExpanded ? 'border-primary bg-primary text-on-primary' : 'border-hairline hover:border-ink text-ink hover:bg-surface-soft' }}">
                                    {{ $isExpanded ? 'Hide' : ($hasDiffPayload ? 'Inspect' : 'Details') }}
                                </button>
                            </td>
                        </tr>

                        @if ($isExpanded)
                            <tr id="audit-row-{{ $log->id }}" wire:key="audit-detail-{{ $log->id }}" class="bg-surface-soft/70">
                                <td colspan="6" class="px-5 py-4">
                                    @php
                                        $diffRows = $this->formatDiff($log->old_values, $log->new_values);
                                    @endphp
                                    <div class="rounded-[14px] border border-hairline bg-canvas p-4 space-y-4">
                                        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-hairline-soft text-xs text-muted">
                                            <div class="flex flex-wrap items-center gap-3">
                                                <span>Event <strong class="text-ink tabular-nums">#{{ $log->id }}</strong></span>
                                                <span>Target class: <code class="font-mono text-ink">{{ $log->auditable_type }}</code></span>
                                            </div>
                                            <span class="tabular-nums">
                                                {{ $log->created_at?->timezone('Asia/Kuala_Lumpur')->format('d M Y, H:i:s T') }}
                                            </span>
                                        </div>

                                        @if ($diffRows !== [])
                                            <div class="overflow-x-auto rounded-lg border border-hairline">
                                                <table class="w-full text-left border-collapse text-xs">
                                                    <thead>
                                                        <tr class="bg-surface-soft border-b border-hairline text-muted uppercase tracking-wider">
                                                            <th class="px-3.5 py-2.5 font-semibold w-1/5">Field</th>
                                                            <th class="px-3.5 py-2.5 font-semibold w-2/5">Before (Old Values)</th>
                                                            <th class="px-3.5 py-2.5 font-semibold w-2/5">After (New Values)</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="divide-y divide-hairline-soft">
                                                        @foreach ($diffRows as $diff)
                                                            <tr>
                                                                <td class="px-3.5 py-2.5 font-mono font-semibold text-ink align-top">
                                                                    {{ $diff['key'] }}
                                                                </td>
                                                                <td class="px-3.5 py-2.5 align-top {{ $diff['state'] === 'removed' || $diff['state'] === 'changed' ? 'bg-red-50/70 dark:bg-red-950/30 text-red-800 dark:text-red-300' : 'text-muted' }}">
                                                                    @if ($diff['isMultiline'])
                                                                        <pre class="font-mono text-[11px] whitespace-pre-wrap break-words">{{ $diff['old'] }}</pre>
                                                                    @else
                                                                        <span class="font-mono break-all">{{ $diff['old'] }}</span>
                                                                    @endif
                                                                </td>
                                                                <td class="px-3.5 py-2.5 align-top {{ $diff['state'] === 'added' || $diff['state'] === 'changed' ? 'bg-emerald-50/70 dark:bg-emerald-950/30 text-emerald-900 dark:text-emerald-300' : 'text-ink' }}">
                                                                    @if ($diff['isMultiline'])
                                                                        <pre class="font-mono text-[11px] whitespace-pre-wrap break-words">{{ $diff['new'] }}</pre>
                                                                    @else
                                                                        <span class="font-mono break-all">{{ $diff['new'] }}</span>
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        @else
                                            <p class="text-xs text-muted">
                                                No attribute changes were recorded for this event (metadata-only action).
                                            </p>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center space-y-2">
                                <p class="text-sm font-medium text-ink">No audit log entries match your current filters.</p>
                                <p class="text-xs text-muted">Try adjusting your search query, action type, target model, or date range.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="px-5 py-3.5 border-t border-hairline-soft">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
