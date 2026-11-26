<?php

namespace App\Livewire\Dashboard;

use App\Models\CalvingRecord;
use App\Models\Cattle;
use App\Models\CattleVoucher;
use App\Models\FeedingLog;
use App\Models\MortalityRecord;
use App\Models\OperatingUnit;
use App\Models\Order;
use App\Services\InventoryService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Analytics Dashboard', 'header' => 'Operations & Analytics Dashboard'])]
class AnalyticsDashboard extends Component
{
    public function render(InventoryService $inventory)
    {
        $monthStart = now()->startOfMonth();

        // Livestock KPIs
        $activeCattleCount = Cattle::query()->where('status', 'active')->count();
        $calvingsThisMonth = CalvingRecord::query()->where('calving_date', '>=', $monthStart)->count();
        $mortalitiesThisMonth = MortalityRecord::query()->where('date_of_death', '>=', $monthStart)->count();
        $pendingVouchersCount = CattleVoucher::query()
            ->whereIn('workflow_status', ['issued', 'verified', 'witnessed'])
            ->count();

        // Commercial & Inventory KPIs
        $paidRevenue = (float) Order::query()->where('payment_status', 'paid')->sum('total_amount');
        $unpaidOrdersCount = Order::query()->where('payment_status', 'unpaid')->count();
        $lowStockCount = $inventory->lowStockProducts()->count();
        $feedConsumedThisMonth = (float) FeedingLog::query()->where('feeding_date', '>=', $monthStart)->sum('quantity_consumed');

        // Chart 1: Herd distribution by Operating Unit
        $herdByUnit = OperatingUnit::query()
            ->withCount(['users'])
            ->get()
            ->map(function ($unit) {
                return [
                    'name' => $unit->name,
                    'count' => Cattle::query()->where('operating_unit_id', $unit->id)->where('status', 'active')->count(),
                ];
            })
            ->filter(fn ($row) => $row['count'] > 0)
            ->values();

        // Chart 2: Monthly Revenue vs Order Count (last 6 months)
        $monthlySeries = collect(range(5, 0))->map(function (int $monthsAgo) {
            $date = now()->subMonths($monthsAgo);
            $start = $date->copy()->startOfMonth();
            $end = $date->copy()->endOfMonth();

            return [
                'label' => $date->format('M Y'),
                'revenue' => (float) Order::query()
                    ->where('payment_status', 'paid')
                    ->whereBetween('created_at', [$start, $end])
                    ->sum('total_amount'),
                'orders' => Order::query()
                    ->whereBetween('created_at', [$start, $end])
                    ->count(),
            ];
        });

        $recentOrders = Order::query()->with('user')->orderByDesc('id')->limit(5)->get();
        $recentVouchers = CattleVoucher::query()->with(['sourceUnit', 'destinationUnit'])->orderByDesc('id')->limit(5)->get();

        return view('livewire.dashboard.analytics-dashboard', [
            'activeCattleCount' => $activeCattleCount,
            'calvingsThisMonth' => $calvingsThisMonth,
            'mortalitiesThisMonth' => $mortalitiesThisMonth,
            'pendingVouchersCount' => $pendingVouchersCount,
            'paidRevenue' => $paidRevenue,
            'unpaidOrdersCount' => $unpaidOrdersCount,
            'lowStockCount' => $lowStockCount,
            'feedConsumedThisMonth' => $feedConsumedThisMonth,
            'herdByUnit' => $herdByUnit,
            'monthlySeries' => $monthlySeries,
            'recentOrders' => $recentOrders,
            'recentVouchers' => $recentVouchers,
        ]);
    }
}
