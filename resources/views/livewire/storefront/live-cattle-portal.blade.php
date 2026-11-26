<section class="max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 space-y-8">
    <div class="max-w-2xl">
        <h1 class="text-[28px] sm:text-[32px] font-bold tracking-tight text-ink dark:text-slate-100">Live Cattle Purchase Requests</h1>
        <p class="mt-2.5 text-base text-body dark:text-slate-300 leading-relaxed">
            Browse active cattle across SKFPSB estates and submit a formal B2B or retail purchase inquiry for custom quotation.
        </p>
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
        <div class="lg:col-span-7 bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] overflow-hidden">
            <div class="px-5 py-4 border-b border-hairline dark:border-slate-700 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-ink dark:text-slate-100">Available Active Cattle ({{ $availableCattle->count() }})</h2>
                    <p class="text-xs text-muted dark:text-slate-400">Select an animal to prefill your purchase request, or submit a general herd inquiry.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <select wire:model.live="unitFilter" aria-label="Filter by estate"
                            class="min-h-[44px] sm:min-h-0 sm:h-9 px-2.5 rounded-lg border border-hairline dark:border-slate-700 bg-canvas dark:bg-slate-900 text-xs text-ink dark:text-slate-100">
                        <option value="">All Estates</option>
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                        @endforeach
                    </select>
                    <select wire:model.live="categoryFilter" aria-label="Filter by cattle category"
                            class="min-h-[44px] sm:min-h-0 sm:h-9 px-2.5 rounded-lg border border-hairline dark:border-slate-700 bg-canvas dark:bg-slate-900 text-xs text-ink dark:text-slate-100">
                        <option value="">All Categories</option>
                        <option value="bull">Bull</option>
                        <option value="cow">Cow</option>
                        <option value="heifer">Heifer</option>
                        <option value="steer">Steer</option>
                        <option value="calf">Calf</option>
                    </select>
                </div>
            </div>

            @php
                $selectedAnimal = $cattle_id
                    ? ($allActiveCattle->firstWhere('id', (int) $cattle_id) ?? $availableCattle->firstWhere('id', (int) $cattle_id))
                    : null;
            @endphp

            @if ($selectedAnimal)
                <div class="px-4 py-2.5 bg-primary/5 dark:bg-primary/10 border-b border-hairline dark:border-slate-700 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="font-medium text-ink dark:text-slate-100">
                        Selected: <strong class="tabular-nums">{{ $selectedAnimal->tag_number }}</strong> ({{ ucfirst($selectedAnimal->category) }})
                    </span>
                    <div class="flex items-center gap-3">
                        <a href="#lcr-request-form" class="font-semibold text-primary dark:text-emerald-400 hover:underline">Jump to form</a>
                        <button type="button" wire:click="$set('cattle_id', null)" class="font-medium text-muted dark:text-slate-400 hover:text-ink dark:hover:text-slate-200">Clear</button>
                    </div>
                </div>
            @endif

            <!-- Mobile Card Layout -->
            <div x-auto-animate
                 wire:loading.class="opacity-60 pointer-events-none"
                 wire:target="unitFilter,categoryFilter"
                 class="md:hidden divide-y divide-hairline-soft dark:divide-slate-700 transition-opacity duration-150">
                @forelse ($availableCattle as $animal)
                    <div wire:key="mobile-cattle-{{ $animal->id }}"
                         class="p-4 flex items-center justify-between gap-3 transition-colors duration-150 {{ $cattle_id === $animal->id ? 'bg-primary/5 dark:bg-primary/10' : '' }}">
                        <div class="min-w-0 space-y-1">
                            <p class="font-semibold text-sm text-ink dark:text-slate-100 tabular-nums">{{ $animal->tag_number }}</p>
                            <p class="text-xs text-body dark:text-slate-300">{{ ucfirst($animal->category) }} &middot; {{ $animal->breed }}</p>
                            <p class="text-xs text-muted dark:text-slate-400 tabular-nums">
                                {{ $animal->current_weight_kg ? number_format((float) $animal->current_weight_kg, 0) . ' kg' : '—' }} &middot; {{ $animal->operatingUnit->name }}
                            </p>
                        </div>
                        <button type="button" wire:click="selectAnimal({{ $animal->id }}, '{{ $animal->category }}')"
                                class="min-h-[44px] px-4 rounded-lg text-xs font-semibold flex-shrink-0 motion-safe:transition-all duration-150 active:scale-[0.98] {{ $cattle_id === $animal->id ? 'bg-ink dark:bg-slate-100 text-on-dark dark:text-slate-900' : 'border border-hairline dark:border-slate-600 text-ink dark:text-slate-200' }}">
                            {{ $cattle_id === $animal->id ? 'Selected' : 'Select' }}
                        </button>
                    </div>
                @empty
                    <p class="p-6 text-center text-sm text-muted dark:text-slate-400">No active cattle listed right now.</p>
                @endforelse
            </div>

            <!-- Desktop Table -->
            <div wire:loading.class="opacity-60 pointer-events-none"
                 wire:target="unitFilter,categoryFilter"
                 class="hidden md:block overflow-x-auto transition-opacity duration-150">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-hairline dark:border-slate-700 bg-surface-soft dark:bg-slate-900 text-xs font-semibold text-muted dark:text-slate-400 uppercase tracking-wider">
                            <th class="px-4 py-3">Tag No</th>
                            <th class="px-4 py-3">Category / Breed</th>
                            <th class="px-4 py-3">Weight</th>
                            <th class="px-4 py-3">Estate</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hairline-soft dark:divide-slate-700 text-sm">
                        @forelse ($availableCattle as $animal)
                            <tr class="transition-colors {{ $cattle_id === $animal->id ? 'bg-primary/5 dark:bg-primary/10' : 'hover:bg-surface-soft/50 dark:hover:bg-slate-700/40' }}">
                                <td class="px-4 py-3 font-semibold text-ink dark:text-slate-100 tabular-nums">{{ $animal->tag_number }}</td>
                                <td class="px-4 py-3 text-body dark:text-slate-300">{{ ucfirst($animal->category) }} &middot; {{ $animal->breed }}</td>
                                <td class="px-4 py-3 tabular-nums text-ink dark:text-slate-100">{{ $animal->current_weight_kg ? number_format((float) $animal->current_weight_kg, 0) . ' kg' : '—' }}</td>
                                <td class="px-4 py-3 text-xs text-muted dark:text-slate-400">{{ $animal->operatingUnit->name }}</td>
                                <td class="px-4 py-3 text-right">
                                    <button type="button" wire:click="selectAnimal({{ $animal->id }}, '{{ $animal->category }}')"
                                            class="h-8 px-3 rounded-lg text-xs font-semibold transition-colors {{ $cattle_id === $animal->id ? 'bg-ink dark:bg-slate-100 text-on-dark dark:text-slate-900' : 'border border-hairline dark:border-slate-600 hover:border-ink dark:hover:border-slate-300 text-ink dark:text-slate-200' }}">
                                        {{ $cattle_id === $animal->id ? 'Selected' : 'Select' }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-muted dark:text-slate-400">No active cattle listed right now.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Request Submission Form -->
        <div id="lcr-request-form" class="lg:col-span-5 bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] p-6 space-y-4 lg:sticky lg:top-28">
            <h2 class="text-lg font-semibold text-ink dark:text-slate-100">Submit Purchase Request</h2>

            @auth
                <form wire:submit="submitRequest" class="space-y-4">
                    <div>
                        <label for="lcr-cattle" class="block text-xs font-semibold text-ink dark:text-slate-200 mb-1">Specific Animal (Optional)</label>
                        <select id="lcr-cattle" wire:model="cattle_id" class="w-full h-11 px-3 rounded-lg border border-hairline dark:border-slate-700 bg-canvas dark:bg-slate-900 text-sm text-ink dark:text-slate-100">
                            <option value="">General Herd Request (Any matching animal)</option>
                            @foreach ($allActiveCattle as $animal)
                                <option value="{{ $animal->id }}">{{ $animal->tag_number }} ({{ ucfirst($animal->category) }} · {{ $animal->breed }})</option>
                            @endforeach
                        </select>
                        @error('cattle_id') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="lcr-cat" class="block text-xs font-semibold text-ink dark:text-slate-200 mb-1">Category</label>
                            <select id="lcr-cat" wire:model="requested_category" class="w-full h-11 px-3 rounded-lg border border-hairline dark:border-slate-700 bg-canvas dark:bg-slate-900 text-sm text-ink dark:text-slate-100">
                                <option value="bull">Bull</option>
                                <option value="cow">Cow</option>
                                <option value="heifer">Heifer</option>
                                <option value="steer">Steer</option>
                                <option value="calf">Calf</option>
                            </select>
                            @error('requested_category') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="lcr-qty" class="block text-xs font-semibold text-ink dark:text-slate-200 mb-1">Quantity (Head)</label>
                            <input id="lcr-qty" type="number" min="1" wire:model="quantity" class="w-full h-11 px-3 rounded-lg border border-hairline dark:border-slate-700 bg-canvas dark:bg-slate-900 text-sm text-ink dark:text-slate-100 tabular-nums">
                            @error('quantity') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="lcr-date" class="block text-xs font-semibold text-ink dark:text-slate-200 mb-1">Preferred Delivery / Pickup Date</label>
                        <input id="lcr-date" type="date" min="{{ date('Y-m-d') }}" wire:model="preferred_delivery_date" class="w-full h-11 px-3 rounded-lg border border-hairline dark:border-slate-700 bg-canvas dark:bg-slate-900 text-sm text-ink dark:text-slate-100">
                        @error('preferred_delivery_date') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="lcr-notes" class="block text-xs font-semibold text-ink dark:text-slate-200 mb-1">Notes / Purpose</label>
                        <textarea id="lcr-notes" rows="3" wire:model="customer_notes" placeholder="Specify target weight range or delivery location..."
                                  class="w-full px-3 py-2 rounded-lg border border-hairline dark:border-slate-700 bg-canvas dark:bg-slate-900 text-sm text-ink dark:text-slate-100"></textarea>
                        @error('customer_notes') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" wire:loading.attr="disabled" class="w-full h-12 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold transition-colors">
                        Submit Request
                    </button>
                    <p class="text-xs text-muted dark:text-slate-400 text-center">Custom quotation issued within 1–2 business days.</p>
                </form>
            @else
                <div class="border-t border-hairline-soft dark:border-slate-700 pt-4 space-y-3">
                    @if ($selectedAnimal)
                        <p class="px-3 py-2 rounded-lg bg-primary/5 dark:bg-primary/10 border border-primary/20 text-xs text-ink dark:text-slate-200">
                            Selected animal: <strong class="tabular-nums">{{ $selectedAnimal->tag_number }}</strong> ({{ ucfirst($selectedAnimal->category) }} &middot; {{ $selectedAnimal->breed }})
                        </p>
                    @endif
                    <p class="text-sm text-body dark:text-slate-300 text-pretty">Please log in or register as a commercial customer to submit a Live Cattle Purchase Request.</p>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('login') }}" class="min-h-[44px] sm:min-h-0 sm:h-10 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-xs font-semibold inline-flex items-center">Log in</a>
                        <a href="{{ route('register') }}" class="min-h-[44px] sm:min-h-0 sm:h-10 px-4 rounded-lg border border-ink dark:border-slate-400 text-ink dark:text-slate-100 text-xs font-semibold inline-flex items-center">Register</a>
                    </div>
                </div>
            @endauth
        </div>
    </div>

    @auth
        @if ($myRequests->isNotEmpty())
            <section class="bg-canvas dark:bg-slate-800 border border-hairline dark:border-slate-700 rounded-[14px] overflow-hidden">
                <div class="px-5 py-4 border-b border-hairline dark:border-slate-700">
                    <h2 class="text-base font-semibold text-ink dark:text-slate-100">My Request History</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-hairline dark:border-slate-700 bg-surface-soft dark:bg-slate-900 text-xs font-semibold text-muted dark:text-slate-400 uppercase tracking-wider">
                                <th class="px-5 py-3">Request No</th>
                                <th class="px-5 py-3">Category / Animal</th>
                                <th class="px-5 py-3">Qty</th>
                                <th class="px-5 py-3">Quoted Price</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3">Review Notes</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline-soft dark:divide-slate-700 text-sm">
                            @foreach ($myRequests as $req)
                                <tr>
                                    <td class="px-5 py-3 font-semibold text-ink dark:text-slate-100 tabular-nums">{{ $req->request_no }}</td>
                                    <td class="px-5 py-3 text-body dark:text-slate-300">
                                        {{ ucfirst($req->requested_category) }}
                                        {{ $req->cattle ? "({$req->cattle->tag_number})" : '' }}
                                    </td>
                                    <td class="px-5 py-3 tabular-nums text-ink dark:text-slate-100">{{ $req->quantity }}</td>
                                    <td class="px-5 py-3 tabular-nums font-semibold text-ink dark:text-slate-100">
                                        {{ $req->quoted_price ? 'RM ' . number_format((float) $req->quoted_price, 2) : 'Pending quote' }}
                                    </td>
                                    <td class="px-5 py-3">
                                        @php
                                            $statusClasses = match ($req->status) {
                                                'pending', 'quoted' => 'bg-amber-50 dark:bg-amber-950/40 border-amber-200 dark:border-amber-800/60 text-amber-800 dark:text-amber-300',
                                                'approved', 'completed' => 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800/60 text-emerald-800 dark:text-emerald-300',
                                                'rejected', 'cancelled' => 'bg-red-50 dark:bg-red-950/40 border-red-200 dark:border-red-800/60 text-red-800 dark:text-red-300',
                                                default => 'border-hairline dark:border-slate-600 bg-surface-soft dark:bg-slate-900 text-ink dark:text-slate-200',
                                            };
                                        @endphp
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold border whitespace-nowrap {{ $statusClasses }}">
                                            {{ ucfirst($req->status) }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3 text-xs text-muted dark:text-slate-400">{{ $req->admin_notes ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    @endauth
</section>
