@component('layouts.storefront', ['title' => 'Checkout'])
    <section class="max-w-xl mx-auto px-4 py-16 text-center space-y-4">
        <h1 class="text-2xl font-bold text-ink">Checkout (Phase 6)</h1>
        <p class="text-sm text-body">
            Stripe FPX/Card payment, 5-minute stock reservation holds, and Cash on Delivery (COD) will be enabled in Phase 6.
        </p>
        <a href="{{ route('cart.index') }}" class="inline-flex items-center px-5 py-2.5 rounded-lg border border-ink text-sm font-medium text-ink hover:bg-surface-soft">
            Back to Shopping Cart
        </a>
    </section>
@endcomponent
