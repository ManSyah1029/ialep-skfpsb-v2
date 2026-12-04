<div class="max-w-3xl mx-auto space-y-6">
    <section class="bg-canvas border border-hairline rounded-[14px] p-6">
        <h2 class="text-lg font-semibold text-ink">General Platform Settings</h2>
        <p class="mt-1 text-sm text-muted">Configure SKFPSB organization details, inventory thresholds, and checkout stock reservation windows.</p>

        @if (session('status'))
            <div class="mt-4 px-4 py-3 rounded-lg bg-surface-soft border border-hairline text-sm font-medium text-ink">
                {{ session('status') }}
            </div>
        @endif

        <form wire:submit="saveSettings" class="mt-6 space-y-6">
            <div class="space-y-4">
                <h3 class="text-sm font-semibold text-ink border-b border-hairline-soft pb-2">Company Information</h3>

                <div>
                    <label for="company-name" class="block text-sm font-medium text-ink mb-1.5">Company name</label>
                    <input id="company-name" type="text" wire:model="company_name"
                           class="w-full h-11 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                    @error('company_name') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="company-address" class="block text-sm font-medium text-ink mb-1.5">Company address</label>
                    <textarea id="company-address" rows="2" wire:model="company_address"
                              class="w-full px-3.5 py-2.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none"></textarea>
                    @error('company_address') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="company-phone" class="block text-sm font-medium text-ink mb-1.5">Contact phone</label>
                        <input id="company-phone" type="tel" wire:model="company_phone" aria-describedby="company-contact-hint"
                               class="w-full h-11 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                        @error('company_phone') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="company-email" class="block text-sm font-medium text-ink mb-1.5">Contact email</label>
                        <input id="company-email" type="email" wire:model="company_email" aria-describedby="company-contact-hint"
                               class="w-full h-11 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                        @error('company_email') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                    </div>
                </div>
                <p id="company-contact-hint" class="text-xs text-muted">Customers see these on the storefront, the log in page, and receipts. A blank field is hidden.</p>
            </div>

            <div class="space-y-4">
                <h3 class="text-sm font-semibold text-ink border-b border-hairline-soft pb-2">Storefront Delivery</h3>

                <div>
                    <label for="delivery-note" class="block text-sm font-medium text-ink mb-1.5">Delivery terms</label>
                    <textarea id="delivery-note" rows="2" maxlength="200" wire:model="delivery_note" aria-describedby="delivery-note-hint"
                              class="w-full px-3.5 py-2.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none"></textarea>
                    <p id="delivery-note-hint" class="mt-1 text-xs text-muted">Shown on product, cart, and checkout pages. State the areas, cost, and time. If blank, customers see "No delivery fee is added at checkout."</p>
                    @error('delivery_note') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="delivery-coverage" class="block text-sm font-medium text-ink mb-1.5">Delivery coverage</label>
                    <input id="delivery-coverage" type="text" maxlength="300" wire:model="delivery_coverage"
                           class="w-full h-11 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                    @error('delivery_coverage') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="operating-hours" class="block text-sm font-medium text-ink mb-1.5">Support hours</label>
                        <input id="operating-hours" type="text" maxlength="150" wire:model="operating_hours"
                               class="w-full h-11 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                        @error('operating_hours') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="delivery-lead-time" class="block text-sm font-medium text-ink mb-1.5">Delivery lead time</label>
                        <input id="delivery-lead-time" type="text" maxlength="300" wire:model="delivery_lead_time"
                               class="w-full h-11 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                        @error('delivery_lead_time') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="return-policy-summary" class="block text-sm font-medium text-ink mb-1.5">Return &amp; refund policy summary</label>
                    <textarea id="return-policy-summary" rows="2" maxlength="300" wire:model="return_policy_summary"
                              class="w-full px-3.5 py-2.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none"></textarea>
                    @error('return_policy_summary') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="space-y-4">
                <h3 class="text-sm font-semibold text-ink border-b border-hairline-soft pb-2">Inventory &amp; Checkout Controls</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="low-stock" class="block text-sm font-medium text-ink mb-1.5">Default low-stock threshold</label>
                        <input id="low-stock" type="number" min="1" wire:model="default_low_stock_threshold"
                               class="w-full h-11 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink tabular-nums focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                        <p class="mt-1 text-xs text-muted">Minimum quantity before triggering Module 5 low-stock alerts.</p>
                        @error('default_low_stock_threshold') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="reservation-minutes" class="block text-sm font-medium text-ink mb-1.5">Stock reservation expiry (minutes)</label>
                        <input id="reservation-minutes" type="number" min="1" max="60" wire:model="stock_reservation_minutes"
                               class="w-full h-11 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink tabular-nums focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                        <p class="mt-1 text-xs text-muted">Default: 5 minutes for pending Stripe (Card / Apple Pay / GrabPay) checkouts.</p>
                        @error('stock_reservation_minutes') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" wire:loading.attr="disabled" wire:target="saveSettings"
                        class="h-10 px-6 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium transition-colors disabled:opacity-60">
                    <span wire:loading.remove wire:target="saveSettings">Save Settings</span>
                    <span wire:loading wire:target="saveSettings">Saving...</span>
                </button>
            </div>
        </form>
    </section>
</div>
