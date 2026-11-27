<section class="max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 space-y-8">
    <div class="space-y-4">
        <div class="max-w-2xl">
            <h1 class="text-[28px] sm:text-[32px] font-bold tracking-tight text-ink">Live Cattle Purchase Requests</h1>
            <p class="mt-2.5 text-base text-body leading-relaxed">
                Browse active cattle across SKFPSB estates and submit a formal B2B or retail purchase inquiry for custom quotation.
            </p>
        </div>

        <ol class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
            <li class="px-4 py-3 rounded-[10px] bg-surface-soft border border-hairline">
                <span class="font-semibold text-ink block">1. Choose Animal or Herd</span>
                <span class="text-muted">Select an ear-tagged animal below or request by category.</span>
            </li>
            <li class="px-4 py-3 rounded-[10px] bg-surface-soft border border-hairline">
                <span class="font-semibold text-ink block">2. Submit Inquiry</span>
                <span class="text-muted">Specify headcount, target delivery date, and notes.</span>
            </li>
            <li class="px-4 py-3 rounded-[10px] bg-surface-soft border border-hairline">
                <span class="font-semibold text-ink block">3. Receive Custom Quote</span>
                <span class="text-muted">SKFPSB operations team replies within 1-2 business days.</span>
            </li>
        </ol>
    </div>

    @if (session('status'))
        <div role="status" aria-live="polite"
             x-data="{ show: true }" x-show="show"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="px-4 py-3 rounded-[10px] bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-sm font-medium text-emerald-900 dark:text-emerald-200 flex items-center gap-2">
            <svg class="w-4 h-4 text-emerald-700 dark:text-emerald-400 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
            </svg>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <!-- Public Available Cattle List -->
        <div class="lg:col-span-7 bg-surface-card border border-hairline rounded-[14px] overflow-hidden">
            <div class="px-5 py-4 border-b border-hairline space-y-3">
                <div>
                    <h2 class="text-base font-semibold text-ink">Available Active Cattle ({{ $availableCattle->total() }})</h2>
                    <p class="text-xs text-muted">Select an animal to prefill your purchase request, or submit a general herd inquiry.</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <input type="search"
                           wire:model.live.debounce.300ms="search"
                           placeholder="Search ear tag or breed..."
                           aria-label="Search cattle by ear tag or breed"
                           class="h-11 sm:h-10 px-3 rounded-lg border border-hairline bg-canvas text-xs text-ink placeholder:text-muted focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">

                    <div class="relative">
                        <select wire:model.live="unitFilter" aria-label="Filter by estate"
                                class="select-clean appearance-none w-full pl-3 pr-8 py-2.5 sm:py-2 leading-5 rounded-lg border border-hairline bg-canvas text-xs text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                            <option value="">All Estates</option>
                            @foreach ($units as $unit)
                                <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                            @endforeach
                        </select>
                        <svg class="w-4 h-4 text-muted pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                        </svg>
                    </div>

                    <div class="relative">
                        <select wire:model.live="categoryFilter" aria-label="Filter by cattle category"
                                class="select-clean appearance-none w-full pl-3 pr-8 py-2.5 sm:py-2 leading-5 rounded-lg border border-hairline bg-canvas text-xs text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                            <option value="">All Categories</option>
                            <option value="bull">Bull</option>
                            <option value="cow">Cow</option>
                            <option value="heifer">Heifer</option>
                            <option value="steer">Steer</option>
                            <option value="calf">Calf</option>
                        </select>
                        <svg class="w-4 h-4 text-muted pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                        </svg>
                    </div>
                </div>
            </div>

            @if ($selectedAnimal)
                <div class="px-4 py-2.5 bg-primary/5 dark:bg-primary/10 border-b border-hairline flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="font-medium text-ink">
                        Selected: <strong class="tabular-nums">{{ $selectedAnimal->tag_number }}</strong> ({{ ucfirst($selectedAnimal->category) }})
                    </span>
                    <div class="flex items-center gap-3">
                        <a href="#lcr-request-form" class="lg:hidden font-semibold text-primary dark:text-emerald-400 hover:underline">Jump to form</a>
                        <button type="button" wire:click="clearAnimalSelection" class="font-medium text-muted hover:text-ink">Clear</button>
                    </div>
                </div>
            @endif

            <!-- Mobile Card Layout -->
            <div x-auto-animate
                 wire:loading.class="opacity-60 pointer-events-none"
                 wire:target="search,unitFilter,categoryFilter,gotoPage,previousPage,nextPage"
                 class="md:hidden divide-y divide-hairline-soft transition-opacity duration-150">
                @forelse ($availableCattle as $animal)
                    <div wire:key="mobile-cattle-{{ $animal->id }}"
                         class="p-4 flex items-center justify-between gap-3 transition-colors duration-150 {{ $cattle_id === $animal->id ? 'bg-primary/5 dark:bg-primary/10' : '' }}">
                        <div class="min-w-0 space-y-1">
                            <p class="font-semibold text-sm text-ink tabular-nums">{{ $animal->tag_number }}</p>
                            <p class="text-xs text-body">{{ ucfirst($animal->category) }} &middot; {{ $animal->breed }}</p>
                            <p class="text-xs text-muted tabular-nums">
                                {{ $animal->current_weight_kg ? number_format((float) $animal->current_weight_kg, 0) . ' kg' : '-' }} &middot; {{ $animal->operatingUnit->name }}
                            </p>
                        </div>
                        <button type="button" wire:click="selectAnimal({{ $animal->id }}, '{{ $animal->category }}')"
                                class="min-h-[44px] px-4 rounded-lg text-xs font-semibold flex-shrink-0 motion-safe:transition-all duration-150 active:scale-[0.98] {{ $cattle_id === $animal->id ? 'bg-ink text-on-dark' : 'border border-hairline text-ink hover:border-ink' }}">
                            {{ $cattle_id === $animal->id ? 'Selected' : 'Select' }}
                        </button>
                    </div>
                @empty
                    <p class="p-6 text-center text-sm text-muted">No active cattle match your filters.</p>
                @endforelse
            </div>

            <!-- Desktop Table -->
            <div wire:loading.class="opacity-60 pointer-events-none"
                 wire:target="search,unitFilter,categoryFilter,gotoPage,previousPage,nextPage"
                 class="hidden md:block overflow-x-auto transition-opacity duration-150">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-hairline bg-surface-soft text-xs font-semibold text-muted uppercase tracking-wider">
                            <th class="px-4 py-3">Tag No</th>
                            <th class="px-4 py-3">Category / Breed</th>
                            <th class="px-4 py-3">Weight</th>
                            <th class="px-4 py-3">Estate</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hairline-soft text-sm">
                        @forelse ($availableCattle as $animal)
                            <tr class="transition-colors {{ $cattle_id === $animal->id ? 'bg-primary/5 dark:bg-primary/10' : 'hover:bg-surface-soft/50' }}">
                                <td class="px-4 py-3 font-semibold text-ink tabular-nums">{{ $animal->tag_number }}</td>
                                <td class="px-4 py-3 text-body">{{ ucfirst($animal->category) }} &middot; {{ $animal->breed }}</td>
                                <td class="px-4 py-3 tabular-nums text-ink">{{ $animal->current_weight_kg ? number_format((float) $animal->current_weight_kg, 0) . ' kg' : '-' }}</td>
                                <td class="px-4 py-3 text-xs text-muted">{{ $animal->operatingUnit->name }}</td>
                                <td class="px-4 py-3 text-right">
                                    <button type="button" wire:click="selectAnimal({{ $animal->id }}, '{{ $animal->category }}')"
                                            class="h-8 px-3 rounded-lg text-xs font-semibold transition-colors {{ $cattle_id === $animal->id ? 'bg-ink text-on-dark' : 'border border-hairline hover:border-ink text-ink' }}">
                                        {{ $cattle_id === $animal->id ? 'Selected' : 'Select' }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-muted">No active cattle match your filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($availableCattle->hasPages())
                <div class="px-5 py-3.5 border-t border-hairline-soft">
                    {{ $availableCattle->links() }}
                </div>
            @endif
        </div>

        <!-- Request Submission Form -->
        <div id="lcr-request-form" class="lg:col-span-5 bg-surface-card border border-hairline rounded-[14px] p-6 space-y-4 lg:sticky lg:top-28">
            <h2 class="text-lg font-semibold text-ink">Submit Purchase Request</h2>

            @auth
                <form wire:submit="submitRequest" class="space-y-4">
                    <div>
                        <span class="block text-xs font-semibold text-ink mb-1">Request Scope</span>
                        @if ($selectedAnimal)
                            <div class="px-3.5 py-2.5 rounded-lg bg-primary/5 dark:bg-primary/10 border border-primary/25 flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <p class="font-semibold text-ink tabular-nums">{{ $selectedAnimal->tag_number }}</p>
                                    <p class="text-muted">{{ ucfirst($selectedAnimal->category) }} &middot; {{ $selectedAnimal->breed }}</p>
                                </div>
                                <button type="button" wire:click="clearAnimalSelection"
                                        class="px-2.5 py-1 rounded-md border border-hairline bg-canvas text-xs font-medium text-ink hover:border-ink flex-shrink-0">
                                    Switch to General Herd
                                </button>
                            </div>
                        @else
                            <div class="px-3.5 py-2.5 rounded-lg bg-surface-soft border border-hairline text-xs text-body">
                                <span class="font-semibold text-ink">General Herd Request</span> (Any matching animal), or click Select on a specific animal from the table.
                            </div>
                        @endif
                        @error('cattle_id') <p role="alert" class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="lcr-cat" class="block text-xs font-semibold text-ink mb-1">Category</label>
                            <div class="relative">
                                <select id="lcr-cat" wire:model="requested_category"
                                        class="select-clean appearance-none w-full pl-3 pr-8 py-2.5 leading-5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                                    <option value="bull">Bull</option>
                                    <option value="cow">Cow</option>
                                    <option value="heifer">Heifer</option>
                                    <option value="steer">Steer</option>
                                    <option value="calf">Calf</option>
                                </select>
                                <svg class="w-4 h-4 text-muted pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                                </svg>
                            </div>
                            @error('requested_category') <p role="alert" class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="lcr-qty" class="block text-xs font-semibold text-ink mb-1">Quantity (Head)</label>
                            <input id="lcr-qty"
                                   type="number"
                                   min="1"
                                   max="{{ $cattle_id ? 1 : 100 }}"
                                   @readonly((bool) $cattle_id)
                                   wire:model="quantity"
                                   class="no-spinner w-full h-11 px-3 rounded-lg border border-hairline text-sm text-ink tabular-nums focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none {{ $cattle_id ? 'bg-surface-soft text-muted cursor-not-allowed' : 'bg-canvas' }}">
                            @if ($cattle_id)
                                <p class="mt-1 text-[11px] text-muted">Locked to 1 head for a specific ear-tagged animal.</p>
                            @endif
                            @error('quantity') <p role="alert" class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="lcr-date" class="block text-xs font-semibold text-ink mb-1">Preferred Delivery / Pickup Date</label>
                        <input id="lcr-date" type="date" min="{{ date('Y-m-d') }}" wire:model="preferred_delivery_date" class="w-full h-11 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                        @error('preferred_delivery_date') <p role="alert" class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="lcr-notes" class="block text-xs font-semibold text-ink mb-1">Notes / Purpose</label>
                        <textarea id="lcr-notes" rows="3" wire:model="customer_notes" placeholder="Specify target weight range or delivery location..."
                                  class="w-full px-3 py-2 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none"></textarea>
                        @error('customer_notes') <p role="alert" class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" wire:loading.attr="disabled" wire:target="submitRequest" class="w-full h-12 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold transition-colors disabled:opacity-60">
                        <span wire:loading.remove wire:target="submitRequest">Submit Request</span>
                        <span wire:loading wire:target="submitRequest">Submitting...</span>
                    </button>
                    <p class="text-xs text-muted text-center">Custom quotation issued within 1-2 business days.</p>
                </form>
            @else
                <div class="border-t border-hairline-soft pt-4 space-y-3">
                    @if ($selectedAnimal)
                        <p class="px-3 py-2 rounded-lg bg-primary/5 dark:bg-primary/10 border border-primary/20 text-xs text-ink">
                            Selected animal: <strong class="tabular-nums">{{ $selectedAnimal->tag_number }}</strong> ({{ ucfirst($selectedAnimal->category) }} &middot; {{ $selectedAnimal->breed }})
                        </p>
                    @endif
                    <p class="text-sm text-body text-pretty">Please log in or register as a commercial customer to submit a Live Cattle Purchase Request.</p>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('login', ['intended' => 'live-cattle']) }}" class="min-h-[44px] sm:min-h-0 sm:h-10 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-xs font-semibold inline-flex items-center">Log in</a>
                        <a href="{{ route('register', ['intended' => 'live-cattle']) }}" class="min-h-[44px] sm:min-h-0 sm:h-10 px-4 rounded-lg border border-ink text-ink text-xs font-semibold inline-flex items-center hover:bg-surface-soft">Register</a>
                    </div>
                </div>
            @endauth
        </div>
    </div>

    @auth
        @if ($myRequests->isNotEmpty())
            <section class="bg-surface-card border border-hairline rounded-[14px] overflow-hidden">
                <div class="px-5 py-4 border-b border-hairline">
                    <h2 class="text-base font-semibold text-ink">My Request History</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-hairline bg-surface-soft text-xs font-semibold text-muted uppercase tracking-wider">
                                <th class="px-5 py-3">Request No</th>
                                <th class="px-5 py-3">Category / Animal</th>
                                <th class="px-5 py-3">Qty</th>
                                <th class="px-5 py-3">Quoted Price</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3">Review Notes</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline-soft text-sm">
                            @foreach ($myRequests as $req)
                                <tr>
                                    <td class="px-5 py-3 font-semibold text-ink tabular-nums">{{ $req->request_no }}</td>
                                    <td class="px-5 py-3 text-body">
                                        {{ ucfirst($req->requested_category) }}
                                        {{ $req->cattle ? "({$req->cattle->tag_number})" : '' }}
                                    </td>
                                    <td class="px-5 py-3 tabular-nums text-ink">{{ $req->quantity }}</td>
                                    <td class="px-5 py-3 tabular-nums font-semibold text-ink">
                                        {{ $req->quoted_price ? 'RM ' . number_format((float) $req->quoted_price, 2) : 'Pending quote' }}
                                    </td>
                                    <td class="px-5 py-3">
                                        <x-status-badge :tone="match($req->status) { 'approved', 'completed' => 'emerald', 'rejected', 'cancelled' => 'crimson', default => 'amber' }">
                                            {{ ucfirst($req->status) }}
                                        </x-status-badge>
                                    </td>
                                    <td class="px-5 py-3 text-xs text-muted">{{ $req->admin_notes ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    @endauth
</section>
