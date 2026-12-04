@component('layouts.storefront', ['title' => 'Reset Password'])
    <section class="max-w-md mx-auto px-4 py-12 sm:py-16">
        <div class="bg-surface-card border border-border-strong/70 dark:border-hairline rounded-card p-6 sm:p-8 shadow-[rgba(0,0,0,0.02)_0_0_0_1px,rgba(0,0,0,0.04)_0_2px_6px_0,rgba(0,0,0,0.1)_0_4px_8px_0]">
            <div class="mb-4 flex items-center gap-2.5">
                <x-skfpsb-logo img-class="h-8 w-auto" alt="SKFPSB Sawit Kinabalu" />
                <span class="text-xs font-semibold uppercase tracking-wider text-muted">SKFPSB iALEP</span>
            </div>
            <h1 class="text-2xl font-bold text-ink">Reset your password</h1>
            <p class="mt-1 text-sm text-muted">Enter your account email. We will send you a link to choose a new password.</p>

            @if (session('status'))
                <div role="status" class="mt-4 px-3.5 py-2.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-sm font-medium text-emerald-900 dark:text-emerald-200">
                    {{ session('status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-medium text-ink mb-1.5">Email address</label>
                    <input id="email"
                           type="email"
                           name="email"
                           value="{{ old('email') }}"
                           required
                           autofocus
                           autocomplete="email"
                           @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                           class="w-full h-12 px-3.5 rounded-lg border border-border-strong bg-canvas text-ink text-sm focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                    @error('email')
                        <p id="email-error" role="alert" class="mt-1.5 text-xs font-medium text-error">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit"
                        class="w-full h-12 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold transition-colors">
                    Email me a reset link
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-muted">
                Remembered it?
                <a href="{{ route('login') }}" class="font-semibold text-ink underline underline-offset-4 hover:text-primary dark:hover:text-emerald-400">
                    Log in
                </a>
            </p>
            <x-support-contact class="mt-3 text-center text-sm text-muted" lead="No access to that email?" />
        </div>
    </section>
@endcomponent
