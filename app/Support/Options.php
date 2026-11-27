<?php

namespace App\Support;

use App\Models\Option;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

/**
 * Site settings stored in the `options` table.
 *
 * The whole table is read once per cache lifetime (not on every request like the old
 * AppServiceProvider did) and the cache is flushed whenever an option is written.
 * Array values are stored as "json_encode_value_{...}" for compatibility with existing data.
 */
class Options
{
    private const JSON_PREFIX = 'json_encode_value_';

    private const CACHE_KEY = 'lms.options';

    private static ?array $memo = null;

    public static function all(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }

        try {
            return self::$memo = Cache::rememberForever(self::CACHE_KEY, fn () => Option::query()->pluck('option_value', 'option_key')->all());
        } catch (QueryException) {
            // Database not migrated yet (fresh clone, composer scripts, ...): behave as "no options".
            return self::$memo = [];
        }
    }

    /**
     * Get an option. Dot notation reads inside JSON options: get('cookie_alert.enable').
     */
    public static function get(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null || $key === '') {
            return self::all();
        }

        $options = self::all();

        if (! str_contains($key, '.')) {
            $value = self::decode($options[$key] ?? null);

            return $value ?: $default;
        }

        [$first, $rest] = explode('.', $key, 2);
        $value = self::decode($options[$first] ?? null);

        if (! $value) {
            return $default;
        }

        return Arr::get((array) $value, $rest) ?: $default;
    }

    public static function set(string $key, mixed $value): void
    {
        if (is_array($value)) {
            $value = self::JSON_PREFIX.json_encode($value);
        }

        Option::query()->updateOrCreate(['option_key' => $key], ['option_value' => $value]);
        self::flush();
    }

    public static function forget(string $key): void
    {
        Option::query()->where('option_key', $key)->delete();
        self::flush();
    }

    public static function flush(): void
    {
        self::$memo = null;
        Cache::forget(self::CACHE_KEY);
    }

    private static function decode(mixed $value): mixed
    {
        if (is_string($value) && str_starts_with($value, self::JSON_PREFIX)) {
            return json_decode(substr($value, strlen(self::JSON_PREFIX)), true);
        }

        return $value;
    }
}
