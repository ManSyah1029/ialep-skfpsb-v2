<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE live_cattle_requests MODIFY COLUMN status ENUM('pending', 'quoted', 'approved', 'rejected', 'cancelled', 'completed') NOT NULL DEFAULT 'pending'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("UPDATE live_cattle_requests SET status = 'rejected' WHERE status = 'cancelled'");
            DB::statement("ALTER TABLE live_cattle_requests MODIFY COLUMN status ENUM('pending', 'quoted', 'approved', 'rejected', 'completed') NOT NULL DEFAULT 'pending'");
        }
    }
};
