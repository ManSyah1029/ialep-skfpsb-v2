<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cattle', function (Blueprint $table) {
            $table->id();
            $table->string('tag_number', 50)->unique();
            $table->string('name')->nullable();
            $table->enum('category', ['bull', 'cow', 'heifer', 'steer', 'calf'])->index();
            $table->enum('gender', ['male', 'female']);
            $table->string('breed', 100);
            $table->string('coat_color', 100);
            $table->date('date_of_birth')->nullable();
            $table->decimal('birth_weight_kg', 6, 2)->nullable();
            $table->decimal('current_weight_kg', 6, 2)->nullable();
            $table->foreignId('sire_id')->nullable()->constrained('cattle')->nullOnDelete();
            $table->foreignId('dam_id')->nullable()->constrained('cattle')->nullOnDelete();
            $table->foreignId('operating_unit_id')->constrained('operating_units')->restrictOnDelete();
            $table->enum('status', ['active', 'transferred', 'sold', 'deceased'])->default('active')->index();
            $table->text('remarks')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cattle');
    }
};
