<div class="max-w-[1360px] mx-auto space-y-6">
    <div class="bg-canvas border border-hairline rounded-[14px] p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold text-ink">Livestock Mortality Certificates (LMC)</h2>
                <p class="text-sm text-muted">Recording mortality atomically marks the animal deceased and captures post-mortem organ inspection logs.</p>
            </div>
            <button type="button" wire:click="openCreateModal"
                    class="inline-flex items-center justify-center gap-2 min-h-[44px] sm:h-10 px-4 rounded-lg bg-danger-bg hover:bg-danger-bg-hover text-white text-sm font-medium whitespace-nowrap shrink-0 motion-safe:transition-all duration-150 active:scale-[0.98]">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
                </svg>
                Record Mortality (LMC)
            </button>
        </div>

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

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <input type="search" wire:model.live.debounce.300ms="search"
                   placeholder="Search LMC no, cattle tag, or cause of death..."
                   aria-label="Search mortality records"
                   class="h-10 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">

            <select wire:model.live="statusFilter" aria-label="Filter by approval status"
                    class="h-10 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                <option value="">All Statuses</option>
                <option value="pending">Pending Approval</option>
                <option value="approved">Approved</option>
            </select>
        </div>

        @if ($search !== '' || $statusFilter !== '')
            <div class="flex justify-end">
                <button type="button" wire:click="clearFilters"
                        class="text-xs font-semibold text-primary dark:text-emerald-400 hover:underline underline-offset-4">
                    Clear filters
                </button>
            </div>
        @endif
    </div>

    <div wire:loading.class="opacity-60 pointer-events-none"
         wire:target="search,statusFilter,clearFilters,gotoPage,previousPage,nextPage"
         class="bg-canvas border border-hairline rounded-[14px] overflow-hidden transition-opacity duration-150">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-hairline bg-surface-soft text-xs font-semibold text-muted uppercase tracking-wider">
                        <th class="px-5 py-3.5">Certificate No</th>
                        <th class="px-5 py-3.5">Date of Death</th>
                        <th class="px-5 py-3.5">Cattle</th>
                        <th class="px-5 py-3.5">Cause &amp; Disposal</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-hairline-soft text-sm">
                    @forelse ($records as $record)
                        <tr class="hover:bg-surface-soft/50">
                            <td class="px-5 py-3.5 font-semibold text-ink tabular-nums whitespace-nowrap">
                                {{ $record->certificate_no }}
                                <p class="text-xs font-normal text-muted">{{ $record->operatingUnit->name }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-body tabular-nums whitespace-nowrap">{{ $record->date_of_death->format('d M Y') }}</td>
                            <td class="px-5 py-3.5">
                                <a href="{{ route('livestock.cattle.show', $record->cattle) }}" class="font-semibold text-ink underline underline-offset-4 whitespace-nowrap tabular-nums">
                                    {{ $record->cattle->tag_number }}
                                </a>
                                <p class="text-xs text-muted">{{ ucfirst($record->cattle->category) }} &middot; {{ $record->cattle->breed }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-ink">{{ $record->cause_of_death }}</p>
                                <p class="text-xs text-muted">Disposal: {{ ucfirst($record->carcass_disposal_method) }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold border whitespace-nowrap
                                    {{ $record->status === 'approved' ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800/60' }}">
                                    {{ ucfirst($record->status) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-2 whitespace-nowrap">
                                @if ($record->status === 'pending' && auth()->user()?->isAdmin())
                                    <button type="button"
                                            wire:click="approveRecord({{ $record->id }})"
                                            wire:confirm="Approve this Livestock Mortality Certificate?"
                                            wire:loading.attr="disabled"
                                            class="min-h-[44px] sm:min-h-0 inline-flex items-center px-3 py-1.5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-xs font-medium transition-colors">
                                        Approve
                                    </button>
                                @endif
                                <a href="{{ route('livestock.lmc.pdf', $record) }}"
                                   class="min-h-[44px] sm:min-h-0 inline-flex items-center px-3 py-1.5 rounded-lg border border-hairline hover:border-ink text-xs font-medium text-ink transition-colors">
                                    Download LMC PDF
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-muted">
                                No mortality records found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($records->hasPages())
            <div class="px-5 py-3.5 border-t border-hairline-soft">
                {{ $records->links() }}
            </div>
        @endif
    </div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[3px]" role="dialog" aria-modal="true" aria-labelledby="lmc-modal-title"
             x-data="{ modalVisible: false }"
             x-init="$nextTick(() => modalVisible = true)"
             x-show="modalVisible"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             x-trap.noscroll="true"
             @keydown.escape.window="$wire.set('showModal', false)"
             @click.self="$wire.set('showModal', false)">
            <div x-show="modalVisible"
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                 x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                 class="w-full max-w-2xl max-h-[90vh] bg-canvas border border-hairline rounded-[14px] shadow-xl flex flex-col overflow-hidden">
                <div class="px-6 py-4 border-b border-hairline flex items-center justify-between gap-3 flex-shrink-0">
                    <h3 id="lmc-modal-title" class="text-lg font-semibold text-ink">Record Mortality &amp; Post-Mortem (LMC)</h3>
                    <button type="button" wire:click="$set('showModal', false)" class="min-h-[44px] min-w-[44px] -mr-2 inline-flex items-center justify-center rounded-lg text-muted hover:text-ink hover:bg-surface-soft" aria-label="Close modal">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <form wire:submit="saveMortality" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="lmc-unit" class="block text-xs font-semibold text-ink mb-1">Operating Unit</label>
                            <select id="lmc-unit" wire:model.live="operating_unit_id" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                <option value="">Select Operating Unit</option>
                                @foreach ($units as $unit)
                                    <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                @endforeach
                            </select>
                            @error('operating_unit_id') <p role="alert" class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="lmc-cattle" class="block text-xs font-semibold text-ink mb-1">Active Cattle (Unit Filtered)</label>
                            <select id="lmc-cattle" wire:model="cattle_id" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                <option value="">
                                    {{ $eligibleCattle->isEmpty() ? 'No active cattle in selected unit' : 'Select Animal' }}
                                </option>
                                @foreach ($eligibleCattle as $animal)
                                    <option value="{{ $animal->id }}">{{ $animal->tag_number }} {{ $animal->name ? "({$animal->name})" : '' }}</option>
                                @endforeach
                            </select>
                            @error('cattle_id') <p role="alert" class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="lmc-date" class="block text-xs font-semibold text-ink mb-1">Date of Death</label>
                            <input id="lmc-date" type="date" wire:model="date_of_death" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                            @error('date_of_death') <p role="alert" class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="lmc-cause" class="block text-xs font-semibold text-ink mb-1">Cause of Death</label>
                            <input id="lmc-cause" type="text" wire:model="cause_of_death"
                                   @error('cause_of_death') aria-invalid="true" aria-describedby="lmc-cause-error" @enderror
                                   class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                            @error('cause_of_death') <p id="lmc-cause-error" role="alert" class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="lmc-disposal" class="block text-xs font-semibold text-ink mb-1">Carcass Disposal Method</label>
                            <select id="lmc-disposal" wire:model="carcass_disposal_method" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                <option value="buried">Buried</option>
                                <option value="incinerated">Incinerated</option>
                                <option value="other">Other</option>
                            </select>
                            @error('carcass_disposal_method') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="lmc-findings" class="block text-xs font-semibold text-ink mb-1">Post-Mortem Findings Summary</label>
                        <textarea id="lmc-findings" rows="2" wire:model="post_mortem_findings"
                                  @error('post_mortem_findings') aria-invalid="true" aria-describedby="lmc-findings-error" @enderror
                                  class="w-full px-3 py-2 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none"></textarea>
                        @error('post_mortem_findings') <p id="lmc-findings-error" role="alert" class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-hairline-soft">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-muted">Post-Mortem Organ Inspection Logs</h4>
                        <button type="button"
                                wire:click="fillRemainingOrgansAsNormal"
                                class="px-2.5 py-1 rounded border border-hairline hover:border-ink text-xs font-medium text-ink transition-colors">
                            Fill remaining as Normal
                        </button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach ($organs as $key => $label)
                            <div>
                                <label for="organ-{{ $key }}" class="block text-xs font-semibold text-ink mb-1">{{ $label }}</label>
                                <input id="organ-{{ $key }}" type="text" wire:model="organ_inspection_logs.{{ $key }}"
                                       placeholder="Enter post-mortem finding..."
                                       @error("organ_inspection_logs.{$key}") aria-invalid="true" aria-describedby="organ-{{ $key }}-error" @enderror
                                       class="w-full h-9 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                @error("organ_inspection_logs.{$key}") <p id="organ-{{ $key }}-error" role="alert" class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                    </div>

                    <!-- Final Confirmation Summary before permanent deceased mark -->
                    @if ($confirmMortality)
                        <div class="p-3.5 rounded-lg bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800/60 space-y-2 text-xs">
                            <p class="font-semibold text-red-800 dark:text-red-300">
                                Confirm Permanent Mortality Record
                            </p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 p-2.5 rounded bg-canvas/80 border border-red-200 dark:border-red-800/50 text-ink">
                                <p>
                                    <span class="text-muted">Animal Ear Tag:</span>
                                    <strong class="tabular-nums">{{ $selectedAnimal?->tag_number ?? 'Unknown' }}</strong>
                                    @if ($selectedAnimal?->name)
                                        <span>({{ $selectedAnimal->name }})</span>
                                    @endif
                                </p>
                                <p>
                                    <span class="text-muted">Operating Unit:</span>
                                    <strong>{{ $selectedAnimal?->operatingUnit?->name ?? $selectedUnit?->name ?? 'Unassigned' }}</strong>
                                </p>
                                <p>
                                    <span class="text-muted">Date of Death:</span>
                                    <strong class="tabular-nums">{{ $date_of_death }}</strong>
                                </p>
                                <p>
                                    <span class="text-muted">Cause:</span>
                                    <strong>{{ $cause_of_death }}</strong>
                                </p>
                            </div>
                            <p class="text-red-700 dark:text-red-400">
                                Submitting this <abbr title="Livestock Mortality Certificate">LMC</abbr> will immediately mark <strong>{{ $selectedAnimal?->tag_number ?? 'this animal' }}</strong> as <strong>deceased</strong> in the Cattle Master Registry.
                            </p>
                        </div>
                    @endif

                    </div>
                    <div class="px-6 py-4 border-t border-hairline bg-surface-soft flex items-center justify-end gap-2 flex-shrink-0">
                        <button type="button" wire:click="$set('showModal', false)" class="min-h-[44px] sm:h-10 px-4 rounded-lg border border-hairline bg-canvas text-sm font-medium text-ink hover:bg-surface-soft">Cancel</button>
                        @if (!$confirmMortality)
                            <button type="button" wire:click="prepareConfirmation" wire:loading.attr="disabled" wire:target="prepareConfirmation"
                                    class="min-h-[44px] sm:h-10 px-5 rounded-lg bg-danger-bg hover:bg-danger-bg-hover text-white text-sm font-medium transition-colors disabled:opacity-60">
                                <span wire:loading.remove wire:target="prepareConfirmation">Save LMC</span>
                                <span wire:loading wire:target="prepareConfirmation">Validating...</span>
                            </button>
                        @else
                            <button type="button" wire:click="$set('confirmMortality', false)" class="min-h-[44px] sm:h-10 px-4 rounded-lg border border-hairline bg-canvas text-sm font-medium text-ink hover:bg-surface-soft">
                                Back to Edit
                            </button>
                            <button type="submit" wire:loading.attr="disabled" wire:target="saveMortality"
                                    class="min-h-[44px] sm:h-10 px-5 rounded-lg bg-danger-bg hover:bg-danger-bg-hover text-white text-sm font-semibold transition-colors disabled:opacity-60">
                                <span wire:loading.remove wire:target="saveMortality">Confirm &amp; Save LMC</span>
                                <span wire:loading wire:target="saveMortality">Recording...</span>
                            </button>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
