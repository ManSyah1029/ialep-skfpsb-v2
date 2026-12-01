<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cattle_vouchers', function (Blueprint $table) {
            $table->foreignId('live_cattle_request_id')
                ->nullable()
                ->after('voucher_type')
                ->constrained('live_cattle_requests')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cattle_vouchers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('live_cattle_request_id');
        });
    }
};
