<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class GlobalSetting extends Model
{
    protected $fillable = [
        'setting_key',
        'setting_value',
    ];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $all = self::allSettings();

        return $all[$key] ?? $default;
    }

    public static function setValue(string $key, mixed $value): void
    {
        self::updateOrCreate(
            ['setting_key' => $key],
            ['setting_value' => is_array($value) ? json_encode($value) : (string) $value]
        );
        Cache::forget('laundryku.global_settings');
    }

    public static function allSettings(): array
    {
        return Cache::remember('laundryku.global_settings', 300, function () {
            try {
                return self::query()->pluck('setting_value', 'setting_key')->toArray();
            } catch (\Throwable) {
                return [];
            }
        });
    }
}
