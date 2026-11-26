@component('layouts.storefront', ['title' => 'Order Placed'])
    <section class="max-w-xl mx-auto px-4 py-16 text-center space-y-4">
        <div class="w-12 h-12 rounded-full bg-surface-soft dark:bg-slate-800 border border-hairline dark:border-slate-700 mx-auto flex items-center justify-center text-ink dark:text-slate-100">
            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
            </svg>
        </div>
        <h1 class="text-2xl font-bold text-ink dark:text-slate-100">Order Received</h1>
        <p class="text-sm text-body dark:text-slate-300">
            Reference: <strong class="tabular-nums">{{ request('order') ?? 'Confirmed' }}</strong>. You can track payment and fulfillment status in your order history.
        </p>
        <div class="flex justify-center gap-3 pt-2">
            <a href="{{ route('customer.orders') }}" class="px-5 py-2.5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold">View My Orders</a>
            <a href="{{ route('catalog.index') }}" class="px-5 py-2.5 rounded-lg border border-hairline dark:border-slate-700 text-sm font-medium text-ink dark:text-slate-100">Continue Shopping</a>
        </div>
    </section>
@endcomponent
