<section class="max-w-4xl mx-auto px-4 sm:px-6 py-10 space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-ink">Delivery Address Book</h1>
            <p class="text-sm text-muted">Manage your saved shipping addresses across Sabah and Malaysia.</p>
        </div>
        <button type="button" wire:click="openCreateModal"
                class="h-10 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium">
            Add Address
        </button>
    </div>

    @if (session('status'))
        <div class="px-4 py-3 rounded-lg bg-surface-soft border border-hairline text-sm font-medium text-ink">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @forelse ($addresses as $address)
            <div class="bg-canvas border {{ $address->is_default ? 'border-ink' : 'border-hairline' }} rounded-[14px] p-5 space-y-2">
                <div class="flex items-center justify-between">
                    <p class="font-semibold text-ink">{{ $address->recipient_name }}</p>
                    @if ($address->is_default)
                        <span class="px-2 py-0.5 rounded-full bg-surface-soft border border-hairline text-[11px] font-semibold text-ink">Default</span>
                    @endif
                </div>
                <p class="text-xs text-muted">{{ $address->phone }}</p>
                <p class="text-sm text-body">
                    {{ $address->address_line_1 }}
                    @if ($address->address_line_2), {{ $address->address_line_2 }} @endif<br>
                    {{ $address->postal_code }} {{ $address->city }}, {{ $address->state }}
                </p>
                <div class="pt-2 flex items-center gap-3 text-xs font-medium">
                    <button type="button" wire:click="openEditModal({{ $address->id }})" class="text-ink underline">Edit</button>
                    @if (!$address->is_default)
                        <button type="button" wire:click="setDefault({{ $address->id }})" class="text-ink underline">Set Default</button>
                    @endif
                    <button type="button" wire:click="deleteAddress({{ $address->id }})" class="text-error underline">Delete</button>
                </div>
            </div>
        @empty
            <div class="col-span-full p-8 text-center bg-surface-soft border border-hairline rounded-[14px] text-sm text-muted">
                No delivery addresses saved yet.
            </div>
        @endforelse
    </div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[3px]" role="dialog" aria-modal="true" aria-labelledby="addr-modal-title">
            <div class="w-full max-w-lg bg-canvas border border-hairline rounded-[14px] p-6 shadow-xl space-y-4">
                <h2 id="addr-modal-title" class="text-lg font-semibold text-ink">{{ $editingId ? 'Edit Address' : 'Add Delivery Address' }}</h2>
                <form wire:submit="saveAddress" class="space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-ink mb-1">Recipient Name</label>
                            <input type="text" wire:model="recipient_name" class="w-full h-10 px-3 rounded-lg border border-hairline text-sm">
                            @error('recipient_name') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink mb-1">Phone</label>
                            <input type="text" wire:model="phone" class="w-full h-10 px-3 rounded-lg border border-hairline text-sm">
                            @error('phone') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink mb-1">Address Line 1</label>
                        <input type="text" wire:model="address_line_1" class="w-full h-10 px-3 rounded-lg border border-hairline text-sm">
                        @error('address_line_1') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink mb-1">Address Line 2 (Optional)</label>
                        <input type="text" wire:model="address_line_2" class="w-full h-10 px-3 rounded-lg border border-hairline text-sm">
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-ink mb-1">City</label>
                            <input type="text" wire:model="city" class="w-full h-10 px-3 rounded-lg border border-hairline text-sm">
                            @error('city') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink mb-1">State</label>
                            <input type="text" wire:model="state" class="w-full h-10 px-3 rounded-lg border border-hairline text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink mb-1">Postal Code</label>
                            <input type="text" wire:model="postal_code" class="w-full h-10 px-3 rounded-lg border border-hairline text-sm">
                            @error('postal_code') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <label class="inline-flex items-center gap-2 text-sm text-ink cursor-pointer">
                        <input type="checkbox" wire:model="is_default" class="rounded border-hairline text-primary">
                        <span>Set as default delivery address</span>
                    </label>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showModal', false)" class="h-10 px-4 rounded-lg border border-hairline text-sm">Cancel</button>
                        <button type="submit" class="h-10 px-5 rounded-lg bg-primary text-on-primary text-sm font-medium">Save Address</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</section>
