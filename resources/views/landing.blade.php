@component('layouts.storefront', ['title' => 'Marketplace'])
    <section class="max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
        <div class="max-w-2xl">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-surface-soft border border-hairline text-xs font-semibold text-ink mb-4">
                <span class="w-2 h-2 rounded-full bg-primary"></span>
                SKFPSB Commercial Storefront
            </span>
            <h1 class="text-[28px] sm:text-[34px] font-bold tracking-tight text-ink leading-tight">
                Sabah Agro-Livestock Supply &amp; Direct Estate Distribution
            </h1>
            <p class="mt-3 text-base text-body leading-relaxed">
                Phase 1 base storefront layout is active. Browse animal feed, organic fertilizers, palm-based products, processed beef, or submit a live cattle purchase request.
            </p>
            <div class="mt-6 flex flex-wrap items-center gap-3">
                <a href="#catalog" class="px-6 py-3 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium transition-colors">
                    Browse Catalog
                </a>
                <a href="{{ route('dashboard') }}" class="px-6 py-3 rounded-lg bg-canvas border border-ink text-ink hover:bg-surface-soft text-sm font-medium transition-colors">
                    Preview Internal Dashboard
                </a>
            </div>
        </div>

        <div class="mt-12 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach ([
                ['name' => 'Animal Feed & Pellets', 'unit' => 'SK Feedlot', 'price' => 'RM 68.00 / bag'],
                ['name' => 'Organic Palm Fertilizer', 'unit' => 'Ladang Sungai Balung', 'price' => 'RM 95.00 / bag'],
                ['name' => 'Processed Beef Cuts', 'unit' => 'Sungai Kawa', 'price' => 'RM 38.00 / kg'],
                ['name' => 'Live Cattle Inquiry', 'unit' => 'SKUC Breedlot', 'price' => 'Custom Quote'],
            ] as $item)
                <div class="bg-surface-card border border-hairline rounded-[14px] p-4 hover:shadow-[rgba(0,0,0,0.02)_0_0_0_1px,rgba(0,0,0,0.04)_0_2px_6px_0,rgba(0,0,0,0.1)_0_4px_8px_0] transition-shadow">
                    <div class="aspect-[4/3] rounded-[10px] bg-surface-soft border border-hairline-soft flex items-center justify-center text-xs font-medium text-muted mb-3">
                        Product Image Placeholder
                    </div>
                    <h2 class="text-base font-semibold text-ink">{{ $item['name'] }}</h2>
                    <p class="text-sm text-muted">{{ $item['unit'] }}</p>
                    <p class="mt-2 text-sm font-semibold text-ink">{{ $item['price'] }}</p>
                </div>
            @endforeach
        </div>
    </section>
@endcomponent
