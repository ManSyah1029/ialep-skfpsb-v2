<div class="max-w-[1360px] mx-auto space-y-6">
    <div class="bg-canvas border border-hairline rounded-[14px] p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-lg font-semibold text-ink">Live Cattle Purchase Requests</h2>
            <p class="text-sm text-muted">Review customer inquiries, issue quotations, and approve or reject requests.</p>
        </div>

        <select wire:model.live="statusFilter" aria-label="Filter live cattle requests by status" class="min-h-[44px] sm:h-10 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink">
            <option value="">All Statuses</option>
            <option value="pending">Pending</option>
            <option value="quoted">Quoted</option>
            <option value="approved">Approved</option>
            <option value="rejected">Rejected</option>
            <option value="completed">Completed</option>
        </select>
    </div>

    @if (session('status'))
        <div role="status" aria-live="polite" class="px-4 py-3 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-sm font-medium text-emerald-900 dark:text-emerald-200">
            {{ session('status') }}
        </div>
    @endif

    <div wire:loading.class="opacity-60 pointer-events-none"
         wire:target="statusFilter,gotoPage,previousPage,nextPage"
         class="bg-canvas border border-hairline rounded-[14px] overflow-hidden transition-opacity duration-150">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-hairline bg-surface-soft text-xs font-semibold text-muted uppercase tracking-wider">
                        <th class="px-5 py-3.5">Request No</th>
                        <th class="px-5 py-3.5">Customer</th>
                        <th class="px-5 py-3.5">Requested Cattle</th>
                        <th class="px-5 py-3.5">Quoted Price</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-hairline-soft text-sm">
                    @forelse ($requests as $req)
                        <tr>
                            <td class="px-5 py-3.5 font-semibold text-ink tabular-nums whitespace-nowrap">
                                {{ $req->request_no }}
                                <p class="text-xs font-normal text-muted">{{ $req->preferred_delivery_date?->format('d M Y') ?? 'Flexible date' }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-ink">{{ $req->user->name }}</p>
                                <p class="text-xs text-muted">{{ $req->user->email }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-body">
                                {{ $req->quantity }}x {{ ucfirst($req->requested_category) }}
                                @if ($req->cattle) (<span class="tabular-nums whitespace-nowrap">{{ $req->cattle->tag_number }}</span>) @endif
                                @if ($req->customer_notes)
                                    <p class="text-xs text-muted">{{ $req->customer_notes }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 tabular-nums whitespace-nowrap font-semibold text-ink">
                                {{ $req->quoted_price ? 'RM ' . number_format((float) $req->quoted_price, 2) : '-' }}
                            </td>
                            <td class="px-5 py-3.5">
                                <x-status-badge :tone="match($req->status) { 'approved', 'completed' => 'emerald', 'rejected' => 'crimson', default => 'amber' }" class="py-1">
                                    {{ ucfirst($req->status) }}
                                </x-status-badge>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                    @if ($req->voucher)
                                        <a href="{{ route('logistics.vouchers.show', $req->voucher) }}"
                                           class="min-h-[44px] sm:min-h-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800/60 text-xs font-semibold text-emerald-800 dark:text-emerald-300 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 transition-colors tabular-nums whitespace-nowrap">
                                            <span>{{ $req->voucher->voucher_no }}</span>
                                            <span class="text-xs font-medium opacity-80">({{ ucfirst($req->voucher->workflow_status) }})</span>
                                        </a>
                                    @elseif ($req->status === 'approved')
                                        <a href="{{ route('logistics.vouchers', ['from_request' => $req->id]) }}"
                                           class="min-h-[44px] sm:min-h-0 inline-flex items-center px-3 py-1.5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-xs font-semibold transition-colors whitespace-nowrap">
                                            Convert to SIV
                                        </a>
                                    @endif

                                    <button type="button" wire:click="openReviewModal({{ $req->id }})"
                                            class="min-h-[44px] sm:min-h-0 px-3 py-1.5 rounded-lg border border-hairline hover:border-ink text-xs font-medium text-ink hover:bg-surface-soft transition-colors">
                                        Review / Quote
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-muted">No live cattle requests found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($requests->hasPages())
            <div class="px-5 py-3.5 border-t border-hairline-soft">{{ $requests->links() }}</div>
        @endif
    </div>

    @if ($showModal)
        <div x-data
             x-trap.noscroll="true"
             @keydown.escape.window="$wire.set('showModal', false)"
             class="fixed inset-0 z-50 flex items-start sm:items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[3px] overflow-y-auto"
             role="dialog"
             aria-modal="true"
             aria-labelledby="lcr-review-modal-title">
            <div class="w-full max-w-md max-h-[90vh] overflow-y-auto my-auto bg-canvas border border-hairline rounded-[14px] p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between">
                    <h3 id="lcr-review-modal-title" class="text-lg font-semibold text-ink">Review Request {{ $requestNo }}</h3>
                    <button type="button" wire:click="$set('showModal', false)" class="p-1.5 rounded-lg text-muted hover:text-ink hover:bg-surface-soft" aria-label="Close modal">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
                <form wire:submit="saveReview" class="space-y-4">
                    <div>
                        <label for="lcr-quoted-price" class="block text-xs font-semibold text-ink mb-1">Quoted Price (RM)</label>
                        <input id="lcr-quoted-price" type="number" step="0.01" wire:model="quoted_price" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm tabular-nums focus:border-ink focus:outline-none">
                        @error('quoted_price') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="lcr-review-status" class="block text-xs font-semibold text-ink mb-1">Status</label>
                        <select id="lcr-review-status" wire:model="status" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm focus:border-ink focus:outline-none">
                            <option value="pending">Pending</option>
                            <option value="quoted">Quoted</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                            <option value="completed">Completed</option>
                        </select>
                    </div>
                    <div>
                        <label for="lcr-admin-notes" class="block text-xs font-semibold text-ink mb-1">Admin / Staff Notes</label>
                        <textarea id="lcr-admin-notes" rows="3" wire:model="admin_notes" class="w-full px-3 py-2 rounded-lg border border-hairline bg-canvas text-ink text-sm focus:border-ink focus:outline-none"></textarea>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="$set('showModal', false)" class="h-10 px-4 rounded-lg border border-hairline text-sm font-medium text-ink hover:bg-surface-soft">Cancel</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveReview" class="h-10 px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium disabled:opacity-60">
                            <span wire:loading.remove wire:target="saveReview">Save Review</span>
                            <span wire:loading wire:target="saveReview">Saving...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
