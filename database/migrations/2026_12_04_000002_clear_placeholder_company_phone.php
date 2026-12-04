<?php

use App\Models\GeneralSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;

return new class extends Migration
{
    private const PLACEHOLDER = '+60 88-000 000';

    public function up(): void
    {
        // The seeded number does not exist, so customers must not be told to call it. A real number is left alone.
        GeneralSetting::query()
            ->where('key', 'company_phone')
            ->where('value', self::PLACEHOLDER)
            ->update(['value' => null]);

        Cache::forget(GeneralSetting::cacheKey('company_phone'));
    }

    public function down(): void
    {
        // Nothing to restore: the old value was a placeholder.
    }
};
