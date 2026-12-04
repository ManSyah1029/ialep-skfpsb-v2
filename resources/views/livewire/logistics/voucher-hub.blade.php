<div class="max-w-[1360px] mx-auto space-y-6">
    <!-- Header, Tabs & Search -->
    <div class="bg-canvas border border-hairline rounded-[14px] p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold text-ink">Digital Transfer &amp; Logistics Hub</h2>
                <p class="text-sm text-muted">Manage CTV, Cattle Receival Forms, and SIV with 4-tier digital endorsement and record locking.</p>
            </div>
            <button type="button" wire:click="openCreateModal"
                    class="inline-flex items-center justify-center gap-2 min-h-[44px] sm:h-10 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium whitespace-nowrap shrink-0 motion-safe:transition-all duration-150 active:scale-[0.98]">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
                </svg>
                Issue Voucher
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

        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <!-- Type Tabs -->
            <div role="tablist" aria-label="Filter vouchers by type" class="flex flex-wrap items-center gap-1 p-1 rounded-lg bg-surface-soft border border-hairline-soft">
                @foreach ([
                    '' => 'All Vouchers',
                    'CTV' => 'CTV (Transfer)',
                    'RECEIVAL' => 'Cattle Receival',
                    'SIV' => 'SIV (Sales Issue)',
                ] as $tabKey => $tabLabel)
                    <button type="button"
                            id="voucher-tab-{{ $tabKey === '' ? 'all' : strtolower($tabKey) }}"
                            role="tab"
                            aria-controls="vouchers-tabpanel"
                            aria-selected="{{ $typeTab === $tabKey ? 'true' : 'false' }}"
                            wire:click="$set('typeTab', '{{ $tabKey }}')"
                            class="min-h-[44px] sm:min-h-0 px-3 py-1.5 rounded-md text-xs font-medium transition-colors {{ $typeTab === $tabKey ? 'bg-canvas text-ink border border-hairline' : 'text-muted hover:text-ink' }}">
                        {{ $tabLabel }}
                    </button>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <input type="search" wire:model.live.debounce.300ms="search"
                       placeholder="Search voucher no, plate, or driver..."
                       aria-label="Search vouchers"
                       class="w-full sm:w-64 h-10 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">

                <select wire:model.live="statusFilter" aria-label="Filter by workflow status"
                        class="h-10 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                    <option value="">All Workflow Stages</option>
                    <option value="issued">Issued</option>
                    <option value="verified">Verified</option>
                    <option value="witnessed">Witnessed</option>
                    <option value="approved">Approved (Locked)</option>
                    <option value="rejected">Rejected</option>
                </select>

                @if ($typeTab !== '' || $statusFilter !== '' || $search !== '')
                    <button type="button" wire:click="clearFilters"
                            class="text-xs font-semibold text-primary dark:text-emerald-400 hover:underline underline-offset-4 whitespace-nowrap">
                        Clear filters
                    </button>
                @endif
            </div>
        </div>
    </div>

    <!-- Vouchers Table -->
    <div id="vouchers-tabpanel"
         role="tabpanel"
         aria-labelledby="voucher-tab-{{ $typeTab === '' ? 'all' : strtolower($typeTab) }}"
         wire:loading.class="opacity-60 pointer-events-none"
         wire:target="typeTab,search,statusFilter,clearFilters,gotoPage,previousPage,nextPage"
         class="bg-canvas border border-hairline rounded-[14px] overflow-hidden transition-opacity duration-150">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-hairline bg-surface-soft text-xs font-semibold text-muted uppercase tracking-wider">
                        <th class="px-5 py-3.5">Voucher No</th>
                        <th class="px-5 py-3.5">Route / Party</th>
                        <th class="px-5 py-3.5">Vehicle &amp; Driver</th>
                        <th class="px-5 py-3.5">Headcount</th>
                        <th class="px-5 py-3.5">Workflow Stage</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-hairline-soft dark:divide-slate-700 text-sm">
                    @forelse ($vouchers as $voucher)
                        <tr class="hover:bg-surface-soft/50 dark:hover:bg-slate-700/40 transition-colors">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('logistics.vouchers.show', $voucher) }}" class="font-semibold text-ink hover:text-primary dark:hover:text-emerald-400 underline underline-offset-4 tabular-nums whitespace-nowrap">
                                    {{ $voucher->voucher_no }}
                                </a>
                                <p class="text-xs text-muted">{{ $voucher->voucher_type }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-body">
                                <p class="font-medium text-ink">
                                    From: {{ $voucher->sourceUnit?->name ?? ($voucher->external_party_name ?: 'External') }}
                                </p>
                                <p>
                                    To: {{ $voucher->destinationUnit?->name ?? ($voucher->external_party_name ?: '-') }}
                                </p>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-body">
                                <p class="font-semibold text-ink tabular-nums whitespace-nowrap">{{ $voucher->vehicle_plate }}</p>
                                <p>{{ $voucher->driver_name }}</p>
                            </td>
                            <td class="px-5 py-3.5 font-semibold text-ink tabular-nums whitespace-nowrap">
                                {{ $voucher->items_count }} head
                            </td>
                            <td class="px-5 py-3.5">
                                @php
                                    $voucherBadge = match($voucher->workflow_status) {
                                        'approved' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800/60',
                                        'rejected' => 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/50 dark:text-red-300 dark:border-red-800/60',
                                        'verified', 'witnessed' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800/60',
                                        default => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                                    };
                                @endphp
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold border whitespace-nowrap {{ $voucherBadge }}">
                                    {{ ucfirst($voucher->workflow_status) }}{{ $voucher->is_locked ? ' · Locked' : '' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-2 whitespace-nowrap">
                                <a href="{{ route('logistics.vouchers.show', $voucher) }}"
                                   class="min-h-[44px] sm:min-h-0 inline-flex items-center px-3 py-1.5 rounded-lg border border-hairline hover:border-ink text-xs font-medium text-ink hover:bg-surface-soft transition-colors">
                                    Open &amp; Endorse
                                </a>
                                <a href="{{ route('logistics.vouchers.pdf', $voucher) }}"
                                   class="min-h-[44px] sm:min-h-0 inline-flex items-center px-3 py-1.5 rounded-lg border border-hairline hover:border-ink text-xs font-medium text-ink transition-colors">
                                    PDF
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-muted">
                                No transfer or logistics vouchers found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($vouchers->hasPages())
            <div class="px-5 py-3.5 border-t border-hairline-soft">
                {{ $vouchers->links() }}
            </div>
        @endif
    </div>

    <!-- Create Voucher Modal -->
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[3px]" role="dialog" aria-modal="true" aria-labelledby="voucher-modal-title"
             x-data="{ step: $wire.entangle('step').live, modalVisible: false }"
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
                 class="w-full max-w-3xl max-h-[90vh] bg-canvas border border-hairline rounded-[14px] p-6 shadow-xl space-y-5 overflow-y-auto">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 id="voucher-modal-title" class="text-lg font-semibold text-ink">Issue Digital Voucher</h3>
                        <p class="text-xs text-muted mt-0.5">Step <span x-text="step"></span> of 2 &middot; <span x-text="step === 1 ? 'Route & Transport' : 'Cattle Manifest & Weights'"></span></p>
                    </div>
                    <button type="button" wire:click="$set('showModal', false)" class="min-h-[44px] min-w-[44px] -mr-2 inline-flex items-center justify-center rounded-lg text-muted hover:text-ink hover:bg-surface-soft" aria-label="Close modal">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <!-- 2-Step Indicator -->
                <div class="grid grid-cols-2 gap-2 text-xs font-semibold">
                    <button type="button" @click="step = 1"
                            class="py-2 px-3 rounded-lg border text-left transition-colors"
                            :class="step === 1 ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-surface-soft text-muted border-hairline'">
                        1. Route &amp; Transport
                    </button>
                    <button type="button" @click="$wire.nextStep()"
                            class="py-2 px-3 rounded-lg border text-left transition-colors"
                            :class="step === 2 ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-surface-soft text-muted border-hairline'">
                        2. Cattle Manifest ({{ count($selectedCattleIds) }})
                    </button>
                </div>

                @if ($linkedRequestNo)
                    <div class="px-3.5 py-2.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-xs font-medium text-emerald-900 dark:text-emerald-200">
                        Converting approved live cattle request <strong class="tabular-nums">{{ $linkedRequestNo }}</strong> into an SIV. Approving this voucher will mark the request as completed.
                    </div>
                @endif

                @if ($errors->any())
                    @php
                        $hasStep1Error = $errors->hasAny(['voucher_type', 'source_unit_id', 'destination_unit_id', 'external_party_name', 'external_party_contact', 'dispatch_at', 'vehicle_plate', 'driver_name', 'driver_phone']);
                    @endphp
                    <div role="alert" class="px-3.5 py-2.5 rounded-lg bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800/60 text-xs font-medium text-red-700 dark:text-red-300">
                        {{ $hasStep1Error
                            ? 'Please review the highlighted Step 1 Route & Transport fields before continuing.'
                            : 'Please review the highlighted Step 2 Cattle Manifest fields before issuing the voucher.' }}
                    </div>
                @endif

                <form wire:submit="createVoucher" @keydown.enter.prevent="if (step === 1) $wire.nextStep()" class="space-y-4">
                    <!-- Step 1: Route & Transport -->
                    <div x-show="step === 1" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label for="v-type" class="block text-xs font-semibold text-ink mb-1">Voucher Type</label>
                                <select id="v-type" wire:model.live="voucher_type" @disabled($lockVoucherType) class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none disabled:bg-surface-soft disabled:text-muted">
                                    <option value="CTV">CTV (Internal Transfer)</option>
                                    <option value="RECEIVAL">Cattle Receival Form (CRF)</option>
                                    <option value="SIV">SIV (Sales Issue)</option>
                                </select>
                                @error('voucher_type') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="v-source" class="block text-xs font-semibold text-ink mb-1">
                                    Source Operating Unit {{ $voucher_type === 'RECEIVAL' ? '(Optional)' : '' }}
                                </label>
                                <select id="v-source" wire:model.live="source_unit_id" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                    <option value="">{{ $voucher_type === 'RECEIVAL' ? 'External Supplier' : 'Select Source Unit' }}</option>
                                    @foreach ($units as $unit)
                                        <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                    @endforeach
                                </select>
                                @error('source_unit_id') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                            </div>

                            @if (in_array($voucher_type, ['CTV', 'RECEIVAL'], true))
                                <div>
                                    <label for="v-dest" class="block text-xs font-semibold text-ink mb-1">Destination Operating Unit</label>
                                    <select id="v-dest" wire:model="destination_unit_id" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                        <option value="">Select Destination</option>
                                        @foreach ($units as $unit)
                                            <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('destination_unit_id') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                                </div>
                            @else
                                <div>
                                    <label for="v-buyer" class="block text-xs font-semibold text-ink mb-1">External Buyer Name</label>
                                    <input id="v-buyer" type="text" wire:model="external_party_name" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                    @error('external_party_name') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                                </div>
                            @endif
                        </div>

                        @if ($voucher_type !== 'CTV')
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                @if ($voucher_type === 'RECEIVAL')
                                    <div>
                                        <label for="v-supplier" class="block text-xs font-semibold text-ink mb-1">External Supplier Name (if external)</label>
                                        <input id="v-supplier" type="text" wire:model="external_party_name" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                    </div>
                                @endif
                                <div>
                                    <label for="v-contact" class="block text-xs font-semibold text-ink mb-1">External Party Contact</label>
                                    <input id="v-contact" type="text" wire:model="external_party_contact" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                </div>
                            </div>
                        @endif

                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                            <div>
                                <label for="v-plate" class="block text-xs font-semibold text-ink mb-1">Vehicle Plate</label>
                                <input id="v-plate" type="text" wire:model="vehicle_plate" placeholder="SAB 4821 K" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink uppercase focus:border-ink focus:outline-none">
                                @error('vehicle_plate') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="v-driver" class="block text-xs font-semibold text-ink mb-1">Driver Name</label>
                                <input id="v-driver" type="text" wire:model="driver_name" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                @error('driver_name') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="v-dphone" class="block text-xs font-semibold text-ink mb-1">Driver Phone</label>
                                <input id="v-dphone" type="text" wire:model="driver_phone" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                            </div>
                            <div>
                                <label for="v-dispatch" class="block text-xs font-semibold text-ink mb-1">Dispatch At</label>
                                <input id="v-dispatch" type="datetime-local" wire:model="dispatch_at" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2">
                            <button type="button" wire:click="$set('showModal', false)" class="h-10 px-4 rounded-lg border border-hairline text-sm font-medium text-ink hover:bg-surface-soft">Cancel</button>
                            <button type="button" wire:click="nextStep" wire:loading.attr="disabled" wire:target="nextStep"
                                    class="h-10 px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium transition-colors disabled:opacity-60">
                                <span wire:loading.remove wire:target="nextStep">Next: Cattle Manifest &rarr;</span>
                                <span wire:loading wire:target="nextStep">Validating...</span>
                            </button>
                        </div>
                    </div>

                    <!-- Step 2: Cattle Manifest & Weights -->
                    <div x-show="step === 2" x-cloak class="space-y-4">
                        <div class="border border-hairline rounded-lg p-3 space-y-2 max-h-64 overflow-y-auto bg-surface-soft">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-ink">Select Active Cattle ({{ count($selectedCattleIds) }} selected)</span>
                                @error('selectedCattleIds') <span class="text-xs text-error">{{ $message }}</span> @enderror
                            </div>
                            @forelse ($availableCattle as $animal)
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-2 rounded bg-canvas border border-hairline-soft">
                                    <label class="inline-flex items-center gap-2 text-xs font-medium text-ink cursor-pointer">
                                        <input type="checkbox" wire:model.live="selectedCattleIds" value="{{ $animal->id }}" class="rounded border-hairline text-primary">
                                        <span class="font-semibold tabular-nums">{{ $animal->tag_number }}</span>
                                        <span class="text-muted">{{ ucfirst($animal->category) }} &middot; {{ $animal->breed }}</span>
                                    </label>
                                    @if (in_array((string) $animal->id, array_map('strval', $selectedCattleIds), true))
                                        <div class="flex items-center gap-2">
                                            <input type="number" step="0.01" placeholder="Weight (kg)"
                                                   aria-label="Weight at transfer in kg for {{ $animal->tag_number }}"
                                                   wire:model="itemMeta.{{ $animal->id }}.weight_at_transfer_kg"
                                                   class="w-28 h-8 px-2 rounded border border-hairline bg-canvas text-ink text-xs tabular-nums focus:border-ink focus:outline-none">
                                            <input type="text" placeholder="Condition notes"
                                                   aria-label="Condition notes for {{ $animal->tag_number }}"
                                                   wire:model="itemMeta.{{ $animal->id }}.condition_notes"
                                                   class="w-36 h-8 px-2 rounded border border-hairline bg-canvas text-ink text-xs focus:border-ink focus:outline-none">
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <p class="text-xs text-muted py-2">No active cattle available in the selected source unit.</p>
                            @endforelse
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="v-doc" class="block text-xs font-semibold text-ink mb-1">Supporting Document (Optional PDF/Image)</label>
                                <input id="v-doc" type="file" wire:model="supporting_document" class="w-full text-xs text-muted">
                                @error('supporting_document') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="v-remarks" class="block text-xs font-semibold text-ink mb-1">Remarks</label>
                                <input id="v-remarks" type="text" wire:model="remarks" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-2 pt-2">
                            <button type="button" @click="step = 1" class="h-10 px-4 rounded-lg border border-hairline text-sm font-medium text-ink hover:bg-surface-soft">
                                &larr; Back
                            </button>
                            <div class="flex items-center gap-2">
                                <button type="button" wire:click="$set('showModal', false)" class="h-10 px-4 rounded-lg border border-hairline text-sm font-medium text-ink hover:bg-surface-soft">Cancel</button>
                                <button type="submit" wire:loading.attr="disabled" wire:target="createVoucher"
                                        class="h-10 px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium transition-colors disabled:opacity-60">
                                    <span wire:loading.remove wire:target="createVoucher">Issue Voucher</span>
                                    <span wire:loading wire:target="createVoucher">Issuing...</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
