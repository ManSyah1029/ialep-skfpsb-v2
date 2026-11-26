<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class GeneralSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
        'group',
        'description',
    ];

    public static function cacheKey(string $key): string
    {
        return "general_setting:{$key}";
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $cached = Cache::remember(
            self::cacheKey($key),
            now()->addMinutes(60),
            fn () => static::query()->where('key', $key)->value('value')
        );

        return $cached ?? $default;
    }

    public static function setValue(string $key, mixed $value, ?string $group = null, ?string $description = null): self
    {
        $attributes = ['value' => $value !== null ? (string) $value : null];

        if ($group !== null) {
            $attributes['group'] = $group;
        }

        if ($description !== null) {
            $attributes['description'] = $description;
        }

        $setting = static::query()->updateOrCreate(['key' => $key], $attributes);

        Cache::forget(self::cacheKey($key));

        return $setting;
    }
}
