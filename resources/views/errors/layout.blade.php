<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('code') | @yield('title', 'Error') | {{ config('app.name', 'iALEP') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @include('partials.theme-head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="storefront bg-canvas text-ink antialiased min-h-screen flex flex-col">
    <header class="border-b border-hairline glass">
        <div class="max-w-[1280px] mx-auto px-3 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-2 sm:gap-4">
            <a href="{{ url('/') }}" class="flex items-center gap-2 sm:gap-2.5 min-h-[44px] py-1 flex-shrink-0" aria-label="SKFPSB iALEP Home">
                <x-skfpsb-logo img-class="h-8 w-auto" alt="" />
                <span class="hidden sm:inline text-base font-semibold tracking-tight text-ink">SKFPSB <span class="text-primary dark:text-emerald-400">iALEP</span></span>
            </a>

            <nav class="flex items-center gap-3 sm:gap-6 text-xs sm:text-sm font-medium" aria-label="Storefront navigation">
                <a href="{{ Route::has('catalog.index') ? route('catalog.index') : url('/') }}"
                   class="min-h-[44px] inline-flex items-center text-muted hover:text-ink transition-colors whitespace-nowrap">
                    Catalog
                </a>
                <a href="{{ Route::has('live-cattle.request') ? route('live-cattle.request') : url('/live-cattle') }}"
                   class="min-h-[44px] inline-flex items-center text-muted hover:text-ink transition-colors whitespace-nowrap">
                    Live Cattle Request
                </a>
            </nav>

            @include('partials.theme-toggle')
        </div>
    </header>

    <main id="main-content" class="flex-1 flex items-center justify-center p-4 sm:p-6">
        <section class="bg-surface-card border border-hairline rounded-card p-8 sm:p-10 max-w-lg w-full text-center space-y-5 shadow-sm">
            <p class="inline-flex items-center px-3 py-1 rounded-full bg-surface-soft border border-hairline text-xs font-bold tracking-wider uppercase text-muted tabular-nums">
                Error @yield('code')
            </p>
            <h1 class="text-2xl font-bold tracking-tight text-ink">@yield('heading')</h1>
            <p class="text-sm text-body leading-relaxed">@yield('message')</p>

            @hasSection('actions')
                <div class="pt-2 flex flex-wrap items-center justify-center gap-3">
                    @yield('actions')
                </div>
            @else
                @php
                    $canOpenDashboard = false;
                    try {
                        $user = auth()->user();
                        $canOpenDashboard = $user && ($user->isAdmin() || $user->isStaff());
                    } catch (\Throwable $e) {
                        $canOpenDashboard = false;
                    }
                @endphp
                <div class="pt-2 flex flex-wrap items-center justify-center gap-3">
                    <a href="{{ url('/') }}" class="min-h-[44px] px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold inline-flex items-center transition-colors">
                        Back to Catalog
                    </a>
                    @if ($canOpenDashboard)
                        <a href="{{ route('dashboard') }}" class="min-h-[44px] px-5 rounded-lg border border-hairline hover:border-ink text-ink text-sm font-medium inline-flex items-center transition-colors">
                            Open Operations Dashboard
                        </a>
                    @endif
                </div>
            @endif
        </section>
    </main>

    <footer class="border-t border-hairline py-4 text-center text-xs text-muted">
        &copy; {{ date('Y') }} Sawit Kinabalu Farm Products Sdn. Bhd. (SKFPSB), Sabah, Malaysia.
    </footer>
</body>
</html>
