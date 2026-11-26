<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('health_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cattle_id')->constrained('cattle')->cascadeOnDelete();
            $table->foreignId('operating_unit_id')->constrained('operating_units')->restrictOnDelete();
            $table->date('record_date')->index();
            $table->enum('record_type', ['vaccination', 'deworming', 'illness_treatment', 'routine_checkup'])->index();
            $table->string('diagnosis');
            $table->text('treatment_given');
            $table->string('medication_name')->nullable();
            $table->string('dosage')->nullable();
            $table->string('vet_or_officer_name');
            $table->date('next_follow_up_date')->nullable();
            $table->enum('status', ['ongoing', 'recovered'])->default('ongoing')->index();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('health_records');
    }
};
