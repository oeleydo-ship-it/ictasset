<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class PlatformSetting extends Model
{
    use HasFactory;

    protected $fillable = ['key', 'value'];

    public static function get(string $key, mixed $default = null): mixed
    {
        $cached = Cache::rememberForever('platform_setting_'.$key, function () use ($key) {
            $setting = self::query()->where('key', $key)->first();

            return [
                'found' => (bool) $setting,
                'value' => $setting?->value,
            ];
        });

        if (is_array($cached) && array_key_exists('found', $cached)) {
            return $cached['found'] ? $cached['value'] : $default;
        }

        return $cached ?? $default;
    }

    public static function set(string $key, mixed $value): self
    {
        $setting = self::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('platform_setting_'.$key);

        return $setting;
    }

    public static function getBool(string $key, bool $default = false): bool
    {
        $value = self::get($key);

        if ($value === null) {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    public static function deploymentMode(): string
    {
        $mode = self::get('deployment_mode', 'single');

        return $mode === 'saas' ? 'saas' : 'single';
    }

    public static function isSaas(): bool
    {
        return self::deploymentMode() === 'saas';
    }

    public static function isSingleCompany(): bool
    {
        return ! self::isSaas();
    }

    public static function registrationEnabled(): bool
    {
        return self::isSaas() && self::getBool('registration_enabled', false);
    }

    public static function landingEnabled(): bool
    {
        return self::isSaas() && self::getBool('landing_enabled', false);
    }
}
