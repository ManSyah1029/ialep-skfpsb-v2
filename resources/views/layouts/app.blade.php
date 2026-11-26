<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dashboard' }} — {{ config('app.name', 'iALEP') }} Internal</title>
    @include('partials.theme-head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-surface-soft dark:bg-slate-950 text-ink dark:text-slate-100 antialiased min-h-screen"
      x-data="{ sidebarOpen: false, sidebarCollapsed: false }">

    <!-- Mobile Backdrop -->
    <div x-show="sidebarOpen"
         x-cloak
         @click="sidebarOpen = false"
         x-transition.opacity
         class="fixed inset-0 bg-black/50 z-40 lg:hidden"
         aria-hidden="true"></div>

    <div class="min-h-screen flex">
        <!-- Sidebar -->
        <aside :class="[
                    sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
                    sidebarCollapsed ? 'lg:w-20' : 'lg:w-68'
                ]"
               class="fixed inset-y-0 left-0 z-50 w-68 bg-canvas dark:bg-slate-900 border-r border-hairline dark:border-slate-800 flex flex-col transition-all duration-200 ease-in-out lg:static">

            <!-- Brand Header -->
            <div class="h-16 px-4 border-b border-hairline dark:border-slate-800 flex items-center justify-between flex-shrink-0">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 overflow-hidden">
                    <span class="w-8 h-8 rounded-lg bg-primary text-on-primary flex items-center justify-center flex-shrink-0">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c-4.5 3-7 7-7 11a7 7 0 0 0 14 0c0-4-2.5-8-7-11Z"/>
                        </svg>
                    </span>
                    <div x-show="!sidebarCollapsed" class="leading-tight truncate">
                        <span class="text-base font-semibold text-ink block">iALEP <span class="text-primary">ERP</span></span>
                        <span class="text-[11px] text-muted block">SKFPSB Operations</span>
                    </div>
                </a>

                <button @click="sidebarCollapsed = !sidebarCollapsed"
                        type="button"
                        class="hidden lg:flex p-1.5 rounded-lg text-muted hover:text-ink hover:bg-surface-soft transition-colors"
                        :aria-label="sidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'">
                    <svg class="w-4 h-4 transition-transform duration-200" :class="sidebarCollapsed ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                    </svg>
                </button>

                <button @click="sidebarOpen = false"
                        type="button"
                        class="lg:hidden p-1.5 rounded-lg text-muted hover:text-ink hover:bg-surface-soft"
                        aria-label="Close sidebar">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Navigation Grouped by 6 Modules -->
            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5" aria-label="Internal module navigation">
                <!-- Overview -->
                <div>
                    <a href="{{ route('dashboard') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('dashboard') ? 'bg-primary/10 text-primary' : 'text-ink hover:bg-surface-soft' }}">
                        <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="7" height="7" rx="1"/>
                            <rect x="14" y="3" width="7" height="7" rx="1"/>
                            <rect x="3" y="14" width="7" height="7" rx="1"/>
                            <rect x="14" y="14" width="7" height="7" rx="1"/>
                        </svg>
                        <span x-show="!sidebarCollapsed" class="truncate">Dashboard Overview</span>
                    </a>
                </div>

                <!-- Module 1 -->
                <div>
                    <p x-show="!sidebarCollapsed" class="px-3 mb-1.5 text-[11px] font-bold uppercase tracking-wider text-muted">
                        1. User &amp; Access
                    </p>
                    <ul class="space-y-0.5 text-sm">
                        @if (auth()->user()?->isAdmin())
                            <li>
                                <a href="{{ route('admin.users') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.users') ? 'bg-primary/10 text-primary font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('admin.users') ? 'bg-primary' : 'bg-muted' }} flex-shrink-0"></span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Users &amp; RBAC</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.operating-units') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.operating-units') ? 'bg-primary/10 text-primary font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('admin.operating-units') ? 'bg-primary' : 'bg-muted' }} flex-shrink-0"></span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Operating Units</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.settings') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.settings') ? 'bg-primary/10 text-primary font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('admin.settings') ? 'bg-primary' : 'bg-muted' }} flex-shrink-0"></span>
                                    <span x-show="!sidebarCollapsed" class="truncate">General Settings</span>
                                </a>
                            </li>
                        @endif
                        <li>
                            <a href="{{ route('profile') }}"
                               class="flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('profile') ? 'bg-primary/10 text-primary font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('profile') ? 'bg-primary' : 'bg-muted' }} flex-shrink-0"></span>
                                <span x-show="!sidebarCollapsed" class="truncate">My Profile</span>
                            </a>
                        </li>
                    </ul>
                </div>

                @if (auth()->user()?->isAdmin() || auth()->user()?->isStaff())
                    <!-- Module 2 -->
                    <div>
                        <p x-show="!sidebarCollapsed" class="px-3 mb-1.5 text-[11px] font-bold uppercase tracking-wider text-muted">
                            2. Cattle Lifecycle
                        </p>
                        <ul class="space-y-0.5 text-sm">
                            <li>
                                <a href="{{ route('livestock.cattle') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('livestock.cattle*') ? 'bg-primary/10 text-primary font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('livestock.cattle*') ? 'bg-primary' : 'bg-muted' }} flex-shrink-0"></span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Cattle Registry</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('livestock.calving') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('livestock.calving') ? 'bg-primary/10 text-primary font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('livestock.calving') ? 'bg-primary' : 'bg-muted' }} flex-shrink-0"></span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Calving &amp; LCC</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('livestock.health') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('livestock.health') ? 'bg-primary/10 text-primary font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('livestock.health') ? 'bg-primary' : 'bg-muted' }} flex-shrink-0"></span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Health &amp; Treatment</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('livestock.mortality') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('livestock.mortality') ? 'bg-primary/10 text-primary font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('livestock.mortality') ? 'bg-primary' : 'bg-muted' }} flex-shrink-0"></span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Mortality &amp; LMC</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('livestock.daily-logs') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('livestock.daily-logs') ? 'bg-primary/10 text-primary font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('livestock.daily-logs') ? 'bg-primary' : 'bg-muted' }} flex-shrink-0"></span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Daily Operation Logs</span>
                                </a>
                            </li>
                        </ul>
                    </div>

                    <!-- Module 3 -->
                    <div>
                        <p x-show="!sidebarCollapsed" class="px-3 mb-1.5 text-[11px] font-bold uppercase tracking-wider text-muted">
                            3. Transfer &amp; Logistics
                        </p>
                        <ul class="space-y-0.5 text-sm">
                            <li>
                                <a href="{{ route('logistics.vouchers', ['typeTab' => 'CTV']) }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('logistics.vouchers*') && request('typeTab') === 'CTV' ? 'bg-primary/10 text-primary font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('logistics.vouchers*') && request('typeTab') === 'CTV' ? 'bg-primary' : 'bg-muted' }} flex-shrink-0"></span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Transfer Vouchers (CTV)</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('logistics.vouchers', ['typeTab' => 'RECEIVAL']) }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('logistics.vouchers*') && request('typeTab') === 'RECEIVAL' ? 'bg-primary/10 text-primary font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('logistics.vouchers*') && request('typeTab') === 'RECEIVAL' ? 'bg-primary' : 'bg-muted' }} flex-shrink-0"></span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Cattle Receival Forms</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('logistics.vouchers', ['typeTab' => 'SIV']) }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('logistics.vouchers*') && request('typeTab') === 'SIV' ? 'bg-primary/10 text-primary font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('logistics.vouchers*') && request('typeTab') === 'SIV' ? 'bg-primary' : 'bg-muted' }} flex-shrink-0"></span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Stock Issue (SIV)</span>
                                </a>
                            </li>
                        </ul>
                    </div>

                    <!-- Module 4 -->
                    <div>
                        <p x-show="!sidebarCollapsed" class="px-3 mb-1.5 text-[11px] font-bold uppercase tracking-wider text-muted">
                            4. E-Commerce
                        </p>
                        <ul class="space-y-0.5 text-sm">
                            <li>
                                <a href="{{ route('inventory.products') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('inventory.products') ? 'bg-primary/10 text-primary font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('inventory.products') ? 'bg-primary' : 'bg-muted' }} flex-shrink-0"></span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Product Catalog</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('ecommerce.live-requests') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('ecommerce.live-requests') ? 'bg-primary/10 text-primary font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('ecommerce.live-requests') ? 'bg-primary' : 'bg-muted' }} flex-shrink-0"></span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Live Cattle Requests</span>
                                </a>
                            </li>
                            @if (auth()->user()?->isAdmin())
                                <li>
                                    <a href="{{ route('admin.coupons') }}"
                                       class="flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.coupons') ? 'bg-primary/10 text-primary font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('admin.coupons') ? 'bg-primary' : 'bg-muted' }} flex-shrink-0"></span>
                                        <span x-show="!sidebarCollapsed" class="truncate">Coupons &amp; Promos</span>
                                    </a>
                                </li>
                            @endif
                        </ul>
                    </div>

                    <!-- Module 5 -->
                    <div>
                        <p x-show="!sidebarCollapsed" class="px-3 mb-1.5 text-[11px] font-bold uppercase tracking-wider text-muted">
                            5. Inventory &amp; Feed
                        </p>
                        <ul class="space-y-0.5 text-sm">
                            <li>
                                <a href="{{ route('inventory.products') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('inventory.products') ? 'bg-primary/10 text-primary font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('inventory.products') ? 'bg-primary' : 'bg-muted' }} flex-shrink-0"></span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Warehouse Stock</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('inventory.feeding') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('inventory.feeding') ? 'bg-primary/10 text-primary font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('inventory.feeding') ? 'bg-primary' : 'bg-muted' }} flex-shrink-0"></span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Feeding vs. Inventory</span>
                                </a>
                            </li>
                        </ul>
                    </div>

                    <!-- Module 6 -->
                    <div>
                        <p x-show="!sidebarCollapsed" class="px-3 mb-1.5 text-[11px] font-bold uppercase tracking-wider text-muted">
                            6. Payments &amp; Analytics
                        </p>
                        <ul class="space-y-0.5 text-sm">
                            <li>
                                <a href="{{ route('orders.index') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('orders.index') ? 'bg-primary/10 text-primary font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('orders.index') ? 'bg-primary' : 'bg-muted' }} flex-shrink-0"></span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Orders &amp; Fulfillment</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('orders.unpaid') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('orders.unpaid') ? 'bg-primary/10 text-primary font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('orders.unpaid') ? 'bg-primary' : 'bg-muted' }} flex-shrink-0"></span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Unpaid Payments</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('reports.index') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('reports.*') ? 'bg-primary/10 text-primary font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('reports.*') ? 'bg-primary' : 'bg-muted' }} flex-shrink-0"></span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Reports &amp; Exports</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                @endif
            </nav>

            <!-- Sidebar Footer -->
            <div class="p-3 border-t border-hairline">
                <a href="{{ route('home') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium text-muted hover:text-ink hover:bg-surface-soft transition-colors">
                    <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 0 0 1 1h3m10-11l2 2m-2-2v10a1 1 0 0 1-1 1h-3m-6 0h6"/>
                    </svg>
                    <span x-show="!sidebarCollapsed" class="truncate">Public Storefront</span>
                </a>
            </div>
        </aside>

        <!-- Main Workspace -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Top Bar -->
            <header class="h-16 bg-canvas dark:bg-slate-900 border-b border-hairline dark:border-slate-800 px-4 sm:px-6 flex items-center justify-between gap-4 sticky top-0 z-30">
                <div class="flex items-center gap-3 min-w-0">
                    <button @click="sidebarOpen = true"
                            type="button"
                            class="lg:hidden p-2 rounded-lg text-ink hover:bg-surface-soft"
                            aria-label="Open sidebar">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="3" y1="6" x2="21" y2="6"/>
                            <line x1="3" y1="12" x2="21" y2="12"/>
                            <line x1="3" y1="18" x2="21" y2="18"/>
                        </svg>
                    </button>
                    <h1 class="text-lg font-semibold text-ink truncate">{{ $header ?? 'Dashboard' }}</h1>
                </div>

                <div class="flex items-center gap-3">
                    <!-- User Role Badge -->
                    @php
                        $role = auth()->user()?->role ?? 'staff';
                        $roleLabel = match($role) {
                            'admin' => 'System Admin',
                            'staff' => 'Farm Staff',
                            default => 'Customer',
                        };
                    @endphp
                    <span class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-surface-strong text-ink border border-hairline">
                        <span class="w-2 h-2 rounded-full bg-primary"></span>
                        {{ $roleLabel }}
                    </span>

                    @include('partials.theme-toggle')
                    @livewire('inventory.low-stock-bell')

                    <!-- User Dropdown -->
                    <div x-data="{ open: false }" class="relative pl-2 border-l border-hairline" @click.outside="open = false">
                        <button @click="open = !open" type="button" class="flex items-center gap-2 rounded-full py-1 px-1.5 hover:bg-surface-soft transition-colors">
                            <div class="w-8 h-8 rounded-full bg-ink text-on-dark text-xs font-semibold flex items-center justify-center">
                                {{ strtoupper(substr(auth()->user()?->name ?? 'U', 0, 1)) }}
                            </div>
                            <span class="hidden md:block text-sm font-medium text-ink max-w-[140px] truncate">
                                {{ auth()->user()?->name ?? 'User' }}
                            </span>
                        </button>

                        <div x-show="open" x-cloak x-transition
                             class="absolute right-0 mt-2 w-52 bg-canvas border border-hairline rounded-[14px] shadow-[rgba(0,0,0,0.02)_0_0_0_1px,rgba(0,0,0,0.04)_0_2px_6px_0,rgba(0,0,0,0.1)_0_4px_8px_0] py-1.5 z-50">
                            <a href="{{ route('profile') }}" class="block px-4 py-2 text-sm text-ink hover:bg-surface-soft">My Profile</a>
                            <a href="{{ route('home') }}" class="block px-4 py-2 text-sm text-ink hover:bg-surface-soft">Storefront</a>
                            <hr class="border-hairline-soft my-1">
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-sm text-error hover:bg-surface-soft">Log out</button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                {{ $slot }}
            </main>
        </div>
    </div>

    @livewireScripts
</body>
</html>
