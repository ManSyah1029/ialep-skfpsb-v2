{{-- Any storefront component can show this with $this->dispatch('catalog-toast', type: ..., message: ...). --}}
<div x-data="{
        open: false,
        type: 'success',
        message: '',
        _timer: null,
        showToast(detail) {
            this.type = detail?.type || 'success';
            this.message = detail?.message || '';
            this.open = Boolean(this.message);
            clearTimeout(this._timer);
            if (this.open && this.type === 'success') {
                this._timer = setTimeout(() => { this.open = false; }, 6000);
            }
        }
     }"
     @catalog-toast.window="showToast($event.detail)"
     role="status"
     aria-live="polite"
     class="fixed bottom-4 right-4 left-4 sm:left-auto sm:w-96 z-50 pointer-events-none">
    <div x-show="open"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 translate-y-2"
         :class="type === 'error'
            ? 'bg-red-50 dark:bg-red-950 border-red-200 dark:border-red-800/80 text-error'
            : 'glass border-emerald-300 dark:border-emerald-700/70 text-ink'"
         class="pointer-events-auto border rounded-lg pl-4 pr-1.5 py-1.5 shadow-lg flex items-center justify-between gap-2 text-sm">
        <span class="font-medium leading-snug py-1.5" x-text="message"></span>
        <div class="flex items-center flex-shrink-0">
            <a x-show="type === 'success'" href="{{ route('cart.index') }}" class="min-h-[44px] px-2 inline-flex items-center font-semibold text-primary dark:text-emerald-400 underline underline-offset-4 whitespace-nowrap">
                View Cart
            </a>
            <button type="button" @click="open = false" aria-label="Dismiss message" class="w-11 h-11 inline-flex items-center justify-center rounded-lg hover:bg-surface-soft text-muted hover:text-ink">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" d="M18 6 6 18M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </div>
</div>
