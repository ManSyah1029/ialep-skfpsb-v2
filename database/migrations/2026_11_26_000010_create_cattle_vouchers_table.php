<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cattle_vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_no', 50)->unique();
            $table->enum('voucher_type', ['CTV', 'SIV', 'RECEIVAL'])->index();

            $table->foreignId('source_unit_id')->nullable()->constrained('operating_units')->nullOnDelete();
            $table->foreignId('destination_unit_id')->nullable()->constrained('operating_units')->nullOnDelete();
            $table->string('external_party_name')->nullable();
            $table->string('external_party_contact', 100)->nullable();

            $table->timestamp('dispatch_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->string('vehicle_plate', 50);
            $table->string('driver_name');
            $table->string('driver_phone', 30)->nullable();
            $table->text('remarks')->nullable();
            $table->string('supporting_document_path')->nullable();

            $table->enum('workflow_status', ['issued', 'verified', 'witnessed', 'approved', 'rejected'])
                ->default('issued')
                ->index();
            $table->boolean('is_locked')->default(false);

            $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('issued_at');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('witnessed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('witnessed_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cattle_vouchers');
    }
};
