<nav aria-label="Account sections" class="flex flex-wrap items-center gap-2 border-b border-hairline pb-3">
    @php
        $tabs = [
            ['label' => 'My Orders', 'route' => 'customer.orders', 'active' => request()->routeIs('customer.orders')],
            ['label' => 'Address Book', 'route' => 'addresses.index', 'active' => request()->routeIs('addresses.index')],
            ['label' => 'Profile', 'route' => 'profile', 'active' => request()->routeIs('profile')],
        ];
    @endphp
    @foreach ($tabs as $tab)
        <a href="{{ route($tab['route']) }}"
           @if ($tab['active']) aria-current="page" @endif
           class="min-h-[44px] sm:min-h-0 sm:h-9 px-4 rounded-full text-sm font-semibold inline-flex items-center transition-colors {{ $tab['active'] ? 'bg-ink text-on-dark' : 'bg-surface-soft text-ink hover:bg-surface-strong border border-hairline' }}">
            {{ $tab['label'] }}
        </a>
    @endforeach
</nav>
