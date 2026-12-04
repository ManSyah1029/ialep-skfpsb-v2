@component('layouts.storefront', ['title' => 'Choose a New Password'])
    <section class="max-w-md mx-auto px-4 py-12 sm:py-16">
        <div class="bg-surface-card border border-border-strong/70 dark:border-hairline rounded-card p-6 sm:p-8 shadow-[rgba(0,0,0,0.02)_0_0_0_1px,rgba(0,0,0,0.04)_0_2px_6px_0,rgba(0,0,0,0.1)_0_4px_8px_0]">
            <div class="mb-4 flex items-center gap-2.5">
                <x-skfpsb-logo img-class="h-8 w-auto" alt="SKFPSB Sawit Kinabalu" />
                <span class="text-xs font-semibold uppercase tracking-wider text-muted">SKFPSB iALEP</span>
            </div>
            <h1 class="text-2xl font-bold text-ink">Choose a new password</h1>
            <p class="mt-1 text-sm text-muted">You will be logged out on your other devices.</p>

            <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div>
                    <label for="email" class="block text-sm font-medium text-ink mb-1.5">Email address</label>
                    <input id="email"
                           type="email"
                           name="email"
                           value="{{ old('email', $email) }}"
                           required
                           autocomplete="username"
                           @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                           class="w-full h-12 px-3.5 rounded-lg border border-border-strong bg-canvas text-ink text-sm focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                    @error('email')
                        <p id="email-error" role="alert" class="mt-1.5 text-xs font-medium text-error">
                            {{ $message }}
                            <a href="{{ route('password.request') }}" class="underline underline-offset-4">Get a new link</a>
                        </p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-ink mb-1.5">New password</label>
                    <input id="password"
                           type="password"
                           name="password"
                           required
                           autofocus
                           minlength="8"
                           autocomplete="new-password"
                           aria-describedby="password-hint @error('password') password-error @enderror"
                           @error('password') aria-invalid="true" @enderror
                           class="w-full h-12 px-3.5 rounded-lg border border-border-strong bg-canvas text-ink text-sm focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                    <p id="password-hint" class="mt-1.5 text-xs text-muted">At least 8 characters.</p>
                    @error('password')
                        <p id="password-error" role="alert" class="mt-1 text-xs font-medium text-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-ink mb-1.5">Confirm new password</label>
                    <input id="password_confirmation"
                           type="password"
                           name="password_confirmation"
                           required
                           autocomplete="new-password"
                           class="w-full h-12 px-3.5 rounded-lg border border-border-strong bg-canvas text-ink text-sm focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                </div>

                <button type="submit"
                        class="w-full h-12 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold transition-colors">
                    Save new password
                </button>
            </form>
        </div>
    </section>
@endcomponent
