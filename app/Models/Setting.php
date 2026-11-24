<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

/**
 * Dynamic commercial & operational settings. Nothing commercial is hardcoded — read through Setting::get().
 */
class Setting extends Model
{
    use Auditable;

    protected $guarded = ['id'];

    protected $casts = ['value' => 'array', 'is_restricted' => 'boolean', 'is_encrypted' => 'boolean'];

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = Cache::rememberForever('apollo.settings', fn () => static::query()->get()->keyBy('key')->map(
            fn (Setting $s) => ['v' => $s->value, 'enc' => $s->is_encrypted]
        )->all());
        if (! array_key_exists($key, $all)) {
            return $default;
        }
        $v = $all[$key]['v'];
        if ($all[$key]['enc'] && is_string($v) && $v !== '') {
            try {
                $v = Crypt::decryptString($v);
            } catch (\Throwable) {
                return $default;
            }
        }

        return $v ?? $default;
    }

    public static function int(string $key, int $default = 0): int
    {
        return (int) static::get($key, $default);
    }

    public static function bool(string $key, bool $default = false): bool
    {
        return filter_var(static::get($key, $default), FILTER_VALIDATE_BOOL);
    }

    public static function put(string $key, mixed $value, ?string $group = null): void
    {
        $s = static::firstOrNew(['key' => $key]);
        if (! $s->exists) {
            $s->group = $group ?? explode('.', $key)[0];
        }
        $s->value = $s->is_encrypted && is_string($value) && $value !== '' ? Crypt::encryptString($value) : $value;
        $s->save();
        Cache::forget('apollo.settings');
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('apollo.settings'));
    }
}
