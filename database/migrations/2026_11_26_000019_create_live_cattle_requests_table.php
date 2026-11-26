<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('live_cattle_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_no', 50)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('cattle_id')->nullable()->constrained('cattle')->nullOnDelete();
            $table->enum('requested_category', ['bull', 'cow', 'heifer', 'steer', 'calf']);
            $table->integer('quantity')->default(1);
            $table->date('preferred_delivery_date')->nullable();
            $table->text('customer_notes')->nullable();
            $table->decimal('quoted_price', 10, 2)->nullable();
            $table->enum('status', ['pending', 'quoted', 'approved', 'rejected', 'completed'])
                ->default('pending')
                ->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_cattle_requests');
    }
};
