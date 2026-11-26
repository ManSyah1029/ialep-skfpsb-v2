<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_operation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operating_unit_id')->constrained('operating_units')->restrictOnDelete();
            $table->date('log_date')->index();
            $table->enum('activity_type', ['pasture_grazing', 'driver_assignment', 'routine_task', 'herd_inspection'])->index();
            $table->string('pasture_block')->nullable();
            $table->string('driver_name')->nullable();
            $table->string('vehicle_plate', 50)->nullable();
            $table->text('task_description');
            $table->integer('cattle_headcount')->nullable();
            $table->enum('status', ['pending', 'completed'])->default('completed')->index();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_operation_logs');
    }
};
