@php($reserveMinutes = max(1, (int) \App\Models\GeneralSetting::getValue('stock_reservation_minutes', 5)))
@component('layouts.storefront', ['title' => 'Checkout Cancelled'])
    <section class="max-w-xl mx-auto px-4 py-16 text-center space-y-4">
        <h1 class="text-2xl font-bold text-ink">Payment Cancelled</h1>
        <p class="text-sm text-body">
            Your online payment was not completed. Unpaid reservations automatically release after {{ $reserveMinutes }} {{ \Illuminate\Support\Str::plural('minute', $reserveMinutes) }}.
        </p>
        <div class="flex justify-center gap-3 pt-2">
            <a href="{{ route('customer.orders') }}" class="px-5 py-2.5 rounded-lg bg-ink dark:bg-slate-700 text-on-dark dark:text-slate-100 text-sm font-semibold hover:bg-body dark:hover:bg-slate-600 transition-colors">My Orders</a>
            <a href="{{ route('catalog.index') }}" class="px-5 py-2.5 rounded-lg border border-hairline text-sm font-medium text-ink hover:bg-surface-soft">Back to Catalog</a>
        </div>
    </section>
@endcomponent
