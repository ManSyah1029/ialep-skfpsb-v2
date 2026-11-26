<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_category_id')->constrained('product_categories')->restrictOnDelete();
            $table->foreignId('operating_unit_id')->nullable()->constrained('operating_units')->nullOnDelete();
            $table->string('sku', 60)->unique();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description');
            $table->string('unit_of_measure', 50);
            $table->decimal('price', 10, 2);
            $table->decimal('stock_quantity', 10, 2)->default(0);
            $table->decimal('reserved_quantity', 10, 2)->default(0);
            $table->decimal('low_stock_threshold', 10, 2)->default(50);
            $table->boolean('is_feed_item')->default(false)->index();
            $table->string('image_path')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
