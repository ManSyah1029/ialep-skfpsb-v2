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
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-ink text-on-dark">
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
               class="h-10 px-4 rounded-lg border border-hairline text-sm font-medium text-ink inline-flex items-center hover:bg-surface-soft">
                Back to Hub
            </a>
            <a href="{{ route('logistics.vouchers.pdf', $voucher) }}"
               class="h-10 px-4 rounded-lg bg-ink text-on-dark text-sm font-medium inline-flex items-center hover:bg-body">
                Download Official PDF
            </a>
        </div>
    </div>

    @if (session('status'))
        <div class="px-4 py-3 rounded-lg bg-canvas border border-hairline text-sm font-medium text-ink">
            {{ session('status') }}
        </div>
    @endif

    @if ($voucher->workflow_status === 'rejected')
        <div class="px-5 py-4 rounded-[14px] bg-primary/10 border border-primary/25 text-sm text-ink">
            <p class="font-semibold text-primary">Voucher Rejected</p>
            <p class="mt-1">{{ $voucher->rejection_reason }}</p>
        </div>
    @endif

    <!-- 4-Step Endorsement Progress Stepper -->
    <section class="bg-canvas border border-hairline rounded-[14px] p-6 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <h3 class="text-base font-semibold text-ink">Digital Endorsement Workflow</h3>

            @if (!$voucher->is_locked && $voucher->workflow_status !== 'rejected')
                <div class="flex flex-wrap items-center gap-2">
                    @if ($voucher->workflow_status === 'issued')
                        <button type="button" wire:click="verify"
                                class="h-9 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-xs font-semibold">
                            Verify
                        </button>
                    @elseif ($voucher->workflow_status === 'verified')
                        <button type="button" wire:click="witness"
                                class="h-9 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-xs font-semibold">
                            Witness
                        </button>
                    @elseif ($voucher->workflow_status === 'witnessed' && auth()->user()?->isAdmin())
                        <button type="button" wire:click="approve"
                                class="h-9 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-xs font-semibold">
                            Approve &amp; Lock
                        </button>
                    @endif

                    @if (auth()->user()?->isAdmin())
                        <button type="button" wire:click="$toggle('showRejectForm')"
                                class="h-9 px-4 rounded-lg border border-error text-error hover:bg-primary/5 text-xs font-semibold">
                            Reject
                        </button>
                    @endif
                </div>
            @endif
        </div>

        @if ($showRejectForm && auth()->user()?->isAdmin() && !$voucher->is_locked)
            <form wire:submit="reject" class="p-4 rounded-lg bg-surface-soft border border-hairline space-y-3">
                <label for="reject-reason" class="block text-xs font-semibold text-ink">Rejection Reason (Required)</label>
                <textarea id="reject-reason" rows="2" wire:model="rejection_reason"
                          class="w-full px-3 py-2 rounded-lg border border-hairline bg-canvas text-sm text-ink"></textarea>
                @error('rejection_reason') <p class="text-xs text-error">{{ $message }}</p> @enderror
                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="$set('showRejectForm', false)" class="h-8 px-3 rounded border border-hairline text-xs">Cancel</button>
                    <button type="submit" class="h-8 px-4 rounded bg-error text-white text-xs font-semibold">Confirm Reject</button>
                </div>
            </form>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach ([
                ['label' => '1. Issued', 'user' => $voucher->issuer?->name, 'at' => $voucher->issued_at, 'done' => (bool) $voucher->issued_at],
                ['label' => '2. Verified', 'user' => $voucher->verifier?->name, 'at' => $voucher->verified_at, 'done' => (bool) $voucher->verified_at],
                ['label' => '3. Witnessed', 'user' => $voucher->witness?->name, 'at' => $voucher->witnessed_at, 'done' => (bool) $voucher->witnessed_at],
                ['label' => '4. Approved (Admin)', 'user' => $voucher->approver?->name, 'at' => $voucher->approved_at, 'done' => (bool) $voucher->approved_at],
            ] as $step)
                <div class="p-4 rounded-lg border {{ $step['done'] ? 'bg-surface-soft border-ink' : 'bg-canvas border-hairline' }}">
                    <p class="text-xs font-bold uppercase tracking-wider {{ $step['done'] ? 'text-ink' : 'text-muted' }}">{{ $step['label'] }}</p>
                    <p class="mt-2 text-sm font-semibold text-ink">{{ $step['user'] ?? 'Pending' }}</p>
                    <p class="mt-0.5 text-xs text-muted tabular-nums">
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
                <div class="flex justify-between gap-2"><dt class="text-muted">Destination / Buyer</dt><dd class="font-medium text-ink text-right">{{ $voucher->destinationUnit?->name ?? ($voucher->external_party_name ?: '—') }}</dd></div>
                @if ($voucher->external_party_contact)
                    <div class="flex justify-between gap-2"><dt class="text-muted">Party Contact</dt><dd class="font-medium text-ink text-right">{{ $voucher->external_party_contact }}</dd></div>
                @endif
                <div class="flex justify-between gap-2"><dt class="text-muted">Dispatch At</dt><dd class="font-medium text-ink tabular-nums text-right">{{ $voucher->dispatch_at?->timezone('Asia/Kuala_Lumpur')->format('d M Y, H:i') ?? '—' }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-muted">Received At</dt><dd class="font-medium text-ink tabular-nums text-right">{{ $voucher->received_at?->timezone('Asia/Kuala_Lumpur')->format('d M Y, H:i') ?? '—' }}</dd></div>
            </dl>
            @if ($voucher->remarks)
                <p class="pt-2 border-t border-hairline-soft text-xs text-body">{{ $voucher->remarks }}</p>
            @endif
            @if ($voucher->supporting_document_path)
                <p class="pt-2 border-t border-hairline-soft text-xs">
                    <a href="{{ asset('storage/' . $voucher->supporting_document_path) }}" target="_blank" class="font-semibold text-primary underline">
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
                        @foreach ($voucher->items as $item)
                            <tr>
                                <td class="px-5 py-3 font-semibold text-ink tabular-nums">
                                    <a href="{{ route('livestock.cattle.show', $item->cattle) }}" class="underline underline-offset-4 hover:text-primary">
                                        {{ $item->cattle->tag_number }}
                                    </a>
                                </td>
                                <td class="px-5 py-3 text-body">{{ ucfirst($item->cattle->category) }} &middot; {{ $item->cattle->breed }}</td>
                                <td class="px-5 py-3 tabular-nums text-ink">{{ $item->weight_at_transfer_kg ? number_format((float) $item->weight_at_transfer_kg, 2) . ' kg' : '—' }}</td>
                                <td class="px-5 py-3 text-xs text-muted">{{ $item->condition_notes ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
