<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Storefront' }} | {{ config('app.name', 'iALEP') }} | SKFPSB</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @include('partials.theme-head')
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/storefront.js'])
    @livewireStyles
</head>
<body class="storefront bg-canvas text-ink antialiased min-h-screen flex flex-col">
    <a href="#main-content"
       class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:px-4 focus:py-2 focus:rounded-lg focus:bg-primary focus:text-on-primary focus:text-sm focus:font-semibold">
        Skip to main content
    </a>

    <!-- Top Navigation -->
    <header x-data="{ mobileMenuOpen: false }" class="border-b border-hairline sticky top-0 z-50 glass dark:shadow-[inset_0_-1px_0_0_rgba(255,255,255,0.06)]">
        <div class="max-w-[1280px] mx-auto px-3 sm:px-6 lg:px-8 h-16 sm:h-20 flex items-center justify-between gap-2 sm:gap-4">
            <!-- Brand Wordmark -->
            <a href="{{ route('home') }}" class="flex items-center gap-2 sm:gap-2.5 min-w-0 min-h-[44px] py-1" aria-label="SKFPSB iALEP Home">
                <x-skfpsb-logo img-class="h-8 sm:h-9 w-auto" alt="" />
                <div class="leading-tight min-w-0">
                    <span class="text-[15px] sm:text-[18px] font-semibold tracking-tight text-ink block truncate">SKFPSB <span class="text-primary dark:text-emerald-400">iALEP</span></span>
                    <span class="text-[11px] text-muted hidden sm:block">Sawit Kinabalu Farm Products</span>
                </div>
            </a>

            <!-- Desktop Navigation -->
            <nav class="hidden lg:flex items-center gap-8" aria-label="Main navigation">
                <a href="{{ route('catalog.index') }}"
                   @if (request()->routeIs('home', 'catalog.*')) aria-current="page" @endif
                   class="text-[15px] pb-1 transition-colors {{ request()->routeIs('home', 'catalog.*') ? 'font-semibold text-ink border-b-2 border-ink' : 'font-medium text-muted hover:text-ink' }}">
                    Catalog
                </a>
                <a href="{{ route('live-cattle.request') }}"
                   @if (request()->routeIs('live-cattle.*')) aria-current="page" @endif
                   class="text-[15px] pb-1 transition-colors flex items-center gap-1.5 {{ request()->routeIs('live-cattle.*') ? 'font-semibold text-ink border-b-2 border-ink' : 'font-medium text-muted hover:text-ink' }}">
                    Live Cattle Request
                    <span class="px-1.5 py-0.5 rounded-full bg-surface-strong text-[11px] font-bold tracking-wider uppercase text-ink">Quote</span>
                </a>
                @auth
                    @if (auth()->user()->isAdmin() || auth()->user()->isStaff())
                        <a href="{{ route('dashboard') }}"
                           class="text-[15px] font-medium text-muted hover:text-ink transition-colors pb-1">
                            Operations Portal
                        </a>
                    @endif
                @endauth
            </nav>

            <!-- Right Side Actions -->
            <div class="flex items-center gap-1 sm:gap-3 flex-shrink-0">
                @include('partials.theme-toggle')
                @livewire('storefront.cart-badge')

                <!-- Auth Dropdown / Login & Register (desktop & lg+; phones use hamburger drawer so navigation never duplicates) -->
                @auth
                    <div x-data="{ open: false }" class="relative hidden lg:block" @click.outside="open = false">
                        <button @click="open = !open"
                                type="button"
                                aria-label="Account menu"
                                class="flex items-center gap-2 pl-2 pr-3 min-h-[44px] py-1.5 rounded-full border border-hairline bg-surface-card hover:shadow-[rgba(0,0,0,0.02)_0_0_0_1px,rgba(0,0,0,0.04)_0_2px_6px_0,rgba(0,0,0,0.1)_0_4px_8px_0] transition-shadow"
                                :aria-expanded="open.toString()"
                                aria-haspopup="true">
                            <span class="w-7 h-7 rounded-full bg-ink text-on-dark text-xs font-semibold flex items-center justify-center">
                                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                            </span>
                            <span class="text-sm font-medium text-ink max-w-[120px] xl:max-w-[190px] truncate">{{ auth()->user()->name }}</span>
                            <svg class="w-4 h-4 text-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                            </svg>
                        </button>

                        <div x-show="open"
                             x-cloak
                             @keydown.escape.window="open = false"
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                             x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                             class="absolute right-0 mt-2 w-56 bg-canvas border border-hairline rounded-card shadow-lg overflow-hidden py-1.5 z-50"
                             role="menu">
                            <div class="px-4 py-2.5 border-b border-hairline-soft">
                                <p class="text-sm font-semibold text-ink truncate">{{ auth()->user()->name }}</p>
                                <p class="text-xs text-muted truncate">{{ auth()->user()->email }}</p>
                            </div>
                            @if (auth()->user()->isAdmin() || auth()->user()->isStaff())
                                <a href="{{ route('dashboard') }}" class="block px-4 py-2 text-sm text-ink hover:bg-surface-soft" role="menuitem">Operations Portal</a>
                            @endif
                            <a href="{{ route('profile') }}" class="block px-4 py-2 text-sm text-ink hover:bg-surface-soft" role="menuitem">My Profile</a>
                            @if (auth()->user()->isCustomer())
                                <a href="{{ route('customer.orders') }}" class="block px-4 py-2 text-sm text-ink hover:bg-surface-soft" role="menuitem">My Orders</a>
                                <a href="{{ route('addresses.index') }}" class="block px-4 py-2 text-sm text-ink hover:bg-surface-soft" role="menuitem">Address Book</a>
                            @endif
                            <hr class="border-hairline-soft my-1">
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-sm text-error hover:bg-surface-soft" role="menuitem">Log out</button>
                            </form>
                        </div>
                    </div>
                @else
                    <div class="hidden lg:flex items-center gap-2">
                        <a href="{{ route('login') }}"
                           class="px-4 py-2 rounded-lg text-sm font-medium text-ink hover:bg-surface-soft transition-colors">
                            Log in
                        </a>
                        <div data-magnetic>
                            <a href="{{ route('register') }}"
                               class="block px-5 py-2.5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium motion-safe:transition duration-150 active:scale-[0.98]">
                                Register
                            </a>
                        </div>
                    </div>
                @endauth

                <!-- Mobile Menu Button -->
                <button @click="mobileMenuOpen = !mobileMenuOpen"
                        type="button"
                        class="lg:hidden w-11 h-11 inline-flex items-center justify-center rounded-full hover:bg-surface-soft transition-colors"
                        aria-label="Open menu"
                        :aria-label="mobileMenuOpen ? 'Close menu' : 'Open menu'"
                        :aria-expanded="mobileMenuOpen.toString()">
                    <svg class="w-6 h-6 text-ink" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <line x1="3" y1="6" x2="21" y2="6"/>
                        <line x1="3" y1="12" x2="21" y2="12"/>
                        <line x1="3" y1="18" x2="21" y2="18"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div x-show="mobileMenuOpen"
             x-cloak
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 -translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 -translate-y-1"
             x-trap.noscroll="mobileMenuOpen"
             @keydown.escape.window="mobileMenuOpen = false"
             class="lg:hidden border-t border-hairline bg-canvas shadow-lg"
             role="dialog"
             aria-modal="true"
             aria-label="Mobile navigation">
            <div class="px-4 pt-3 pb-1 flex items-center justify-between border-b border-hairline-soft">
                <span class="text-xs font-semibold uppercase tracking-wider text-muted">Navigation</span>
                <button type="button"
                        @click="mobileMenuOpen = false"
                        aria-label="Close navigation menu"
                        class="w-11 h-11 inline-flex items-center justify-center rounded-full text-ink hover:bg-surface-soft transition-colors">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>
            <nav class="px-4 py-4 space-y-1">
                <a href="{{ Route::has('catalog.index') ? route('catalog.index') : '#catalog' }}"
                   @if (request()->routeIs('home', 'catalog.*')) aria-current="page" @endif
                   class="block px-3 py-2.5 text-base rounded-lg {{ request()->routeIs('home', 'catalog.*') ? 'font-semibold bg-surface-soft text-ink' : 'font-medium text-ink hover:bg-surface-soft' }}">Catalog</a>
                <a href="{{ Route::has('live-cattle.request') ? route('live-cattle.request') : '#live-cattle' }}"
                   @if (request()->routeIs('live-cattle.*')) aria-current="page" @endif
                   class="flex items-center gap-2 px-3 py-2.5 text-base rounded-lg {{ request()->routeIs('live-cattle.*') ? 'font-semibold bg-surface-soft text-ink' : 'font-medium text-ink hover:bg-surface-soft' }}">
                    Live Cattle Request
                    <span class="px-1.5 py-0.5 rounded-full bg-surface-strong text-[11px] font-bold tracking-wider uppercase text-ink">Quote</span>
                </a>
                @auth
                    @if (auth()->user()->isAdmin() || auth()->user()->isStaff())
                        <a href="{{ route('dashboard') }}" class="block px-3 py-2.5 text-base font-medium text-ink hover:bg-surface-soft rounded-lg">Operations Portal</a>
                    @endif
                    <a href="{{ route('profile') }}"
                       @if (request()->routeIs('profile')) aria-current="page" @endif
                       class="block px-3 py-2.5 text-base rounded-lg {{ request()->routeIs('profile') ? 'font-semibold bg-surface-soft text-ink' : 'font-medium text-ink hover:bg-surface-soft' }}">My Profile</a>
                    @if (auth()->user()->isCustomer())
                        <a href="{{ route('customer.orders') }}"
                           @if (request()->routeIs('customer.orders')) aria-current="page" @endif
                           class="block px-3 py-2.5 text-base rounded-lg {{ request()->routeIs('customer.orders') ? 'font-semibold bg-surface-soft text-ink' : 'font-medium text-ink hover:bg-surface-soft' }}">My Orders</a>
                        <a href="{{ route('addresses.index') }}"
                           @if (request()->routeIs('addresses.index')) aria-current="page" @endif
                           class="block px-3 py-2.5 text-base rounded-lg {{ request()->routeIs('addresses.index') ? 'font-semibold bg-surface-soft text-ink' : 'font-medium text-ink hover:bg-surface-soft' }}">Address Book</a>
                    @endif
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full text-left px-3 py-2.5 text-base font-medium text-error hover:bg-surface-soft rounded-lg">Log out</button>
                    </form>
                @else
                    <hr class="border-hairline-soft my-2">
                    <div class="grid grid-cols-2 gap-2 pt-1">
                        <a href="{{ route('login') }}" class="h-11 inline-flex items-center justify-center px-4 rounded-lg border border-ink text-sm font-medium text-ink">Log in</a>
                        <a href="{{ route('register') }}" class="h-11 inline-flex items-center justify-center px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium">Register</a>
                    </div>
                @endauth
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main id="main-content" class="flex-1">
        {{ $slot }}
    </main>

    <!-- Footer -->
    @php
        $supportAddress = trim((string) \App\Models\GeneralSetting::getValue('company_address', ''));
        $supportPhone = \App\Models\GeneralSetting::supportPhone();
        $supportEmail = \App\Models\GeneralSetting::supportEmail();
        $deliveryCoverage = \App\Models\GeneralSetting::deliveryCoverage();
        $operatingHours = \App\Models\GeneralSetting::operatingHours();
        $deliveryLeadTime = \App\Models\GeneralSetting::deliveryLeadTime();
        $returnPolicySummary = \App\Models\GeneralSetting::returnPolicySummary();
        $cattleUnits = \App\Models\OperatingUnit::query()
            ->where('is_active', true)
            ->whereIn('type', ['estate', 'breedlot', 'feedlot'])
            ->orderBy('name')
            ->get(['id', 'name']);
    @endphp
    <footer class="bg-canvas border-t border-hairline">
        <div class="max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8 pb-10">
                <div>
                    <h2 class="text-base font-medium text-ink mb-3">Commercial Catalog</h2>
                    <ul class="space-y-1 text-sm text-body">
                        <li><a href="{{ route('catalog.index', ['category' => 'animal-feed']) }}" class="min-h-[44px] sm:min-h-0 py-2 sm:py-1 inline-flex items-center hover:underline">Animal Feed</a></li>
                        <li><a href="{{ route('catalog.index', ['category' => 'commercial-fertilizers']) }}" class="min-h-[44px] sm:min-h-0 py-2 sm:py-1 inline-flex items-center hover:underline">Commercial Fertilizers</a></li>
                        <li><a href="{{ route('catalog.index', ['category' => 'palm-based-products']) }}" class="min-h-[44px] sm:min-h-0 py-2 sm:py-1 inline-flex items-center hover:underline">Palm-Based Products</a></li>
                        <li><a href="{{ route('catalog.index', ['category' => 'processed-beef']) }}" class="min-h-[44px] sm:min-h-0 py-2 sm:py-1 inline-flex items-center hover:underline">Processed Beef</a></li>
                    </ul>
                </div>

                <div>
                    <h2 class="text-base font-medium text-ink mb-3">Livestock &amp; Orders</h2>
                    <ul class="space-y-1 text-sm text-body">
                        <li><a href="{{ route('live-cattle.request') }}" class="min-h-[44px] sm:min-h-0 py-2 sm:py-1 inline-flex items-center hover:underline">Live Cattle Purchase Requests</a></li>
                        <li><a href="{{ route('cart.index') }}" class="min-h-[44px] sm:min-h-0 py-2 sm:py-1 inline-flex items-center hover:underline">Shopping Cart</a></li>
                        <li><a href="{{ auth()->check() ? route('customer.orders') : route('login') }}" class="min-h-[44px] sm:min-h-0 py-2 sm:py-1 inline-flex items-center gap-1 hover:underline">Order Tracking @guest <span class="text-xs text-muted">(Log in)</span> @endguest</a></li>
                        <li><a href="{{ auth()->check() ? route('addresses.index') : route('login') }}" class="min-h-[44px] sm:min-h-0 py-2 sm:py-1 inline-flex items-center gap-1 hover:underline">Delivery Addresses @guest <span class="text-xs text-muted">(Log in)</span> @endguest</a></li>
                    </ul>
                </div>

                @if ($cattleUnits->isNotEmpty())
                    <div>
                        <h2 class="text-base font-medium text-ink mb-3">Cattle by Operating Unit</h2>
                        <ul class="space-y-1 text-sm text-body">
                            @foreach ($cattleUnits as $cattleUnit)
                                <li><a href="{{ route('live-cattle.request', ['unitFilter' => $cattleUnit->id]) }}" class="min-h-[44px] sm:min-h-0 py-2 sm:py-1 inline-flex items-center hover:underline">{{ $cattleUnit->name }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div>
                    <h2 class="text-base font-medium text-ink mb-3">Sabah Delivery &amp; Support</h2>
                    <ul class="space-y-2 text-sm text-muted">
                        @if ($deliveryCoverage !== '')
                            <li class="text-body text-pretty">{{ $deliveryCoverage }}</li>
                        @endif
                        @if ($deliveryLeadTime !== '')
                            <li class="text-body text-pretty">Lead time: {{ $deliveryLeadTime }}</li>
                        @endif
                        @if ($operatingHours !== '')
                            <li>Hours: {{ $operatingHours }}</li>
                        @endif
                        @if ($supportAddress !== '')
                            <li class="text-pretty">{{ $supportAddress }}</li>
                        @endif
                        @if ($supportPhone !== '')
                            <li class="flex items-center gap-1.5"><span>Tel:</span> <a href="tel:{{ preg_replace('/[^\d+]/', '', $supportPhone) }}" class="min-h-[44px] sm:min-h-0 py-2 sm:py-1 inline-flex items-center text-ink underline underline-offset-4 tabular-nums whitespace-nowrap">{{ $supportPhone }}</a></li>
                        @endif
                        @if ($supportEmail !== '')
                            <li class="flex items-center gap-1.5"><span>Email:</span> <a href="mailto:{{ $supportEmail }}" class="min-h-[44px] sm:min-h-0 py-2 sm:py-1 inline-flex items-center text-ink underline underline-offset-4 whitespace-nowrap">{{ $supportEmail }}</a></li>
                        @endif
                        @if ($returnPolicySummary !== '')
                            <li class="pt-1 text-xs text-muted text-pretty">{{ $returnPolicySummary }}</li>
                        @endif
                    </ul>
                </div>
            </div>

            <!-- Legal Band -->
            <div class="pt-6 border-t border-hairline-soft flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 text-[13px] text-muted">
                <div class="flex items-center gap-3">
                    <x-skfpsb-logo img-class="h-7 w-auto" alt="Sawit Kinabalu Farm Products Sdn. Bhd." />
                    <p>&copy; {{ date('Y') }} Sawit Kinabalu Farm Products Sdn. Bhd. (SKFPSB), Sabah, Malaysia.</p>
                </div>
                <div class="flex items-center gap-6">
                    <span>Card &middot; Apple Pay &middot; GrabPay &middot; COD</span>
                    <span>MYR (RM)</span>
                </div>
            </div>
        </div>
    </footer>

    @include('partials.cart-toast')

    @livewireScripts
</body>
</html>
