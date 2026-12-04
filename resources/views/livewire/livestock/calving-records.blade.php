<div class="max-w-[1360px] mx-auto space-y-6">
    <div class="bg-canvas border border-hairline rounded-[14px] p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold text-ink">Livestock Calving Certificates (LCC)</h2>
                <p class="text-sm text-muted">Registering a calving event atomically creates the newborn calf in the Cattle Registry.</p>
            </div>
            <button type="button" wire:click="openCreateModal"
                    class="inline-flex items-center justify-center gap-2 min-h-[44px] sm:h-10 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium whitespace-nowrap shrink-0 transition-colors">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
                </svg>
                Record Calving (LCC)
            </button>
        </div>

        @if (session('status'))
            <div role="status" aria-live="polite"
                 class="px-4 py-3 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-sm font-medium text-emerald-900 dark:text-emerald-200 flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-700 dark:text-emerald-400 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <input type="search" wire:model.live.debounce.300ms="search"
                   placeholder="Search certificate no, dam tag, or calf tag..."
                   aria-label="Search calving records"
                   class="h-10 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">

            <select wire:model.live="statusFilter" aria-label="Filter by approval status"
                    class="h-10 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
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
                        <th class="px-5 py-3.5">Calving Date</th>
                        <th class="px-5 py-3.5">Dam &rarr; Calf</th>
                        <th class="px-5 py-3.5">Birth Weight / Ease</th>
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
                            <td class="px-5 py-3.5 text-body tabular-nums whitespace-nowrap">{{ $record->calving_date->format('d M Y') }}</td>
                            <td class="px-5 py-3.5">
                                <p class="text-ink font-medium">
                                    Dam: <a href="{{ route('livestock.cattle.show', $record->dam) }}" class="underline whitespace-nowrap tabular-nums">{{ $record->dam->tag_number }}</a>
                                    &rarr;
                                    Calf: <a href="{{ route('livestock.cattle.show', $record->calf) }}" class="underline font-semibold whitespace-nowrap tabular-nums">{{ $record->calf->tag_number }}</a>
                                </p>
                                <p class="text-xs text-muted">Sire: <span class="tabular-nums whitespace-nowrap">{{ $record->sire?->tag_number ?? 'Not recorded' }}</span></p>
                            </td>
                            <td class="px-5 py-3.5 text-body tabular-nums whitespace-nowrap">
                                {{ number_format((float) $record->birth_weight_kg, 2) }} kg &middot; {{ ucfirst($record->calving_ease) }}
                            </td>
                            <td class="px-5 py-3.5">
                                <x-status-badge :tone="$record->status === 'approved' ? 'emerald' : 'amber'" class="py-1">
                                    {{ ucfirst($record->status) }}
                                </x-status-badge>
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-2 whitespace-nowrap">
                                @if ($record->status === 'pending' && auth()->user()?->isAdmin())
                                    <button type="button" wire:click="approveRecord({{ $record->id }})"
                                            class="min-h-[44px] sm:min-h-0 inline-flex items-center px-3 py-1.5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-xs font-medium transition-colors">
                                        Approve
                                    </button>
                                @endif
                                <a href="{{ route('livestock.lcc.pdf', $record) }}"
                                   class="min-h-[44px] sm:min-h-0 inline-flex items-center px-3 py-1.5 rounded-lg border border-hairline hover:border-ink text-xs font-medium text-ink transition-colors">
                                    Download LCC PDF
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-muted">
                                No calving records found.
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
             @click.self="$wire.set('showModal', false)"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[3px]"
             role="dialog"
             aria-modal="true"
             aria-labelledby="lcc-modal-title">
            <div class="w-full max-w-2xl max-h-[90vh] bg-canvas border border-hairline rounded-[14px] shadow-xl flex flex-col overflow-hidden">
                <div class="px-6 py-4 border-b border-hairline flex items-center justify-between gap-3 flex-shrink-0">
                    <h3 id="lcc-modal-title" class="text-lg font-semibold text-ink">Record Calving &amp; Auto-Register Calf</h3>
                    <button type="button" wire:click="$set('showModal', false)" class="min-h-[44px] min-w-[44px] -mr-2 inline-flex items-center justify-center rounded-lg text-muted hover:text-ink hover:bg-surface-soft" aria-label="Close modal">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <form wire:submit="saveCalving" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="lcc-dam" class="block text-xs font-semibold text-ink mb-1">Dam (Mother)</label>
                            <select id="lcc-dam" wire:model="dam_id" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                <option value="">Select Dam</option>
                                @foreach ($dams as $dam)
                                    <option value="{{ $dam->id }}">{{ $dam->tag_number }} {{ $dam->name ? "({$dam->name})" : '' }}</option>
                                @endforeach
                            </select>
                            @error('dam_id') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="lcc-sire" class="block text-xs font-semibold text-ink mb-1">Sire (Father)</label>
                            <select id="lcc-sire" wire:model="sire_id" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                <option value="">None / Unknown</option>
                                @foreach ($sires as $sire)
                                    <option value="{{ $sire->id }}">{{ $sire->tag_number }} {{ $sire->name ? "({$sire->name})" : '' }}</option>
                                @endforeach
                            </select>
                            @error('sire_id') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="lcc-unit" class="block text-xs font-semibold text-ink mb-1">Operating Unit</label>
                            <select id="lcc-unit" wire:model="operating_unit_id" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                @foreach ($units as $unit)
                                    <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                @endforeach
                            </select>
                            @error('operating_unit_id') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="lcc-date" class="block text-xs font-semibold text-ink mb-1">Calving Date</label>
                            <input id="lcc-date" type="date" wire:model="calving_date" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                            @error('calving_date') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="lcc-weight" class="block text-xs font-semibold text-ink mb-1">Birth Weight (kg)</label>
                            <input id="lcc-weight" type="number" step="0.01" wire:model="birth_weight_kg" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink tabular-nums focus:border-ink focus:outline-none">
                            @error('birth_weight_kg') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="lcc-ease" class="block text-xs font-semibold text-ink mb-1">Calving Ease</label>
                            <select id="lcc-ease" wire:model="calving_ease" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                <option value="normal">Normal</option>
                                <option value="assisted">Assisted</option>
                                <option value="difficult">Difficult</option>
                            </select>
                            @error('calving_ease') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <h4 class="text-xs font-bold uppercase tracking-wider text-muted pt-2 border-t border-hairline-soft">Newborn Calf Registration</h4>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="calf-tag" class="block text-xs font-semibold text-ink mb-1">Calf Tag Number</label>
                            <input id="calf-tag" type="text" wire:model="calf_tag_number" placeholder="SK-LSB-0105"
                                   class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink uppercase focus:border-ink focus:outline-none">
                            @error('calf_tag_number') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="calf-name" class="block text-xs font-semibold text-ink mb-1">Calf Name (Optional)</label>
                            <input id="calf-name" type="text" wire:model="calf_name" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                            @error('calf_name') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="calf-gender" class="block text-xs font-semibold text-ink mb-1">Calf Gender</label>
                            <select id="calf-gender" wire:model="calf_gender" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                <option value="female">Female</option>
                                <option value="male">Male</option>
                            </select>
                            @error('calf_gender') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="calf-breed" class="block text-xs font-semibold text-ink mb-1">Breed</label>
                            <input id="calf-breed" type="text" wire:model="calf_breed" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                            @error('calf_breed') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="calf-color" class="block text-xs font-semibold text-ink mb-1">Coat Color</label>
                            <input id="calf-color" type="text" wire:model="calf_coat_color" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                            @error('calf_coat_color') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="lcc-remarks" class="block text-xs font-semibold text-ink mb-1">Remarks</label>
                        <textarea id="lcc-remarks" rows="2" wire:model="remarks" class="w-full px-3 py-2 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none"></textarea>
                    </div>

                    </div>
                    <div class="px-6 py-4 border-t border-hairline bg-surface-soft flex items-center justify-end gap-2 flex-shrink-0">
                        <button type="button" wire:click="$set('showModal', false)" class="min-h-[44px] sm:h-10 px-4 rounded-lg border border-hairline bg-canvas text-sm font-medium text-ink hover:bg-surface-soft">Cancel</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveCalving" class="min-h-[44px] sm:h-10 px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium disabled:opacity-60">
                            <span wire:loading.remove wire:target="saveCalving">Save LCC &amp; Register Calf</span>
                            <span wire:loading wire:target="saveCalving">Saving...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
