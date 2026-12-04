<section x-data="{ formVisible: false }" class="max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8 pt-6 sm:pt-12 pb-24 lg:pb-14 space-y-6 sm:space-y-8">
    <div class="space-y-4">
        <div class="max-w-2xl">
            <h1 class="text-2xl sm:text-[32px] font-bold tracking-tight text-ink leading-tight">Live Cattle Purchase Requests</h1>
            <p class="mt-2 sm:mt-2.5 text-sm sm:text-base text-body leading-relaxed text-pretty">
                Browse market-ready cattle across SKFPSB estates and submit a formal B2B or retail purchase inquiry for custom quotation.
            </p>
        </div>

        <ol class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
            <li class="px-4 py-3 rounded-[10px] bg-surface-soft border border-hairline">
                <span class="font-semibold text-ink block">1. Choose Animal or Herd</span>
                <span class="text-muted text-pretty">Select an ear-tagged animal below or request by category.</span>
            </li>
            <li class="px-4 py-3 rounded-[10px] bg-surface-soft border border-hairline">
                <span class="font-semibold text-ink block">2. Submit Inquiry</span>
                <span class="text-muted text-pretty">Specify headcount, target delivery date, and notes.</span>
            </li>
            <li class="px-4 py-3 rounded-[10px] bg-surface-soft border border-hairline">
                <span class="font-semibold text-ink block">3. Review &amp; Accept Quote</span>
                <span class="text-muted text-pretty">Updates and price quotes appear in your Live Cattle Requests tracker below within 1-2 working days.</span>
            </li>
        </ol>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <!-- Public Available Cattle List -->
        <div class="lg:col-span-7 bg-surface-card border border-hairline rounded-card overflow-hidden">
            <div class="px-5 py-4 border-b border-hairline space-y-3">
                <div>
                    <h2 class="text-base font-semibold text-ink">Available Market-Ready Cattle ({{ $availableCattle->total() }})</h2>
                    <p class="text-xs text-muted">Select an animal to prefill your purchase request, or submit a general herd inquiry.</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <input type="search"
                           wire:model.live.debounce.300ms="search"
                           placeholder="Search ear tag or breed..."
                           aria-label="Search cattle by ear tag or breed"
                           class="h-11 sm:h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm sm:text-xs text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">

                    <div class="relative">
                        <select wire:model.live="unitFilter" aria-label="Filter by estate"
                                class="select-clean appearance-none w-full py-[10px] sm:py-[8px] pl-3 pr-8 leading-6 rounded-lg border border-hairline bg-canvas text-sm sm:text-xs text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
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
                                class="select-clean appearance-none w-full py-[10px] sm:py-[8px] pl-3 pr-8 leading-6 rounded-lg border border-hairline bg-canvas text-sm sm:text-xs text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                            <option value="">All Categories</option>
                            <option value="bull">Bull</option>
                            <option value="cow">Cow</option>
                            <option value="heifer">Heifer</option>
                            <option value="steer">Steer</option>
                        </select>
                        <svg class="w-4 h-4 text-muted pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Mobile Card Layout -->
            <div wire:loading.class="opacity-60 pointer-events-none"
                 wire:target="search,unitFilter,categoryFilter,gotoPage,previousPage,nextPage"
                 class="md:hidden divide-y divide-hairline-soft transition-opacity duration-150">
                @forelse ($availableCattle as $animal)
                    <div wire:key="mobile-cattle-{{ $animal->id }}"
                         class="p-4 flex items-center justify-between gap-3 transition-colors duration-150 {{ $cattle_id === $animal->id ? 'bg-primary/5 dark:bg-primary/10' : '' }}">
                        <div class="min-w-0 space-y-1">
                            <p class="font-semibold text-sm text-ink tabular-nums">{{ $animal->tag_number }}</p>
                            <p class="text-xs text-body">{{ ucfirst($animal->category) }} &middot; {{ $animal->breed }}</p>
                            <p class="text-xs text-body tabular-nums">{{ ucfirst($animal->gender) }}, {{ $animal->age_label ?? 'age not recorded' }}</p>
                            <p class="text-xs text-muted tabular-nums">{{ $animal->lineage_label }}</p>
                            <p class="text-xs text-muted tabular-nums">
                                {{ $animal->current_weight_kg ? number_format((float) $animal->current_weight_kg, 0) . ' kg' : 'Weight not recorded' }} &middot; {{ $animal->operatingUnit->name }}
                            </p>
                        </div>
                        <button type="button" wire:click="selectAnimal({{ $animal->id }}, '{{ $animal->category }}')"
                                aria-pressed="{{ $cattle_id === $animal->id ? 'true' : 'false' }}"
                                class="min-h-[44px] px-4 rounded-lg text-sm font-semibold flex-shrink-0 motion-safe:transition duration-150 active:scale-[0.98] {{ $cattle_id === $animal->id ? 'bg-ink text-on-dark' : 'border border-hairline text-ink hover:border-ink' }}">
                            {{ $cattle_id === $animal->id ? 'Selected' : 'Select' }}<span class="sr-only"> {{ $animal->tag_number }}</span>
                        </button>
                    </div>
                @empty
                    <p class="p-6 text-center text-sm text-muted">No market-ready cattle match your filters. Try another estate or category.</p>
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
                            <th class="px-4 py-3">Sex / Age</th>
                            <th class="px-4 py-3">Weight</th>
                            <th class="px-4 py-3">Estate</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hairline-soft text-sm">
                        @forelse ($availableCattle as $animal)
                            <tr wire:key="cattle-{{ $animal->id }}" class="transition-colors {{ $cattle_id === $animal->id ? 'bg-primary/5 dark:bg-primary/10' : 'hover:bg-surface-soft/50' }}">
                                <td class="px-4 py-3 font-semibold text-ink tabular-nums whitespace-nowrap">{{ $animal->tag_number }}</td>
                                <td class="px-4 py-3 text-body">
                                    {{ ucfirst($animal->category) }}
                                    <span class="block text-xs text-muted">{{ $animal->breed }}</span>
                                    <span class="block text-[11px] text-muted tabular-nums">{{ $animal->lineage_label }}</span>
                                </td>
                                <td class="px-4 py-3 text-body whitespace-nowrap">{{ ucfirst($animal->gender) }} <span class="block text-xs text-muted tabular-nums">{{ $animal->age_label ?? 'Not recorded' }}</span></td>
                                <td class="px-4 py-3 tabular-nums text-ink whitespace-nowrap">{{ $animal->current_weight_kg ? number_format((float) $animal->current_weight_kg, 0) . ' kg' : '-' }}</td>
                                <td class="px-4 py-3 text-xs text-muted">{{ $animal->operatingUnit->name }}</td>
                                <td class="px-4 py-3 text-right">
                                    <button type="button" wire:click="selectAnimal({{ $animal->id }}, '{{ $animal->category }}')"
                                            aria-pressed="{{ $cattle_id === $animal->id ? 'true' : 'false' }}"
                                            class="h-9 px-3 rounded-lg text-xs font-semibold transition-colors {{ $cattle_id === $animal->id ? 'bg-ink text-on-dark' : 'border border-hairline hover:border-ink text-ink' }}">
                                        {{ $cattle_id === $animal->id ? 'Selected' : 'Select' }}<span class="sr-only"> {{ $animal->tag_number }}</span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-sm text-muted">No market-ready cattle match your filters. Try another estate or category.</td>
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

        <!-- Request Submission Form / Submitted Confirmation -->
        <div id="lcr-request-form"
             x-intersect:enter="formVisible = true"
             x-intersect:leave="formVisible = false"
             class="scroll-mt-24 lg:col-span-5 bg-surface-card border border-hairline rounded-card p-5 sm:p-6 space-y-4 lg:sticky lg:top-28">
            <h2 class="text-lg font-semibold text-ink">Submit Purchase Request</h2>

            @auth
                @if ($submittedRequestNo)
                    <div role="status" aria-live="polite"
                         x-data x-init="$el.scrollIntoView({ block: 'nearest' })"
                         class="p-4 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 space-y-3">
                        <div class="flex items-start gap-2.5">
                            <svg class="w-5 h-5 mt-0.5 text-emerald-700 dark:text-emerald-400 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                            <div class="space-y-1 text-sm text-emerald-950 dark:text-emerald-100">
                                <p class="font-bold tabular-nums">Request Submitted: {{ $submittedRequestNo }}</p>
                                @if ($submittedSummary)
                                    <p class="text-xs font-medium">{{ $submittedSummary }}</p>
                                @endif
                                <p class="text-xs text-emerald-900 dark:text-emerald-200">
                                    Updates and price quotes appear in your Live Cattle Requests tracker below within 1-2 working days.
                                </p>
                            </div>
                        </div>
                        <button type="button"
                                wire:click="startNewRequest"
                                class="w-full h-11 rounded-lg border border-emerald-700 dark:border-emerald-500 text-xs font-semibold text-emerald-900 dark:text-emerald-200 hover:bg-emerald-100 dark:hover:bg-emerald-900/50 transition-colors">
                            Submit Another Request
                        </button>
                    </div>
                @else
                    <form wire:submit="submitRequest" class="space-y-4">
                        <div>
                            <span class="block text-xs font-semibold text-ink mb-1">Request Scope</span>
                            @if ($selectedAnimal)
                                <div class="px-3.5 py-2.5 rounded-lg bg-primary/5 dark:bg-primary/10 flex items-center justify-between gap-2 text-xs">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-ink tabular-nums">{{ $selectedAnimal->tag_number }}</p>
                                        <p class="text-muted">{{ ucfirst($selectedAnimal->category) }} &middot; {{ $selectedAnimal->breed }}</p>
                                    </div>
                                    <button type="button" wire:click="clearAnimalSelection"
                                            class="min-h-[44px] sm:min-h-0 sm:h-8 px-2.5 rounded-md border border-hairline bg-canvas text-xs font-medium text-ink hover:border-ink flex-shrink-0">
                                        Switch to General Herd
                                    </button>
                                </div>
                            @else
                                <div class="px-3.5 py-2.5 rounded-lg bg-surface-soft text-xs text-body">
                                    <span class="font-semibold text-ink">General Herd Request</span> (any matching animal). To request one animal, choose Select next to its ear tag.
                                </div>
                            @endif
                            @error('cattle_id') <p role="alert" class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="lcr-cat" class="block text-xs font-semibold text-ink mb-1">Category</label>
                                <div class="relative">
                                    <select id="lcr-cat"
                                            wire:model="requested_category"
                                            @disabled((bool) $cattle_id)
                                            class="select-clean appearance-none w-full py-[10px] pl-3 pr-8 leading-6 rounded-lg border border-hairline text-sm focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none {{ $cattle_id ? 'bg-surface-soft text-muted cursor-not-allowed' : 'bg-canvas text-ink' }}">
                                        <option value="bull">Bull</option>
                                        <option value="cow">Cow</option>
                                        <option value="heifer">Heifer</option>
                                        <option value="steer">Steer</option>
                                    </select>
                                    <svg class="w-4 h-4 text-muted pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                                    </svg>
                                </div>
                                @if ($cattle_id)
                                    <p class="mt-1 text-[11px] text-muted">Locked to selected animal's category.</p>
                                @endif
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
                            <input id="lcr-date" type="date" min="{{ now()->addDays(2)->format('Y-m-d') }}" wire:model="preferred_delivery_date" class="w-full h-11 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                            <p class="mt-1 text-[11px] text-muted">Target pickup/delivery date (allow at least 2 working days for quote review).</p>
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
                        <p class="text-xs text-muted text-center">Updates and price quotes appear in your Live Cattle Requests tracker below within 1-2 working days.</p>
                    </form>
                @endif
            @else
                <div class="border-t border-hairline-soft pt-4 space-y-3">
                    @if ($selectedAnimal)
                        <div class="px-3 py-2 rounded-lg bg-primary/5 dark:bg-primary/10 text-xs text-ink flex items-center justify-between gap-2">
                            <p>Selected animal: <strong class="tabular-nums">{{ $selectedAnimal->tag_number }}</strong> ({{ ucfirst($selectedAnimal->category) }} &middot; {{ $selectedAnimal->breed }})</p>
                            <button type="button" wire:click="clearAnimalSelection" class="min-h-[44px] sm:min-h-0 sm:h-8 px-2.5 rounded-md font-medium text-muted hover:text-ink flex-shrink-0">Clear</button>
                        </div>
                    @endif
                    <p class="text-sm text-body text-pretty">Log in or register to send your request. We ask for the category, headcount, preferred date, and any notes.</p>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('login', ['intended' => 'live-cattle']) }}" class="min-h-[44px] sm:min-h-0 sm:h-10 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold inline-flex items-center">Log in</a>
                        <a href="{{ route('register', ['intended' => 'live-cattle']) }}" class="min-h-[44px] sm:min-h-0 sm:h-10 px-4 rounded-lg border border-ink text-ink text-sm font-semibold inline-flex items-center hover:bg-surface-soft">Register</a>
                    </div>
                </div>
            @endauth

            <x-support-contact class="text-xs text-muted" lead="Prefer to ask first?" />
        </div>
    </div>

    @auth
        @if ($myRequests->isNotEmpty())
            <section class="bg-surface-card border border-hairline rounded-card overflow-hidden">
                <div class="px-5 py-4 border-b border-hairline space-y-1">
                    <h2 class="text-base font-semibold text-ink">My Request History</h2>
                    <p class="text-xs text-muted">Track inquiry status, review SKFPSB quotes, and accept or decline offered pricing.</p>
                </div>

                @if (session('quote_status'))
                    <div role="status" aria-live="polite" class="mx-5 mt-4 px-4 py-3 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-xs font-medium text-emerald-900 dark:text-emerald-200">
                        {{ session('quote_status') }}
                    </div>
                @endif

                @if (session('quote_error'))
                    <div role="alert" class="mx-5 mt-4 px-4 py-3 rounded-lg bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800/60 text-xs font-medium text-error">
                        {{ session('quote_error') }}
                    </div>
                @endif

                <!-- Mobile Stacked Cards (< md) -->
                <div class="md:hidden divide-y divide-hairline-soft">
                    @foreach ($myRequests as $req)
                        <div wire:key="mobile-lcr-req-{{ $req->id }}" class="p-4 space-y-2.5 text-sm">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-bold text-ink tabular-nums">{{ $req->request_no }}</p>
                                    <p class="text-xs text-body">
                                        {{ ucfirst($req->requested_category) }}
                                        {{ $req->cattle ? "({$req->cattle->tag_number})" : '(General Herd)' }}
                                        &middot; {{ $req->quantity }} head
                                    </p>
                                </div>
                                <x-status-badge :tone="match($req->status) { 'approved', 'completed' => 'emerald', 'rejected', 'cancelled' => 'crimson', default => 'amber' }">
                                    {{ ucfirst($req->status) }}
                                </x-status-badge>
                            </div>

                            <div class="flex items-baseline justify-between text-xs pt-1">
                                <span class="text-muted">Quoted Price</span>
                                <span class="font-bold text-ink tabular-nums whitespace-nowrap">
                                    {{ $req->quoted_price ? 'RM ' . number_format((float) $req->quoted_price, 2) : 'Pending quote' }}
                                </span>
                            </div>

                            @if ($req->admin_notes)
                                <p class="text-xs text-muted bg-surface-soft px-3 py-2 rounded-lg">{{ $req->admin_notes }}</p>
                            @endif

                            @if ($req->status === 'quoted')
                                <div class="grid grid-cols-2 gap-2 pt-1">
                                    <button type="button"
                                            wire:click="openAcceptQuoteModal({{ $req->id }})"
                                            wire:loading.attr="disabled"
                                            class="min-h-[44px] px-3 rounded-lg border border-primary dark:border-emerald-500/80 text-primary dark:text-emerald-400 hover:bg-primary hover:text-on-primary dark:hover:bg-primary dark:hover:text-on-primary text-xs font-semibold transition-colors">
                                        Accept Quote
                                    </button>
                                    <button type="button"
                                            wire:click="declineQuote({{ $req->id }})"
                                            wire:confirm="Decline quotation for {{ $req->request_no }}?"
                                            wire:loading.attr="disabled"
                                            class="min-h-[44px] px-3 rounded-lg border border-error text-error hover:bg-red-50 dark:hover:bg-red-950/40 text-xs font-semibold">
                                        Decline
                                    </button>
                                </div>
                            @elseif ($req->status === 'pending')
                                <div class="pt-1">
                                    <button type="button"
                                            wire:click="cancelRequest({{ $req->id }})"
                                            wire:confirm="Cancel pending request {{ $req->request_no }}?"
                                            wire:loading.attr="disabled"
                                            class="min-h-[44px] px-3.5 rounded-lg border border-hairline hover:border-ink text-xs font-semibold text-ink">
                                        Cancel Request
                                    </button>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                <!-- Desktop Table (>= md) -->
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-hairline bg-surface-soft text-xs font-semibold text-muted uppercase tracking-wider">
                                <th class="px-5 py-3">Request No</th>
                                <th class="px-5 py-3">Category / Animal</th>
                                <th class="px-5 py-3">Qty</th>
                                <th class="px-5 py-3">Quoted Price</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3">Review Notes</th>
                                <th class="px-5 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline-soft text-sm">
                            @foreach ($myRequests as $req)
                                <tr wire:key="desktop-lcr-req-{{ $req->id }}">
                                    <td class="px-5 py-3 font-semibold text-ink tabular-nums whitespace-nowrap">{{ $req->request_no }}</td>
                                    <td class="px-5 py-3 text-body">
                                        {{ ucfirst($req->requested_category) }}
                                        {{ $req->cattle ? "({$req->cattle->tag_number})" : '' }}
                                    </td>
                                    <td class="px-5 py-3 tabular-nums text-ink">{{ $req->quantity }}</td>
                                    <td class="px-5 py-3 tabular-nums font-semibold text-ink whitespace-nowrap">
                                        {{ $req->quoted_price ? 'RM ' . number_format((float) $req->quoted_price, 2) : 'Pending quote' }}
                                    </td>
                                    <td class="px-5 py-3">
                                        <x-status-badge :tone="match($req->status) { 'approved', 'completed' => 'emerald', 'rejected', 'cancelled' => 'crimson', default => 'amber' }">
                                            {{ ucfirst($req->status) }}
                                        </x-status-badge>
                                    </td>
                                    <td class="px-5 py-3 text-xs text-muted">{{ $req->admin_notes ?? '-' }}</td>
                                    <td class="px-5 py-3 text-right whitespace-nowrap space-x-2">
                                        @if ($req->status === 'quoted')
                                            <button type="button"
                                                    wire:click="openAcceptQuoteModal({{ $req->id }})"
                                                    wire:loading.attr="disabled"
                                                    class="px-3 py-1.5 rounded-lg border border-primary dark:border-emerald-500/80 text-primary dark:text-emerald-400 hover:bg-primary hover:text-on-primary dark:hover:bg-primary dark:hover:text-on-primary text-xs font-semibold transition-colors">
                                                Accept Quote
                                            </button>
                                            <button type="button"
                                                    wire:click="declineQuote({{ $req->id }})"
                                                    wire:confirm="Decline quotation for {{ $req->request_no }}?"
                                                    wire:loading.attr="disabled"
                                                    class="px-3 py-1.5 rounded-lg border border-error text-error hover:bg-red-50 dark:hover:bg-red-950/40 text-xs font-semibold">
                                                Decline
                                            </button>
                                        @elseif ($req->status === 'pending')
                                            <button type="button"
                                                    wire:click="cancelRequest({{ $req->id }})"
                                                    wire:confirm="Cancel pending request {{ $req->request_no }}?"
                                                    wire:loading.attr="disabled"
                                                    class="px-3 py-1.5 rounded-lg border border-hairline hover:border-ink text-xs font-semibold text-ink">
                                                Cancel Request
                                            </button>
                                        @else
                                            <span class="text-xs text-muted">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    @endauth

    @if ($confirmingQuote)
        <div x-data
             x-trap.noscroll="true"
             @keydown.escape.window="$wire.closeAcceptQuoteModal()"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[3px] overflow-y-auto"
             role="dialog"
             aria-modal="true"
             aria-labelledby="accept-quote-modal-title">
            <div class="w-full max-w-md max-h-[90vh] overflow-y-auto bg-surface-card border border-hairline rounded-card p-6 shadow-xl space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold text-primary dark:text-emerald-400 uppercase tracking-wider">Quote Confirmation</p>
                        <h3 id="accept-quote-modal-title" class="text-lg font-bold text-ink mt-0.5 tabular-nums">
                            Accept Quote for {{ $confirmingQuote->request_no }}
                        </h3>
                    </div>
                    <button type="button" wire:click="closeAcceptQuoteModal" aria-label="Close quote modal"
                            class="w-11 h-11 sm:w-9 sm:h-9 inline-flex items-center justify-center rounded-lg text-muted hover:text-ink hover:bg-surface-soft flex-shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="p-3.5 rounded-lg bg-surface-soft space-y-1 text-sm">
                    <p class="text-ink font-semibold">
                        {{ $confirmingQuote->quantity }} head &middot; {{ ucfirst($confirmingQuote->requested_category) }}
                        @if ($confirmingQuote->cattle)
                            ({{ $confirmingQuote->cattle->tag_number }})
                        @endif
                    </p>
                    <p class="text-lg font-bold text-ink tabular-nums whitespace-nowrap">
                        RM {{ number_format((float) $confirmingQuote->quoted_price, 2) }}
                    </p>
                </div>

                <div class="space-y-2 text-xs text-body">
                    <p class="font-semibold text-ink">What happens next after you confirm:</p>
                    <ol class="list-decimal pl-4 space-y-1.5 text-pretty">
                        <li>SKFPSB commercial staff will issue your quotation invoice and confirm deposit/payment arrangements.</li>
                        <li>Our livestock operations team prepares veterinary health clearance alongside official Cattle Transfer Voucher (CTV) &amp; Sales Issue Voucher (SIV).</li>
                        <li>Collection or Sabah livestock haulage from the designated estate is scheduled with you directly.</li>
                    </ol>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-2">
                    <button type="button" wire:click="closeAcceptQuoteModal"
                            class="min-h-[44px] sm:h-10 px-4 rounded-lg border border-hairline text-sm font-medium text-ink hover:bg-surface-soft">
                        Cancel
                    </button>
                    <button type="button" wire:click="confirmAcceptQuote" wire:loading.attr="disabled"
                            class="min-h-[44px] sm:h-10 px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold disabled:opacity-60">
                        Confirm &amp; Accept Quote
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- On phones the form sits below the whole list, so the selection follows the customer down the page -->
    @if ($selectedAnimal)
        <div x-show="!formVisible"
             x-transition.opacity.duration.150ms
             class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-canvas border-t border-hairline px-4 py-3 flex items-center justify-between gap-3 shadow-[0_-4px_12px_rgba(0,0,0,0.06)]">
            <div class="min-w-0">
                <p class="text-sm font-semibold text-ink tabular-nums truncate">{{ $selectedAnimal->tag_number }}</p>
                <p class="text-xs text-muted truncate">{{ ucfirst($selectedAnimal->category) }} selected</p>
            </div>
            <div class="flex items-center gap-1 flex-shrink-0">
                <button type="button" wire:click="clearAnimalSelection" class="h-11 px-3 rounded-lg text-sm font-medium text-muted hover:text-ink">Clear</button>
                <a href="#lcr-request-form" class="h-11 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold inline-flex items-center">Go to form</a>
            </div>
        </div>
    @endif
</section>
