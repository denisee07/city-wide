<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /** Cache key holding every setting as key => value. */
    private const CACHE_KEY = 'settings.kv';

    /**
     * The settings table is read on nearly every request — the public landing
     * page, both auth screens, the certificate letterhead, the resident
     * dashboard — and it changes only when an administrator saves the form.
     * Nothing in this application used the cache at all, so each of those
     * reads was a query. Any write through this model drops the entry.
     */
    protected static function booted(): void
    {
        static::saved(fn () => static::flush());
        static::deleted(fn () => static::flush());
    }

    public static function get(string $key, $default = null)
    {
        return static::kv()[$key] ?? $default;
    }

    public static function set(string $key, $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);

        /* saved() already flushes. Called again on purpose: updateOrCreate on
           an unchanged row still fires the event today, but a future
           wasChanged()-style guard would silently stop that, and a stale
           letterhead is worse than one extra cache call. */
        static::flush();
    }

    /**
     * All settings as a key => value array.
     *
     * NB: deliberately not named `all()` — that would collide with
     * Illuminate\Database\Eloquent\Model::all() and fatal on declaration.
     */
    public static function kv(): array
    {
        return Cache::rememberForever(
            self::CACHE_KEY,
            fn () => static::query()->pluck('value', 'key')->all(),
        );
    }

    /** Drop the cached copy; called on every write and from tests. */
    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
