<?php

namespace App\Providers;

use App\Models\CattleVoucher;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.app', function ($view): void {
            $pendingVouchersCount = 0;
            $unpaidOrdersCount = 0;

            try {
                $user = Auth::user();
                if ($user && ($user->isAdmin() || $user->isStaff())) {
                    $pendingVouchersCount = CattleVoucher::query()
                        ->whereIn('workflow_status', ['issued', 'verified', 'witnessed'])
                        ->count();
                    $unpaidOrdersCount = Order::query()
                        ->where('payment_status', 'unpaid')
                        ->count();
                }
            } catch (\Throwable) {
                $pendingVouchersCount = 0;
                $unpaidOrdersCount = 0;
            }

            $view->with([
                'sidebarPendingVouchersCount' => $pendingVouchersCount,
                'sidebarUnpaidOrdersCount' => $unpaidOrdersCount,
            ]);
        });
    }
}
