<div class="max-w-[1360px] mx-auto space-y-6">
    <div class="bg-canvas border border-hairline rounded-[14px] p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold text-ink">Daily Operation Logs</h2>
                <p class="text-sm text-muted">Consolidated log for pasture grazing, driver assignments, routine estate tasks, and herd inspections.</p>
            </div>
            <button type="button" wire:click="openCreateModal"
                    class="inline-flex items-center justify-center gap-2 h-10 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium transition-colors">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
                </svg>
                Add Daily Log
            </button>
        </div>

        @if (session('status'))
            <div class="px-4 py-3 rounded-lg bg-surface-soft border border-hairline text-sm font-medium text-ink">
                {{ session('status') }}
            </div>
        @endif

        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <!-- Activity Type Tabs -->
            <div class="flex flex-wrap items-center gap-1 p-1 rounded-lg bg-surface-soft border border-hairline-soft">
                @foreach ([
                    '' => 'All Activities',
                    'pasture_grazing' => 'Pasture Grazing',
                    'driver_assignment' => 'Driver Assignments',
                    'routine_task' => 'Routine Tasks',
                    'herd_inspection' => 'Herd Inspection',
                ] as $tabKey => $tabLabel)
                    <button type="button" wire:click="$set('activityTab', '{{ $tabKey }}')"
                            class="px-3 py-1.5 rounded-md text-xs font-medium transition-colors {{ $activityTab === $tabKey ? 'bg-canvas text-ink shadow-xs border border-hairline' : 'text-muted hover:text-ink' }}">
                        {{ $tabLabel }}
                    </button>
                @endforeach
            </div>

            <select wire:model.live="unitFilter" aria-label="Filter by operating unit"
                    class="h-10 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                <option value="">All Operating Units</option>
                @foreach ($units as $unit)
                    <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div wire:loading.class="opacity-60 pointer-events-none"
         wire:target="activityTab,unitFilter,gotoPage,previousPage,nextPage"
         class="bg-canvas border border-hairline rounded-[14px] overflow-hidden transition-opacity duration-150">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-hairline bg-surface-soft text-xs font-semibold text-muted uppercase tracking-wider">
                        <th class="px-5 py-3.5">Date / Unit</th>
                        <th class="px-5 py-3.5">Activity</th>
                        <th class="px-5 py-3.5">Details</th>
                        <th class="px-5 py-3.5">Pasture / Driver</th>
                        <th class="px-5 py-3.5">Headcount</th>
                        <th class="px-5 py-3.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-hairline-soft text-sm">
                    @forelse ($logs as $log)
                        <tr class="hover:bg-surface-soft/50">
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-ink tabular-nums">{{ $log->log_date->format('d M Y') }}</p>
                                <p class="text-xs text-muted">{{ $log->operatingUnit->name }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-surface-soft border border-hairline text-ink">
                                    {{ ucwords(str_replace('_', ' ', $log->activity_type)) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-ink">
                                {{ $log->task_description }}
                                <p class="text-xs text-muted">Logged by {{ $log->recorder->name }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-body">
                                @if ($log->pasture_block)
                                    <p>Block: <span class="font-medium text-ink">{{ $log->pasture_block }}</span></p>
                                @endif
                                @if ($log->driver_name)
                                    <p>Driver: <span class="font-medium text-ink">{{ $log->driver_name }}</span> {{ $log->vehicle_plate ? "({$log->vehicle_plate})" : '' }}</p>
                                @endif
                                @if (!$log->pasture_block && !$log->driver_name)
                                    -
                                @endif
                            </td>
                            <td class="px-5 py-3.5 tabular-nums text-ink">
                                {{ $log->cattle_headcount ?? '-' }}
                            </td>
                            <td class="px-5 py-3.5">
                                <button type="button" wire:click="toggleStatus({{ $log->id }})"
                                        class="px-2.5 py-1 rounded-full text-xs font-semibold border whitespace-nowrap transition-colors
                                        {{ $log->status === 'completed' ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800/60 text-emerald-800 dark:text-emerald-300' : 'bg-amber-50 dark:bg-amber-950/40 border-amber-200 dark:border-amber-800/60 text-amber-800 dark:text-amber-300' }}">
                                    {{ ucfirst($log->status) }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-muted">
                                No daily operation logs recorded for this filter.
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

    @if ($showModal)
        <div x-data
             x-trap.noscroll="true"
             @keydown.escape.window="$wire.set('showModal', false)"
             class="fixed inset-0 z-50 flex items-start sm:items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[3px] overflow-y-auto"
             role="dialog"
             aria-modal="true"
             aria-labelledby="log-modal-title">
            <div class="w-full max-w-xl max-h-[90vh] overflow-y-auto my-auto bg-canvas border border-hairline rounded-[14px] p-6 shadow-xl space-y-5">
                <div class="flex items-center justify-between">
                    <h3 id="log-modal-title" class="text-lg font-semibold text-ink">Add Daily Operation Log</h3>
                    <button type="button" wire:click="$set('showModal', false)" class="p-1.5 rounded-lg text-muted hover:text-ink hover:bg-surface-soft" aria-label="Close modal">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <form wire:submit="saveLog" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="log-unit" class="block text-xs font-semibold text-ink mb-1">Operating Unit</label>
                            <select id="log-unit" wire:model="operating_unit_id" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                @foreach ($units as $unit)
                                    <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                @endforeach
                            </select>
                            @error('operating_unit_id') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="log-date" class="block text-xs font-semibold text-ink mb-1">Log Date</label>
                            <input id="log-date" type="date" wire:model="log_date" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                            @error('log_date') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="log-type" class="block text-xs font-semibold text-ink mb-1">Activity Type</label>
                            <select id="log-type" wire:model="activity_type" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                <option value="pasture_grazing">Pasture Grazing</option>
                                <option value="driver_assignment">Driver Assignment</option>
                                <option value="routine_task">Routine Task</option>
                                <option value="herd_inspection">Herd Inspection</option>
                            </select>
                            @error('activity_type') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="log-pasture" class="block text-xs font-semibold text-ink mb-1">Pasture Block</label>
                            <input id="log-pasture" type="text" wire:model="pasture_block" placeholder="Block B2" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                        </div>
                        <div>
                            <label for="log-driver" class="block text-xs font-semibold text-ink mb-1">Driver Name</label>
                            <input id="log-driver" type="text" wire:model="driver_name" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                        </div>
                        <div>
                            <label for="log-plate" class="block text-xs font-semibold text-ink mb-1">Vehicle Plate</label>
                            <input id="log-plate" type="text" wire:model="vehicle_plate" placeholder="SAB 4821 K" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink uppercase focus:border-ink focus:outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="log-headcount" class="block text-xs font-semibold text-ink mb-1">Cattle Headcount</label>
                            <input id="log-headcount" type="number" min="0" wire:model="cattle_headcount" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink tabular-nums focus:border-ink focus:outline-none">
                        </div>
                        <div>
                            <label for="log-status" class="block text-xs font-semibold text-ink mb-1">Status</label>
                            <select id="log-status" wire:model="status" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                <option value="completed">Completed</option>
                                <option value="pending">Pending</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="log-desc" class="block text-xs font-semibold text-ink mb-1">Task Description</label>
                        <textarea id="log-desc" rows="3" wire:model="task_description" class="w-full px-3 py-2 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none"></textarea>
                        @error('task_description') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showModal', false)" class="h-10 px-4 rounded-lg border border-hairline text-sm font-medium text-ink">Cancel</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveLog" class="h-10 px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium disabled:opacity-60">
                            <span wire:loading.remove wire:target="saveLog">Save Log</span>
                            <span wire:loading wire:target="saveLog">Saving...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
