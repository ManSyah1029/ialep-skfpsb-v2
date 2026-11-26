<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cattle_voucher_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cattle_voucher_id')->constrained('cattle_vouchers')->cascadeOnDelete();
            $table->foreignId('cattle_id')->constrained('cattle')->restrictOnDelete();
            $table->decimal('weight_at_transfer_kg', 6, 2)->nullable();
            $table->string('condition_notes')->nullable();
            $table->timestamps();

            $table->unique(['cattle_voucher_id', 'cattle_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cattle_voucher_items');
    }
};
