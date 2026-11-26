<div class="max-w-[1280px] mx-auto space-y-6">
    <!-- Top Summary Card -->
    <div class="bg-canvas border border-hairline rounded-[14px] p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h2 class="text-2xl font-bold text-ink tabular-nums">{{ $cattle->tag_number }}</h2>
                <span class="px-2.5 py-1 rounded-full text-xs font-semibold border
                    {{ $cattle->status === 'active' ? 'bg-surface-soft text-ink border-hairline' : ($cattle->status === 'deceased' ? 'bg-primary/10 text-primary border-primary/25' : 'bg-surface-strong text-muted border-hairline') }}">
                    {{ ucfirst($cattle->status) }}
                </span>
            </div>
            <p class="mt-1 text-sm text-muted">
                {{ $cattle->name ? "{$cattle->name} · " : '' }}{{ ucfirst($cattle->category) }} ({{ ucfirst($cattle->gender) }}) &middot; {{ $cattle->breed }} &middot; {{ $cattle->operatingUnit->name }}
            </p>
        </div>

        <a href="{{ route('livestock.cattle') }}"
           class="inline-flex items-center justify-center h-10 px-4 rounded-lg border border-hairline text-sm font-medium text-ink hover:bg-surface-soft">
            Back to Registry
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <!-- Left: Details & Lineage -->
        <div class="space-y-6">
            <section class="bg-canvas border border-hairline rounded-[14px] p-5 space-y-3">
                <h3 class="text-base font-semibold text-ink border-b border-hairline-soft pb-2">Biological Details</h3>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-muted">Coat Color</dt><dd class="font-medium text-ink">{{ $cattle->coat_color }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Date of Birth</dt><dd class="font-medium text-ink tabular-nums">{{ $cattle->date_of_birth?->format('d M Y') ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Birth Weight</dt><dd class="font-medium text-ink tabular-nums">{{ $cattle->birth_weight_kg ? number_format((float) $cattle->birth_weight_kg, 2) . ' kg' : '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Current Weight</dt><dd class="font-medium text-ink tabular-nums">{{ $cattle->current_weight_kg ? number_format((float) $cattle->current_weight_kg, 2) . ' kg' : '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Registered By</dt><dd class="font-medium text-ink">{{ $cattle->creator->name }}</dd></div>
                </dl>
                @if ($cattle->remarks)
                    <p class="pt-2 border-t border-hairline-soft text-xs text-body">{{ $cattle->remarks }}</p>
                @endif
            </section>

            <section class="bg-canvas border border-hairline rounded-[14px] p-5 space-y-3">
                <h3 class="text-base font-semibold text-ink border-b border-hairline-soft pb-2">Lineage (Sire &amp; Dam)</h3>
                <div class="space-y-2.5 text-sm">
                    <div class="p-3 rounded-lg bg-surface-soft border border-hairline-soft">
                        <p class="text-xs text-muted">Sire (Father)</p>
                        @if ($cattle->sire)
                            <a href="{{ route('livestock.cattle.show', $cattle->sire) }}" class="font-semibold text-ink hover:text-primary underline underline-offset-4">
                                {{ $cattle->sire->tag_number }} {{ $cattle->sire->name ? "({$cattle->sire->name})" : '' }}
                            </a>
                        @else
                            <p class="text-muted">Not recorded</p>
                        @endif
                    </div>

                    <div class="p-3 rounded-lg bg-surface-soft border border-hairline-soft">
                        <p class="text-xs text-muted">Dam (Mother)</p>
                        @if ($cattle->dam)
                            <a href="{{ route('livestock.cattle.show', $cattle->dam) }}" class="font-semibold text-ink hover:text-primary underline underline-offset-4">
                                {{ $cattle->dam->tag_number }} {{ $cattle->dam->name ? "({$cattle->dam->name})" : '' }}
                            </a>
                        @else
                            <p class="text-muted">Not recorded</p>
                        @endif
                    </div>
                </div>
            </section>

            @if ($cattle->mortalityRecord)
                <section class="bg-canvas border border-primary/30 rounded-[14px] p-5 space-y-2">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-semibold text-primary">Mortality Record (LMC)</h3>
                        <a href="{{ route('livestock.lmc.pdf', $cattle->mortalityRecord) }}" class="text-xs font-semibold text-ink underline">Download PDF</a>
                    </div>
                    <p class="text-xs text-muted tabular-nums">{{ $cattle->mortalityRecord->certificate_no }} &middot; {{ $cattle->mortalityRecord->date_of_death->format('d M Y') }}</p>
                    <p class="text-sm font-medium text-ink">{{ $cattle->mortalityRecord->cause_of_death }}</p>
                    <p class="text-xs text-body">{{ $cattle->mortalityRecord->post_mortem_findings }}</p>
                </section>
            @endif
        </div>

        <!-- Right: Offspring & Health Timeline -->
        <div class="lg:col-span-2 space-y-6">
            <section class="bg-canvas border border-hairline rounded-[14px] p-5">
                <h3 class="text-base font-semibold text-ink mb-3">Registered Offspring ({{ $offspring->count() }})</h3>
                @if ($offspring->isEmpty())
                    <p class="text-sm text-muted">No offspring recorded for this animal.</p>
                @else
                    <div class="divide-y divide-hairline-soft">
                        @foreach ($offspring as $child)
                            <div class="py-2.5 flex items-center justify-between text-sm">
                                <div>
                                    <a href="{{ route('livestock.cattle.show', $child) }}" class="font-semibold text-ink hover:text-primary underline underline-offset-4">
                                        {{ $child->tag_number }}
                                    </a>
                                    <span class="text-xs text-muted ml-2">{{ ucfirst($child->gender) }} &middot; {{ $child->breed }}</span>
                                </div>
                                <span class="text-xs text-muted tabular-nums">{{ $child->date_of_birth?->format('d M Y') ?? '—' }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="bg-canvas border border-hairline rounded-[14px] p-5">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-semibold text-ink">Health &amp; Treatment Timeline ({{ $cattle->healthRecords->count() }})</h3>
                    <a href="{{ route('livestock.health') }}" class="text-xs font-medium text-ink underline underline-offset-4 hover:text-primary">Manage Health Logs</a>
                </div>

                @if ($cattle->healthRecords->isEmpty())
                    <p class="text-sm text-muted">No veterinary treatments or checkups recorded yet.</p>
                @else
                    <div class="space-y-3">
                        @foreach ($cattle->healthRecords as $health)
                            <div class="p-4 rounded-lg bg-surface-soft border border-hairline-soft space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-semibold text-ink uppercase">{{ str_replace('_', ' ', $health->record_type) }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $health->status === 'ongoing' ? 'bg-primary/10 text-primary border-primary/25' : 'bg-canvas text-ink border-hairline' }}">
                                        {{ ucfirst($health->status) }}
                                    </span>
                                </div>
                                <p class="text-sm font-semibold text-ink">{{ $health->diagnosis }}</p>
                                <p class="text-xs text-body">{{ $health->treatment_given }}</p>
                                <p class="text-[11px] text-muted tabular-nums">
                                    {{ $health->record_date->format('d M Y') }} &middot; Officer: {{ $health->vet_or_officer_name }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="bg-canvas border border-hairline rounded-[14px] p-5">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-semibold text-ink">Transfer &amp; Movement History ({{ $cattle->voucherItems->count() }})</h3>
                    <a href="{{ route('logistics.vouchers') }}" class="text-xs font-medium text-ink underline underline-offset-4 hover:text-primary">Logistics Hub</a>
                </div>

                @if ($cattle->voucherItems->isEmpty())
                    <p class="text-sm text-muted">No CTV, Cattle Receival, or SIV vouchers linked to this animal yet.</p>
                @else
                    <div class="divide-y divide-hairline-soft">
                        @foreach ($cattle->voucherItems as $vItem)
                            <div class="py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-sm">
                                <div>
                                    <a href="{{ route('logistics.vouchers.show', $vItem->voucher) }}" class="font-semibold text-ink hover:text-primary underline underline-offset-4 tabular-nums">
                                        {{ $vItem->voucher->voucher_no }}
                                    </a>
                                    <span class="ml-2 text-xs text-muted">{{ $vItem->voucher->voucher_type }}</span>
                                    <p class="text-xs text-body">
                                        {{ $vItem->voucher->sourceUnit?->name ?? ($vItem->voucher->external_party_name ?: 'External') }}
                                        &rarr;
                                        {{ $vItem->voucher->destinationUnit?->name ?? ($vItem->voucher->external_party_name ?: '—') }}
                                    </p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold border border-hairline bg-surface-soft text-ink">
                                        {{ ucfirst($vItem->voucher->workflow_status) }}
                                    </span>
                                    <span class="text-xs text-muted tabular-nums">{{ $vItem->voucher->issued_at?->format('d M Y') }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
</div>
