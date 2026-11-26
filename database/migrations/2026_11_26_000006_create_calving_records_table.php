<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calving_records', function (Blueprint $table) {
            $table->id();
            $table->string('certificate_no', 50)->unique();
            $table->foreignId('dam_id')->constrained('cattle')->restrictOnDelete();
            $table->foreignId('sire_id')->nullable()->constrained('cattle')->nullOnDelete();
            $table->foreignId('calf_id')->constrained('cattle')->restrictOnDelete();
            $table->foreignId('operating_unit_id')->constrained('operating_units')->restrictOnDelete();
            $table->date('calving_date');
            $table->decimal('birth_weight_kg', 6, 2);
            $table->enum('calving_ease', ['normal', 'assisted', 'difficult']);
            $table->text('remarks')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->enum('status', ['pending', 'approved'])->default('pending')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calving_records');
    }
};
