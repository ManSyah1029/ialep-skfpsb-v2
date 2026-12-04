<div class="max-w-[1280px] mx-auto space-y-6">
    <!-- Top Header -->
    <div class="bg-canvas border border-hairline rounded-[14px] p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="text-2xl font-bold text-ink tabular-nums">{{ $voucher->voucher_no }}</h2>
                <span class="px-2.5 py-1 rounded-full text-xs font-semibold border border-hairline bg-surface-soft text-ink">
                    {{ $voucher->typeLabel() }}
                </span>
                @if ($voucher->is_locked)
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold border border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-800/60 dark:bg-emerald-950/60 dark:text-emerald-300">
                        Locked
                    </span>
                @endif
            </div>
            <p class="mt-1 text-sm text-muted">
                Vehicle <span class="font-semibold text-ink tabular-nums">{{ $voucher->vehicle_plate }}</span>
                &middot; Driver: {{ $voucher->driver_name }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('logistics.vouchers') }}"
               class="min-h-[44px] sm:h-10 px-4 rounded-lg border border-hairline text-sm font-medium text-ink inline-flex items-center hover:bg-surface-soft transition-colors">
                Back to Hub
            </a>
            <a href="{{ route('logistics.vouchers.pdf', $voucher) }}"
               class="min-h-[44px] sm:h-10 px-4 rounded-lg border border-hairline hover:border-ink text-sm font-medium text-ink inline-flex items-center hover:bg-surface-soft transition-colors">
                Download Official PDF
            </a>
        </div>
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

    @if ($voucher->workflow_status === 'rejected')
        <div class="px-5 py-4 rounded-[14px] bg-red-50 dark:bg-red-950/50 border border-red-200 dark:border-red-800/60 text-sm text-ink">
            <p class="font-semibold text-red-700 dark:text-red-300">Voucher Rejected</p>
            <p class="mt-1">{{ $voucher->rejection_reason }}</p>
        </div>
    @endif

    <!-- 4-Step Endorsement Progress Stepper -->
    <section class="bg-canvas border border-hairline rounded-[14px] p-6 space-y-5"
             x-data="{ confirmApprove: false }"
             @keydown.escape.window="confirmApprove = false">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <h3 class="text-base font-semibold text-ink">Digital Endorsement Workflow</h3>

            @if (!$voucher->is_locked && $voucher->workflow_status !== 'rejected')
                <div class="flex flex-wrap items-center gap-2">
                    @if ($voucher->workflow_status === 'issued')
                        <button type="button" wire:click="verify" wire:loading.attr="disabled" wire:target="verify"
                                class="min-h-[44px] sm:h-9 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-xs font-semibold transition-colors disabled:opacity-60">
                            <span wire:loading.remove wire:target="verify">Verify</span>
                            <span wire:loading wire:target="verify">Verifying...</span>
                        </button>
                    @elseif ($voucher->workflow_status === 'verified')
                        <button type="button" wire:click="witness" wire:loading.attr="disabled" wire:target="witness"
                                class="min-h-[44px] sm:h-9 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-xs font-semibold transition-colors disabled:opacity-60">
                            <span wire:loading.remove wire:target="witness">Witness</span>
                            <span wire:loading wire:target="witness">Witnessing...</span>
                        </button>
                    @elseif ($voucher->workflow_status === 'witnessed' && auth()->user()?->isAdmin())
                        <button type="button" @click="confirmApprove = true"
                                class="min-h-[44px] sm:h-9 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-xs font-semibold transition-colors">
                            Approve &amp; Lock
                        </button>
                    @endif

                    @if (auth()->user()?->isAdmin())
                        <button type="button" wire:click="$toggle('showRejectForm')"
                                class="min-h-[44px] sm:h-9 px-4 rounded-lg border border-error text-error hover:bg-red-50 dark:hover:bg-red-950/40 text-xs font-semibold transition-colors">
                            Reject
                        </button>
                    @endif
                </div>
            @endif
        </div>

        <!-- Two-Step Confirmation Modal for Approve & Lock -->
        @if (!$voucher->is_locked && $voucher->workflow_status === 'witnessed' && auth()->user()?->isAdmin())
            <div x-show="confirmApprove" x-cloak
                 x-trap.noscroll="confirmApprove"
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[3px]"
                 role="dialog" aria-modal="true" aria-labelledby="confirm-approve-title">
                <div @click.outside="confirmApprove = false"
                     x-show="confirmApprove"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                     x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                     x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                     class="w-full max-w-md bg-canvas border border-hairline rounded-[14px] p-6 shadow-xl space-y-4">
                    <div class="space-y-1">
                        <h4 id="confirm-approve-title" class="text-lg font-semibold text-ink">Confirm Final Approval &amp; Lock</h4>
                        <p class="text-xs text-muted">Review the permanent operational effects before endorsing this statutory voucher.</p>
                    </div>

                    <dl class="p-3.5 rounded-lg bg-surface-soft border border-hairline space-y-2 text-xs">
                        <div class="flex justify-between gap-2">
                            <dt class="text-muted">Voucher</dt>
                            <dd class="font-semibold text-ink tabular-nums">{{ $voucher->voucher_no }} ({{ $voucher->typeLabel() }})</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-muted">Cattle Affected</dt>
                            <dd class="font-semibold text-ink tabular-nums">{{ $voucher->items->count() }} head</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-muted">Lifecycle Effect</dt>
                            <dd class="font-semibold text-ink text-right">
                                @if ($voucher->voucher_type === 'SIV')
                                    Marks {{ $voucher->items->count() }} head as <span class="text-red-700 dark:text-red-400">sold</span> ({{ $voucher->external_party_name ?: 'External Buyer' }})@if ($voucher->liveCattleRequest) and completes {{ $voucher->liveCattleRequest->request_no }}@endif
                                @else
                                    Places {{ $voucher->items->count() }} head at {{ $voucher->destinationUnit?->name ?? 'Destination Unit' }}
                                @endif
                            </dd>
                        </div>
                    </dl>

                    <p class="px-3 py-2 rounded-lg bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800/60 text-xs text-amber-800 dark:text-amber-300 font-medium">
                        Notice: Once approved, this statutory record will be permanently locked and cannot be edited or reversed.
                    </p>

                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" @click="confirmApprove = false"
                                class="h-10 px-4 rounded-lg border border-hairline text-sm font-medium text-ink hover:bg-surface-soft">
                            Cancel
                        </button>
                        <button type="button" wire:click="approve" @click="confirmApprove = false" wire:loading.attr="disabled" wire:target="approve"
                                class="h-10 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold transition-colors disabled:opacity-60">
                            <span wire:loading.remove wire:target="approve">Confirm Approve &amp; Lock</span>
                            <span wire:loading wire:target="approve">Locking...</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif

        @if ($showRejectForm && auth()->user()?->isAdmin() && !$voucher->is_locked)
            <form wire:submit="reject" class="p-4 rounded-lg bg-surface-soft border border-hairline space-y-3">
                <label for="reject-reason" class="block text-xs font-semibold text-ink">Rejection Reason (Required)</label>
                <textarea id="reject-reason" rows="2" wire:model="rejection_reason"
                          @error('rejection_reason') aria-invalid="true" aria-describedby="reject-reason-error" @enderror
                          class="w-full px-3 py-2 rounded-lg border border-hairline bg-canvas text-sm text-ink"></textarea>
                @error('rejection_reason') <p id="reject-reason-error" role="alert" class="text-xs text-error">{{ $message }}</p> @enderror
                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="$set('showRejectForm', false)" class="min-h-[44px] sm:h-8 px-3 rounded border border-hairline text-xs text-ink">Cancel</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="reject" class="min-h-[44px] sm:h-8 px-4 rounded bg-danger-bg hover:bg-danger-bg-hover text-white text-xs font-semibold disabled:opacity-60">
                        <span wire:loading.remove wire:target="reject">Confirm Reject</span>
                        <span wire:loading wire:target="reject">Rejecting...</span>
                    </button>
                </div>
            </form>
        @endif

        @php
            $currentStageKey = (!$voucher->is_locked && $voucher->workflow_status !== 'rejected')
                ? match ($voucher->workflow_status) {
                    'issued' => 'verified',
                    'verified' => 'witnessed',
                    'witnessed' => 'approved',
                    default => null,
                }
                : null;
        @endphp
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach ([
                ['key' => 'issued', 'label' => '1. Issued', 'user' => $voucher->issuer?->name, 'at' => $voucher->issued_at, 'done' => (bool) $voucher->issued_at],
                ['key' => 'verified', 'label' => '2. Verified', 'user' => $voucher->verifier?->name, 'at' => $voucher->verified_at, 'done' => (bool) $voucher->verified_at],
                ['key' => 'witnessed', 'label' => '3. Witnessed', 'user' => $voucher->witness?->name, 'at' => $voucher->witnessed_at, 'done' => (bool) $voucher->witnessed_at],
                ['key' => 'approved', 'label' => '4. Approved (Admin)', 'user' => $voucher->approver?->name, 'at' => $voucher->approved_at, 'done' => (bool) $voucher->approved_at],
            ] as $step)
                @php
                    $isCurrent = $currentStageKey === $step['key'];
                @endphp
                <div @if($isCurrent) aria-current="step" @endif
                     class="p-4 rounded-lg border {{ $isCurrent ? 'border-primary bg-emerald-50/40 dark:bg-emerald-950/30 ring-1 ring-primary/25' : ($step['done'] ? 'bg-surface-soft border-hairline-soft' : 'bg-canvas border-hairline') }}">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-bold uppercase tracking-wider {{ $isCurrent ? 'text-primary dark:text-emerald-300' : ($step['done'] ? 'text-ink' : 'text-muted') }}">
                            {{ $step['label'] }}
                        </p>
                        @if ($isCurrent)
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-300">
                                Current
                            </span>
                        @elseif ($step['done'])
                            <span class="text-xs font-semibold text-primary dark:text-emerald-400">Done</span>
                        @endif
                    </div>
                    <p class="mt-2 text-sm font-semibold text-ink">{{ $step['user'] ?? 'Pending' }}</p>
                    <p class="mt-0.5 text-xs text-muted tabular-nums whitespace-nowrap">
                        {{ $step['at'] ? $step['at']->timezone('Asia/Kuala_Lumpur')->format('d M Y, H:i') . ' MYT' : 'Awaiting endorsement' }}
                    </p>
                </div>
            @endforeach
        </div>
    </section>

    <!-- Details & Cattle Manifest -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <section class="bg-canvas border border-hairline rounded-[14px] p-5 space-y-3">
            <h3 class="text-base font-semibold text-ink border-b border-hairline-soft pb-2">Logistics Details</h3>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between gap-2"><dt class="text-muted">Source</dt><dd class="font-medium text-ink text-right">{{ $voucher->sourceUnit?->name ?? ($voucher->external_party_name ?: 'External') }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-muted">Destination / Buyer</dt><dd class="font-medium text-ink text-right">{{ $voucher->destinationUnit?->name ?? ($voucher->external_party_name ?: '-') }}</dd></div>
                @if ($voucher->external_party_contact)
                    <div class="flex justify-between gap-2"><dt class="text-muted">Party Contact</dt><dd class="font-medium text-ink text-right">{{ $voucher->external_party_contact }}</dd></div>
                @endif
                <div class="flex justify-between gap-2"><dt class="text-muted">Dispatch At</dt><dd class="font-medium text-ink tabular-nums whitespace-nowrap text-right">{{ $voucher->dispatch_at?->timezone('Asia/Kuala_Lumpur')->format('d M Y, H:i') ?? '-' }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-muted">Received At</dt><dd class="font-medium text-ink tabular-nums whitespace-nowrap text-right">{{ $voucher->received_at?->timezone('Asia/Kuala_Lumpur')->format('d M Y, H:i') ?? '-' }}</dd></div>
                @if ($voucher->liveCattleRequest)
                    <div class="flex justify-between gap-2 pt-2 border-t border-hairline-soft">
                        <dt class="text-muted">Linked Request</dt>
                        <dd class="font-semibold text-ink tabular-nums whitespace-nowrap text-right">
                            <a href="{{ route('ecommerce.live-requests') }}" class="text-primary dark:text-emerald-400 underline underline-offset-4">
                                {{ $voucher->liveCattleRequest->request_no }}
                            </a>
                            <span class="text-xs font-normal text-muted">({{ ucfirst($voucher->liveCattleRequest->status) }})</span>
                        </dd>
                    </div>
                @endif
            </dl>
            @if ($voucher->remarks)
                <p class="pt-2 border-t border-hairline-soft text-xs text-body">{{ $voucher->remarks }}</p>
            @endif
            @if ($voucher->supporting_document_path)
                <p class="pt-2 border-t border-hairline-soft text-xs">
                    <a href="{{ asset('storage/' . $voucher->supporting_document_path) }}" target="_blank" class="font-semibold text-primary dark:text-emerald-400 underline">
                        View Supporting Document
                    </a>
                </p>
            @endif
        </section>

        <section class="lg:col-span-2 bg-canvas border border-hairline rounded-[14px] overflow-hidden">
            <div class="px-5 py-4 border-b border-hairline">
                <h3 class="text-base font-semibold text-ink">Attached Cattle ({{ $voucher->items->count() }} Head)</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-hairline bg-surface-soft text-xs font-semibold text-muted uppercase tracking-wider">
                            <th class="px-5 py-3">Tag Number</th>
                            <th class="px-5 py-3">Category / Breed</th>
                            <th class="px-5 py-3">Transfer Weight</th>
                            <th class="px-5 py-3">Condition Notes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hairline-soft text-sm">
                        @forelse ($voucher->items as $item)
                            <tr>
                                <td class="px-5 py-3 font-semibold text-ink tabular-nums whitespace-nowrap">
                                    <a href="{{ route('livestock.cattle.show', $item->cattle) }}" class="underline underline-offset-4 hover:text-primary dark:hover:text-emerald-400 whitespace-nowrap">
                                        {{ $item->cattle->tag_number }}
                                    </a>
                                </td>
                                <td class="px-5 py-3 text-body">{{ ucfirst($item->cattle->category) }} &middot; {{ $item->cattle->breed }}</td>
                                <td class="px-5 py-3 tabular-nums whitespace-nowrap text-ink">{{ $item->weight_at_transfer_kg ? number_format((float) $item->weight_at_transfer_kg, 2) . ' kg' : '-' }}</td>
                                <td class="px-5 py-3 text-xs text-muted">{{ $item->condition_notes ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-8 text-center text-sm text-muted">
                                    No cattle attached to this voucher.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
