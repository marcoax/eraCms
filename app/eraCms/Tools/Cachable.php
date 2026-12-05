<?php

namespace App\eraCms\Tools;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

use function Illuminate\Support\hours;

trait Cachable
{
    public function cachePrefix(): ?string
    {
        return $this->cachePrefix ?: Str::of(class_basename($this))->lower()->plural();
    }

    public static function cachedKey(string $key, string $sep = '_'): ?string
    {
        return Str::of((new self)->cachePrefix())->append($sep, $key);
    }

    public function clearCache(): void
    {
        Cache::store('file')->flush();
    }

    public function clearCacheByKey(string $key): void
    {
        Cache::store('file')->forget($key);
    }

    public function setCacheByKey(string $cachedKey, mixed $value): void
    {
        Cache::store('file')->put($cachedKey, $value, hours(1));
    }

    public function getCacheByKey(string $cachedKey): mixed
    {
        return Cache::store('file')->get($cachedKey);
    }

    public function hasCacheByKey(string $key): bool
    {
        return Cache::store('file')->has($key);
    }
}
