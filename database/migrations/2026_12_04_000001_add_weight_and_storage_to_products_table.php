<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('net_weight_kg', 10, 3)->nullable()->after('unit_of_measure');
            $table->string('storage_type', 20)->nullable()->after('net_weight_kg');
        });

        // Only copies what the name, unit, or description already states. Everything else stays null for staff to fill in.
        DB::table('products')->orderBy('id')->each(function (object $product): void {
            $weight = null;
            if (preg_match('/(\d+(?:\.\d+)?)\s*kg\b/i', "{$product->name} {$product->unit_of_measure}", $match)) {
                $weight = (float) $match[1];
            } elseif (strtolower(trim($product->unit_of_measure)) === 'kg') {
                $weight = 1.0;
            }

            $text = strtolower("{$product->name} {$product->description}");
            $storage = match (true) {
                str_contains($text, 'frozen') => 'frozen',
                str_contains($text, 'chilled') => 'chilled',
                default => null,
            };

            if ($weight !== null || $storage !== null) {
                DB::table('products')->where('id', $product->id)->update([
                    'net_weight_kg' => $weight,
                    'storage_type' => $storage,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['net_weight_kg', 'storage_type']);
        });
    }
};
