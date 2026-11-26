<div class="max-w-[1360px] mx-auto space-y-6">
    <div class="bg-canvas border border-hairline rounded-[14px] p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold text-ink">Health &amp; Treatment Monitoring</h2>
                <p class="text-sm text-muted">Log vaccinations, deworming, illness treatments, and routine veterinary checkups.</p>
            </div>
            <button type="button" wire:click="openCreateModal"
                    class="inline-flex items-center justify-center gap-2 h-10 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium transition-colors">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
                </svg>
                Log Health Record
            </button>
        </div>

        @if (session('status'))
            <div class="px-4 py-3 rounded-lg bg-surface-soft border border-hairline text-sm font-medium text-ink">
                {{ session('status') }}
            </div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <input type="search" wire:model.live.debounce.300ms="search"
                   placeholder="Search cattle tag, diagnosis, or vet..."
                   aria-label="Search health records"
                   class="h-10 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">

            <select wire:model.live="typeFilter" aria-label="Filter by treatment type"
                    class="h-10 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                <option value="">All Types</option>
                <option value="vaccination">Vaccination</option>
                <option value="deworming">Deworming</option>
                <option value="illness_treatment">Illness Treatment</option>
                <option value="routine_checkup">Routine Checkup</option>
            </select>

            <select wire:model.live="statusFilter" aria-label="Filter by status"
                    class="h-10 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                <option value="">All Statuses</option>
                <option value="ongoing">Ongoing</option>
                <option value="recovered">Recovered</option>
            </select>
        </div>
    </div>

    <div wire:loading.class="opacity-60 pointer-events-none"
         wire:target="search,typeFilter,statusFilter,gotoPage,previousPage,nextPage"
         class="bg-canvas border border-hairline rounded-[14px] overflow-hidden transition-opacity duration-150">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-hairline bg-surface-soft text-xs font-semibold text-muted uppercase tracking-wider">
                        <th class="px-5 py-3.5">Date / Cattle</th>
                        <th class="px-5 py-3.5">Type &amp; Diagnosis</th>
                        <th class="px-5 py-3.5">Treatment / Medication</th>
                        <th class="px-5 py-3.5">Vet / Officer</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-hairline-soft text-sm">
                    @forelse ($records as $record)
                        <tr class="hover:bg-surface-soft/50">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('livestock.cattle.show', $record->cattle) }}" class="font-semibold text-ink underline underline-offset-4 tabular-nums">
                                    {{ $record->cattle->tag_number }}
                                </a>
                                <p class="text-xs text-muted tabular-nums">{{ $record->record_date->format('d M Y') }} &middot; {{ $record->operatingUnit->name }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-ink">{{ $record->diagnosis }}</p>
                                <p class="text-xs text-muted uppercase">{{ str_replace('_', ' ', $record->record_type) }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-body">
                                <p class="text-ink">{{ $record->treatment_given }}</p>
                                @if ($record->medication_name)
                                    <p class="text-muted">{{ $record->medication_name }} {{ $record->dosage ? "({$record->dosage})" : '' }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-body">
                                {{ $record->vet_or_officer_name }}
                                @if ($record->next_follow_up_date)
                                    <p class="text-xs text-muted tabular-nums">Follow-up: {{ $record->next_follow_up_date->format('d M Y') }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <x-status-badge :tone="$record->status === 'ongoing' ? 'amber' : 'emerald'" class="py-1">
                                    {{ ucfirst($record->status) }}
                                </x-status-badge>
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-2 whitespace-nowrap">
                                <button type="button" wire:click="openEditModal({{ $record->id }})"
                                        class="px-3 py-1.5 rounded-lg border border-hairline hover:border-ink text-xs font-medium text-ink">
                                    Edit
                                </button>
                                <button type="button" wire:click="toggleStatus({{ $record->id }})"
                                        class="px-3 py-1.5 rounded-lg border border-hairline hover:bg-surface-soft text-xs font-medium text-ink">
                                    {{ $record->status === 'ongoing' ? 'Mark Recovered' : 'Reopen' }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-muted">
                                No health treatment records found.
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
        <div x-data
             x-trap.noscroll="true"
             @keydown.escape.window="$wire.set('showModal', false)"
             class="fixed inset-0 z-50 flex items-start sm:items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[3px] overflow-y-auto"
             role="dialog"
             aria-modal="true"
             aria-labelledby="health-modal-title">
            <div class="w-full max-w-2xl max-h-[90vh] overflow-y-auto my-auto bg-canvas border border-hairline rounded-[14px] p-6 shadow-xl space-y-5">
                <div class="flex items-center justify-between">
                    <h3 id="health-modal-title" class="text-lg font-semibold text-ink">
                        {{ $editingId ? 'Edit Health Record' : 'Log Health Treatment' }}
                    </h3>
                    <button type="button" wire:click="$set('showModal', false)" class="p-1.5 rounded-lg text-muted hover:text-ink hover:bg-surface-soft" aria-label="Close modal">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <form wire:submit="saveRecord" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="health-cattle" class="block text-xs font-semibold text-ink mb-1">Cattle</label>
                            <select id="health-cattle" wire:model="cattle_id" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                <option value="">Select Animal</option>
                                @foreach ($cattleOptions as $animal)
                                    <option value="{{ $animal->id }}">{{ $animal->tag_number }} {{ $animal->name ? "({$animal->name})" : '' }}</option>
                                @endforeach
                            </select>
                            @error('cattle_id') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="health-unit" class="block text-xs font-semibold text-ink mb-1">Operating Unit</label>
                            <select id="health-unit" wire:model="operating_unit_id" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                @foreach ($units as $unit)
                                    <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                @endforeach
                            </select>
                            @error('operating_unit_id') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="health-date" class="block text-xs font-semibold text-ink mb-1">Record Date</label>
                            <input id="health-date" type="date" wire:model="record_date" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                            @error('record_date') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="health-type" class="block text-xs font-semibold text-ink mb-1">Record Type</label>
                            <select id="health-type" wire:model="record_type" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                <option value="vaccination">Vaccination</option>
                                <option value="deworming">Deworming</option>
                                <option value="illness_treatment">Illness Treatment</option>
                                <option value="routine_checkup">Routine Checkup</option>
                            </select>
                            @error('record_type') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="health-diagnosis" class="block text-xs font-semibold text-ink mb-1">Diagnosis / Purpose</label>
                            <input id="health-diagnosis" type="text" wire:model="diagnosis" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                            @error('diagnosis') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="health-treatment" class="block text-xs font-semibold text-ink mb-1">Treatment Given</label>
                        <textarea id="health-treatment" rows="2" wire:model="treatment_given" class="w-full px-3 py-2 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none"></textarea>
                        @error('treatment_given') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="health-med" class="block text-xs font-semibold text-ink mb-1">Medication Name</label>
                            <input id="health-med" type="text" wire:model="medication_name" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                        </div>
                        <div>
                            <label for="health-dosage" class="block text-xs font-semibold text-ink mb-1">Dosage</label>
                            <input id="health-dosage" type="text" wire:model="dosage" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="health-vet" class="block text-xs font-semibold text-ink mb-1">Vet / Officer Name</label>
                            <input id="health-vet" type="text" wire:model="vet_or_officer_name" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                            @error('vet_or_officer_name') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="health-followup" class="block text-xs font-semibold text-ink mb-1">Next Follow-Up</label>
                            <input id="health-followup" type="date" wire:model="next_follow_up_date" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                        </div>
                        <div>
                            <label for="health-status" class="block text-xs font-semibold text-ink mb-1">Status</label>
                            <select id="health-status" wire:model="status" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                <option value="ongoing">Ongoing</option>
                                <option value="recovered">Recovered</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showModal', false)" class="h-10 px-4 rounded-lg border border-hairline text-sm font-medium text-ink">Cancel</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveRecord" class="h-10 px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium disabled:opacity-60">
                            <span wire:loading.remove wire:target="saveRecord">Save Health Record</span>
                            <span wire:loading wire:target="saveRecord">Saving...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
