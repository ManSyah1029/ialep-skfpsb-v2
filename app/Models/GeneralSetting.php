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

    /**
     * Orders have no delivery fee field, so the fallback only states what the checkout does.
     */
    public static function deliveryNote(): string
    {
        $note = trim((string) self::getValue('delivery_note', ''));

        return $note !== '' ? $note : 'No delivery fee is added at checkout.';
    }

    public static function supportPhone(): string
    {
        return trim((string) self::getValue('company_phone', ''));
    }

    public static function supportEmail(): string
    {
        return trim((string) self::getValue('company_email', ''));
    }

    public static function deliveryCoverage(): string
    {
        return trim((string) self::getValue('delivery_coverage', ''));
    }

    public static function operatingHours(): string
    {
        return trim((string) self::getValue('operating_hours', ''));
    }

    public static function deliveryLeadTime(): string
    {
        return trim((string) self::getValue('delivery_lead_time', ''));
    }

    public static function returnPolicySummary(): string
    {
        return trim((string) self::getValue('return_policy_summary', ''));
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
