<div class="max-w-[1360px] mx-auto space-y-6">
    <div class="bg-canvas border border-hairline rounded-[14px] p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold text-ink">SKFPSB Operating Units</h2>
                <p class="text-sm text-muted">Manage estates, feedlots, breedlots, warehouses, and headquarters.</p>
            </div>
            <button type="button" wire:click="openCreateModal"
                    class="inline-flex items-center justify-center gap-2 h-10 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium transition-colors">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
                </svg>
                Add Operating Unit
            </button>
        </div>

        @if (session('status'))
            <div class="px-4 py-3 rounded-lg bg-surface-soft border border-hairline text-sm font-medium text-ink">
                {{ session('status') }}
            </div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <input type="search" wire:model.live.debounce.300ms="search"
                   placeholder="Search name, code, or location..."
                   aria-label="Search operating units"
                   class="h-10 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">

            <select wire:model.live="typeFilter" aria-label="Filter by unit type"
                    class="h-10 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                <option value="">All Types</option>
                <option value="estate">Estate</option>
                <option value="feedlot">Feedlot</option>
                <option value="breedlot">Breedlot</option>
                <option value="warehouse">Warehouse</option>
                <option value="hq">HQ</option>
            </select>
        </div>
    </div>

    <div wire:loading.class="opacity-60 pointer-events-none"
         wire:target="search,typeFilter,gotoPage,previousPage,nextPage"
         class="bg-canvas border border-hairline rounded-[14px] overflow-hidden transition-opacity duration-150">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-hairline bg-surface-soft text-xs font-semibold text-muted uppercase tracking-wider">
                        <th class="px-5 py-3.5">Code</th>
                        <th class="px-5 py-3.5">Unit Name</th>
                        <th class="px-5 py-3.5">Type</th>
                        <th class="px-5 py-3.5">Location</th>
                        <th class="px-5 py-3.5">Staff</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-hairline-soft text-sm">
                    @forelse ($units as $unit)
                        <tr class="hover:bg-surface-soft/50">
                            <td class="px-5 py-3.5 font-semibold text-ink tabular-nums">{{ $unit->code }}</td>
                            <td class="px-5 py-3.5 font-semibold text-ink">{{ $unit->name }}</td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-surface-soft border border-hairline text-ink">
                                    {{ ucfirst($unit->type) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-body">{{ $unit->location ?? '-' }}</td>
                            <td class="px-5 py-3.5 text-body tabular-nums">{{ $unit->users_count }}</td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold {{ $unit->is_active ? 'text-ink' : 'text-error' }}">
                                    <span class="w-2 h-2 rounded-full {{ $unit->is_active ? 'bg-emerald-600' : 'bg-error' }}"></span>
                                    {{ $unit->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-2 whitespace-nowrap">
                                <button type="button" wire:click="openEditModal({{ $unit->id }})"
                                        class="px-3 py-1.5 rounded-lg border border-hairline hover:border-ink text-xs font-medium text-ink transition-colors">
                                    Edit
                                </button>
                                <button type="button"
                                        wire:click="toggleStatus({{ $unit->id }})"
                                        wire:confirm="{{ $unit->is_active ? 'Deactivate operating unit ' . $unit->name . '?' : 'Activate operating unit ' . $unit->name . '?' }}"
                                        class="px-3 py-1.5 rounded-lg border border-hairline hover:bg-surface-soft text-xs font-medium {{ $unit->is_active ? 'text-error' : 'text-ink' }} transition-colors">
                                    {{ $unit->is_active ? 'Deactivate' : 'Activate' }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-sm text-muted">
                                No operating units found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($units->hasPages())
            <div class="px-5 py-3.5 border-t border-hairline-soft">
                {{ $units->links() }}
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
             aria-labelledby="unit-modal-title">
            <div class="w-full max-w-lg max-h-[90vh] overflow-y-auto my-auto bg-canvas border border-hairline rounded-[14px] p-6 shadow-xl space-y-5">
                <div class="flex items-center justify-between">
                    <h3 id="unit-modal-title" class="text-lg font-semibold text-ink">
                        {{ $editingUnitId ? 'Edit Operating Unit' : 'Create Operating Unit' }}
                    </h3>
                    <button type="button" wire:click="$set('showModal', false)" class="p-1.5 rounded-lg text-muted hover:text-ink hover:bg-surface-soft" aria-label="Close modal">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <form wire:submit="saveUnit" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="unit-name" class="block text-xs font-semibold text-ink mb-1">Unit name</label>
                            <input id="unit-name" type="text" wire:model="name"
                                   class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                            @error('name') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="unit-code" class="block text-xs font-semibold text-ink mb-1">Code</label>
                            <input id="unit-code" type="text" wire:model="code" placeholder="LSB-01"
                                   class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink uppercase focus:border-ink focus:outline-none">
                            @error('code') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="unit-type" class="block text-xs font-semibold text-ink mb-1">Type</label>
                            <select id="unit-type" wire:model="type"
                                    class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                <option value="estate">Estate</option>
                                <option value="feedlot">Feedlot</option>
                                <option value="breedlot">Breedlot</option>
                                <option value="warehouse">Warehouse</option>
                                <option value="hq">HQ</option>
                            </select>
                            @error('type') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="unit-location" class="block text-xs font-semibold text-ink mb-1">Location</label>
                            <input id="unit-location" type="text" wire:model="location" placeholder="Tawau, Sabah"
                                   class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                            @error('location') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2 text-sm text-ink cursor-pointer">
                        <input type="checkbox" wire:model="is_active" class="rounded border-hairline text-primary">
                        <span>Operating unit is active</span>
                    </label>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showModal', false)"
                                class="h-10 px-4 rounded-lg border border-hairline text-sm font-medium text-ink hover:bg-surface-soft">
                            Cancel
                        </button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveUnit"
                                class="h-10 px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium disabled:opacity-60">
                            <span wire:loading.remove wire:target="saveUnit">{{ $editingUnitId ? 'Update Unit' : 'Create Unit' }}</span>
                            <span wire:loading wire:target="saveUnit">Saving...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
