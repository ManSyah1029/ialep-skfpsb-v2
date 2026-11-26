<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'staff', 'customer'])
                ->default('customer')
                ->after('email')
                ->index();
            $table->string('phone', 30)->nullable()->after('role');
            $table->foreignId('operating_unit_id')
                ->nullable()
                ->after('phone')
                ->constrained('operating_units')
                ->nullOnDelete();
            $table->boolean('is_active')->default(true)->after('operating_unit_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('operating_unit_id');
            $table->dropColumn(['role', 'phone', 'is_active']);
        });
    }
};
