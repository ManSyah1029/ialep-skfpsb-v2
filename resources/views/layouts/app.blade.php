<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dashboard' }} | {{ config('app.name', 'iALEP') }} Internal</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @include('partials.theme-head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-surface-soft dark:bg-slate-950 text-ink antialiased min-h-screen"
      x-data="{
          sidebarOpen: false,
          sidebarCollapsed: localStorage.getItem('ialep_sidebar_collapsed') === 'true',
          toggleSidebarCollapse() {
              this.sidebarCollapsed = !this.sidebarCollapsed;
              localStorage.setItem('ialep_sidebar_collapsed', this.sidebarCollapsed ? 'true' : 'false');
          }
      }">
    <a href="#main-content"
       class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:px-4 focus:py-2 focus:rounded-lg focus:bg-primary focus:text-on-primary focus:text-sm focus:font-semibold">
        Skip to main content
    </a>

    <!-- Mobile Backdrop -->
    <div x-show="sidebarOpen"
         x-cloak
         @click="sidebarOpen = false"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 bg-slate-950/45 backdrop-blur-[3px] z-40 lg:hidden"
         aria-hidden="true"></div>

    <div class="min-h-screen flex">
        <!-- Sidebar -->
        <aside x-trap.noscroll="sidebarOpen"
               @keydown.escape.window="sidebarOpen = false"
               :class="[
                    sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
                    sidebarCollapsed ? 'lg:w-20' : 'lg:w-60'
                ]"
               class="fixed inset-y-0 left-0 z-50 lg:z-20 lg:sticky lg:top-0 lg:self-start h-dvh overflow-hidden w-64 shrink-0 bg-canvas border-r border-hairline flex flex-col transition-all duration-200 ease-in-out">

            <!-- Brand Header -->
            <div :class="sidebarCollapsed ? 'lg:px-2 lg:justify-center' : 'px-4 justify-between'"
                 class="h-16 px-4 border-b border-hairline flex items-center justify-between shrink-0">
                <a href="{{ route('dashboard') }}"
                   :class="sidebarCollapsed ? 'lg:hidden' : ''"
                   class="min-h-[44px] flex items-center gap-2.5 overflow-hidden">
                    <x-skfpsb-logo img-class="h-6 sm:h-7 w-auto" alt="" />
                    <div class="leading-tight truncate">
                        <span class="text-base font-semibold text-ink block">iALEP <span class="text-primary dark:text-emerald-400">ERP</span></span>
                        <span class="text-xs text-muted block">SKFPSB Operations</span>
                    </div>
                </a>

                <button @click="toggleSidebarCollapse()"
                        type="button"
                        :class="sidebarCollapsed ? 'w-10 h-10 justify-center' : 'p-1.5'"
                        class="hidden lg:inline-flex items-center rounded-lg text-muted hover:text-ink hover:bg-surface-soft transition-colors flex-shrink-0"
                        :title="sidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                        :aria-label="sidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'">
                    <svg class="w-4 h-4 transition-transform duration-200" :class="sidebarCollapsed ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                    </svg>
                </button>

                <button @click="sidebarOpen = false"
                        type="button"
                        class="lg:hidden min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-lg text-muted hover:text-ink hover:bg-surface-soft"
                        aria-label="Close sidebar">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Navigation Grouped by 6 Modules -->
            <nav class="flex-1 min-h-0 overflow-y-auto px-3 py-4 space-y-5" aria-label="Internal module navigation">
                <!-- Overview -->
                <div>
                    <a href="{{ route('dashboard') }}"
                       @if (request()->routeIs('dashboard')) aria-current="page" @endif
                       :title="sidebarCollapsed ? 'Dashboard Overview' : ''"
                       :aria-label="sidebarCollapsed ? 'Dashboard Overview' : null"
                       class="min-h-[44px] lg:min-h-0 flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-semibold transition-colors {{ request()->routeIs('dashboard') ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300' : 'text-ink hover:bg-surface-soft' }}">
                        <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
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
                    <p x-show="!sidebarCollapsed" class="px-3 mb-1.5 text-xs font-bold uppercase tracking-wider text-muted">
                        1. User &amp; Access
                    </p>
                    <ul class="space-y-0.5 text-sm">
                        @if (auth()->user()?->isAdmin())
                            <li>
                                <a href="{{ route('admin.users') }}"
                                   @if (request()->routeIs('admin.users')) aria-current="page" @endif
                                   :title="sidebarCollapsed ? 'Users & RBAC' : ''"
                                   :aria-label="sidebarCollapsed ? 'Users & RBAC' : null"
                                   class="min-h-[44px] lg:min-h-0 flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.users') ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                        <circle cx="9" cy="7" r="4"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
                                    </svg>
                                    <span x-show="!sidebarCollapsed" class="truncate">Users &amp; RBAC</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.operating-units') }}"
                                   @if (request()->routeIs('admin.operating-units')) aria-current="page" @endif
                                   :title="sidebarCollapsed ? 'Operating Units' : ''"
                                   :aria-label="sidebarCollapsed ? 'Operating Units' : null"
                                   class="min-h-[44px] lg:min-h-0 flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.operating-units') ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4"/>
                                    </svg>
                                    <span x-show="!sidebarCollapsed" class="truncate">Operating Units</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.settings') }}"
                                   @if (request()->routeIs('admin.settings')) aria-current="page" @endif
                                   :title="sidebarCollapsed ? 'General Settings' : ''"
                                   :aria-label="sidebarCollapsed ? 'General Settings' : null"
                                   class="min-h-[44px] lg:min-h-0 flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.settings') ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <circle cx="12" cy="12" r="3"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.79 1 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/>
                                    </svg>
                                    <span x-show="!sidebarCollapsed" class="truncate">General Settings</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.audit-logs') }}"
                                   @if (request()->routeIs('admin.audit-logs')) aria-current="page" @endif
                                   :title="sidebarCollapsed ? 'Audit Trail' : ''"
                                   :aria-label="sidebarCollapsed ? 'Audit Trail' : null"
                                   class="min-h-[44px] lg:min-h-0 flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.audit-logs') ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6M7 4h10a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z"/>
                                    </svg>
                                    <span x-show="!sidebarCollapsed" class="truncate">Audit Trail</span>
                                </a>
                            </li>
                        @endif
                        <li>
                            <a href="{{ route('profile') }}"
                               @if (request()->routeIs('profile')) aria-current="page" @endif
                               :title="sidebarCollapsed ? 'My Profile' : ''"
                               :aria-label="sidebarCollapsed ? 'My Profile' : null"
                               class="min-h-[44px] lg:min-h-0 flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('profile') ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="12" cy="8" r="4"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 21a8 8 0 1 0-16 0"/>
                                </svg>
                                <span x-show="!sidebarCollapsed" class="truncate">My Profile</span>
                            </a>
                        </li>
                    </ul>
                </div>

                @if (auth()->user()?->isAdmin() || auth()->user()?->isStaff())
                    <!-- Module 2 -->
                    <div>
                        <p x-show="!sidebarCollapsed" class="px-3 mb-1.5 text-xs font-bold uppercase tracking-wider text-muted">
                            2. Cattle Lifecycle
                        </p>
                        <ul class="space-y-0.5 text-sm">
                            <li>
                                <a href="{{ route('livestock.cattle') }}"
                                   @if (request()->routeIs('livestock.cattle*')) aria-current="page" @endif
                                   :title="sidebarCollapsed ? 'Cattle Registry' : ''"
                                   :aria-label="sidebarCollapsed ? 'Cattle Registry' : null"
                                   class="min-h-[44px] lg:min-h-0 flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('livestock.cattle*') ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10"/>
                                    </svg>
                                    <span x-show="!sidebarCollapsed" class="truncate">Cattle Registry</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('livestock.calving') }}"
                                   @if (request()->routeIs('livestock.calving')) aria-current="page" @endif
                                   :title="sidebarCollapsed ? 'Calving & LCC' : ''"
                                   :aria-label="sidebarCollapsed ? 'Calving & LCC' : null"
                                   class="min-h-[44px] lg:min-h-0 flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('livestock.calving') ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-7-4.5-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 11c0 5.5-7 10-7 10Z"/>
                                    </svg>
                                    <span x-show="!sidebarCollapsed" class="truncate">Calving &amp; <abbr title="Livestock Calving Certificate" class="no-underline">LCC</abbr></span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('livestock.health') }}"
                                   @if (request()->routeIs('livestock.health')) aria-current="page" @endif
                                   :title="sidebarCollapsed ? 'Health & Treatment' : ''"
                                   :aria-label="sidebarCollapsed ? 'Health & Treatment' : null"
                                   class="min-h-[44px] lg:min-h-0 flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('livestock.health') ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12M6 12h12"/>
                                        <rect x="3" y="3" width="18" height="18" rx="3"/>
                                    </svg>
                                    <span x-show="!sidebarCollapsed" class="truncate">Health &amp; Treatment</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('livestock.mortality') }}"
                                   @if (request()->routeIs('livestock.mortality')) aria-current="page" @endif
                                   :title="sidebarCollapsed ? 'Mortality & LMC' : ''"
                                   :aria-label="sidebarCollapsed ? 'Mortality & LMC' : null"
                                   class="min-h-[44px] lg:min-h-0 flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('livestock.mortality') ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/>
                                    </svg>
                                    <span x-show="!sidebarCollapsed" class="truncate">Mortality &amp; <abbr title="Livestock Mortality Certificate" class="no-underline">LMC</abbr></span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('livestock.daily-logs') }}"
                                   @if (request()->routeIs('livestock.daily-logs')) aria-current="page" @endif
                                   :title="sidebarCollapsed ? 'Daily Operation Logs' : ''"
                                   :aria-label="sidebarCollapsed ? 'Daily Operation Logs' : null"
                                   class="min-h-[44px] lg:min-h-0 flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('livestock.daily-logs') ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <rect x="4" y="4" width="16" height="16" rx="2"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 9h8M8 13h8M8 17h5"/>
                                    </svg>
                                    <span x-show="!sidebarCollapsed" class="truncate">Daily Operation Logs</span>
                                </a>
                            </li>
                        </ul>
                    </div>

                    <!-- Module 3 -->
                    @php
                        $activeVoucherType = request()->routeIs('logistics.vouchers.show')
                            ? request()->route('cattleVoucher')?->voucher_type
                            : request('typeTab');
                        $isAllVouchersHub = request()->routeIs('logistics.vouchers')
                            && ! in_array($activeVoucherType, ['CTV', 'RECEIVAL', 'SIV'], true);
                    @endphp
                    <div>
                        <p x-show="!sidebarCollapsed" class="px-3 mb-1.5 text-xs font-bold uppercase tracking-wider text-muted">
                            3. Transfer &amp; Logistics
                        </p>
                        <ul class="space-y-0.5 text-sm">
                            <li>
                                <a href="{{ route('logistics.vouchers') }}"
                                   @if ($isAllVouchersHub) aria-current="page" @endif
                                   :title="sidebarCollapsed ? 'Vouchers Hub' : ''"
                                   :aria-label="sidebarCollapsed ? 'Vouchers Hub' : null"
                                   class="min-h-[44px] lg:min-h-0 flex items-center justify-between gap-2 px-3 py-2 rounded-lg transition-colors {{ $isAllVouchersHub ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <span class="flex items-center gap-3 min-w-0">
                                        <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h16M4 17h10"/>
                                        </svg>
                                        <span x-show="!sidebarCollapsed" class="truncate">Vouchers Hub</span>
                                    </span>
                                    @if (($sidebarPendingVouchersCount ?? 0) > 0)
                                        <span x-show="!sidebarCollapsed" class="px-1.5 py-0.5 rounded-full text-xs font-bold tabular-nums bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">
                                            {{ $sidebarPendingVouchersCount }}
                                        </span>
                                    @endif
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('logistics.vouchers', ['typeTab' => 'CTV']) }}"
                                   @if (request()->routeIs('logistics.vouchers*') && $activeVoucherType === 'CTV') aria-current="page" @endif
                                   :title="sidebarCollapsed ? 'Transfer Vouchers (CTV)' : ''"
                                   :aria-label="sidebarCollapsed ? 'Transfer Vouchers (CTV)' : null"
                                   class="min-h-[44px] lg:min-h-0 flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('logistics.vouchers*') && $activeVoucherType === 'CTV' ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/>
                                    </svg>
                                    <span x-show="!sidebarCollapsed" class="truncate">Transfer Vouchers (<abbr title="Cattle Transfer Voucher" class="no-underline">CTV</abbr>)</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('logistics.vouchers', ['typeTab' => 'RECEIVAL']) }}"
                                   @if (request()->routeIs('logistics.vouchers*') && $activeVoucherType === 'RECEIVAL') aria-current="page" @endif
                                   :title="sidebarCollapsed ? 'Cattle Receival Forms' : ''"
                                   :aria-label="sidebarCollapsed ? 'Cattle Receival Forms' : null"
                                   class="min-h-[44px] lg:min-h-0 flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('logistics.vouchers*') && $activeVoucherType === 'RECEIVAL' ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4M4 19h16"/>
                                    </svg>
                                    <span x-show="!sidebarCollapsed" class="truncate">Cattle Receival Forms</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('logistics.vouchers', ['typeTab' => 'SIV']) }}"
                                   @if (request()->routeIs('logistics.vouchers*') && $activeVoucherType === 'SIV') aria-current="page" @endif
                                   :title="sidebarCollapsed ? 'Sales Issue (SIV)' : ''"
                                   :aria-label="sidebarCollapsed ? 'Sales Issue (SIV)' : null"
                                   class="min-h-[44px] lg:min-h-0 flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('logistics.vouchers*') && $activeVoucherType === 'SIV' ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6Z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 2v6h6M9 15h6"/>
                                    </svg>
                                    <span x-show="!sidebarCollapsed" class="truncate">Sales Issue (<abbr title="Sales Issue Voucher" class="no-underline">SIV</abbr>)</span>
                                </a>
                            </li>
                        </ul>
                    </div>

                    <!-- Module 4 -->
                    <div>
                        <p x-show="!sidebarCollapsed" class="px-3 mb-1.5 text-xs font-bold uppercase tracking-wider text-muted">
                            4. E-Commerce
                        </p>
                        <ul class="space-y-0.5 text-sm">
                            <li>
                                <a href="{{ route('ecommerce.live-requests') }}"
                                   @if (request()->routeIs('ecommerce.live-requests')) aria-current="page" @endif
                                   :title="sidebarCollapsed ? 'Live Cattle Requests' : ''"
                                   :aria-label="sidebarCollapsed ? 'Live Cattle Requests' : null"
                                   class="min-h-[44px] lg:min-h-0 flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('ecommerce.live-requests') ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                                    </svg>
                                    <span x-show="!sidebarCollapsed" class="truncate">Live Cattle Requests</span>
                                </a>
                            </li>
                            @if (auth()->user()?->isAdmin())
                                <li>
                                    <a href="{{ route('admin.coupons') }}"
                                       @if (request()->routeIs('admin.coupons')) aria-current="page" @endif
                                       :title="sidebarCollapsed ? 'Coupons & Promos' : ''"
                                       :aria-label="sidebarCollapsed ? 'Coupons & Promos' : null"
                                       class="min-h-[44px] lg:min-h-0 flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.coupons') ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                        <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82Z"/>
                                            <circle cx="7" cy="7" r="1"/>
                                        </svg>
                                        <span x-show="!sidebarCollapsed" class="truncate">Coupons &amp; Promos</span>
                                    </a>
                                </li>
                            @endif
                        </ul>
                    </div>

                    <!-- Module 5 -->
                    <div>
                        <p x-show="!sidebarCollapsed" class="px-3 mb-1.5 text-xs font-bold uppercase tracking-wider text-muted">
                            5. Inventory &amp; Feed
                        </p>
                        <ul class="space-y-0.5 text-sm">
                            <li>
                                <a href="{{ route('inventory.products') }}"
                                   @if (request()->routeIs('inventory.products')) aria-current="page" @endif
                                   :title="sidebarCollapsed ? 'Products & Stock' : ''"
                                   :aria-label="sidebarCollapsed ? 'Products & Stock' : null"
                                   class="min-h-[44px] lg:min-h-0 flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('inventory.products') ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10"/>
                                    </svg>
                                    <span x-show="!sidebarCollapsed" class="truncate">Products &amp; Stock</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('inventory.feeding') }}"
                                   @if (request()->routeIs('inventory.feeding')) aria-current="page" @endif
                                   :title="sidebarCollapsed ? 'Feeding vs. Inventory' : ''"
                                   :aria-label="sidebarCollapsed ? 'Feeding vs. Inventory' : null"
                                   class="min-h-[44px] lg:min-h-0 flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('inventory.feeding') ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 20V10m0 0C12 6 16 4 20 4c0 4-2 8-8 6zm0 0C12 6 8 4 4 4c0 4 2 8 8 6z"/>
                                    </svg>
                                    <span x-show="!sidebarCollapsed" class="truncate">Feeding vs. Inventory</span>
                                </a>
                            </li>
                        </ul>
                    </div>

                    <!-- Module 6 -->
                    <div>
                        <p x-show="!sidebarCollapsed" class="px-3 mb-1.5 text-xs font-bold uppercase tracking-wider text-muted">
                            6. Payments &amp; Analytics
                        </p>
                        <ul class="space-y-0.5 text-sm">
                            <li>
                                <a href="{{ route('orders.index') }}"
                                   @if (request()->routeIs('orders.index')) aria-current="page" @endif
                                   :title="sidebarCollapsed ? 'Orders & Fulfillment' : ''"
                                   :aria-label="sidebarCollapsed ? 'Orders & Fulfillment' : null"
                                   class="min-h-[44px] lg:min-h-0 flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('orders.index') ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4ZM3 6h18M16 10a4 4 0 0 1-8 0"/>
                                    </svg>
                                    <span x-show="!sidebarCollapsed" class="truncate">Orders &amp; Fulfillment</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('orders.unpaid') }}"
                                   @if (request()->routeIs('orders.unpaid')) aria-current="page" @endif
                                   :title="sidebarCollapsed ? 'Unpaid Payments' : ''"
                                   :aria-label="sidebarCollapsed ? 'Unpaid Payments' : null"
                                   class="min-h-[44px] lg:min-h-0 flex items-center justify-between gap-2 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('orders.unpaid') ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <span class="flex items-center gap-3 min-w-0">
                                        <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <rect x="2" y="5" width="20" height="14" rx="2"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2 10h20"/>
                                        </svg>
                                        <span x-show="!sidebarCollapsed" class="truncate">Unpaid Payments</span>
                                    </span>
                                    @if (($sidebarUnpaidOrdersCount ?? 0) > 0)
                                        <span x-show="!sidebarCollapsed" class="px-1.5 py-0.5 rounded-full text-xs font-bold tabular-nums bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">
                                            {{ $sidebarUnpaidOrdersCount }}
                                        </span>
                                    @endif
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('reports.index') }}"
                                   @if (request()->routeIs('reports.*')) aria-current="page" @endif
                                   :title="sidebarCollapsed ? 'Reports & Exports' : ''"
                                   :aria-label="sidebarCollapsed ? 'Reports & Exports' : null"
                                   class="min-h-[44px] lg:min-h-0 flex items-center gap-3 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('reports.*') ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 font-semibold' : 'text-ink hover:bg-surface-soft' }}">
                                    <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M18 20V10M12 20V4M6 20v-6"/>
                                    </svg>
                                    <span x-show="!sidebarCollapsed" class="truncate">Reports &amp; Exports</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                @endif
            </nav>

            <!-- Sidebar Footer -->
            <div class="shrink-0 p-3 border-t border-hairline bg-canvas">
                <a href="{{ route('home') }}"
                   :title="sidebarCollapsed ? 'Public Storefront' : ''"
                   :aria-label="sidebarCollapsed ? 'Public Storefront' : null"
                   :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''"
                   class="min-h-[44px] lg:min-h-0 flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium text-muted hover:text-ink hover:bg-surface-soft transition-colors">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 0 0 1 1h3m10-11l2 2m-2-2v10a1 1 0 0 1-1 1h-3m-6 0h6"/>
                    </svg>
                    <span x-show="!sidebarCollapsed" class="truncate">Public Storefront</span>
                </a>
            </div>
        </aside>

        <!-- Main Workspace -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Top Bar -->
            <header class="h-16 bg-canvas/80 dark:bg-canvas/75 backdrop-blur-md backdrop-saturate-150 border-b border-hairline dark:shadow-[inset_0_-1px_0_0_rgba(255,255,255,0.06)] px-4 sm:px-6 flex items-center justify-between gap-4 sticky top-0 z-30">
                <div class="flex items-center gap-3 min-w-0">
                    <button @click="sidebarOpen = true"
                            type="button"
                            class="lg:hidden min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-lg text-ink hover:bg-surface-soft"
                            aria-label="Open sidebar">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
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
                        <span class="w-2 h-2 rounded-full bg-emerald-600 dark:bg-emerald-400"></span>
                        {{ $roleLabel }}
                    </span>

                    @include('partials.theme-toggle')
                    @livewire('inventory.low-stock-bell')

                    <!-- User Dropdown -->
                    <div x-data="{ open: false }" class="relative pl-2 border-l border-hairline" @click.outside="open = false">
                        <button @click="open = !open"
                                :aria-expanded="open.toString()"
                                aria-haspopup="menu"
                                aria-label="Account menu for {{ auth()->user()?->name ?? 'User' }}"
                                type="button"
                                class="min-h-[44px] min-w-[44px] flex items-center justify-center gap-2 rounded-full py-1 px-1.5 hover:bg-surface-soft transition-colors">
                            <div class="w-8 h-8 rounded-full bg-ink text-on-dark text-xs font-semibold flex items-center justify-center">
                                {{ strtoupper(substr(auth()->user()?->name ?? 'U', 0, 1)) }}
                            </div>
                            <span class="hidden md:block text-sm font-medium text-ink max-w-[140px] truncate">
                                {{ auth()->user()?->name ?? 'User' }}
                            </span>
                        </button>

                        <div x-show="open" x-cloak
                             @keydown.escape.window="open = false"
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                             x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                             class="absolute right-0 mt-2 w-52 bg-canvas dark:bg-surface-card border border-hairline rounded-[14px] shadow-xl py-1.5 z-50">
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
            <main id="main-content" class="flex-1 p-4 sm:p-6 lg:p-8">
                {{ $slot }}
            </main>
        </div>
    </div>

    @livewireScripts
</body>
</html>
