<div class="max-w-[1360px] mx-auto space-y-6">
    <!-- Header & Filters -->
    <div class="bg-canvas border border-hairline rounded-[14px] p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold text-ink">Cattle Master Registry</h2>
                <p class="text-sm text-muted">Track herd inventory, sire/dam lineage, weights, and operating unit placement.</p>
            </div>
            <button type="button" wire:click="openCreateModal"
                    class="inline-flex items-center justify-center gap-2 min-h-[44px] sm:h-10 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium whitespace-nowrap shrink-0 motion-safe:transition-all duration-150 active:scale-[0.98]">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
                </svg>
                Register Cattle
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

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <input type="search" wire:model.live.debounce.300ms="search"
                   placeholder="Search tag, name, or breed..."
                   aria-label="Search cattle"
                   class="h-10 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">

            <select wire:model.live="unitFilter" aria-label="Filter by operating unit"
                    class="h-10 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                <option value="">All Operating Units</option>
                @foreach ($units as $unit)
                    <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                @endforeach
            </select>

            <select wire:model.live="categoryFilter" aria-label="Filter by category"
                    class="h-10 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                <option value="">All Categories</option>
                <option value="bull">Bull</option>
                <option value="cow">Cow</option>
                <option value="heifer">Heifer</option>
                <option value="steer">Steer</option>
                <option value="calf">Calf</option>
            </select>

            <select wire:model.live="statusFilter" aria-label="Filter by status"
                    class="h-10 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                <option value="">All Statuses</option>
                <option value="active">Active</option>
                <option value="transferred">Transferred</option>
                <option value="sold">Sold</option>
                <option value="deceased">Deceased</option>
            </select>
        </div>

        @if ($search !== '' || $unitFilter !== '' || $categoryFilter !== '' || $statusFilter !== '')
            <div class="flex justify-end">
                <button type="button" wire:click="clearFilters"
                        class="text-xs font-semibold text-primary dark:text-emerald-400 hover:underline underline-offset-4">
                    Clear filters
                </button>
            </div>
        @endif
    </div>

    <!-- Cattle Table -->
    <div wire:loading.class="opacity-60 pointer-events-none"
         wire:target="search,unitFilter,categoryFilter,statusFilter,clearFilters,gotoPage,previousPage,nextPage"
         class="bg-canvas border border-hairline rounded-[14px] overflow-hidden transition-opacity duration-150">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-hairline bg-surface-soft text-xs font-semibold text-muted uppercase tracking-wider">
                        <th class="px-5 py-3.5">Tag / Name</th>
                        <th class="px-5 py-3.5">Category / Breed</th>
                        <th class="px-5 py-3.5">Lineage (Sire / Dam)</th>
                        <th class="px-5 py-3.5">Operating Unit</th>
                        <th class="px-5 py-3.5">Weight</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-hairline-soft dark:divide-slate-700 text-sm">
                    @forelse ($cattleList as $animal)
                        <tr class="hover:bg-surface-soft/50 dark:hover:bg-slate-700/40 transition-colors">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('livestock.cattle.show', $animal) }}" class="font-semibold text-ink hover:text-primary dark:hover:text-emerald-400 underline underline-offset-4 tabular-nums whitespace-nowrap">
                                    {{ $animal->tag_number }}
                                </a>
                                @if ($animal->name)
                                    <p class="text-xs text-muted">{{ $animal->name }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-ink">{{ ucfirst($animal->category) }} &middot; {{ ucfirst($animal->gender) }}</p>
                                <p class="text-xs text-muted">{{ $animal->breed }} ({{ $animal->coat_color }})</p>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-body">
                                <p>Sire: <span class="font-medium text-ink tabular-nums whitespace-nowrap">{{ $animal->sire?->tag_number ?? '-' }}</span></p>
                                <p>Dam: <span class="font-medium text-ink tabular-nums whitespace-nowrap">{{ $animal->dam?->tag_number ?? '-' }}</span></p>
                            </td>
                            <td class="px-5 py-3.5 text-body">{{ $animal->operatingUnit->name }}</td>
                            <td class="px-5 py-3.5 text-ink tabular-nums whitespace-nowrap">
                                {{ $animal->current_weight_kg ? number_format((float) $animal->current_weight_kg, 1) . ' kg' : '-' }}
                            </td>
                            <td class="px-5 py-3.5">
                                @php
                                    $cattleBadge = match($animal->status) {
                                        'active' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800/60',
                                        'deceased' => 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/50 dark:text-red-300 dark:border-red-800/60',
                                        default => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                                    };
                                @endphp
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold border {{ $cattleBadge }}">
                                    {{ ucfirst($animal->status) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-2 whitespace-nowrap">
                                <a href="{{ route('livestock.cattle.show', $animal) }}"
                                   class="min-h-[44px] sm:min-h-0 inline-flex items-center px-3 py-1.5 rounded-lg border border-hairline hover:border-ink text-xs font-medium text-ink transition-colors">
                                    Profile
                                </a>
                                <button type="button" wire:click="openEditModal({{ $animal->id }})"
                                        class="min-h-[44px] sm:min-h-0 inline-flex items-center px-3 py-1.5 rounded-lg border border-hairline hover:border-ink text-xs font-medium text-ink transition-colors">
                                    Edit
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-sm text-muted">
                                No cattle records match your filter criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($cattleList->hasPages())
            <div class="px-5 py-3.5 border-t border-hairline-soft">
                {{ $cattleList->links() }}
            </div>
        @endif
    </div>

    <!-- Create / Edit Cattle Modal -->
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[3px]" role="dialog" aria-modal="true" aria-labelledby="cattle-modal-title"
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
                    <h3 id="cattle-modal-title" class="text-lg font-semibold text-ink">
                        {{ $editingCattleId ? 'Edit Cattle Record' : 'Register Cattle' }}
                    </h3>
                    <button type="button" wire:click="$set('showModal', false)" class="min-h-[44px] min-w-[44px] -mr-2 inline-flex items-center justify-center rounded-lg text-muted hover:text-ink hover:bg-surface-soft" aria-label="Close modal">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <form wire:submit="saveCattle" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-5">
                    <!-- Section 1: Identity -->
                    <fieldset class="space-y-3">
                        <legend class="text-xs font-bold uppercase tracking-wider text-muted pb-1 border-b border-hairline-soft w-full">Identity</legend>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="cattle-tag" class="block text-xs font-semibold text-ink mb-1">Tag Number</label>
                                <input id="cattle-tag" type="text" wire:model="tag_number" placeholder="SK-LSB-0001"
                                       @error('tag_number') aria-invalid="true" aria-describedby="cattle-tag-error" @enderror
                                       class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink uppercase focus:border-ink focus:outline-none">
                                @error('tag_number') <p id="cattle-tag-error" role="alert" class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="cattle-name" class="block text-xs font-semibold text-ink mb-1">Name (Optional)</label>
                                <input id="cattle-name" type="text" wire:model="name"
                                       class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                @error('name') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            <div>
                                <label for="cattle-category" class="block text-xs font-semibold text-ink mb-1">Category</label>
                                <select id="cattle-category" wire:model="category"
                                        class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                    <option value="bull">Bull</option>
                                    <option value="cow">Cow</option>
                                    <option value="heifer">Heifer</option>
                                    <option value="steer">Steer</option>
                                    <option value="calf">Calf</option>
                                </select>
                                @error('category') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="cattle-gender" class="block text-xs font-semibold text-ink mb-1">Gender</label>
                                <select id="cattle-gender" wire:model="gender"
                                        class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                    <option value="female">Female</option>
                                    <option value="male">Male</option>
                                </select>
                                @error('gender') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="cattle-breed" class="block text-xs font-semibold text-ink mb-1">Breed</label>
                                <input id="cattle-breed" type="text" wire:model="breed"
                                       @error('breed') aria-invalid="true" aria-describedby="cattle-breed-error" @enderror
                                       class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                @error('breed') <p id="cattle-breed-error" role="alert" class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="cattle-color" class="block text-xs font-semibold text-ink mb-1">Coat Color</label>
                                <input id="cattle-color" type="text" wire:model="coat_color"
                                       @error('coat_color') aria-invalid="true" aria-describedby="cattle-color-error" @enderror
                                       class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                @error('coat_color') <p id="cattle-color-error" role="alert" class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </fieldset>

                    <!-- Section 2: Placement & Weight -->
                    <fieldset class="space-y-3">
                        <legend class="text-xs font-bold uppercase tracking-wider text-muted pb-1 border-b border-hairline-soft w-full">Placement &amp; Weight</legend>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="cattle-unit" class="block text-xs font-semibold text-ink mb-1">Operating Unit</label>
                                <select id="cattle-unit" wire:model="operating_unit_id"
                                        class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                    @foreach ($units as $unit)
                                        <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                    @endforeach
                                </select>
                                @error('operating_unit_id') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="cattle-status" class="block text-xs font-semibold text-ink mb-1">Status (Workflow Controlled)</label>
                                <input id="cattle-status" type="text"
                                       value="{{ ucfirst($status) }}"
                                       disabled
                                       aria-describedby="cattle-status-help"
                                       class="w-full h-10 px-3 rounded-lg border border-hairline bg-surface-soft text-sm font-medium text-ink cursor-not-allowed">
                                <p id="cattle-status-help" class="mt-1 text-xs text-muted">
                                    Herd exits and transfers must go through official LMC, SIV, or CTV workflows.
                                </p>
                                @error('status') <p role="alert" class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label for="cattle-dob" class="block text-xs font-semibold text-ink mb-1">Date of Birth</label>
                                <input id="cattle-dob" type="date" wire:model="date_of_birth"
                                       class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                @error('date_of_birth') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="cattle-birth-w" class="block text-xs font-semibold text-ink mb-1">Birth Weight (kg)</label>
                                <input id="cattle-birth-w" type="number" step="0.01" wire:model="birth_weight_kg"
                                       class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink tabular-nums focus:border-ink focus:outline-none">
                                @error('birth_weight_kg') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="cattle-curr-w" class="block text-xs font-semibold text-ink mb-1">Current Weight (kg)</label>
                                <input id="cattle-curr-w" type="number" step="0.01" wire:model="current_weight_kg"
                                       class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink tabular-nums focus:border-ink focus:outline-none">
                                @error('current_weight_kg') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </fieldset>

                    <!-- Section 3: Lineage -->
                    <fieldset class="space-y-3">
                        <legend class="text-xs font-bold uppercase tracking-wider text-muted pb-1 border-b border-hairline-soft w-full">Lineage &amp; Notes</legend>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="cattle-sire" class="block text-xs font-semibold text-ink mb-1">Sire (Father)</label>
                                <select id="cattle-sire" wire:model="sire_id"
                                        @error('sire_id') aria-invalid="true" aria-describedby="cattle-sire-error" @enderror
                                        class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                    <option value="">None / Unknown</option>
                                    @foreach ($sires as $sire)
                                        <option value="{{ $sire->id }}">{{ $sire->tag_number }} {{ $sire->name ? "({$sire->name})" : '' }}</option>
                                    @endforeach
                                </select>
                                @error('sire_id') <p id="cattle-sire-error" role="alert" class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="cattle-dam" class="block text-xs font-semibold text-ink mb-1">Dam (Mother)</label>
                                <select id="cattle-dam" wire:model="dam_id"
                                        @error('dam_id') aria-invalid="true" aria-describedby="cattle-dam-error" @enderror
                                        class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                    <option value="">None / Unknown</option>
                                    @foreach ($dams as $dam)
                                        <option value="{{ $dam->id }}">{{ $dam->tag_number }} {{ $dam->name ? "({$dam->name})" : '' }}</option>
                                    @endforeach
                                </select>
                                @error('dam_id') <p id="cattle-dam-error" role="alert" class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div>
                            <label for="cattle-remarks" class="block text-xs font-semibold text-ink mb-1">Remarks</label>
                            <textarea id="cattle-remarks" rows="2" wire:model="remarks"
                                      class="w-full px-3 py-2 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none"></textarea>
                            @error('remarks') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                    </fieldset>

                    </div>
                    <div class="px-6 py-4 border-t border-hairline bg-surface-soft flex items-center justify-end gap-2 flex-shrink-0">
                        <button type="button" wire:click="$set('showModal', false)"
                                class="min-h-[44px] sm:h-10 px-4 rounded-lg border border-hairline bg-canvas text-sm font-medium text-ink hover:bg-surface-soft">
                            Cancel
                        </button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveCattle"
                                class="min-h-[44px] sm:h-10 px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium transition-colors disabled:opacity-60">
                            <span wire:loading.remove wire:target="saveCattle">{{ $editingCattleId ? 'Update Cattle' : 'Register Cattle' }}</span>
                            <span wire:loading wire:target="saveCattle">Saving...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
