<?php

namespace App\Exports;

use App\Models\Cattle;
use App\Models\FeedingLog;
use App\Models\Order;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class AnalyticsReportExport implements FromCollection, WithHeadings, WithTitle
{
    public function __construct(
        private readonly string $reportType,
        private readonly string $fromDate,
        private readonly string $toDate
    ) {}

    public function title(): string
    {
        return match ($this->reportType) {
            'cattle' => 'Cattle Inventory',
            'feeding' => 'Feeding vs Inventory',
            default => 'Sales & Orders',
        };
    }

    public function headings(): array
    {
        return match ($this->reportType) {
            'cattle' => ['Tag Number', 'Category', 'Gender', 'Breed', 'Operating Unit', 'Weight (kg)', 'Status'],
            'feeding' => ['Feeding Date', 'Operating Unit', 'Feed Product', 'Qty Consumed', 'Headcount', 'Pen/Pasture'],
            default => ['Order No', 'Customer', 'Payment Method', 'Payment Status', 'Order Status', 'Total (RM)', 'Created At'],
        };
    }

    public function collection(): Collection
    {
        if ($this->reportType === 'cattle') {
            return Cattle::query()
                ->with('operatingUnit')
                ->whereBetween('created_at', ["{$this->fromDate} 00:00:00", "{$this->toDate} 23:59:59"])
                ->orderBy('tag_number')
                ->get()
                ->map(fn ($c) => [
                    $c->tag_number,
                    ucfirst($c->category),
                    ucfirst($c->gender),
                    $c->breed,
                    $c->operatingUnit?->name ?? '—',
                    $c->current_weight_kg ?? 0,
                    ucfirst($c->status),
                ]);
        }

        if ($this->reportType === 'feeding') {
            return FeedingLog::query()
                ->with(['operatingUnit', 'product'])
                ->whereBetween('feeding_date', [$this->fromDate, $this->toDate])
                ->orderByDesc('feeding_date')
                ->get()
                ->map(fn ($f) => [
                    $f->feeding_date->format('Y-m-d'),
                    $f->operatingUnit?->name ?? '—',
                    $f->product?->name ?? '—',
                    (float) $f->quantity_consumed,
                    $f->cattle_headcount,
                    $f->pasture_or_pen ?? '—',
                ]);
        }

        return Order::query()
            ->with('user')
            ->whereBetween('created_at', ["{$this->fromDate} 00:00:00", "{$this->toDate} 23:59:59"])
            ->orderByDesc('id')
            ->get()
            ->map(fn ($o) => [
                $o->order_no,
                $o->user?->name ?? '—',
                strtoupper($o->payment_method),
                ucfirst($o->payment_status),
                ucfirst($o->order_status),
                (float) $o->total_amount,
                $o->created_at->format('Y-m-d H:i'),
            ]);
    }
}
