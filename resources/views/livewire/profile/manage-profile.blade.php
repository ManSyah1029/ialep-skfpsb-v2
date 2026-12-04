@php
    $isCustomer = auth()->user()?->isCustomer();
@endphp
<div class="{{ $isCustomer ? 'max-w-[1140px] mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12 space-y-6' : 'max-w-3xl mx-auto px-4 sm:px-6 py-8 space-y-6' }}">
    @if ($isCustomer)
        <h1 class="text-[28px] font-bold tracking-tight text-ink">My Profile</h1>
        <x-account-tabs />
    @endif

    <!-- Profile Details Card -->
    <section class="{{ $isCustomer ? 'bg-surface-card' : 'bg-canvas' }} border border-hairline rounded-card p-6">
        <h2 class="text-lg font-semibold text-ink">Account Details</h2>
        <p class="mt-1 text-sm text-muted">Update your name, email address, and contact phone number.</p>

        @if (session('profile_status'))
            <div class="mt-4 px-4 py-3 rounded-lg bg-surface-soft border border-hairline text-sm font-medium text-ink">
                {{ session('profile_status') }}
            </div>
        @endif

        <form wire:submit="updateProfile" class="mt-6 space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="profile-name" class="block text-sm font-medium text-ink mb-1.5">Full name</label>
                    <input id="profile-name" type="text" wire:model="name"
                           class="w-full h-11 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                    @error('name') <p class="mt-1 text-xs font-medium text-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="profile-phone" class="block text-sm font-medium text-ink mb-1.5">Phone number</label>
                    <input id="profile-phone" type="tel" wire:model="phone" placeholder="+60 12-345 6789"
                           class="w-full h-11 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                    @error('phone') <p class="mt-1 text-xs font-medium text-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="profile-email" class="block text-sm font-medium text-ink mb-1.5">Email address</label>
                <input id="profile-email" type="email" wire:model="email"
                       class="w-full h-11 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                @error('email') <p class="mt-1 text-xs font-medium text-error">{{ $message }}</p> @enderror
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                <div class="text-xs text-muted">
                    Role: <span class="font-semibold text-ink uppercase">{{ auth()->user()->role }}</span>
                    @if (auth()->user()->operatingUnit)
                        &middot; Unit: <span class="font-semibold text-ink">{{ auth()->user()->operatingUnit->name }}</span>
                    @endif
                </div>
                <button type="submit" wire:loading.attr="disabled" wire:target="updateProfile"
                        class="min-h-[44px] sm:h-10 px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium transition-colors disabled:opacity-60">
                    <span wire:loading.remove wire:target="updateProfile">Save Changes</span>
                    <span wire:loading wire:target="updateProfile">Saving...</span>
                </button>
            </div>
        </form>
    </section>

    <!-- Change Password Card -->
    <section class="{{ $isCustomer ? 'bg-surface-card' : 'bg-canvas' }} border border-hairline rounded-card p-6">
        <h2 class="text-lg font-semibold text-ink">Change Password</h2>
        <p class="mt-1 text-sm text-muted">Use a strong password to keep your iALEP account secure.</p>

        @if (session('password_status'))
            <div class="mt-4 px-4 py-3 rounded-lg bg-surface-soft border border-hairline text-sm font-medium text-ink">
                {{ session('password_status') }}
            </div>
        @endif

        <form wire:submit="updatePassword" class="mt-6 space-y-4">
            <div>
                <label for="current-password" class="block text-sm font-medium text-ink mb-1.5">Current password</label>
                <input id="current-password" type="password" wire:model="current_password"
                       class="w-full h-11 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                @error('current_password') <p class="mt-1 text-xs font-medium text-error">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="new-password" class="block text-sm font-medium text-ink mb-1.5">New password</label>
                    <input id="new-password" type="password" wire:model="password"
                           class="w-full h-11 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                    @error('password') <p class="mt-1 text-xs font-medium text-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="confirm-password" class="block text-sm font-medium text-ink mb-1.5">Confirm new password</label>
                    <input id="confirm-password" type="password" wire:model="password_confirmation"
                           class="w-full h-11 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" wire:loading.attr="disabled" wire:target="updatePassword"
                        class="min-h-[44px] sm:h-10 px-5 rounded-lg bg-ink hover:bg-body text-on-dark text-sm font-medium transition-colors disabled:opacity-60">
                    <span wire:loading.remove wire:target="updatePassword">Update Password</span>
                    <span wire:loading wire:target="updatePassword">Updating...</span>
                </button>
            </div>
        </form>
    </section>
</div>
