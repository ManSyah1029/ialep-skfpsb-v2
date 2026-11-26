<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mortality_records', function (Blueprint $table) {
            $table->id();
            $table->string('certificate_no', 50)->unique();
            $table->foreignId('cattle_id')->unique()->constrained('cattle')->restrictOnDelete();
            $table->foreignId('operating_unit_id')->constrained('operating_units')->restrictOnDelete();
            $table->date('date_of_death');
            $table->string('cause_of_death');
            $table->text('post_mortem_findings');
            $table->json('organ_inspection_logs');
            $table->enum('carcass_disposal_method', ['buried', 'incinerated', 'other']);
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->enum('status', ['pending', 'approved'])->default('pending')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mortality_records');
    }
};
