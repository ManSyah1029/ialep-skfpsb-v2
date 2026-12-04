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
        <div class="max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <a href="{{ url('/') }}" class="flex items-center gap-2.5 min-h-[44px] py-1" aria-label="SKFPSB iALEP Home">
                <span class="w-8 h-8 rounded-lg bg-primary text-on-primary flex items-center justify-center flex-shrink-0">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c-4.5 3-7 7-7 11a7 7 0 0 0 14 0c0-4-2.5-8-7-11Z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v8m0-4 3-2m-3 4-3-2"/>
                    </svg>
                </span>
                <span class="text-base font-semibold tracking-tight text-ink">SKFPSB <span class="text-primary dark:text-emerald-400">iALEP</span></span>
            </a>

            <button type="button"
                    id="error-theme-toggle"
                    onclick="(function(b){var d=document.documentElement.classList.toggle('dark');localStorage.setItem('theme',d?'dark':'light');b.setAttribute('aria-label',d?'Switch to light mode':'Switch to dark mode');document.getElementById('err-sun').classList.toggle('hidden',!d);document.getElementById('err-moon').classList.toggle('hidden',d);})(this)"
                    class="w-11 h-11 inline-flex items-center justify-center rounded-full hover:bg-surface-soft text-ink transition-colors"
                    aria-label="Switch theme">
                <svg id="err-sun" class="w-5 h-5 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <circle cx="12" cy="12" r="4"/>
                    <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"/>
                </svg>
                <svg id="err-moon" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79Z"/>
                </svg>
            </button>
        </div>
    </header>
    <script>
        (function () {
            var b = document.getElementById('error-theme-toggle');
            var d = document.documentElement.classList.contains('dark');
            if (b) b.setAttribute('aria-label', d ? 'Switch to light mode' : 'Switch to dark mode');
            var s = document.getElementById('err-sun');
            var m = document.getElementById('err-moon');
            if (s) s.classList.toggle('hidden', !d);
            if (m) m.classList.toggle('hidden', d);
        })();
    </script>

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
