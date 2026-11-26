<div class="max-w-[1280px] mx-auto space-y-6">
    <div class="bg-canvas border border-hairline rounded-[14px] p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-lg font-semibold text-ink">Promotional Coupons</h2>
            <p class="text-sm text-muted">Create and manage percentage or fixed-amount discount codes.</p>
        </div>
        <button type="button" wire:click="openCreateModal"
                class="h-10 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium transition-colors">
            + Create Coupon
        </button>
    </div>

    @if (session('status'))
        <div role="status" aria-live="polite" class="px-4 py-3 rounded-lg bg-canvas border border-hairline text-sm font-medium text-ink">
            {{ session('status') }}
        </div>
    @endif

    <div class="bg-canvas border border-hairline rounded-[14px] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-hairline bg-surface-soft text-xs font-semibold text-muted uppercase tracking-wider">
                        <th class="px-5 py-3.5">Code</th>
                        <th class="px-5 py-3.5">Discount</th>
                        <th class="px-5 py-3.5">Min Order</th>
                        <th class="px-5 py-3.5">Uses</th>
                        <th class="px-5 py-3.5">Expires</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-hairline-soft text-sm">
                    @forelse ($coupons as $c)
                        <tr class="hover:bg-surface-soft/50">
                            <td class="px-5 py-3.5 font-bold text-ink tabular-nums whitespace-nowrap">{{ $c->code }}</td>
                            <td class="px-5 py-3.5 text-ink tabular-nums whitespace-nowrap">
                                {{ $c->discount_type === 'percentage' ? number_format((float) $c->discount_value, 0) . '%' : 'RM ' . number_format((float) $c->discount_value, 2) }}
                            </td>
                            <td class="px-5 py-3.5 text-ink tabular-nums whitespace-nowrap">RM {{ number_format((float) $c->min_order_amount, 2) }}</td>
                            <td class="px-5 py-3.5 text-ink tabular-nums whitespace-nowrap">{{ $c->used_count }} / {{ $c->max_uses ?? '∞' }}</td>
                            <td class="px-5 py-3.5 tabular-nums text-xs text-muted whitespace-nowrap">{{ $c->expires_at?->format('d M Y') ?? 'Never' }}</td>
                            <td class="px-5 py-3.5">
                                <x-status-badge :tone="$c->is_active ? 'emerald' : 'crimson'">
                                    {{ $c->is_active ? 'Active' : 'Inactive' }}
                                </x-status-badge>
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-2 whitespace-nowrap">
                                <button type="button" wire:click="openEditModal({{ $c->id }})"
                                        class="px-3 py-1.5 rounded-lg border border-hairline hover:border-ink text-xs font-medium text-ink transition-colors">
                                    Edit
                                </button>
                                <button type="button"
                                        wire:click="toggleStatus({{ $c->id }})"
                                        wire:confirm="{{ $c->is_active ? 'Disable coupon ' . $c->code . '?' : 'Enable coupon ' . $c->code . '?' }}"
                                        class="px-3 py-1.5 rounded-lg border border-hairline hover:bg-surface-soft text-xs font-medium {{ $c->is_active ? 'text-error' : 'text-ink' }} transition-colors">
                                    {{ $c->is_active ? 'Disable' : 'Enable' }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-sm text-muted">
                                No promotional coupons created yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($coupons->hasPages())
            <div class="px-5 py-3.5 border-t border-hairline-soft">
                {{ $coupons->links() }}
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
             aria-labelledby="coupon-modal-title">
            <div class="w-full max-w-md max-h-[90vh] overflow-y-auto my-auto bg-canvas border border-hairline rounded-[14px] p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between">
                    <h3 id="coupon-modal-title" class="text-lg font-semibold text-ink">{{ $editingId ? 'Edit Coupon' : 'Create Coupon' }}</h3>
                    <button type="button" wire:click="$set('showModal', false)" class="p-1.5 rounded-lg text-muted hover:text-ink hover:bg-surface-soft" aria-label="Close modal">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <form wire:submit="saveCoupon" class="space-y-3">
                    <div>
                        <label for="coupon-code" class="block text-xs font-semibold text-ink mb-1">Coupon Code</label>
                        <input id="coupon-code" type="text" wire:model="code"
                               class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm uppercase focus:border-ink focus:outline-none">
                        @error('code') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="coupon-type" class="block text-xs font-semibold text-ink mb-1">Type</label>
                            <select id="coupon-type" wire:model="discount_type"
                                    class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm focus:border-ink focus:outline-none">
                                <option value="percentage">Percentage (%)</option>
                                <option value="fixed">Fixed (RM)</option>
                            </select>
                            @error('discount_type') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="coupon-value" class="block text-xs font-semibold text-ink mb-1">Value</label>
                            <input id="coupon-value" type="number" step="0.01" wire:model="discount_value"
                                   class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm tabular-nums focus:border-ink focus:outline-none">
                            @error('discount_value') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="coupon-min-order" class="block text-xs font-semibold text-ink mb-1">Min Order (RM)</label>
                            <input id="coupon-min-order" type="number" step="0.01" wire:model="min_order_amount"
                                   class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm tabular-nums focus:border-ink focus:outline-none">
                            @error('min_order_amount') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="coupon-max-uses" class="block text-xs font-semibold text-ink mb-1">Max Uses</label>
                            <input id="coupon-max-uses" type="number" wire:model="max_uses"
                                   class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm tabular-nums focus:border-ink focus:outline-none">
                            @error('max_uses') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label for="coupon-expires" class="block text-xs font-semibold text-ink mb-1">Expires At</label>
                        <input id="coupon-expires" type="datetime-local" wire:model="expires_at"
                               class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm focus:border-ink focus:outline-none">
                        @error('expires_at') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                    </div>
                    <label for="coupon-active" class="inline-flex items-center gap-2 text-sm text-ink cursor-pointer">
                        <input id="coupon-active" type="checkbox" wire:model="is_active" class="rounded border-hairline text-primary">
                        <span>Coupon is active</span>
                    </label>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showModal', false)" class="h-10 px-4 rounded-lg border border-hairline text-sm font-medium text-ink hover:bg-surface-soft">Cancel</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveCoupon" class="h-10 px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium transition-colors disabled:opacity-60">
                            <span wire:loading.remove wire:target="saveCoupon">Save Coupon</span>
                            <span wire:loading wire:target="saveCoupon">Saving...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
