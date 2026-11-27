@component('layouts.storefront', ['title' => 'Log in'])
    <section class="max-w-md mx-auto px-4 py-12 sm:py-16">
        <div class="bg-surface-card border border-border-strong/70 dark:border-hairline rounded-[14px] p-6 sm:p-8 shadow-[rgba(0,0,0,0.02)_0_0_0_1px,rgba(0,0,0,0.04)_0_2px_6px_0,rgba(0,0,0,0.1)_0_4px_8px_0]">
            <h1 class="text-2xl font-bold text-ink">Log in to iALEP</h1>
            <p class="mt-1 text-sm text-muted">Access your SKFPSB storefront orders or internal operations portal.</p>

            @if (!empty($authContext))
                <div role="status" class="mt-4 px-3.5 py-2.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-xs font-medium text-emerald-900 dark:text-emerald-200">
                    {{ $authContext }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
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
                           class="w-full h-12 px-3.5 rounded-lg border border-border-strong dark:border-hairline bg-canvas text-ink text-sm focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                    @error('email')
                        <p role="alert" class="mt-1.5 text-xs font-medium text-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-ink mb-1.5">Password</label>
                    <input id="password"
                           type="password"
                           name="password"
                           required
                           autocomplete="current-password"
                           class="w-full h-12 px-3.5 rounded-lg border border-border-strong dark:border-hairline bg-canvas text-ink text-sm focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                    @error('password')
                        <p role="alert" class="mt-1.5 text-xs font-medium text-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between pt-1">
                    <label class="inline-flex items-center gap-2 text-sm text-body cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-hairline text-primary focus:ring-ink">
                        <span>Remember me</span>
                    </label>
                </div>

                <button type="submit"
                        class="w-full h-12 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold transition-colors">
                    Log in
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-muted">
                New commercial customer?
                <a href="{{ route('register') }}" class="font-semibold text-ink underline underline-offset-4 hover:text-primary dark:hover:text-emerald-400">
                    Create an account
                </a>
            </p>
        </div>
    </section>
@endcomponent
