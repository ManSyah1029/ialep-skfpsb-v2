@component('layouts.storefront', ['title' => 'Register'])
    <section class="max-w-md mx-auto px-4 py-12 sm:py-16">
        <div class="bg-surface-card border border-border-strong/70 dark:border-hairline rounded-card p-6 sm:p-8 shadow-[rgba(0,0,0,0.02)_0_0_0_1px,rgba(0,0,0,0.04)_0_2px_6px_0,rgba(0,0,0,0.1)_0_4px_8px_0]">
            <div class="mb-4 flex items-center gap-2.5">
                <x-skfpsb-logo img-class="h-8 w-auto" alt="SKFPSB Sawit Kinabalu" />
                <span class="text-xs font-semibold uppercase tracking-wider text-muted">SKFPSB iALEP</span>
            </div>
            <h1 class="text-2xl font-bold text-ink">Create your account</h1>
            <p class="mt-1 text-sm text-muted">Order SKFPSB products, track deliveries, and request cattle quotes.</p>

            @if (!empty($authContext))
                <div role="status" class="mt-4 px-3.5 py-2.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-xs font-medium text-emerald-900 dark:text-emerald-200">
                    {{ $authContext }}
                </div>
            @endif

            <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="name" class="block text-sm font-medium text-ink mb-1.5">Full name</label>
                    <input id="name"
                           type="text"
                           name="name"
                           value="{{ old('name') }}"
                           required
                           autofocus
                           autocomplete="name"
                           class="w-full h-12 px-3.5 rounded-lg border border-border-strong dark:border-hairline bg-canvas text-ink text-sm focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                    @error('name')
                        <p role="alert" class="mt-1.5 text-xs font-medium text-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-ink mb-1.5">Email address</label>
                    <input id="email"
                           type="email"
                           name="email"
                           value="{{ old('email') }}"
                           required
                           autocomplete="email"
                           class="w-full h-12 px-3.5 rounded-lg border border-border-strong dark:border-hairline bg-canvas text-ink text-sm focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                    @error('email')
                        <p role="alert" class="mt-1.5 text-xs font-medium text-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="phone" class="block text-sm font-medium text-ink mb-1.5">Phone number <span class="text-muted font-normal">(optional)</span></label>
                    <input id="phone"
                           type="tel"
                           name="phone"
                           value="{{ old('phone') }}"
                           autocomplete="tel"
                           placeholder="+60 12-345 6789"
                           class="w-full h-12 px-3.5 rounded-lg border border-border-strong dark:border-hairline bg-canvas text-ink text-sm focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                    @error('phone')
                        <p role="alert" class="mt-1.5 text-xs font-medium text-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-ink mb-1.5">Password</label>
                    <input id="password"
                           type="password"
                           name="password"
                           required
                           minlength="8"
                           autocomplete="new-password"
                           aria-describedby="password-hint"
                           class="w-full h-12 px-3.5 rounded-lg border border-border-strong dark:border-hairline bg-canvas text-ink text-sm focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                    <p id="password-hint" class="mt-1.5 text-xs text-muted">At least 8 characters.</p>
                    @error('password')
                        <p role="alert" class="mt-1.5 text-xs font-medium text-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-ink mb-1.5">Confirm password</label>
                    <input id="password_confirmation"
                           type="password"
                           name="password_confirmation"
                           required
                           autocomplete="new-password"
                           class="w-full h-12 px-3.5 rounded-lg border border-border-strong dark:border-hairline bg-canvas text-ink text-sm focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                </div>

                <button type="submit"
                        class="w-full h-12 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold transition-colors">
                    Register Account
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-muted">
                Already have an account?
                <a href="{{ route('login') }}" class="font-semibold text-ink underline underline-offset-4 hover:text-primary dark:hover:text-emerald-400">
                    Log in
                </a>
            </p>
        </div>
    </section>
@endcomponent
