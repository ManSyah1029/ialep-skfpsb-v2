<?php

namespace App\Console\Commands;

use App\Services\OrderService;
use Illuminate\Console\Command;

class ReleaseExpiredReservations extends Command
{
    protected $signature = 'orders:release-expired-reservations';

    protected $description = 'Release reserved stock for unpaid Stripe orders past their reservation expiry window';

    public function handle(OrderService $orders): int
    {
        $released = $orders->releaseExpiredReservations();
        $this->info("Released {$released} expired order reservation(s).");

        return self::SUCCESS;
    }
}
