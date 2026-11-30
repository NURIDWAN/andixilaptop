<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = [
        'group',
        'key',
        'value',
        'type',
        'description',
    ];

    protected static function booted(): void
    {
        static::saved(function (self $setting): void {
            Cache::forget("setting:{$setting->key}");
            Cache::forget('settings:all');
        });

        static::deleted(function (self $setting): void {
            Cache::forget("setting:{$setting->key}");
            Cache::forget('settings:all');
        });
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        /** @var array{value: ?string, type: string}|null $setting */
        $setting = Cache::remember("setting:{$key}", now()->addHours(6), function () use ($key): ?array {
            $row = static::query()->where('key', $key)->first(['value', 'type']);

            return $row ? ['value' => $row->value, 'type' => $row->type] : null;
        });

        if (! is_array($setting)) {
            return $default;
        }

        $value = $setting['value'] ?? null;

        return match ($setting['type'] ?? 'string') {
            'integer' => (int) $value,
            'float' => (float) $value,
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode((string) $value, true) ?? $default,
            default => $value ?? $default,
        };
    }

    public static function setValue(string $key, mixed $value, string $group = 'general', string $type = 'string', ?string $description = null): self
    {
        $encoded = $type === 'json'
            ? json_encode($value, JSON_UNESCAPED_UNICODE)
            : (is_bool($value) ? ($value ? '1' : '0') : (string) $value);

        return static::query()->updateOrCreate(
            ['key' => $key],
            [
                'group' => $group,
                'value' => $encoded,
                'type' => $type,
                'description' => $description,
            ],
        );
    }
}
