<div class="max-w-[1280px] mx-auto space-y-6">
    <div class="bg-canvas border border-hairline rounded-[14px] p-5 flex items-center justify-between">
        <div>
            <h2 class="text-lg font-semibold text-ink">Promotional Coupons</h2>
            <p class="text-sm text-muted">Create and manage percentage or fixed-amount discount codes.</p>
        </div>
        <button type="button" wire:click="openCreateModal"
                class="h-10 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium">
            + Create Coupon
        </button>
    </div>

    @if (session('status'))
        <div class="px-4 py-3 rounded-lg bg-canvas border border-hairline text-sm font-medium text-ink">
            {{ session('status') }}
        </div>
    @endif

    <div class="bg-canvas border border-hairline rounded-[14px] overflow-hidden">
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
                @foreach ($coupons as $c)
                    <tr>
                        <td class="px-5 py-3.5 font-bold text-ink tabular-nums">{{ $c->code }}</td>
                        <td class="px-5 py-3.5 tabular-nums">
                            {{ $c->discount_type === 'percentage' ? number_format((float) $c->discount_value, 0) . '%' : 'RM ' . number_format((float) $c->discount_value, 2) }}
                        </td>
                        <td class="px-5 py-3.5 tabular-nums">RM {{ number_format((float) $c->min_order_amount, 2) }}</td>
                        <td class="px-5 py-3.5 tabular-nums">{{ $c->used_count }} / {{ $c->max_uses ?? '∞' }}</td>
                        <td class="px-5 py-3.5 tabular-nums text-xs text-muted">{{ $c->expires_at?->format('d M Y') ?? 'Never' }}</td>
                        <td class="px-5 py-3.5">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold border border-hairline {{ $c->is_active ? 'bg-surface-soft text-ink' : 'text-error' }}">
                                {{ $c->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-right space-x-2">
                            <button type="button" wire:click="openEditModal({{ $c->id }})" class="px-3 py-1 rounded border border-hairline text-xs">Edit</button>
                            <button type="button" wire:click="toggleStatus({{ $c->id }})" class="px-3 py-1 rounded border border-hairline text-xs">
                                {{ $c->is_active ? 'Disable' : 'Enable' }}
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[3px]" role="dialog" aria-modal="true">
            <div class="w-full max-w-md bg-canvas border border-hairline rounded-[14px] p-6 shadow-xl space-y-4">
                <h3 class="text-lg font-semibold text-ink">{{ $editingId ? 'Edit Coupon' : 'Create Coupon' }}</h3>
                <form wire:submit="saveCoupon" class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-ink mb-1">Coupon Code</label>
                        <input type="text" wire:model="code" class="w-full h-10 px-3 rounded-lg border border-hairline text-sm uppercase">
                        @error('code') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-ink mb-1">Type</label>
                            <select wire:model="discount_type" class="w-full h-10 px-3 rounded-lg border border-hairline text-sm">
                                <option value="percentage">Percentage (%)</option>
                                <option value="fixed">Fixed (RM)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink mb-1">Value</label>
                            <input type="number" step="0.01" wire:model="discount_value" class="w-full h-10 px-3 rounded-lg border border-hairline text-sm tabular-nums">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-ink mb-1">Min Order (RM)</label>
                            <input type="number" step="0.01" wire:model="min_order_amount" class="w-full h-10 px-3 rounded-lg border border-hairline text-sm tabular-nums">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink mb-1">Max Uses</label>
                            <input type="number" wire:model="max_uses" class="w-full h-10 px-3 rounded-lg border border-hairline text-sm tabular-nums">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink mb-1">Expires At</label>
                        <input type="datetime-local" wire:model="expires_at" class="w-full h-10 px-3 rounded-lg border border-hairline text-sm">
                    </div>
                    <label class="inline-flex items-center gap-2 text-sm text-ink cursor-pointer">
                        <input type="checkbox" wire:model="is_active" class="rounded border-hairline text-primary">
                        <span>Coupon is active</span>
                    </label>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showModal', false)" class="h-10 px-4 rounded-lg border border-hairline text-sm">Cancel</button>
                        <button type="submit" class="h-10 px-5 rounded-lg bg-primary text-on-primary text-sm font-medium">Save Coupon</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
