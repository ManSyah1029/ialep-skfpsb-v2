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
        $lowStockCount = $inventory->lowStockCount();
        $feedConsumedThisMonth = (float) FeedingLog::query()->where('feeding_date', '>=', $monthStart)->sum('quantity_consumed');

        // Chart 1: Herd distribution by Operating Unit
        $herdByUnit = OperatingUnit::query()
            ->withCount(['cattle as active_cattle_count' => fn ($q) => $q->where('status', 'active')])
            ->get()
            ->map(fn ($unit) => [
                'name' => $unit->name,
                'count' => (int) $unit->active_cattle_count,
            ])
            ->filter(fn ($row) => $row['count'] > 0)
            ->values();

        // Chart 2: Monthly Revenue vs Order Count (last 6 months)
        $sixMonthsStart = now()->startOfMonth()->subMonths(5);
        $effectiveDateExpr = 'COALESCE(paid_at, created_at)';
        $monthExpr = DB::getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', {$effectiveDateExpr})"
            : "DATE_FORMAT({$effectiveDateExpr}, '%Y-%m')";
        $monthlyAgg = Order::query()
            ->selectRaw("{$monthExpr} as ym, COUNT(*) as orders_count, SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END) as paid_revenue")
            ->whereRaw("{$effectiveDateExpr} >= ?", [$sixMonthsStart->format('Y-m-d H:i:s')])
            ->groupByRaw($monthExpr)
            ->get()
            ->keyBy('ym');

        $monthlySeries = collect(range(5, 0))->map(function (int $monthsAgo) use ($monthlyAgg) {
            $date = now()->startOfMonth()->subMonths($monthsAgo);
            $row = $monthlyAgg->get($date->format('Y-m'));

            return [
                'label' => $date->format('M Y'),
                'revenue' => (float) ($row->paid_revenue ?? 0),
                'orders' => (int) ($row->orders_count ?? 0),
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
