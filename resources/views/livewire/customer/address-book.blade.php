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
                    <button type="button"
                            wire:click="deleteAddress({{ $address->id }})"
                            wire:confirm="Delete this delivery address?"
                            class="text-error underline">Delete</button>
                </div>
            </div>
        @empty
            <div class="col-span-full p-8 text-center bg-surface-soft border border-hairline rounded-[14px] text-sm text-muted">
                No delivery addresses saved yet.
            </div>
        @endforelse
    </div>

    @if ($showModal)
        <div x-data
             x-trap.noscroll="true"
             @keydown.escape.window="$wire.set('showModal', false)"
             class="fixed inset-0 z-50 flex items-start sm:items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[3px] overflow-y-auto"
             role="dialog"
             aria-modal="true"
             aria-labelledby="addr-modal-title">
            <div class="w-full max-w-lg max-h-[90vh] overflow-y-auto my-auto bg-canvas border border-hairline rounded-[14px] p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between">
                    <h2 id="addr-modal-title" class="text-lg font-semibold text-ink">{{ $editingId ? 'Edit Address' : 'Add Delivery Address' }}</h2>
                    <button type="button" wire:click="$set('showModal', false)" class="p-1.5 rounded-lg text-muted hover:text-ink hover:bg-surface-soft" aria-label="Close modal">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
                <form wire:submit="saveAddress" class="space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="book-name" class="block text-xs font-semibold text-ink mb-1">Recipient Name</label>
                            <input id="book-name" type="text" autocomplete="name" wire:model="recipient_name" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm focus:border-ink focus:outline-none">
                            @error('recipient_name') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="book-phone" class="block text-xs font-semibold text-ink mb-1">Phone</label>
                            <input id="book-phone" type="text" autocomplete="tel" wire:model="phone" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm focus:border-ink focus:outline-none">
                            @error('phone') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label for="book-line1" class="block text-xs font-semibold text-ink mb-1">Address Line 1</label>
                        <input id="book-line1" type="text" autocomplete="address-line1" wire:model="address_line_1" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm focus:border-ink focus:outline-none">
                        @error('address_line_1') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="book-line2" class="block text-xs font-semibold text-ink mb-1">Address Line 2 (Optional)</label>
                        <input id="book-line2" type="text" autocomplete="address-line2" wire:model="address_line_2" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm focus:border-ink focus:outline-none">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label for="book-city" class="block text-xs font-semibold text-ink mb-1">City</label>
                            <input id="book-city" type="text" autocomplete="address-level2" wire:model="city" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm focus:border-ink focus:outline-none">
                            @error('city') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="book-state" class="block text-xs font-semibold text-ink mb-1">State</label>
                            <input id="book-state" type="text" autocomplete="address-level1" wire:model="state" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm focus:border-ink focus:outline-none">
                        </div>
                        <div>
                            <label for="book-postcode" class="block text-xs font-semibold text-ink mb-1">Postal Code</label>
                            <input id="book-postcode" type="text" autocomplete="postal-code" wire:model="postal_code" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm tabular-nums focus:border-ink focus:outline-none">
                            @error('postal_code') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <label for="book-default" class="inline-flex items-center gap-2 text-sm text-ink cursor-pointer">
                        <input id="book-default" type="checkbox" wire:model="is_default" class="rounded border-hairline text-primary">
                        <span>Set as default delivery address</span>
                    </label>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showModal', false)" class="h-10 px-4 rounded-lg border border-hairline text-sm font-medium text-ink hover:bg-surface-soft">Cancel</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveAddress" class="h-10 px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium disabled:opacity-60">
                            <span wire:loading.remove wire:target="saveAddress">Save Address</span>
                            <span wire:loading wire:target="saveAddress">Saving...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</section>
